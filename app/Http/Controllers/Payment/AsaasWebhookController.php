<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Models\PaymentEvent;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Infrastructure\Payments\AsaasGateway;
use App\Jobs\ProcessAsaasWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AsaasWebhookController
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

    public function __invoke(Request $request): Response
    {
        $provided = (string) $request->header('asaas-access-token', '');
        if ($provided === '' || strlen($provided) > 4096) {
            return response('Unauthorized', 401);
        }

        $integrations = [];
        foreach (PaymentIntegration::query()->where('provider', 'asaas')->get() as $candidate) {
            $secret = $candidate->webhookSecret();
            if (strlen($secret) >= 32 && hash_equals($secret, $provided)) {
                $integrations[] = $candidate;
            }
        }
        if ($integrations === []) {
            return response('Unauthorized', 401);
        }

        $json = $request->json()->all();
        $event = $json['event'] ?? null;
        $isCheckout = in_array($event, self::CHECKOUT_EVENTS, true);
        $isPayment = in_array($event, self::PAYMENT_EVENTS, true);
        if (! $isCheckout && ! $isPayment) {
            // Forward-compatible: unrelated events must not hold up the Asaas queue.
            return response('OK', 200);
        }

        $eventId = $json['id'] ?? null;
        if (! is_string($eventId) || ! preg_match('/^[a-zA-Z0-9_&-]{5,191}$/', $eventId)) {
            return response('Invalid event', 422);
        }

        $object = $isCheckout ? ($json['checkout'] ?? null) : ($json['payment'] ?? null);
        if (! is_array($object) || count($object) > 100) {
            return response('Invalid event', 422);
        }

        if ($isCheckout) {
            $correlationKey = $object['id'] ?? null;
            if (! is_string($correlationKey) || ! preg_match('/^[a-zA-Z0-9_-]{12,100}$/', $correlationKey)) {
                return response('Invalid event', 422);
            }
            $reference = $object['externalReference'] ?? null;
            $amountCents = $this->checkoutAmount($object['items'] ?? null);
            // Persist only operational checkout fields, never payer identity or card data.
            $minimal = ['checkout' => array_intersect_key($object, array_flip(['id', 'status', 'externalReference', 'items']))];
        } else {
            $paymentId = $object['id'] ?? null;
            $checkoutSession = $object['checkoutSession'] ?? null;
            if (! is_string($paymentId) || $paymentId === '' || strlen($paymentId) > 100) {
                return response('Invalid event', 422);
            }
            if (! is_string($checkoutSession) || ! preg_match('/^[a-zA-Z0-9_-]{12,100}$/', $checkoutSession)) {
                // Payments not originated from a hosted checkout cannot belong to this store.
                return response('OK', 200);
            }
            $correlationKey = $checkoutSession;
            $reference = $object['externalReference'] ?? null;
            $amountCents = $this->parseAmount($object['value'] ?? null);
            // Persist only operational payment fields; never payer, card, split or bank data.
            $minimal = ['payment' => array_intersect_key($object, array_flip([
                'id', 'checkoutSession', 'externalReference', 'status', 'value',
                'installment', 'installmentNumber', 'billingType',
            ]))];
        }

        $matched = $this->matchIntegrationAndPayment($integrations, (string) $correlationKey, $reference, $amountCents);
        if ($matched === null) {
            // Shared Asaas accounts may deliver events from another application.
            // Ignore them safely without storing their financial or personal data.
            return response('OK', 200);
        }

        [$integration] = $matched;

        $row = PaymentEvent::query()->firstOrCreate([
            'gateway' => 'asaas', 'environment' => $integration->environment, 'event_key' => $eventId,
        ], [
            'external_id' => $correlationKey, 'action' => $event, 'payload' => $minimal,
        ]);
        if ($row->external_id !== $correlationKey || $row->action !== $event) {
            return response('Conflict', 409);
        }
        if (! $row->processed_at) {
            ProcessAsaasWebhook::dispatch($row->id);
        }

        return response('OK', 200);
    }

    /**
     * @param  list<PaymentIntegration>  $integrations
     * @return array{0: PaymentIntegration, 1: Payment}|null
     */
    private function matchIntegrationAndPayment(
        array $integrations,
        string $correlationKey,
        mixed $reference,
        ?int $amountCents,
    ): ?array {
        foreach ($integrations as $integration) {
            $payment = Payment::query()->where('gateway', 'asaas')
                ->where('environment', $integration->environment)
                ->where('external_id', $correlationKey)->first();
            if ($payment === null) {
                // A provider notification may arrive before the create-checkout HTTP response
                // has been saved. Recover only the unique in-flight attempt of that order.
                $payment = $this->inFlightPayment($integration->environment, $reference, $amountCents);
            }
            if ($payment !== null) {
                return [$integration, $payment];
            }
        }

        return null;
    }

    private function inFlightPayment(string $environment, mixed $reference, ?int $amountCents): ?Payment
    {
        if (! is_string($reference) || $reference === '' || strlen($reference) > 64) {
            return null;
        }
        $order = Order::query()->where('number', $reference)->first();
        if ($order === null) {
            return null;
        }
        $pending = Payment::query()->where('order_id', $order->id)
            ->where('gateway', 'asaas')
            ->where('environment', $environment)
            ->where('status', PaymentStatus::PENDING->value)
            ->where('external_id', 'like', 'initiating-%')
            ->get();
        if ($pending->count() !== 1) {
            return null;
        }
        /** @var Payment $payment */
        $payment = $pending->first();
        if ($amountCents !== null && $payment->amount_cents !== $amountCents) {
            return null;
        }

        return $payment;
    }

    private function checkoutAmount(mixed $items): ?int
    {
        if (! is_array($items) || $items === []) {
            return null;
        }
        $sum = 0;
        foreach ($items as $item) {
            if (! is_array($item)) {
                return null;
            }
            $quantity = $item['quantity'] ?? null;
            if (! ((is_int($quantity) && $quantity >= 1) || (is_float($quantity) && is_finite($quantity) && $quantity >= 1 && floor($quantity) === $quantity))
                || $quantity > 999) {
                return null;
            }
            $quantity = (int) $quantity;
            $cents = $this->parseAmount($item['value'] ?? null);
            if ($cents === null || $cents <= 0 || $cents > intdiv(PHP_INT_MAX - $sum, $quantity)) {
                return null;
            }
            $sum += $cents * $quantity;
        }

        return $sum;
    }

    private function parseAmount(mixed $value): ?int
    {
        $raw = is_string($value)
            ? $value
            : (is_int($value) || is_float($value) ? json_encode($value, JSON_PRESERVE_ZERO_FRACTION) : null);

        return is_string($raw) ? AsaasGateway::cents($raw) : null;
    }
}
