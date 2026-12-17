<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Cart\AddCartItemAction;
use App\Actions\Order\CreateInitialOrderAction;
use App\Actions\Order\GetCheckoutTokenAction;
use App\Actions\Payment\ReconcilePendingPaymentsAction;
use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Models\Product;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Models\PaymentEvent;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Domain\Shipping\Models\ShippingIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AsaasPaymentEventsTest extends TestCase
{
    use RefreshDatabase;

    private const CHECKOUT_ID = 'c7b1c696-b27b-4d3d-80b9-d1c018e387f8';

    private const TOKEN = 'asaas-webhook-test-secret-more-than-32-characters';

    private const CHECKOUT_LINK = 'https://sandbox.asaas.com/000/checkoutSession/show/'.self::CHECKOUT_ID;

    private const PROVIDER_PAYMENT_ID = 'pay_0_1bu7yel668nsmv';

    private function configure(): PaymentIntegration
    {
        ShippingIntegration::forProvider('local_pickup')->update(['is_enabled' => true, 'configuration' => ['address' => 'SABA']]);

        return PaymentIntegration::query()->create([
            'provider' => 'asaas', 'environment' => 'sandbox', 'is_enabled' => true,
            'credentials' => ['access_token' => '$aact_hmlg_FAKE', 'webhook_secret' => self::TOKEN],
            'configuration' => ['expiration_minutes' => 60, 'pix' => true, 'credit_card' => true, 'max_installments' => 6],
        ]);
    }

    /** @return array{0: Product, 1: Order, 2: Payment} */
    private function createCheckout(int $price = 10000, int $quantity = 2): array
    {
        $product = Product::factory()->create(['price' => $price, 'stock' => 5]);
        app(AddCartItemAction::class)->execute($product->id, quantity: $quantity);
        Http::fake(['api-sandbox.asaas.com/v3/checkouts' => Http::response(['id' => self::CHECKOUT_ID, 'link' => self::CHECKOUT_LINK], 200)]);
        $order = app(CreateInitialOrderAction::class)->execute([
            'name' => 'Cliente Teste', 'email' => 'cliente@example.test', 'phone' => '11999999999',
            'document' => '52998224725', 'postal_code' => '13077001', 'street' => 'Rua teste',
            'number' => '10', 'neighborhood' => 'Centro', 'city' => 'Campinas', 'state' => 'SP',
            'shipping_option' => 'local_pickup:pickup',
        ], app(GetCheckoutTokenAction::class)->execute());

        return [$product, $order, $order->payments()->sole()];
    }

    private function paymentPayload(array $overrides = []): array
    {
        return $overrides + [
            'id' => self::PROVIDER_PAYMENT_ID,
            'checkoutSession' => self::CHECKOUT_ID,
            'externalReference' => Payment::query()->sole()->order->number,
            'status' => 'RECEIVED',
            'value' => 200.00,
            'billingType' => 'PIX',
        ];
    }

    private function sendPaymentEvent(string $event, string $eventId, array $payment): void
    {
        $this->postJson('/webhooks/payments/asaas', [
            'id' => $eventId, 'event' => $event, 'payment' => $payment,
        ], ['asaas-access-token' => self::TOKEN])->assertOk();
    }

    public function test_payment_received_webhook_correlates_by_checkout_session_and_approves_order(): void
    {
        $this->configure();
        [$product, $order, $payment] = $this->createCheckout();

        $this->sendPaymentEvent('PAYMENT_RECEIVED', 'evt-payment-received-01', $this->paymentPayload());

        $order->refresh();
        $payment->refresh();
        $this->assertSame(PaymentStatus::APPROVED, $order->payment_status);
        $this->assertSame(OrderStatus::PAID, $order->status);
        $this->assertSame(PaymentStatus::APPROVED, $payment->status);
        $this->assertSame('RECEIVED', $payment->provider_status);
        $this->assertSame(self::PROVIDER_PAYMENT_ID, $payment->provider_payment_id);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertNotNull(InventoryReservation::query()->sole()->consumed_at);
        $event = PaymentEvent::query()->sole();
        $this->assertNotNull($event->processed_at);
        $this->assertSame(self::CHECKOUT_ID, $event->external_id);
    }

    public function test_payment_webhook_accepts_json_float_with_high_serialize_precision(): void
    {
        $previous = ini_get('serialize_precision');
        ini_set('serialize_precision', '17');

        try {
            $this->configure();
            [$product, $order, $payment] = $this->createCheckout(1961, 1);

            $this->sendPaymentEvent('PAYMENT_RECEIVED', 'evt-payment-precision-01', $this->paymentPayload([
                'value' => 19.61,
            ]));

            $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
            $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
            $this->assertSame(4, $product->fresh()->stock);
        } finally {
            ini_set('serialize_precision', (string) $previous);
        }
    }

    public function test_checkout_and_payment_webhooks_for_same_confirmation_do_not_duplicate_effects(): void
    {
        $this->configure();
        [$product, $order, $payment] = $this->createCheckout();

        $this->sendPaymentEvent('PAYMENT_RECEIVED', 'evt-payment-received-dup', $this->paymentPayload());
        $this->sendPaymentEvent('PAYMENT_CONFIRMED', 'evt-payment-confirmed-dup', $this->paymentPayload([
            'status' => 'CONFIRMED',
        ]));
        $this->postJson('/webhooks/payments/asaas', [
            'id' => 'evt-checkout-paid-dup', 'event' => 'CHECKOUT_PAID',
            'checkout' => [
                'id' => self::CHECKOUT_ID, 'status' => 'PAID', 'externalReference' => $order->number,
                'items' => [['quantity' => 1, 'value' => 200.00]],
            ],
        ], ['asaas-access-token' => self::TOKEN])->assertOk();

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::PAID, $order->fresh()->status);
        $this->assertSame(1, $order->statusHistories()->where('to_status', OrderStatus::PAID->value)->count());
        $this->assertNotNull(InventoryReservation::query()->sole()->consumed_at);
        $this->assertSame(3, PaymentEvent::query()->whereNotNull('processed_at')->count());
        $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
    }

    public function test_foreign_payment_and_checkout_events_are_ignored_without_storing_data(): void
    {
        $this->configure();
        [$product, $order, $payment] = $this->createCheckout();

        $this->sendPaymentEvent('PAYMENT_RECEIVED', 'evt-foreign-payment-01', $this->paymentPayload([
            'checkoutSession' => 'foreign-checkout-session-001',
            'externalReference' => 'OTHER-000001',
        ]));
        $this->postJson('/webhooks/payments/asaas', [
            'id' => 'evt-foreign-checkout-01', 'event' => 'CHECKOUT_PAID',
            'checkout' => [
                'id' => 'foreign-checkout-session-001', 'status' => 'PAID', 'externalReference' => 'OTHER-000001',
                'items' => [['quantity' => 1, 'value' => 200.00]],
            ],
        ], ['asaas-access-token' => self::TOKEN])->assertOk();

        $this->assertDatabaseCount('payment_events', 0);
        $this->assertSame(PaymentStatus::PENDING, $order->fresh()->payment_status);
        $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_payment_event_with_mismatched_amount_flags_review_without_approving(): void
    {
        $this->configure();
        [$product, $order, $payment] = $this->createCheckout();

        $this->sendPaymentEvent('PAYMENT_RECEIVED', 'evt-payment-mismatch-01', $this->paymentPayload([
            'value' => 199.99,
        ]));

        $payment->refresh();
        $this->assertSame(PaymentStatus::PENDING, $order->fresh()->payment_status);
        $this->assertSame(PaymentStatus::PENDING, $payment->status);
        $this->assertTrue($payment->needs_review);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertTrue(InventoryReservation::query()->sole()->payment_hold);
        $this->assertNotNull(PaymentEvent::query()->sole()->processed_at);
    }

    public function test_payment_event_recovers_in_flight_checkout_creation(): void
    {
        $this->configure();
        [, $order, $payment] = $this->createCheckout();
        $payment->update(['external_id' => 'initiating-recovery-test-01', 'checkout_url' => null]);

        $this->sendPaymentEvent('PAYMENT_RECEIVED', 'evt-payment-recovery-01', $this->paymentPayload());

        $payment->refresh();
        $this->assertSame(self::CHECKOUT_ID, $payment->external_id);
        $this->assertSame(PaymentStatus::APPROVED, $payment->status);
        $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
        $this->assertSame(self::PROVIDER_PAYMENT_ID, $payment->provider_payment_id);
    }

    public function test_refund_marks_payment_and_order_for_review_without_restocking(): void
    {
        $this->configure();
        [$product, $order, $payment] = $this->createCheckout();
        $this->sendPaymentEvent('PAYMENT_RECEIVED', 'evt-payment-paid-refund', $this->paymentPayload());

        $this->sendPaymentEvent('PAYMENT_OVERDUE', 'evt-payment-overdue-late', $this->paymentPayload([
            'status' => 'OVERDUE',
        ]));
        $payment->refresh();
        $this->assertSame(PaymentStatus::APPROVED, $payment->status);
        $this->assertSame('RECEIVED', $payment->provider_status);

        $this->sendPaymentEvent('PAYMENT_REFUNDED', 'evt-payment-refunded-01', $this->paymentPayload([
            'status' => 'REFUNDED',
        ]));

        $payment->refresh();
        $this->assertSame(PaymentStatus::REFUNDED, $payment->status);
        $this->assertSame(PaymentStatus::REFUNDED, $order->fresh()->payment_status);
        $this->assertTrue($payment->needs_review);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_scheduled_reconciliation_recovers_payment_without_webhook(): void
    {
        $this->configure();
        [$product, $order, $payment] = $this->createCheckout();
        Http::fake([
            'api-sandbox.asaas.com/v3/payments*' => Http::response([
                'hasMore' => false,
                'data' => [[
                    'id' => self::PROVIDER_PAYMENT_ID,
                    'checkoutSession' => self::CHECKOUT_ID,
                    'externalReference' => $order->number,
                    'status' => 'RECEIVED',
                    'value' => 200.00,
                ]],
            ], 200),
        ]);

        $count = app(ReconcilePendingPaymentsAction::class)->execute();

        $this->assertSame(1, $count);
        $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
        $this->assertSame(self::PROVIDER_PAYMENT_ID, $payment->fresh()->provider_payment_id);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertNotNull(InventoryReservation::query()->sole()->consumed_at);
    }

    public function test_reconcile_command_dry_run_does_not_change_data_and_real_run_recovers_payment(): void
    {
        $this->configure();
        [$product, $order, $payment] = $this->createCheckout();
        Http::fake([
            'api-sandbox.asaas.com/v3/payments*' => Http::response([
                'hasMore' => false,
                'data' => [[
                    'id' => self::PROVIDER_PAYMENT_ID,
                    'checkoutSession' => self::CHECKOUT_ID,
                    'externalReference' => $order->number,
                    'status' => 'RECEIVED',
                    'value' => 200.00,
                ]],
            ], 200),
        ]);

        $this->artisan('saba:payments:reconcile', ['order' => $order->number, '--dry-run' => true])
            ->assertSuccessful();
        $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->last_checked_at);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertNull(InventoryReservation::query()->sole()->consumed_at);

        $this->artisan('saba:payments:reconcile', ['order' => $order->number])
            ->assertSuccessful();
        $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
        $this->assertSame(self::PROVIDER_PAYMENT_ID, $payment->fresh()->provider_payment_id);
        $this->assertSame(3, $product->fresh()->stock);
    }
}
