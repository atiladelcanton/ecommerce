<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Cart\AddCartItemAction;
use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Actions\Order\ConfirmQuotedOrderAction;
use App\Actions\Order\TransitionOrderStatusAction;
use App\Actions\Payment\ResolvePreorderPaymentAction;
use App\Actions\Shipping\GetOrderShippingQuoteLinkAction;
use App\Domain\Access\Models\AdminGroup;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\PreorderAvailability;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\PaymentEvent;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Infrastructure\Payments\AsaasGateway;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\PreorderTestCase;

final class PreorderAsaasWebhookIntegrationTest extends PreorderTestCase
{
    private const CHECKOUT_ID = 'c7b1c696-b27b-4d3d-80b9-d1c018e387f8';

    private const TOKEN = 'asaas-webhook-test-secret-more-than-32-characters';

    public function test_late_paid_webhook_reclaims_capacity_after_closing_and_replays_do_not_consume_it_twice(): void
    {
        $product = $this->preorder();
        $order = $this->startAsaasCheckout($product);
        $reservation = $this->reservation($order);
        $this->assertSame(PaymentStatus::PENDING, $order->payment_status);
        $this->assertTrue($reservation->payment_hold);

        $this->travel(25)->hours();
        $this->assertTrue($reservation->expires_at->isPast());
        $this->assertSame(0, app(ManageOrderInventoryAction::class)->expire());
        $this->assertSame(2, app(PreorderAvailability::class)->committed($product));
        $this->notify($order, 'EXPIRED', 'expiry');
        $this->assertSame(PaymentStatus::CANCELLED, $order->fresh()->payment_status);
        $this->assertFalse($reservation->fresh()->payment_hold);
        $this->assertNotNull($reservation->fresh()->released_at);
        $this->assertSame(0, app(PreorderAvailability::class)->committed($product));

        $this->notify($order, 'PAID', 'late-paid');
        $this->assertSame(OrderStatus::PAID, $order->fresh()->status);
        $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->preorder_review_payment_id);
        $this->assertFalse($order->payments()->sole()->needs_review);
        $consumedAt = $reservation->fresh()->consumed_at;
        $this->assertNotNull($consumedAt);

