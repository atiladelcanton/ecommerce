<?php

declare(strict_types=1);

namespace Tests\Feature\Order;

use App\Actions\Analytics\AnalyticsIdentity;
use App\Actions\Analytics\RecordOrderAnalytics;
use App\Actions\Order\TransitionOrderStatusAction;
use App\Actions\Payment\ProcessAsaasCheckoutEventAction;
use App\Actions\Payment\ReconcileHostedPaymentAction;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\PaymentEvent;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Support\Consent\CookieConsent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class OrderAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reconciliation_only_records_confirmed_attributed_purchases_once(): void
    {
        config(['analytics.enabled' => true]);
        $order = $this->paidOrder('asaas', 'CONFIRMED', needsReview: true);
        $this->attribute($order);
        $fake = $this->paidOrder('fake', null);
        $this->attribute($fake);
        $mercado = $this->paidOrder('mercado_pago', 'processed', 'accredited');
        $this->attribute($mercado);
        $this->attribute($this->paidOrder('mercado_pago', 'processed', 'partially_refunded'));
        $this->attribute($this->paidOrder('asaas', 'ACTIVE'));
        $this->paidOrder('asaas', 'PAID'); // No attribution.

        $recorder = app(RecordOrderAnalytics::class);
        $this->assertSame(3, $recorder->reconcile());
        $this->assertSame(0, $recorder->reconcile());
        $this->assertDatabaseCount('analytics_events', 3);

        $event = DB::table('analytics_events')->where('order_id', $order->id)->sole();
        $this->assertSame('purchase', $event->event_name);
        $this->assertSame(1000, (int) $event->value_cents);
        $this->assertSame(['gateway' => 'asaas', 'is_demo' => false, 'environment' => 'sandbox', 'fulfillment_pending' => true], json_decode($event->properties, true));
        $this->assertNotNull(DB::table('analytics_order_attributions')->where('order_id', $order->id)->value('purchase_recorded_at'));

        // A pre-existing deterministic event also repairs a missing marker without recording again.
        DB::table('analytics_order_attributions')->where('order_id', $order->id)->update(['purchase_recorded_at' => null]);
        $this->assertSame(0, $recorder->reconcile());
        $this->assertNotNull(DB::table('analytics_order_attributions')->where('order_id', $order->id)->value('purchase_recorded_at'));
        $this->assertDatabaseCount('analytics_events', 3);
    }

    public function test_reconciliation_checks_persisted_consent_and_identity_without_a_request(): void
    {
        config(['analytics.enabled' => true]);
        $this->attribute($this->paidOrder('asaas', 'PAID'), ['consent_version' => CookieConsent::version() + 1]);
        $this->attribute($this->paidOrder('asaas', 'PAID'), ['consent_expires_at' => '2000-01-01 00:00:00.000']);
        $this->attribute($this->paidOrder('asaas', 'PAID'), visitor: ['revoked_at' => '2000-01-01 00:00:00.000']);
        $this->attribute($this->paidOrder('asaas', 'PAID'), visitor: ['identity_expires_at' => '2000-01-01 00:00:00.000']);
        $expired = $this->paidOrder('asaas', 'PAID');
        $this->attribute($expired, ['created_at' => now('UTC')->subDays(91)->format('Y-m-d H:i:s.v')]);

        $this->assertSame(0, app(RecordOrderAnalytics::class)->reconcile());
        $this->assertFalse(app(RecordOrderAnalytics::class)->purchase($expired->id));
        $this->assertDatabaseCount('analytics_events', 0);
        $this->assertSame(0, DB::table('analytics_order_attributions')->whereNotNull('purchase_recorded_at')->count());
    }

    public function test_reconciliation_advances_past_unconfirmable_orders_and_wraps(): void
    {
        config(['analytics.enabled' => true]);
        $early = $this->paidOrder('asaas', 'ACTIVE');
        $this->attribute($early);
        for ($i = 1; $i < 200; $i++) {
            $this->attribute($this->paidOrder('asaas', 'ACTIVE'));
        }
        $later = $this->paidOrder('asaas', 'PAID');
        $this->attribute($later);

        $this->assertSame(0, app(RecordOrderAnalytics::class)->reconcile());
        $early->payments()->update(['provider_status' => 'PAID']);
        $this->assertSame(1, app(RecordOrderAnalytics::class)->reconcile());
        $this->assertDatabaseHas('analytics_events', ['order_id' => $later->id, 'event_name' => 'purchase']);
        $this->assertSame(1, app(RecordOrderAnalytics::class)->reconcile());
        $this->assertDatabaseHas('analytics_events', ['order_id' => $early->id, 'event_name' => 'purchase']);
    }

    public function test_quote_acceptance_requires_the_attributed_visitor_and_records_once(): void
    {
        config(['analytics.enabled' => true]);
        $order = $this->paidOrder('fake', null);
        $visitorUuid = (string) Str::uuid();
        $this->attribute($order, visitor: ['visitor_uuid' => $visitorUuid]);
        request()->setLaravelSession(app('session.store'));
        request()->cookies->set(CookieConsent::cookieName(), json_encode(CookieConsent::buildState(['analytics']), JSON_THROW_ON_ERROR));

        $accept = function (string $uuid) use ($order): void {
            request()->cookies->set(AnalyticsIdentity::COOKIE, json_encode([
                'uuid' => $uuid, 'expires' => now('UTC')->addDay()->format('Y-m-d H:i:s.v'),
            ], JSON_THROW_ON_ERROR));
            app(RecordOrderAnalytics::class)->shippingQuoteAccepted($order, 1, now());
        };

        $accept((string) Str::uuid());
        $this->assertDatabaseCount('analytics_events', 0);
        $accept($visitorUuid);
        $accept($visitorUuid);
        $this->assertDatabaseCount('analytics_events', 1);
        $this->assertDatabaseHas('analytics_events', ['order_id' => $order->id, 'event_name' => 'shipping_quote_accepted']);
    }

    public function test_order_cancellation_records_once_without_the_operator_reason(): void
    {
        config(['analytics.enabled' => true]);
        $order = $this->paidOrder('fake', null);
        $this->attribute($order);
        $transition = app(TransitionOrderStatusAction::class);
        $transition->execute($order, OrderStatus::CANCELLED, cancellationReason: 'Private note');
        $transition->execute($order, OrderStatus::CANCELLED);

        $event = DB::table('analytics_events')->sole();
        $this->assertSame('order_cancelled', $event->event_name);
        $this->assertNull($event->properties);
    }

    public function test_mercado_pago_records_confirmed_rejection_and_full_refund_only_once(): void
    {
        config(['analytics.enabled' => true]);
        $order = $this->paidOrder('mercado_pago', 'created');
        $this->attribute($order);
        $integration = PaymentIntegration::query()->create([
            'provider' => 'mercado_pago', 'environment' => 'sandbox', 'credentials' => ['access_token' => 'TEST-DO-NOT-USE'],
        ]);
        $payment = $order->payments()->sole();
        $payment->update(['status' => PaymentStatus::PENDING, 'payment_integration_id' => $integration->id, 'external_id' => 'ORD-test']);
        $order->update(['payment_status' => PaymentStatus::PENDING]);
        $response = static fn (string $status, string $detail) => Http::response([
            'id' => $payment->external_id, 'external_reference' => $order->number, 'currency' => 'BRL', 'total_amount' => '10.00',
            'status' => $status, 'status_detail' => $detail,
        ]);
        Http::fake(['api.mercadopago.com/v1/orders/*' => Http::sequence()
            ->pushResponse($response('processing', 'pending'))
            ->pushResponse($response('failed', 'arbitrary provider detail'))
            ->pushResponse($response('failed', 'arbitrary provider detail'))
            ->pushResponse($response('processed', 'partially_refunded'))
            ->pushResponse($response('refunded', 'refunded'))
            ->pushResponse($response('refunded', 'refunded'))]);

        $reconcile = app(ReconcileHostedPaymentAction::class);
        $reconcile->execute($payment);
        $this->assertDatabaseCount('analytics_events', 0);
        $reconcile->execute($payment);
        $reconcile->execute($payment);
        $event = DB::table('analytics_events')->sole();
        $this->assertSame('payment_failed', $event->event_name);
        $properties = json_decode($event->properties, true);
        ksort($properties);
        $this->assertSame(['gateway' => 'mercado_pago', 'reason' => 'provider_rejected'], $properties);

        $reconcile->execute($payment);
        $this->assertDatabaseCount('analytics_events', 1);
        $reconcile->execute($payment);
        $reconcile->execute($payment);
        $this->assertDatabaseCount('analytics_events', 2);
        $this->assertDatabaseHas('analytics_events', ['event_name' => 'refund', 'order_id' => $order->id, 'value_cents' => 1000]);
    }

    public function test_asaas_confirmed_cancellation_is_recorded_but_expiration_is_not(): void
    {
        config(['analytics.enabled' => true]);
        $integration = PaymentIntegration::query()->create(['provider' => 'asaas', 'environment' => 'sandbox']);
        foreach (['EXPIRED', 'CANCELED', 'CANCELED'] as $index => $status) {
            if ($index < 2) {
                $order = $this->paidOrder('asaas', 'ACTIVE');
                $this->attribute($order);
                $payment = $order->payments()->sole();
                $payment->update(['status' => PaymentStatus::PENDING, 'payment_integration_id' => $integration->id]);
                $order->update(['payment_status' => PaymentStatus::PENDING]);
            }
            $event = PaymentEvent::query()->create([
                'gateway' => 'asaas', 'environment' => 'sandbox', 'event_key' => "event-{$index}",
                'external_id' => $payment->external_id, 'action' => "CHECKOUT_{$status}",
                'payload' => ['checkout' => ['id' => $payment->external_id, 'status' => $status]],
            ]);
            app(ProcessAsaasCheckoutEventAction::class)->execute($event);
        }

        $event = DB::table('analytics_events')->sole();
        $this->assertSame('payment_failed', $event->event_name);
        $properties = json_decode($event->properties, true);
        ksort($properties);
        $this->assertSame(['gateway' => 'asaas', 'reason' => 'provider_cancelled'], $properties);
    }

    public function test_live_callbacks_run_only_after_commit_and_fail_open(): void
    {
        config(['analytics.enabled' => true]);
        $ran = false;
        $callback = static function () use (&$ran): void {
            $ran = true;
            throw new RuntimeException('Analytics is unavailable');
        };

        DB::beginTransaction();
        DB::transaction(fn () => RecordOrderAnalytics::afterCommit($callback));
        $this->assertFalse($ran);
        DB::rollBack();
        $this->assertFalse($ran);

        DB::transaction(function () use ($callback, &$ran): void {
            RecordOrderAnalytics::afterCommit($callback);
            $this->paidOrder('asaas', 'PAID');
            $this->assertFalse($ran);
        });

        $this->assertTrue($ran);
        $this->assertDatabaseCount('orders', 1);
    }

    private function paidOrder(string $gateway, ?string $status, ?string $detail = null, bool $needsReview = false): Order
    {
        $order = Order::query()->create([
            'checkout_token' => (string) Str::uuid(), 'checkout_session_hash' => str_repeat('0', 64),
            'customer_name' => 'Test', 'customer_email' => 'test@example.com', 'customer_phone' => '11999999999',
            'customer_document' => '01234567890', 'status' => $needsReview ? OrderStatus::PENDING : OrderStatus::PAID,
            'payment_status' => PaymentStatus::APPROVED, 'subtotal_cents' => 1000, 'shipping_cents' => 0,
            'total_cents' => 1000, 'shipping_option_id' => 'pickup', 'shipping_name' => 'Pickup', 'shipping_description' => 'Pickup',
        ]);
        $order->payments()->create([
            'gateway' => $gateway, 'external_id' => (string) Str::uuid(), 'status' => PaymentStatus::APPROVED,
            'provider_status' => $status, 'status_detail' => $detail, 'amount_cents' => 1000,
            'needs_review' => $needsReview, 'is_demo' => $gateway === 'fake', 'environment' => $gateway === 'fake' ? null : 'sandbox',
        ]);

        return $order;
    }

    private function attribute(Order $order, array $consent = [], array $visitor = []): void
    {
        $now = now('UTC')->format('Y-m-d H:i:s.v');
        $future = now('UTC')->addDay()->format('Y-m-d H:i:s.v');
        $visitorId = DB::table('analytics_visitors')->insertGetId(array_replace([
            'visitor_uuid' => (string) Str::uuid(), 'first_seen_at' => $now, 'last_seen_at' => $now,
            'identity_expires_at' => $future,
        ], $visitor));
        $sessionId = DB::table('analytics_sessions')->insertGetId([
            'session_uuid' => (string) Str::uuid(), 'visitor_id' => $visitorId, 'started_at' => $now,
            'last_activity_at' => $now, 'landing_page' => '/checkout', 'exit_page' => '/checkout',
        ]);
        DB::table('analytics_order_attributions')->insert(array_replace([
            'order_id' => $order->id, 'session_id' => $sessionId, 'consent_expires_at' => $future,
            'consent_version' => CookieConsent::version(), 'created_at' => $now,
        ], $consent));
    }
}
