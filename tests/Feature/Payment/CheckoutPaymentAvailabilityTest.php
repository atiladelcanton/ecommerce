<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Cart\AddCartItemAction;
use App\Actions\Order\CreateInitialOrderAction;
use App\Actions\Order\GetCheckoutSummaryAction;
use App\Actions\Order\GetCheckoutTokenAction;
use App\Actions\Payment\ResolvePaymentAvailabilityAction;
use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Models\Product;
use App\Domain\Coupon\Models\Coupon;
use App\Domain\Coupon\Models\CouponUsage;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Domain\Shipping\Enums\ShippingPricingStatus;
use App\Domain\Shipping\Models\ShippingIntegration;
use App\Infrastructure\Cart\SessionCart;
use App\Infrastructure\Payments\PaymentGatewayRegistry;
use App\Livewire\Store\CheckoutPage;
use App\Support\CheckoutCoupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CheckoutPaymentAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private const CHECKOUT_ID = 'c7b1c696-b27b-4d3d-80b9-d1c018e387f8';

    private const TOKEN = 'asaas-webhook-test-secret-more-than-32-characters';

    protected function setUp(): void
    {
        parent::setUp();
        ShippingIntegration::forProvider('local_pickup')->update([
            'is_enabled' => true,
            'configuration' => ['address' => 'SABA'],
        ]);
    }

    private function input(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Cliente de teste', 'email' => 'cliente@example.com', 'phone' => '(11) 99999-1234',
            'document' => '529.982.247-25', 'postal_code' => '13000-000', 'street' => 'Rua de Teste',
            'number' => '0', 'complement' => 'Sala 2', 'neighborhood' => 'Centro', 'city' => 'Campinas',
            'state' => 'sp', 'shipping_option' => 'local_pickup:pickup',
        ], $overrides);
    }

    private function asaas(string $environment, array $configuration = [], array $credentials = []): PaymentIntegration
    {
        return PaymentIntegration::query()->create([
            'provider' => 'asaas',
            'environment' => $environment,
            'is_enabled' => true,
            'credentials' => array_merge([
                'access_token' => '$aact_hmlg_FAKE',
                'webhook_secret' => self::TOKEN,
            ], $credentials),
            'configuration' => array_merge([
                'expiration_minutes' => 60,
                'max_installments' => 1,
                'pix' => true,
                'credit_card' => true,
            ], $configuration),
        ]);
    }

    private function addProductToCart(array $attributes = []): Product
    {
        $product = Product::factory()->create($attributes + ['price' => 10000, 'stock' => 5]);
        app(AddCartItemAction::class)->execute($product->id);

        return $product;
    }

    private function fakeProductionAsaasResponse(): void
    {
        Http::fake([
            'api.asaas.com/v3/checkouts' => Http::response([
                'id' => self::CHECKOUT_ID,
                'link' => 'https://www.asaas.com/000/checkoutSession/show/'.self::CHECKOUT_ID,
            ], 200),
        ]);
    }

    private function activeCoupon(): Coupon
    {
        return Coupon::query()->create([
            'code' => 'PRIMEIRA10', 'discount_type' => 'percentage', 'value' => 10,
            'scope' => 'all', 'is_active' => true, 'allow_sale_items' => false,
        ]);
    }

    private function assertNoOrderOrReservationSideEffects(): void
    {
        foreach ([
            'orders', 'order_items', 'order_addresses', 'order_status_histories',
            'payments', 'inventory_reservations', 'coupon_usages', 'coupon_claims',
        ] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_production_asaas_shows_only_enabled_methods_and_keeps_hosted_checkout_flow(): void
    {
        $this->app->instance('env', 'production');
        URL::forceScheme('https');
        $integration = $this->asaas('production');
        $this->addProductToCart();
        $this->fakeProductionAsaasResponse();

        $component = Livewire::test(CheckoutPage::class)
            ->set('form', $this->input())
            ->assertSee('Forma de pagamento')
            ->assertSee('Pix')
            ->assertSee('Cartão de crédito')
            ->assertSee('ambiente seguro do Asaas')
            ->assertSee('Continuar para pagamento')
            ->assertDontSee('Pagamento de demonstração')
            ->assertDontSee('Finalizar pedido de teste')
            ->assertDontSee('Ao finalizar este pedido de teste');

        $summary = app(GetCheckoutSummaryAction::class)->execute('13000-000', 'local_pickup:pickup');
        $this->assertTrue($summary['payment']['available']);
        $this->assertFalse($summary['payment']['demo']);
        $this->assertSame('asaas', $summary['payment']['gateway']);
        $this->assertSame(['pix', 'credit_card'], array_column($summary['payment']['methods'], 'key'));

        $component->call('submit')->assertHasNoErrors();
        $order = Order::query()->sole();
        $payment = $order->payments()->sole();
        $this->assertSame('asaas', $payment->gateway);
        $this->assertSame('production', $payment->environment);
        $this->assertSame($integration->id, $payment->payment_integration_id);
        $this->assertFalse($payment->is_demo);
        $this->assertSame('https://www.asaas.com/000/checkoutSession/show/'.self::CHECKOUT_ID, $payment->checkout_url);
        $this->assertSame(PaymentStatus::PENDING, $order->payment_status);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.asaas.com/v3/checkouts');
    }

    public function test_only_pix_enabled_is_shown_and_sent(): void
    {
        $this->app->instance('env', 'production');
        URL::forceScheme('https');
        $this->asaas('production', ['pix' => true, 'credit_card' => false]);
        $this->addProductToCart();
        $this->fakeProductionAsaasResponse();

        Livewire::test(CheckoutPage::class)
            ->set('form', $this->input())
            ->assertSee('Pix')
            ->assertDontSee('Cartão de crédito')
            ->call('submit')->assertHasNoErrors();

        $summary = app(GetCheckoutSummaryAction::class)->execute('13000-000', 'local_pickup:pickup');
        $this->assertSame(['Pix'], array_column($summary['payment']['methods'], 'label'));
        $this->assertSame(['PIX'], Http::recorded()->first()[0]->data()['billingTypes']);
        $this->assertSame(['DETACHED'], Http::recorded()->first()[0]->data()['chargeTypes']);
    }

    public function test_only_credit_card_enabled_is_shown_and_sent_without_inventing_installments(): void
    {
        $this->app->instance('env', 'production');
        URL::forceScheme('https');
        $this->asaas('production', ['pix' => false, 'credit_card' => true, 'max_installments' => 6]);
        $this->addProductToCart();
        $this->fakeProductionAsaasResponse();

        Livewire::test(CheckoutPage::class)
            ->set('form', $this->input())
            ->assertSee('Cartão de crédito')
            ->assertDontSee('Pix')
            ->assertDontSee('6x')
            ->assertDontSee('parcel')
            ->call('submit')->assertHasNoErrors();

        $summary = app(GetCheckoutSummaryAction::class)->execute('13000-000', 'local_pickup:pickup');
        $this->assertSame(['Cartão de crédito'], array_column($summary['payment']['methods'], 'label'));
        $this->assertSame(['CREDIT_CARD'], Http::recorded()->first()[0]->data()['billingTypes']);
    }

    public function test_pix_and_credit_card_enabled_are_both_presented(): void
    {
        $this->app->instance('env', 'production');
        $this->asaas('production', ['pix' => true, 'credit_card' => true]);
        $this->addProductToCart();

        Livewire::test(CheckoutPage::class)
            ->set('form', $this->input())
            ->assertSee('Forma de pagamento')
            ->assertSee('Pix')
            ->assertSee('Cartão de crédito')
            ->assertSee('Continuar para pagamento');

        $summary = app(GetCheckoutSummaryAction::class)->execute('13000-000', 'local_pickup:pickup');
        $this->assertSame(['pix', 'credit_card'], array_column($summary['payment']['methods'], 'key'));
    }

    public function test_fake_gateway_is_allowed_in_development_and_shows_demo_texts(): void
    {
        $this->app->instance('env', 'development');
        config(['payments.default' => 'fake']);
        $this->addProductToCart();

        Livewire::test(CheckoutPage::class)
            ->set('form', $this->input())
            ->assertSee('Pagamento de demonstração')
            ->assertSee('Nenhuma cobrança será realizada.')
            ->assertSee('Finalizar pedido de teste')
            ->call('submit')->assertHasNoErrors();

        $summary = app(GetCheckoutSummaryAction::class)->execute('13000-000', 'local_pickup:pickup');
        $this->assertTrue($summary['payment']['available']);
        $this->assertTrue($summary['payment']['demo']);
        $this->assertSame('fake', $summary['payment']['gateway']);

        $order = Order::query()->sole();
        $this->assertSame('fake', $order->payments()->sole()->gateway);
        $this->assertTrue($order->payments()->sole()->is_demo);
        $this->assertSame(PaymentStatus::APPROVED, $order->payment_status);
    }

    public function test_fake_gateway_is_blocked_in_production_without_order_or_reservation_side_effects(): void
    {
        $this->app->instance('env', 'production');
        config(['payments.default' => 'fake']);
        $product = $this->addProductToCart();
        $this->activeCoupon();
        $token = app(GetCheckoutTokenAction::class)->execute();
        app(CheckoutCoupon::class)->set($token, 'PRIMEIRA10');

        $component = Livewire::test(CheckoutPage::class)
            ->set('form', $this->input())
            ->assertSee('Forma de pagamento')
            ->assertSee('O pagamento online ainda não está disponível')
            ->assertSee('Pagamento indisponível')
            ->assertDontSee('Pagamento de demonstração')
            ->assertDontSee('Finalizar pedido de teste')
            ->assertDontSee('Ao finalizar este pedido de teste');

        $component->call('submit')->assertHasErrors('payment');

        $this->assertNoOrderOrReservationSideEffects();
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertNotNull(session(SessionCart::SESSION_KEY));
        $this->assertSame($token, session(GetCheckoutTokenAction::SESSION_KEY));
    }

    public function test_sandbox_integration_is_blocked_for_new_public_purchases_in_production(): void
    {
        $this->app->instance('env', 'production');
        config(['payments.default' => 'fake']);
        $sandbox = $this->asaas('sandbox');
        $product = $this->addProductToCart();

        $this->assertNull(app(PaymentGatewayRegistry::class)->active());
        $availability = app(ResolvePaymentAvailabilityAction::class)->execute();
        $this->assertFalse($availability->available);
        $this->assertNull($availability->gateway);

        Livewire::test(CheckoutPage::class)
            ->set('form', $this->input())
            ->assertSee('Pagamento indisponível')
            ->assertDontSee('Pagamento de demonstração')
            ->call('submit')->assertHasErrors('payment');

        $this->assertNoOrderOrReservationSideEffects();
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertTrue($sandbox->fresh()->is_enabled);
        Http::assertNothingSent();
    }

    public function test_production_uses_production_integration_even_when_sandbox_is_enabled(): void
    {
        $this->app->instance('env', 'production');
        $this->asaas('sandbox');
        $production = $this->asaas('production', ['pix' => true, 'credit_card' => false]);

        $active = app(PaymentGatewayRegistry::class)->active();
        $this->assertNotNull($active);
        $this->assertSame($production->id, $active->id);
        $this->assertSame('production', $active->environment);
    }

    public function test_no_active_gateway_blocks_checkout_in_backend(): void
    {
        config(['payments.default' => 'not-configured']);
        $product = $this->addProductToCart();
        $this->activeCoupon();
        $token = app(GetCheckoutTokenAction::class)->execute();
        app(CheckoutCoupon::class)->set($token, 'PRIMEIRA10');

        $summary = app(GetCheckoutSummaryAction::class)->execute('13000-000', 'local_pickup:pickup');
        $this->assertFalse($summary['payment']['available']);
        $this->assertFalse($summary['payment']['demo']);

        try {
            app(CreateInitialOrderAction::class)->execute($this->input(), $token);
            $this->fail('A submissão direta sem gateway válido deveria ser rejeitada.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $this->assertNoOrderOrReservationSideEffects();
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertNotNull(session(SessionCart::SESSION_KEY));
        $this->assertSame($token, session(GetCheckoutTokenAction::SESSION_KEY));
    }

    public static function incompleteIntegrations(): array
    {
        return [
            'missing access token' => [['access_token' => ''], []],
            'missing webhook secret' => [['webhook_secret' => 'short'], []],
            'no payment method enabled' => [[], ['pix' => false, 'credit_card' => false]],
        ];
    }

    #[DataProvider('incompleteIntegrations')]
    public function test_incomplete_integration_is_unavailable_and_rejected_in_backend(array $credentials, array $configuration): void
    {
        $this->app->instance('env', 'production');
        $this->asaas('production', $configuration, $credentials);
        $product = $this->addProductToCart();

        $availability = app(ResolvePaymentAvailabilityAction::class)->execute();
        $this->assertFalse($availability->available);
        $this->assertStringContainsString('incompleta', (string) $availability->unavailableReason);

        Livewire::test(CheckoutPage::class)
            ->set('form', $this->input())
            ->assertSee('A integração de pagamento está incompleta')
            ->assertSee('Pagamento indisponível')
            ->assertDontSee('Pagamento de demonstração')
            ->call('submit')->assertHasErrors('payment');

        $this->assertNoOrderOrReservationSideEffects();
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_assisted_shipping_request_is_preserved_without_payment_gateway(): void
    {
        config(['payments.default' => 'not-configured']);
        $product = Product::factory()->create(['stock' => 5, 'price' => 10000]);
        app(AddCartItemAction::class)->execute($product->id);
        $this->activeCoupon();
        $token = app(GetCheckoutTokenAction::class)->execute();
        app(CheckoutCoupon::class)->set($token, 'PRIMEIRA10');

        $order = app(CreateInitialOrderAction::class)->requestShippingQuote($this->input(), $token);

        $this->assertSame(ShippingPricingStatus::AWAITING_QUOTE, $order->shipping_pricing_status);
        $this->assertSame(1, InventoryReservation::query()->count());
        $this->assertSame('reserved', CouponUsage::query()->sole()->status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_replay_of_existing_order_is_preserved_when_payment_is_unavailable(): void
    {
        config(['payments.default' => 'fake']);
        $this->addProductToCart();
        $token = app(GetCheckoutTokenAction::class)->execute();
        $first = app(CreateInitialOrderAction::class)->execute($this->input(), $token);

        $this->app->instance('env', 'production');
        config(['payments.default' => 'fake']);

        $replay = app(CreateInitialOrderAction::class)->execute([], $token);

        $this->assertSame($first->id, $replay->id);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
    }
}