        $this->travel(1)->minute();
        $this->notify($order, 'PAID', 'late-paid');
        $this->notify($order, 'PAID', 'late-paid-new-id');
        $this->assertEquals($consumedAt, $reservation->fresh()->consumed_at);
        $this->assertNull($reservation->fresh()->released_at);
        $this->assertSame(2, app(PreorderAvailability::class)->committed($product));
        $this->assertDatabaseCount('inventory_reservations', 1);
        $this->assertSame(1, $order->statusHistories()->where('to_status', OrderStatus::PAID->value)->count());
        $this->assertSame(3, PaymentEvent::query()->whereNotNull('processed_at')->count());
        $this->assertDatabaseCount('payment_events', 3);
        $this->assertSame(0, $product->fresh()->stock);
        Http::assertSentCount(1);
    }

    public function test_late_paid_webhook_cannot_take_another_orders_capacity_and_only_an_authorized_retry_can_resolve_it(): void
    {
        $product = $this->preorder();
        $order = $this->startAsaasCheckout($product);
        $payment = $order->payments()->sole();
        $reservation = $this->reservation($order);
        $this->notify($order, 'EXPIRED', 'expiry');

        app(AddCartItemAction::class)->execute($product->id, quantity: 2);
        $competingOrder = $this->requestQuote();
        $this->travel(3)->hours();
        $this->notify($order, 'PAID', 'late-paid');
        $this->notify($order, 'PAID', 'late-paid');
        $this->assertDatabaseCount('payment_events', 2);
        $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
        $this->assertTrue($payment->fresh()->needs_review);
        $this->assertSame($payment->id, $order->fresh()->preorder_review_payment_id);
        $this->assertSame(OrderStatus::RECEIVED, $order->fresh()->status);
        $this->assertNull($reservation->fresh()->consumed_at);
        $this->assertNull($this->reservation($competingOrder)->released_at);
        $this->assertSame(2, app(PreorderAvailability::class)->committed($product));
        $this->assertValidationError('preorder', fn () => app(TransitionOrderStatusAction::class)->execute($order, OrderStatus::PAID));

        $resolution = app(ResolvePreorderPaymentAction::class);
        $this->signInAs('administrador');
        $this->assertValidationError('preorder', fn () => $resolution->retryCapacity($order));
        $this->assertSame($payment->id, $order->fresh()->preorder_review_payment_id);
        $this->assertTrue($payment->fresh()->needs_review);

        app(TransitionOrderStatusAction::class)->execute($competingOrder, OrderStatus::CANCELLED);
        $this->notify($order, 'PAID', 'late-paid-new-id');
        $this->assertSame(0, app(PreorderAvailability::class)->committed($product));
        $this->assertSame(OrderStatus::RECEIVED, $order->fresh()->status);
        $this->signInAs('operacional');
        $this->assertForbiddenOperation(fn () => $resolution->retryCapacity($order));
        $this->assertNull($reservation->fresh()->consumed_at);
        $this->assertSame($payment->id, $order->fresh()->preorder_review_payment_id);

        $this->signInAs('administrador');
        $resolved = $resolution->retryCapacity($order);
        $this->assertSame(OrderStatus::PAID, $resolved->status);
        $this->assertNull($resolved->preorder_review_payment_id);
        $this->assertFalse($payment->fresh()->needs_review);
        $this->assertNotNull($reservation->fresh()->consumed_at);
        $this->assertSame(2, app(PreorderAvailability::class)->committed($product));
        $this->assertSame(0, $product->fresh()->stock);
        Http::assertSentCount(1);
    }

    public function test_late_payment_for_mixed_cart_recovers_capacity_and_physical_stock_atomically(): void
    {
        $regular = Product::factory()->create(['stock' => 1]);
        app(AddCartItemAction::class)->execute($regular->id);
        $preorder = $this->preorder();
        $order = $this->startAsaasCheckout($preorder);
        $this->notify($order, 'EXPIRED', 'mixed-expiry');
        $this->travel(3)->hours();
        $this->notify($order, 'PAID', 'mixed-paid');

        $this->assertSame(OrderStatus::PAID, $order->fresh()->status);
        $this->assertSame(0, $regular->fresh()->stock);
        $this->assertSame(0, $preorder->fresh()->stock);
        $this->assertSame(2, app(PreorderAvailability::class)->committed($preorder));
    }

    public function test_paid_cancellation_releases_capacity_only_after_authorized_external_disposition(): void
    {
        $product = $this->preorder();
        $order = $this->startAsaasCheckout($product);
        $this->notify($order, 'PAID', 'paid');
        $payment = $order->payments()->sole();
        $reservation = $this->reservation($order);
        $this->assertNotNull($reservation->consumed_at);

        $resolution = app(ResolvePreorderPaymentAction::class);
        $this->signInAs('administrador');
        $this->assertValidationError('payment', fn () => $resolution->recordExternalResolution($order, 'ticket-42', 'External refund recorded'));
        app(TransitionOrderStatusAction::class)->execute($order, OrderStatus::CANCELLED);
        $this->assertNull($reservation->fresh()->released_at);
        $this->assertSame(2, app(PreorderAvailability::class)->committed($product));

        $this->signInAs('operacional');
        $this->assertForbiddenOperation(fn () => $resolution->recordExternalResolution($order, 'ticket-42', 'External refund recorded'));
        $this->assertNull($order->fresh()->preorder_financial_resolved_at);
        $this->assertNull($reservation->fresh()->released_at);

        $admin = $this->signInAs('administrador');
        $resolved = $resolution->recordExternalResolution($order, 'ticket-42', 'External refund recorded');
        $this->assertNotNull($resolved->preorder_financial_resolved_at);
        $this->assertSame([
            'reference' => 'ticket-42', 'reason' => 'External refund recorded',
            'user_id' => $admin->id, 'payment_id' => $payment->id,
        ], $resolved->preorder_financial_resolution);
        $releasedAt = $reservation->fresh()->released_at;
        $this->assertNotNull($releasedAt);

        $this->travel(1)->minute();
        $this->assertValidationError('payment', fn () => $resolution->recordExternalResolution($order, 'ticket-43', 'Duplicate attempt'));
        $this->notify($order, 'PAID', 'paid');
        $this->notify($order, 'PAID', 'paid-new-id');
        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
        $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
        $this->assertSame('ticket-42', $order->fresh()->preorder_financial_resolution['reference']);
        $this->assertEquals($releasedAt, $reservation->fresh()->released_at);
        $this->assertSame(0, app(PreorderAvailability::class)->committed($product));
        $this->assertSame(0, $product->fresh()->stock);
        Http::assertSentCount(1);
    }

    private function startAsaasCheckout(Product $product): Order
    {
        PaymentIntegration::query()->create([
            'provider' => 'asaas', 'environment' => 'sandbox', 'is_enabled' => true,
            'credentials' => ['access_token' => '$aact_hmlg_FAKE', 'webhook_secret' => self::TOKEN],
            'configuration' => ['expiration_minutes' => 60, 'pix' => true, 'credit_card' => true, 'max_installments' => 6],
        ]);
        Http::fake(['api-sandbox.asaas.com/v3/checkouts' => Http::response([
            'id' => self::CHECKOUT_ID,
            'link' => 'https://sandbox.asaas.com/000/checkoutSession/show/'.self::CHECKOUT_ID,
        ])]);
        app(AddCartItemAction::class)->execute($product->id, quantity: 2);
        $order = $this->requestQuote();
        $quote = $this->publishQuote($order);
        $link = app(GetOrderShippingQuoteLinkAction::class)->execute($quote);

        return app(ConfirmQuotedOrderAction::class)->execute($order->number, $quote->revision, $link);
    }

    private function notify(Order $order, string $status, string $eventId): void
    {
        $checkout = ['id' => self::CHECKOUT_ID, 'status' => $status, 'externalReference' => $order->number];
        if ($status === 'PAID') {
            $checkout['items'] = [['quantity' => 1, 'value' => AsaasGateway::decimal($order->total_cents)]];
        }

        $this->postJson('/webhooks/payments/asaas', [
            'id' => 'evt-'.$eventId, 'event' => 'CHECKOUT_'.$status, 'checkout' => $checkout,
        ], ['asaas-access-token' => self::TOKEN])->assertOk();
    }

    private function signInAs(string $group): User
    {
        $user = User::factory()->create(['admin_group_id' => AdminGroup::query()->where('slug', $group)->sole()->id]);
        $this->actingAs($user, 'web');

        return $user;
    }

    private function assertForbiddenOperation(callable $operation): void
    {
        try {
            $operation();
            $this->fail('The operational group must not resolve preorder payments.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }
}
