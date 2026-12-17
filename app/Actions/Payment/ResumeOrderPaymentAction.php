<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Actions\Coupon\ManageCouponUsageAction;
use App\Actions\Order\PayOrderAction;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Data\AsaasPaymentInspection;
use App\Domain\Payment\Data\PaymentResumeResult;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Domain\Shipping\Enums\ShippingPricingStatus;
use App\Infrastructure\Payments\PaymentGatewayRegistry;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class ResumeOrderPaymentAction
{
    public function __construct(
        private readonly DescribeOrderPaymentAction $describe,
        private readonly PaymentGatewayRegistry $registry,
        private readonly ManageOrderInventoryAction $inventory,
        private readonly ReconcileAsaasPaymentAction $reconcile,
    ) {}

    public function execute(Order $order): PaymentResumeResult
    {
        $lock = Cache::lock('payment-resume:'.$order->id, 90);

        try {
            return $lock->block(5, fn () => $this->resume($order));
        } catch (LockTimeoutException) {
            return PaymentResumeResult::notice('Já existe uma atualização de pagamento em andamento. Aguarde alguns instantes e tente novamente.', 'warning');
        }
    }

    private function resume(Order $order): PaymentResumeResult
    {
        $order = Order::query()->with(['payments', 'items'])->findOrFail($order->id);

        if ($order->preorder_review_payment_id !== null) {
            throw ValidationException::withMessages(['payment' => 'Pagamento em análise pela loja. Aguarde a atualização do pedido e não faça um novo pagamento.']);
        }
        if ($order->payment_status === PaymentStatus::APPROVED) {
            return PaymentResumeResult::notice('O pagamento deste pedido já foi confirmado.', 'success');
        }
        if ($order->status === OrderStatus::CANCELLED) {
            throw ValidationException::withMessages(['payment' => 'Este pedido foi cancelado. Entre em contato com a loja.']);
        }
        if ($order->shipping_pricing_status === ShippingPricingStatus::AWAITING_QUOTE) {
            throw ValidationException::withMessages(['payment' => 'Aguardando a cotação do frete. Nenhuma cobrança foi iniciada.']);
        }
        if ($order->shipping_pricing_status === ShippingPricingStatus::QUOTED) {
            throw ValidationException::withMessages(['payment' => 'Revise e aceite a cotação de entrega antes de pagar.']);
        }
        if ($order->status !== OrderStatus::RECEIVED || $order->total_cents === null || $order->total_cents <= 0 || $order->shipping_cents === null) {
            throw ValidationException::withMessages(['payment' => 'Este pedido não está disponível para pagamento. Entre em contato com a loja.']);
        }

        if ($this->describe->blockingReview($order) !== null) {
            return PaymentResumeResult::notice('Pagamento em análise pela loja. Aguarde contato antes de tentar novamente.', 'warning');
        }

        $pending = $order->payments
            ->filter(fn (Payment $payment) => $payment->status === PaymentStatus::PENDING)
            ->sortByDesc('id')
            ->values();

        if ($pending->count() > 1) {
            return PaymentResumeResult::notice('Existem cobranças pendentes para este pedido. Entre em contato com a loja antes de tentar novamente.', 'warning');
        }

        /** @var Payment|null $pendingPayment */
        $pendingPayment = $pending->first();

        if ($pendingPayment !== null) {
            if ($pendingPayment->amount_cents !== $order->total_cents) {
                throw ValidationException::withMessages(['payment' => 'Existe uma cobrança pendente com outro valor. Solicite revisão à loja.']);
            }

            $url = $this->describe->reusableUrl($pendingPayment);
            if ($url !== null) {
                return PaymentResumeResult::redirect($url);
            }

            if (! $pendingPayment->isCancellableAsaasExpired()) {
                if ($pendingPayment->needs_review || str_starts_with((string) $pendingPayment->external_id, 'initiating-')) {
                    return PaymentResumeResult::notice('A cobrança está em preparação ou análise. Aguarde alguns instantes e atualize a página.', 'info');
                }

                throw ValidationException::withMessages(['payment' => 'Não foi possível validar a cobrança pendente. Entre em contato com a loja.']);
            }

            $this->assertCanStartNewPayment($order);
            $outcome = $this->cancelExpiredCheckout($pendingPayment, $order);
            if ($outcome === 'failed') {
                return PaymentResumeResult::notice('Não foi possível encerrar a cobrança anterior. Nenhuma nova cobrança foi criada. Entre em contato com a loja.', 'error');
            }
            if ($outcome === 'changed') {
                $order->refresh();
                if ($order->payment_status === PaymentStatus::APPROVED) {
                    if ($order->preorder_review_payment_id !== null) {
                        return PaymentResumeResult::notice('Pagamento identificado e em análise pela loja. Nenhuma nova cobrança foi criada.', 'warning');
                    }

                    return PaymentResumeResult::notice('O pagamento deste pedido já foi confirmado.', 'success');
                }

                return PaymentResumeResult::notice('A situação do pagamento foi atualizada. Atualize a página para continuar.', 'info');
            }
        } else {
            $this->assertCanStartNewPayment($order);
        }

        try {
            $order = app(PayOrderAction::class)->execute($order->fresh());
        } catch (ValidationException $exception) {
            $this->translateFailure($exception);
        }

        if ($order->payment_status === PaymentStatus::APPROVED) {
            return PaymentResumeResult::notice('Pagamento confirmado.', 'success');
        }

        $payment = $order->payments()->latest('id')->first();
        if ($payment !== null) {
            $url = $this->describe->reusableUrl($payment);
            if ($url !== null) {
                return PaymentResumeResult::redirect($url);
            }
        }

        return PaymentResumeResult::notice('Cobrança em preparação. A reserva continua ativa; atualize o pagamento mais tarde.', 'info');
    }

    private function assertCanStartNewPayment(Order $order): void
    {
        $integration = $this->registry->active();
        if ($integration === null && ! $this->registry->fakeAllowed()) {
            throw ValidationException::withMessages(['payment' => 'O pagamento online ainda não está configurado. Entre em contato com a loja.']);
        }
        if ($integration !== null && ! $this->registry->configured($integration)) {
            throw ValidationException::withMessages(['payment' => 'A integração de pagamento está incompleta. Entre em contato com a loja.']);
        }
        $problem = $this->inventory->paymentAvailabilityProblem($order);
        if ($problem !== null) {
            throw ValidationException::withMessages(['payment' => $problem]);
        }
    }

    private function cancelExpiredCheckout(Payment $payment, Order $order): string
    {
        $integration = PaymentIntegration::query()->find($payment->payment_integration_id);
        if ($integration === null || $integration->provider !== 'asaas'
            || $integration->environment !== $payment->environment
            || $payment->environment !== $this->registry->checkoutEnvironment()
            || ! preg_match('/^[A-Za-z0-9_-]{12,100}$/', (string) $payment->external_id)) {
            $this->flagReview($payment, 'Cobrança vencida não pôde ser validada para cancelamento automático: conferir no Asaas antes de tentar novamente.');

            return 'failed';
        }

        // Before cancelling or creating another charge, confirm authoritatively that
        // the expired checkout was not already paid in Asaas (late webhook scenario).
        try {
            $inspection = $this->reconcile->inspect($payment);
        } catch (\Throwable $exception) {
            Log::warning('Asaas expired checkout status check failed.', ['payment_id' => $payment->id, 'exception' => $exception::class]);
            $this->flagReview($payment, 'Não foi possível confirmar no Asaas a situação da cobrança vencida: nenhuma nova cobrança foi criada.');

            return 'failed';
        }
        if ($inspection->isPaid()) {
            try {
                $this->reconcile->apply($payment, $inspection);
            } catch (\Throwable $exception) {
                Log::warning('Asaas paid reconciliation during resume failed.', ['payment_id' => $payment->id, 'exception' => $exception::class]);
                $this->flagReview($payment, 'Pagamento localizado no Asaas, mas não foi possível atualizar o pedido: conferência necessária. Não gere nova cobrança.');

                return 'failed';
            }
            $payment->refresh();
            if ($payment->status === PaymentStatus::APPROVED) {
                return 'changed';
            }
            $this->flagReview($payment, 'Pagamento já consta como recebido no Asaas: nenhuma nova cobrança foi criada. Aguarde conferência da loja.');

            return 'failed';
        }
        if (! in_array($inspection->state, [AsaasPaymentInspection::NOT_FOUND, AsaasPaymentInspection::PENDING], true)) {
            $reason = $inspection->message ?? 'Não foi possível confirmar no Asaas que a cobrança vencida está sem pagamento.';
            $this->flagReview($payment, mb_substr($reason.' Nenhuma nova cobrança foi criada.', 0, 255));

            return 'failed';
        }

        $base = $integration->environment === 'production'
            ? 'https://api.asaas.com/v3' : 'https://api-sandbox.asaas.com/v3';

        try {
            $response = Http::baseUrl($base)->acceptJson()->withHeaders([
                'access_token' => $integration->accessToken(),
                'User-Agent' => 'SabaEcommerce/1.0 (payment-integration)',
            ])->connectTimeout(5)->timeout(20)->post('/checkouts/'.rawurlencode($payment->external_id).'/cancel');
        } catch (ConnectionException $exception) {
            Log::warning('Asaas expired checkout cancellation uncertain.', ['payment_id' => $payment->id, 'exception' => $exception::class]);
            $this->flagReview($payment, 'Resultado inconclusivo ao cancelar cobrança vencida no Asaas: conferir no painel antes de tentar novamente.');

            return 'failed';
        } catch (\Throwable $exception) {
            Log::warning('Asaas expired checkout cancellation failed.', ['payment_id' => $payment->id, 'exception' => $exception::class]);
            $this->flagReview($payment, 'Falha ao cancelar cobrança vencida no Asaas: conferir no painel antes de tentar novamente.');

            return 'failed';
        }

        if (! $response->successful()) {
            Log::warning('Asaas rejected expired checkout cancellation.', ['payment_id' => $payment->id, 'status' => $response->status()]);
            $this->flagReview($payment, 'Asaas recusou o cancelamento da cobrança vencida: conferir no painel antes de tentar novamente.');

            return 'failed';
        }

        return DB::transaction(function () use ($payment, $order): string {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($lockedPayment->status !== PaymentStatus::PENDING || $lockedOrder->payment_status === PaymentStatus::APPROVED) {
                return 'changed';
            }
            $lockedPayment->update([
                'status' => PaymentStatus::CANCELLED,
                'checkout_url' => null,
                'provider_status' => 'CANCELED',
                'status_detail' => 'resume_cancelled_expired',
                'needs_review' => false,
                'review_reason' => null,
                'last_checked_at' => now(),
            ]);
            $anotherPending = $lockedOrder->payments()->whereKeyNot($lockedPayment->id)
                ->where('status', PaymentStatus::PENDING->value)->exists();
            if (! $anotherPending) {
                $lockedOrder->update(['payment_status' => PaymentStatus::CANCELLED]);
                app(ManageOrderInventoryAction::class)->releasePaymentHold($lockedOrder);
                app(ManageCouponUsageAction::class)->release($lockedOrder);
            }

            return 'released';
        }, 3);
    }

    private function flagReview(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason): void {
            $locked = Payment::query()->lockForUpdate()->find($payment->id);
            if ($locked !== null && $locked->status === PaymentStatus::PENDING) {
                $locked->update([
                    'needs_review' => true,
                    'review_reason' => $reason,
                    'last_checked_at' => now(),
                ]);
            }
        }, 3);
    }

    private function translateFailure(ValidationException $exception): never
    {
        $availabilityKeys = ['stock', 'preorder', 'cart', 'quantity'];
        if (array_intersect(array_keys($exception->errors()), $availabilityKeys) !== []) {
            throw ValidationException::withMessages(['payment' => ManageOrderInventoryAction::PAYMENT_AVAILABILITY_MESSAGE]);
        }

        throw $exception;
    }
}
