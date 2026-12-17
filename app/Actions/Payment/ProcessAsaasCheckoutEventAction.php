<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Analytics\RecordOrderAnalytics;
use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Actions\Coupon\ManageCouponUsageAction;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Models\PaymentEvent;
use App\Infrastructure\Payments\AsaasGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class ProcessAsaasCheckoutEventAction
{
    /** @var list<string> */
    private const CHECKOUT_EVENTS = ['CHECKOUT_CREATED', 'CHECKOUT_PAID', 'CHECKOUT_CANCELED', 'CHECKOUT_EXPIRED'];

    /** @var list<string> */
    private const PAYMENT_EVENTS = [
        'PAYMENT_CREATED',
        'PAYMENT_CONFIRMED',
        'PAYMENT_RECEIVED',
        'PAYMENT_OVERDUE',
        'PAYMENT_REFUNDED',
    ];

    private const INCONCLUSIVE_REVIEW_PREFIX = 'Criação Asaas inconclusiva';

    public function execute(PaymentEvent $event): void
    {
        if ($event->gateway !== 'asaas' || $event->processed_at) {
            return;
        }
        $payload = $event->payload ?? [];
        if (in_array($event->action, self::CHECKOUT_EVENTS, true)) {
            $this->processCheckoutEvent($event, $payload);

            return;
        }
        if (in_array($event->action, self::PAYMENT_EVENTS, true)) {
            $this->processPaymentEvent($event, $payload);
        }
    }

    private function processCheckoutEvent(PaymentEvent $event, array $payload): void
    {
        $eventName = (string) $event->action;
        $checkout = $payload['checkout'] ?? [];
        if (! is_array($checkout) || ($checkout['id'] ?? null) !== $event->external_id) {
            throw new \RuntimeException('Identidade do evento Asaas inválida.');
        }
        $expectedStatus = match ($eventName) {
            'CHECKOUT_CREATED' => 'ACTIVE',
            'CHECKOUT_PAID' => 'PAID',
            'CHECKOUT_CANCELED' => 'CANCELED',
            'CHECKOUT_EXPIRED' => 'EXPIRED',
            default => null,
        };
        if ($expectedStatus === null || ($checkout['status'] ?? null) !== $expectedStatus) {
            throw new \RuntimeException('Status/evento Asaas incompatíveis.');
        }
        $payment = Payment::query()->where('gateway', 'asaas')->where('environment', $event->environment)
            ->where('external_id', $event->external_id)->first();
        if (! $payment) {
            // A provider notification may arrive before the create-checkout HTTP response
            // has been saved. Recover only the unique in-flight attempt of that order.
            $payment = $this->inFlightPayment((string) $event->environment, $checkout['externalReference'] ?? null);
            if (! $payment) {
                Log::warning('Asaas checkout event ignored: no matching local payment.', [
                    'event_id' => $event->id, 'action' => $eventName,
                ]);
                $event->update(['processed_at' => now()]);

                return;
            }
        }
        DB::transaction(function () use ($event, $payment, $checkout, $expectedStatus): void {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $event = PaymentEvent::query()->lockForUpdate()->findOrFail($event->id);
            if ($event->processed_at) {
                return;
            }
            if ($locked->payment_integration_id === null || $locked->environment !== $event->environment
                || $locked->gateway !== 'asaas') {
                throw new \RuntimeException('Ambiente/integração do pagamento diverge do evento.');
            }
            $reference = $checkout['externalReference'] ?? null;
            if ($reference !== null && $reference !== $order->number) {
                $this->flag($locked, 'Referência externa divergente no evento Asaas.');
                $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);

                return;
            }
            // Never accept PAID without verifying the authoritative amount.
            // Terminal CANCELED/EXPIRED notifications can omit the checkout items;
            // their authenticated checkout identity is sufficient to release a hold.
            if ($expectedStatus === 'PAID') {
                $items = $checkout['items'] ?? null;
                if (! is_array($items) || $items === [] || $this->sumItems($items) !== $locked->amount_cents
                    || $locked->amount_cents !== $order->total_cents) {
                    $this->flag($locked, 'Valor ou itens divergentes no evento Asaas. Conferência financeira necessária.');
                    $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);

                    return;
                }
            }
            if (str_starts_with($locked->external_id, 'initiating-')) {
                $locked->external_id = $event->external_id;
                // The webhook may precede the create-checkout response. Never
                // synthesize a public URL; the API response supplies its link.
            } elseif ($locked->external_id !== $event->external_id) {
                throw new \RuntimeException('Identidade do checkout alterada inesperadamente.');
            }
            $locked->provider_status = $expectedStatus;
            $locked->status_detail = mb_substr((string) $event->action, 0, 128);
            $locked->last_checked_at = now();
            $locked->save();
            $this->clearInconclusiveCreationReview($locked);
            if ($expectedStatus === 'PAID') {
                if (! in_array($locked->status, [PaymentStatus::APPROVED, PaymentStatus::REFUNDED], true)) {
                    $anotherApproved = $order->payments()->whereKeyNot($locked->id)
                        ->where('status', PaymentStatus::APPROVED->value)->exists();
                    $approval = app(HandleApprovedPaymentAction::class);
                    if ($anotherApproved) {
                        $reason = 'Pagamento adicional aprovado em pedido já pago: verifique reembolso.';
                        if ($order->hasPreorder()) {
                            $approval->recordPreorderReview($order, $locked, $reason);
                        } else {
                            $locked->update(['status' => PaymentStatus::APPROVED]);
                            $this->flag($locked, $reason);
                            RecordOrderAnalytics::purchaseAfterCommit($order->id);
                        }
                    } else {
                        try {
                            $approval->execute($order, $locked);
                            $locked->update(['needs_review' => false, 'review_reason' => null]);
                        } catch (ValidationException) {
                            if ($order->hasPreorder()) {
                                $approval->recordPreorderReview($order, $locked, 'Pagamento recebido, mas a pré-venda não pôde ser confirmada.');
                            } else {
                                $locked->update(['status' => PaymentStatus::APPROVED]);
                                $order->update(['payment_status' => PaymentStatus::APPROVED]);
                                app(ManageCouponUsageAction::class)->consume($order);
                                $this->flag($locked, 'Pagamento recebido, mas pedido/estoque exige atendimento manual.');
                                RecordOrderAnalytics::purchaseAfterCommit($order->id);
                            }
                        }
                    }
                } elseif ($locked->status === PaymentStatus::APPROVED) {
                    RecordOrderAnalytics::purchaseAfterCommit($order->id);
                }
            } elseif (in_array($expectedStatus, ['CANCELED', 'EXPIRED'], true)) {
                if (! in_array($locked->status, [PaymentStatus::APPROVED, PaymentStatus::REFUNDED], true)) {
                    $locked->update(['status' => PaymentStatus::CANCELLED, 'checkout_url' => null]);
                    if ($expectedStatus === 'CANCELED') {
                        RecordOrderAnalytics::afterCommit(static fn () => app(RecordOrderAnalytics::class)->paymentFailed($locked));
                    }
                    if (in_array($locked->review_reason, [
                        Payment::CANCEL_REQUESTED_REVIEW_REASON,
                        Payment::ASYNC_TIMEOUT_REVIEW_REASON,
                    ], true)) {
                        $locked->update(['needs_review' => false, 'review_reason' => null]);
                    }
                    $anotherPending = $order->payments()->whereKeyNot($locked->id)
                        ->where('status', PaymentStatus::PENDING->value)->exists();
                    if (! $anotherPending && $order->payment_status !== PaymentStatus::APPROVED) {
                        $order->update(['payment_status' => PaymentStatus::CANCELLED]);
                        app(ManageOrderInventoryAction::class)->releasePaymentHold($order);
                        app(ManageCouponUsageAction::class)->release($order);
                    }
                }
            }
            $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);
        }, 3);
    }

    private function processPaymentEvent(PaymentEvent $event, array $payload): void
    {
        $eventName = (string) $event->action;
        $paymentData = $payload['payment'] ?? [];
        if (! is_array($paymentData) || ($paymentData['checkoutSession'] ?? null) !== $event->external_id) {
            $this->markIgnored($event, 'Identidade do pagamento Asaas inválida no evento.');

            return;
        }
        $expectedStatus = match ($eventName) {
            'PAYMENT_CREATED' => 'PENDING',
            'PAYMENT_CONFIRMED' => 'CONFIRMED',
            'PAYMENT_RECEIVED' => 'RECEIVED',
            'PAYMENT_OVERDUE' => 'OVERDUE',
            'PAYMENT_REFUNDED' => 'REFUNDED',
            default => null,
        };
        $providerPaymentId = $paymentData['id'] ?? null;
        if ($expectedStatus === null || ! is_string($providerPaymentId) || $providerPaymentId === ''
            || strlen($providerPaymentId) > 100 || ($paymentData['status'] ?? null) !== $expectedStatus) {
            $this->markIgnored($event, 'Status/evento de cobrança Asaas incompatíveis.');

            return;
        }
        $payment = Payment::query()->where('gateway', 'asaas')->where('environment', $event->environment)
            ->where('external_id', $event->external_id)->first();
        if (! $payment) {
            $payment = $this->inFlightPayment((string) $event->environment, $paymentData['externalReference'] ?? null);
            if (! $payment) {
                Log::warning('Asaas payment event ignored: no matching local payment.', [
                    'event_id' => $event->id, 'action' => $eventName,
                ]);
                $event->update(['processed_at' => now()]);

                return;
            }
        }

        DB::transaction(function () use ($event, $payment, $paymentData, $expectedStatus, $eventName, $providerPaymentId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $event = PaymentEvent::query()->lockForUpdate()->findOrFail($event->id);
            if ($event->processed_at) {
                return;
            }
            if ($locked->payment_integration_id === null || $locked->environment !== $event->environment
                || $locked->gateway !== 'asaas') {
                throw new \RuntimeException('Ambiente/integração do pagamento diverge do evento.');
            }
            $reference = $paymentData['externalReference'] ?? null;
            if ($reference !== null && $reference !== $order->number) {
                $this->flag($locked, 'Referência externa divergente no evento Asaas.');
                $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);

                return;
            }
            if (str_starts_with($locked->external_id, 'initiating-')) {
                $locked->external_id = $event->external_id;
            } elseif ($locked->external_id !== $event->external_id) {
                throw new \RuntimeException('Identidade do checkout alterada inesperadamente.');
            }
            $locked->status_detail = mb_substr($eventName, 0, 128);
            $locked->last_checked_at = now();

            if (in_array($expectedStatus, ['CONFIRMED', 'RECEIVED'], true)) {
                $amount = $this->parseAmount($paymentData['value'] ?? null);
                if ($amount === null || $amount !== $locked->amount_cents || $amount !== $order->total_cents) {
                    $locked->provider_status = $expectedStatus;
                    $locked->save();
                    $this->clearInconclusiveCreationReview($locked);
                    $this->flag($locked, 'Valor da cobrança Asaas diverge do pedido; não aprovar automaticamente.');
                    $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);

                    return;
                }
                if ($locked->provider_payment_id !== null && $locked->provider_payment_id !== $providerPaymentId) {
                    $locked->provider_status = $expectedStatus;
                    $locked->save();
                    $this->clearInconclusiveCreationReview($locked);
                    $this->flag($locked, 'Múltiplas cobranças Asaas pagas para o mesmo checkout: conferência financeira necessária.');
                    $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);

                    return;
                }
                $locked->provider_payment_id = $providerPaymentId;
                $locked->provider_status = $expectedStatus;
                $locked->save();
                $this->clearInconclusiveCreationReview($locked);

                if ($locked->status === PaymentStatus::REFUNDED) {
                    $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);

                    return;
                }
                if ($locked->status !== PaymentStatus::APPROVED) {
                    $anotherApproved = $order->payments()->whereKeyNot($locked->id)
                        ->where('status', PaymentStatus::APPROVED->value)->exists();
                    $approval = app(HandleApprovedPaymentAction::class);
                    if ($anotherApproved) {
                        $reason = 'Pagamento adicional aprovado em pedido já pago: verifique reembolso.';
                        if ($order->hasPreorder()) {
                            $approval->recordPreorderReview($order, $locked, $reason);
                        } else {
                            $locked->update(['status' => PaymentStatus::APPROVED]);
                            $this->flag($locked, $reason);
                            RecordOrderAnalytics::purchaseAfterCommit($order->id);
                        }
                    } else {
                        try {
                            $approval->execute($order, $locked);
                            $locked->update(['needs_review' => false, 'review_reason' => null]);
                        } catch (ValidationException) {
                            if ($order->hasPreorder()) {
                                $approval->recordPreorderReview($order, $locked, 'Pagamento recebido, mas a pré-venda não pôde ser confirmada.');
                            } else {
                                $locked->update(['status' => PaymentStatus::APPROVED]);
                                $order->update(['payment_status' => PaymentStatus::APPROVED]);
                                app(ManageCouponUsageAction::class)->consume($order);
                                $this->flag($locked, 'Pagamento recebido, mas pedido/estoque exige atendimento manual.');
                                RecordOrderAnalytics::purchaseAfterCommit($order->id);
                            }
                        }
                    }
                } else {
                    RecordOrderAnalytics::purchaseAfterCommit($order->id);
                }
            } elseif ($expectedStatus === 'REFUNDED') {
                $locked->provider_status = 'REFUNDED';
                if ($locked->provider_payment_id !== null && $locked->provider_payment_id !== $providerPaymentId) {
                    $locked->save();
                    $this->flag($locked, 'Estorno de cobrança divergente no Asaas: conferência financeira necessária.');
                    $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);

                    return;
                }
                $locked->provider_payment_id = $providerPaymentId;
                if ($locked->status !== PaymentStatus::REFUNDED) {
                    $locked->status = PaymentStatus::REFUNDED;
                    $locked->checkout_url = null;
                    $locked->needs_review = true;
                    $locked->review_reason = 'Estorno recebido do Asaas: verifique pedido e estoque.';
                    $locked->save();
                    $anotherApproved = $order->payments()->whereKeyNot($locked->id)
                        ->where('status', PaymentStatus::APPROVED->value)->exists();
                    if (! $anotherApproved) {
                        $order->update(['payment_status' => PaymentStatus::REFUNDED]);
                    }
                } else {
                    $locked->save();
                }
            } else {
                // PAYMENT_CREATED / PAYMENT_OVERDUE: never regress an approved/refunded payment.
                if (in_array($locked->status, [PaymentStatus::APPROVED, PaymentStatus::REFUNDED], true)) {
                    $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);

                    return;
                }
                $locked->provider_status = $expectedStatus;
                $locked->save();
                $this->clearInconclusiveCreationReview($locked);
            }
            $event->update(['payment_id' => $locked->id, 'processed_at' => now()]);
        }, 3);
    }

    private function inFlightPayment(string $environment, mixed $reference): ?Payment
    {
        if (! is_string($reference) || $reference === '') {
            return null;
        }

        $payments = Payment::query()->where('gateway', 'asaas')->where('environment', $environment)
            ->where('status', PaymentStatus::PENDING->value)->where('external_id', 'like', 'initiating-%')
            ->whereHas('order', fn ($query) => $query->where('number', $reference))->get();

        return $payments->count() === 1 ? $payments->first() : null;
    }

    private function markIgnored(PaymentEvent $event, string $reason): void
    {
        Log::warning('Asaas event ignored.', ['event_id' => $event->id, 'reason' => $reason]);
        $event->update(['processed_at' => now()]);
    }

    private function clearInconclusiveCreationReview(Payment $payment): void
    {
        if ($payment->needs_review && is_string($payment->review_reason)
            && str_starts_with($payment->review_reason, self::INCONCLUSIVE_REVIEW_PREFIX)) {
            $payment->needs_review = false;
            $payment->review_reason = null;
        }
    }

    private function flag(Payment $payment, string $reason): void
    {
        $payment->update(['needs_review' => true, 'review_reason' => $reason]);
    }

    private function parseAmount(mixed $value): ?int
    {
        $raw = is_string($value)
            ? $value
            : (is_int($value) || is_float($value) ? json_encode($value, JSON_PRESERVE_ZERO_FRACTION) : null);

        return is_string($raw) ? AsaasGateway::cents($raw) : null;
    }

    private function sumItems(array $items): ?int
    {
        $sum = 0;
        foreach ($items as $item) {
            if (! is_array($item) || ! $this->isValidQuantity($item['quantity'] ?? null) || (int) $item['quantity'] < 1
                || ! is_numeric($item['value'] ?? null)) {
                return null;
            }
            $raw = is_string($item['value']) ? $item['value'] : json_encode($item['value'], JSON_PRESERVE_ZERO_FRACTION);
            $cents = AsaasGateway::cents($raw);
            if ($cents === null || $cents <= 0 || $cents > intdiv(PHP_INT_MAX - $sum, (int) $item['quantity'])) {
                return null;
            }
            $sum += $cents * (int) $item['quantity'];
        }

        return $sum;
    }

    private function isValidQuantity(mixed $quantity): bool
    {
        return (is_int($quantity) && $quantity >= 1 && $quantity <= 999)
            || (is_float($quantity) && is_finite($quantity) && $quantity >= 1 && $quantity <= 999 && floor($quantity) === $quantity);
    }
}
