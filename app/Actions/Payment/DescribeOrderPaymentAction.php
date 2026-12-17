<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Data\OrderPaymentState;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Domain\Shipping\Enums\ShippingPricingStatus;
use App\Infrastructure\Payments\AsaasGateway;
use App\Infrastructure\Payments\PaymentGatewayRegistry;

final class DescribeOrderPaymentAction
{
    public function __construct(
        private readonly PaymentGatewayRegistry $registry,
        private readonly ManageOrderInventoryAction $inventory,
        private readonly ResolvePaymentAvailabilityAction $availability,
    ) {}

    public function execute(Order $order): OrderPaymentState
    {
        $order->loadMissing(['payments', 'latestShippingQuote']);
        $total = (int) ($order->total_cents ?? 0);
        $status = $order->payment_status;
        $payments = $order->payments->sortByDesc('id')->values();
        $latestPayment = $payments->first();

        if ($order->preorder_review_payment_id !== null) {
            return new OrderPaymentState(
                status: $status,
                statusLabel: 'Em análise',
                canPay: false,
                message: 'Pagamento em análise pela loja. Aguarde a atualização do pedido e não faça um novo pagamento.',
                messageLevel: 'warning',
                totalCents: $total,
                amountDueCents: 0,
                needsReview: true,
            );
        }

        if ($status === PaymentStatus::APPROVED) {
            $integration = $latestPayment ? $this->integrationFor($latestPayment) : null;

            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: 'Recebemos a confirmação do pagamento.',
                messageLevel: 'success',
                totalCents: $total,
                amountDueCents: 0,
                methodLabel: $latestPayment ? $this->methodLabelForPayment($latestPayment) : null,
                providerLabel: $latestPayment?->gateway === 'asaas' && $integration ? 'Asaas' : null,
                isDemo: (bool) $latestPayment?->is_demo,
            );
        }

