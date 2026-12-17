<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Cart\AddCartItemAction;
use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Actions\Order\CreateInitialOrderAction;
use App\Actions\Order\GetCheckoutTokenAction;
use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Models\Product;
use App\Domain\Customer\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Domain\Shipping\Models\ShippingIntegration;
use App\Livewire\Store\CustomerOrderTracking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

final class ResumeOrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const CHECKOUT_ID = 'c7b1c696-b27b-4d3d-80b9-d1c018e387f8';

    private const CHECKOUT_LINK = 'https://sandbox.asaas.com/000/checkoutSession/show/'.self::CHECKOUT_ID;

    private const NEW_CHECKOUT_ID = 'd8c2d797-c38c-4e4e-91c0-e2d129f49809';

    private const NEW_CHECKOUT_LINK = 'https://sandbox.asaas.com/000/checkoutSession/show/'.self::NEW_CHECKOUT_ID;

    private const SECRET = 'asaas-webhook-test-secret-more-than-32-characters';

    private function configure(): PaymentIntegration
    {
        ShippingIntegration::forProvider('local_pickup')->update(['is_enabled' => true, 'configuration' => ['address' => 'SABA']]);

        return PaymentIntegration::query()->create([
            'provider' => 'asaas', 'environment' => 'sandbox', 'is_enabled' => true,
            'credentials' => ['access_token' => '$aact_hmlg_FAKE', 'webhook_secret' => self::SECRET],
            'configuration' => ['expiration_minutes' => 60, 'pix' => true, 'credit_card' => true, 'max_installments' => 6],
        ]);
    }

    private function fakeGateway(int $cancelStatus = 200, ?array $paymentsResponse = null, int $paymentsStatus = 200): void
    {
        Http::fake([
            'api-sandbox.asaas.com/v3/checkouts' => Http::sequence()
                ->push(['id' => self::CHECKOUT_ID, 'link' => self::CHECKOUT_LINK], 200)
                ->push(['id' => self::NEW_CHECKOUT_ID, 'link' => self::NEW_CHECKOUT_LINK], 200),
            'api-sandbox.asaas.com/v3/checkouts/*/cancel' => Http::response(['id' => self::CHECKOUT_ID, 'status' => 'CANCELED'], $cancelStatus),
            'api-sandbox.asaas.com/v3/payments*' => $paymentsResponse !== null
                ? Http::response($paymentsResponse, $paymentsStatus)
                : Http::response(['data' => [], 'hasMore' => false], 200),
        ]);
    }

    private function customer(): Customer
    {
        return Customer::factory()->create([
            'name' => 'Cliente SABA',
            'email' => fake()->unique()->safeEmail(),
            'phone' => '11999990000',
            'document' => fake()->unique()->numerify('###########'),
        ]);
    }

    /** @return array{0: Product, 1: Order, 2: Payment} */
    private function createOrder(Customer $customer, int $quantity = 1): array
    {
        $product = Product::factory()->create(['price' => 10000, 'stock' => 5]);
        Auth::guard('customer')->login($customer);
        app(AddCartItemAction::class)->execute($product->id, quantity: $quantity);
        $order = app(CreateInitialOrderAction::class)->execute([
            'name' => $customer->name, 'email' => $customer->email, 'phone' => '11999999999',
            'document' => $customer->document, 'postal_code' => '13077001', 'street' => 'Rua teste',
            'number' => '10', 'neighborhood' => 'Centro', 'city' => 'Campinas', 'state' => 'SP',
            'shipping_option' => 'local_pickup:pickup',
        ], app(GetCheckoutTokenAction::class)->execute());
        $this->withCookie(config('session.cookie'), session()->getId());

        return [$product, $order, $order->payments()->sole()];
    }

    private function expire(Payment $payment, bool $flagReview = false): void
    {
        $payment->update([
            'expires_at' => now()->subMinute(),
            'needs_review' => $flagReview,
            'review_reason' => $flagReview ? Payment::ASYNC_TIMEOUT_REVIEW_REASON : null,
        ]);
    }

    public function test_customer_screens_offer_payment_only_when_eligible(): void
    {
        $this->configure();
        $this->fakeGateway();
        $customer = $this->customer();
        [, $order] = $this->createOrder($customer);

        $this->get(route('customer.dashboard'))->assertOk()->assertSee('Pagar pedido');
        $this->get(route('customer.orders'))->assertOk()->assertSee('Pagar pedido');
        $this->get(route('store.order.payment-status', $order->number))->assertOk()->assertSee('Pagar pedido');
        $this->get(route('store.order.confirmation', $order->number))->assertOk()->assertSee('Pagar pedido');
        Livewire::test(CustomerOrderTracking::class, ['number' => $order->number])
            ->assertSee('Pagamento')
            ->assertSee('Pagar pedido')
            ->assertSeeInOrder(['Pagamento', 'Pagar pedido', 'Entrega']);

        $payment = $order->payments()->sole();
        $payment->update(['needs_review' => true, 'review_reason' => 'Revisão manual']);
        $this->get(route('customer.dashboard'))->assertOk()->assertDontSee('Pagar pedido');
        $this->get(route('customer.orders'))->assertOk()->assertDontSee('Pagar pedido');
    }

    public function test_active_pending_checkout_is_reused_without_new_remote_charge(): void
    {
        $this->configure();
        $this->fakeGateway();
        $customer = $this->customer();
        [, $order, $payment] = $this->createOrder($customer);

        $this->post(route('store.order.payment-retry', $order->number))
            ->assertRedirect(self::CHECKOUT_LINK);

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);
        $this->assertSame(self::CHECKOUT_LINK, $payment->fresh()->checkout_url);
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/cancel'));
    }

    public function test_expired_checkout_is_cancelled_remotely_before_new_charge_is_created(): void
    {
        $this->configure();
        $this->fakeGateway();
        $customer = $this->customer();
        [$product, $order, $oldPayment] = $this->createOrder($customer);
        $this->expire($oldPayment, flagReview: true);

        $this->post(route('store.order.payment-retry', $order->number))
            ->assertRedirect(self::NEW_CHECKOUT_LINK);

        $this->assertDatabaseCount('payments', 2);
        $old = $oldPayment->fresh();
        $this->assertSame(PaymentStatus::CANCELLED, $old->status);
        $this->assertSame('CANCELED', $old->provider_status);
        $this->assertNull($old->checkout_url);
        $this->assertFalse($old->needs_review);
        $this->assertNull($old->review_reason);

        $new = $order->payments()->latest('id')->firstOrFail();
        $this->assertSame(PaymentStatus::PENDING, $new->status);
        $this->assertNotSame($old->id, $new->id);
        $this->assertSame(self::NEW_CHECKOUT_LINK, $new->checkout_url);
        $this->assertSame($order->total_cents, $new->amount_cents);
        $this->assertSame(PaymentStatus::PENDING, $order->fresh()->payment_status);
        $this->assertSame(5, $product->fresh()->stock);

        $reservation = InventoryReservation::query()->sole();
        $this->assertTrue($reservation->payment_hold);
        $this->assertNull($reservation->released_at);
        $this->assertNull($reservation->consumed_at);

        Http::assertSentCount(4);
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && str_contains($request->url(), '/v3/payments?')
            && str_contains($request->url(), 'checkoutSession='.self::CHECKOUT_ID));
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/checkouts/'.self::CHECKOUT_ID.'/cancel'));
    }

    public function test_expired_checkout_already_paid_remotely_is_applied_without_new_charge(): void
    {
        $this->configure();
        $this->fakeGateway(paymentsResponse: [
            'hasMore' => false,
            'data' => [[
                'id' => 'pay_remote_paid_01',
                'checkoutSession' => self::CHECKOUT_ID,
                'status' => 'RECEIVED',
                'value' => 200.00,
            ]],
        ]);
        $customer = $this->customer();
        [$product, $order, $oldPayment] = $this->createOrder($customer, quantity: 2);
        $this->expire($oldPayment, flagReview: true);

        $response = $this->post(route('store.order.payment-retry', $order->number));
        $response->assertRedirect(route('store.order.payment-status', $order->number));
        $response->assertSessionHas('payment_notice');

        $this->assertDatabaseCount('payments', 1);
        $old = $oldPayment->fresh();
        $this->assertSame(PaymentStatus::APPROVED, $old->status);
        $this->assertSame('pay_remote_paid_01', $old->provider_payment_id);
        $this->assertFalse($old->needs_review);
        $this->assertSame(PaymentStatus::APPROVED, $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/cancel'));
    }

    public function test_expired_checkout_with_inconclusive_remote_check_blocks_new_charge(): void
    {
        $this->configure();
        $this->fakeGateway(paymentsResponse: ['error' => 'unavailable'], paymentsStatus: 503);
        $customer = $this->customer();
        [$product, $order, $oldPayment] = $this->createOrder($customer);
        $this->expire($oldPayment, flagReview: true);

        $response = $this->post(route('store.order.payment-retry', $order->number));
        $response->assertRedirect(route('store.order.payment-status', $order->number));
        $response->assertSessionHas('payment_notice');

        $this->assertDatabaseCount('payments', 1);
        $old = $oldPayment->fresh();
        $this->assertSame(PaymentStatus::PENDING, $old->status);
        $this->assertTrue($old->needs_review);
        $this->assertSame(PaymentStatus::PENDING, $order->fresh()->payment_status);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertTrue(InventoryReservation::query()->sole()->payment_hold);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/cancel'));
    }

    public function test_failed_remote_cancellation_keeps_old_payment_for_review_and_creates_no_new_charge(): void
    {
        $this->configure();
        $this->fakeGateway(cancelStatus: 500);
        $customer = $this->customer();
        [, $order, $oldPayment] = $this->createOrder($customer);
        $this->expire($oldPayment);

        $response = $this->post(route('store.order.payment-retry', $order->number));
        $response->assertRedirect(route('store.order.payment-status', $order->number));
        $response->assertSessionHas('payment_notice');

        $this->assertDatabaseCount('payments', 1);
        $old = $oldPayment->fresh();
        $this->assertSame(PaymentStatus::PENDING, $old->status);
        $this->assertTrue($old->needs_review);
        $this->assertStringContainsString('Asaas', (string) $old->review_reason);
        $this->assertSame(PaymentStatus::PENDING, $order->fresh()->payment_status);
        $this->assertTrue(InventoryReservation::query()->sole()->payment_hold);

        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/cancel'));
    }

    public function test_unavailable_inventory_blocks_new_attempt_before_cancelling_remote_checkout(): void
    {
        $this->configure();
        $this->fakeGateway();
        $customer = $this->customer();
        [$product, $order, $oldPayment] = $this->createOrder($customer);
        $this->expire($oldPayment);
        $product->update(['stock' => 0]);

        $response = $this->post(route('store.order.payment-retry', $order->number));
        $response->assertRedirect(route('store.order.payment-status', $order->number));
        $response->assertSessionHasErrors('payment');

        $this->assertStringContainsString(
            'produtos deste pedido não estão mais disponíveis',
            (string) session('errors')->first('payment'),
        );
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(PaymentStatus::PENDING, $oldPayment->fresh()->status);
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/cancel'));
    }

    public function test_failed_payment_creates_a_new_checkout(): void
    {
        $this->configure();
        $this->fakeGateway();
        $customer = $this->customer();
        [, $order, $oldPayment] = $this->createOrder($customer);
        $oldPayment->update(['status' => PaymentStatus::FAILED]);
        $order->update(['payment_status' => PaymentStatus::FAILED]);
        app(ManageOrderInventoryAction::class)->releasePaymentHold($order);

        $this->post(route('store.order.payment-retry', $order->number))
            ->assertRedirect(self::NEW_CHECKOUT_LINK);

        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(PaymentStatus::FAILED, $oldPayment->fresh()->status);
        $new = $order->payments()->latest('id')->firstOrFail();
        $this->assertSame(PaymentStatus::PENDING, $new->status);
        $this->assertSame(self::NEW_CHECKOUT_LINK, $new->checkout_url);
        $this->assertTrue(InventoryReservation::query()->sole()->payment_hold);
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/cancel'));
    }

    public function test_non_recoverable_review_blocks_resume_without_http_calls(): void
    {
        $this->configure();
        $this->fakeGateway();
        $customer = $this->customer();
        [, $order, $payment] = $this->createOrder($customer);
        $payment->update(['needs_review' => true, 'review_reason' => 'Valor divergente: conferência manual.']);

        $this->post(route('store.order.payment-retry', $order->number))
            ->assertRedirect(route('store.order.payment-status', $order->number))
            ->assertSessionHas('payment_notice');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);
        $this->assertTrue($payment->fresh()->needs_review);
        Http::assertSentCount(1);
    }

    public function test_timeout_review_is_cleared_by_terminal_webhook_and_new_checkout_is_allowed(): void
    {
        $this->configure();
        $this->fakeGateway();
        $customer = $this->customer();
        [, $order, $payment] = $this->createOrder($customer);
        $this->expire($payment, flagReview: true);

        $this->postJson('/webhooks/payments/asaas', [
            'id' => 'evt-resume-expired-01',
            'event' => 'CHECKOUT_EXPIRED',
            'checkout' => ['id' => self::CHECKOUT_ID, 'status' => 'EXPIRED', 'externalReference' => $order->number],
        ], ['asaas-access-token' => self::SECRET])->assertOk();

        $payment->refresh();
        $this->assertSame(PaymentStatus::CANCELLED, $payment->status);
        $this->assertFalse($payment->needs_review);
        $this->assertNull($payment->review_reason);
        $this->assertSame(PaymentStatus::CANCELLED, $order->fresh()->payment_status);
        $this->assertFalse(InventoryReservation::query()->sole()->payment_hold);

        $this->post(route('store.order.payment-retry', $order->number))
            ->assertRedirect(self::NEW_CHECKOUT_LINK);

        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(PaymentStatus::PENDING, $order->fresh()->payment_status);
    }

    public function test_preorder_review_and_unauthorized_requests_cannot_resume_payment(): void
    {
        $this->configure();
        $this->fakeGateway();
        $customer = $this->customer();
        [, $order] = $this->createOrder($customer);
        $order->forceFill(['preorder_review_payment_id' => $order->payments()->sole()->id])->save();

        $this->get(route('customer.dashboard'))->assertOk()->assertDontSee('Pagar pedido');
        $this->post(route('store.order.payment-retry', $order->number))
            ->assertRedirect(route('store.order.payment-status', $order->number))
            ->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('payments', 1);

        $other = $this->customer();
        Auth::guard('customer')->login($other);
        session()->flush();
        session()->migrate(true);
        $order->forceFill([
            'customer_id' => $customer->id,
            'checkout_session_hash' => hash('sha256', 'another-session'),
        ])->save();
        $this->post(route('store.order.payment-retry', $order->number))->assertNotFound();
    }
}