        if ($order->status === OrderStatus::CANCELLED) {
            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: 'Este pedido foi cancelado. Entre em contato com a loja se precisar de ajuda.',
                messageLevel: 'error',
                totalCents: $total,
                amountDueCents: 0,
                needsReview: $payments->contains(fn (Payment $payment) => $payment->needs_review),
            );
        }

        if ($order->shipping_pricing_status === ShippingPricingStatus::AWAITING_QUOTE) {
            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: 'Aguardando cotação do frete. Nenhuma cobrança foi iniciada.',
                messageLevel: 'info',
                totalCents: $total,
            );
        }

        if ($order->shipping_pricing_status === ShippingPricingStatus::QUOTED) {
            $quote = $order->latestShippingQuote;
            $valid = $quote !== null && $quote->expires_at->isFuture() && ! $quote->superseded_at;

            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: $valid
                    ? 'A loja já informou o frete. Revise e aceite a proposta antes de pagar.'
                    : 'A cotação de frete venceu. Solicite uma nova proposta à loja.',
                messageLevel: $valid ? 'info' : 'error',
                totalCents: $total,
            );
        }

        if ($order->status !== OrderStatus::RECEIVED || $total <= 0 || $order->shipping_cents === null) {
            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: 'Este pedido não está disponível para pagamento. Entre em contato com a loja.',
                messageLevel: 'info',
                totalCents: $total,
                amountDueCents: 0,
            );
        }

        $blockingReview = $this->blockingReview($order);
        if ($blockingReview !== null) {
            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: 'Pagamento em análise pela loja. Aguarde contato antes de tentar novamente.',
                messageLevel: 'warning',
                totalCents: $total,
                amountDueCents: $total,
                needsReview: true,
            );
        }

        $pending = $payments->filter(fn (Payment $payment) => $payment->status === PaymentStatus::PENDING)->values();

        if ($pending->count() > 1) {
            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: 'Existem cobranças pendentes para este pedido. Entre em contato com a loja antes de tentar novamente.',
                messageLevel: 'warning',
                totalCents: $total,
                amountDueCents: $total,
                needsReview: true,
            );
        }

        /** @var Payment|null $pendingPayment */
        $pendingPayment = $pending->first();

        if ($pendingPayment !== null) {
            if ($pendingPayment->amount_cents !== $total) {
                return new OrderPaymentState(
                    status: $status,
                    statusLabel: $status->label(),
                    canPay: false,
                    message: 'Existe uma cobrança pendente com outro valor. Solicite revisão à loja.',
                    messageLevel: 'error',
                    totalCents: $total,
                    amountDueCents: $total,
                    needsReview: true,
                );
            }

            $url = $this->reusableUrl($pendingPayment);
            $integration = $this->integrationFor($pendingPayment);
            $isDemo = (bool) $pendingPayment->is_demo;

            if ($url !== null) {
                return new OrderPaymentState(
                    status: $status,
                    statusLabel: $status->label(),
                    canPay: true,
                    message: 'Sua cobrança está ativa. Conclua o pagamento no ambiente seguro do Asaas.',
                    messageLevel: 'info',
                    totalCents: $total,
                    amountDueCents: $total,
                    methodLabel: $this->methodLabelForPayment($pendingPayment),
                    expiresAt: $pendingPayment->expires_at?->isFuture() ? $pendingPayment->expires_at : null,
                    providerLabel: $pendingPayment->gateway === 'asaas' ? 'Asaas' : null,
                    reusableUrl: $url,
                    isDemo: $isDemo,
                );
            }

            if ($pendingPayment->isCancellableAsaasExpired()) {
                $problem = $this->inventory->paymentAvailabilityProblem($order);
                if ($problem !== null) {
                    return new OrderPaymentState(
                        status: $status,
                        statusLabel: $status->label(),
                        canPay: false,
                        message: $problem,
                        messageLevel: 'error',
                        totalCents: $total,
                        amountDueCents: $total,
                        methodLabel: $this->methodLabelForPayment($pendingPayment),
                    );
                }

                return new OrderPaymentState(
                    status: $status,
                    statusLabel: $status->label(),
                    canPay: true,
                    message: 'A cobrança anterior venceu. Ao continuar, ela será cancelada e uma nova cobrança será gerada para o mesmo pedido.',
                    messageLevel: 'warning',
                    totalCents: $total,
                    amountDueCents: $total,
                    methodLabel: $this->methodLabelForPayment($pendingPayment),
                    providerLabel: 'Asaas',
                    isDemo: $isDemo,
                );
            }

            if ($pendingPayment->needs_review || str_starts_with((string) $pendingPayment->external_id, 'initiating-')) {
                return new OrderPaymentState(
                    status: $status,
                    statusLabel: $status->label(),
                    canPay: false,
                    message: 'A cobrança está em preparação ou análise. Aguarde alguns instantes e atualize a página.',
                    messageLevel: 'info',
                    totalCents: $total,
                    amountDueCents: $total,
                    methodLabel: $this->methodLabelForPayment($pendingPayment),
                    isDemo: $isDemo,
                );
            }

            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: 'Não foi possível validar a cobrança pendente deste pedido. Entre em contato com a loja.',
                messageLevel: 'error',
                totalCents: $total,
                amountDueCents: $total,
                methodLabel: $this->methodLabelForPayment($pendingPayment),
                isDemo: $isDemo,
            );
        }

        $availability = $this->availability->execute();
        if (! $availability->available) {
            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: $availability->unavailableReason ?? 'O pagamento online ainda não está disponível. Entre em contato com a loja.',
                messageLevel: 'warning',
                totalCents: $total,
                amountDueCents: $total,
            );
        }

        $problem = $this->inventory->paymentAvailabilityProblem($order);
        if ($problem !== null) {
            return new OrderPaymentState(
                status: $status,
                statusLabel: $status->label(),
                canPay: false,
                message: $problem,
                messageLevel: 'error',
                totalCents: $total,
                amountDueCents: $total,
                methodLabel: $this->methodLabelForAvailability($availability->methods),
                providerLabel: $availability->gateway === 'asaas' ? 'Asaas' : null,
                isDemo: $availability->demo,
            );
        }

        $hasPreviousAttempt = $payments->isNotEmpty();

        return new OrderPaymentState(
            status: $status,
            statusLabel: $status->label(),
            canPay: true,
            message: $hasPreviousAttempt
                ? 'O pagamento anterior não foi concluído. Você pode gerar uma nova cobrança para este pedido.'
                : 'Finalize o pagamento para confirmar seu pedido.',
            messageLevel: 'info',
            totalCents: $total,
            amountDueCents: $total,
            methodLabel: $this->methodLabelForAvailability($availability->methods),
            providerLabel: $availability->gateway === 'asaas' ? 'Asaas' : null,
            isDemo: $availability->demo,
        );
    }

    public function reusableUrl(Payment $payment): ?string
    {
        if ($payment->gateway !== 'asaas' || $payment->status !== PaymentStatus::PENDING || $payment->needs_review) {
            return null;
        }
        if ($payment->expires_at !== null && $payment->expires_at->isPast()) {
            return null;
        }
        if (! AsaasGateway::isCheckoutUrl($payment->checkout_url, $payment->environment)) {
            return null;
        }
        if ($payment->environment !== $this->registry->checkoutEnvironment()) {
            return null;
        }
        $integration = $this->integrationFor($payment);
        if ($integration === null || $integration->provider !== 'asaas' || $integration->environment !== $payment->environment) {
            return null;
        }

        return $payment->checkout_url;
    }

    public function blockingReview(Order $order): ?Payment
    {
        return $order->payments
            ->sortByDesc('id')
            ->first(fn (Payment $payment) => $payment->needs_review && ! $payment->isRecoverableReview());
    }

    private function integrationFor(Payment $payment): ?PaymentIntegration
    {
        if ($payment->payment_integration_id === null) {
            return null;
        }

        return PaymentIntegration::query()->find($payment->payment_integration_id);
    }

    private function methodLabelForPayment(Payment $payment): ?string
    {
        if ($payment->is_demo) {
            return 'Pagamento simulado';
        }
        $integration = $this->integrationFor($payment);
        if ($integration === null) {
            return null;
        }
        $configuration = $integration->configuration ?? [];
        $methods = [];
        if (($configuration['pix'] ?? false) === true) {
            $methods[] = 'Pix';
        }
        if (($configuration['credit_card'] ?? false) === true) {
            $methods[] = 'Cartão de crédito';
        }

        return match (count($methods)) {
            0 => null,
            1 => $methods[0],
            default => implode(' ou ', $methods),
        };
    }

    /** @param list<array{key: string, label: string}> $methods */
    private function methodLabelForAvailability(array $methods): ?string
    {
        $labels = array_values(array_map(static fn (array $method): string => $method['label'], $methods));

        return match (count($labels)) {
            0 => null,
            1 => $labels[0],
            default => implode(' ou ', $labels),
        };
    }
}
