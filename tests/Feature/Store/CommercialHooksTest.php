<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Actions\Analytics\AnalyticsIdentity;
use App\Actions\Analytics\RecordCommercialEvent;
use App\Actions\Analytics\RecordOrderAnalytics;
use App\Actions\Cart\AddCartItemAction;
use App\Domain\Catalog\Models\Product;
use App\Domain\Customer\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Domain\Shipping\Models\ShippingIntegration;
use App\Infrastructure\Shipping\FakeShippingProvider;
use App\Livewire\Store\ProductPurchase;
use App\Support\Consent\CookieConsent;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class CommercialHooksTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_search_only_includes_an_exact_public_catalog_token(): void
    {
        config(['analytics.enabled' => true]);
        Product::factory()->create(['name' => 'Bota', 'slug' => 'bota']);
        Product::factory()->create(['name' => 'Segredo', 'slug' => 'segredo', 'is_active' => false]);
        $this->withCookie(CookieConsent::cookieName(), json_encode(CookieConsent::buildState(['analytics']), JSON_THROW_ON_ERROR))
            ->withCookie(AnalyticsIdentity::COOKIE, json_encode(['uuid' => (string) Str::uuid(), 'expires' => now()->addDay()->toIso8601String()], JSON_THROW_ON_ERROR));
        $search = fn (string $term, array $params = []): string => route('store.products', $params + ['busca' => $term, 'busca_id' => (string) Str::uuid(), 'busca_origem' => 'header']);

        $this->get(route('store.products'))->assertOk();
        foreach (['BOTA', 'bot', 'pessoa@example.test', 'segredo', '13077-001'] as $term) {
            $this->get($search($term))->assertOk();
        }
        $this->get($search('bota', ['page' => 2]))->assertOk();
        $events = DB::table('analytics_events')->orderBy('id')->get();
        $this->assertSame(['search', 'search', 'search_no_results', 'search_no_results', 'search_no_results'], $events->pluck('event_name')->all());
        $properties = $events->map(fn ($event) => json_decode($event->properties, true));
        $this->assertSame(['bota', null, null, null, null], $properties->pluck('search_term')->all());
        $this->assertSame([1, 1, 0, 0, 0], $properties->pluck('result_count')->all());
    }

    public function test_checkout_start_and_explicit_shipping_quote_are_not_repeated(): void
    {
        $recorder = Mockery::mock('alias:'.RecordCommercialEvent::class);
        $recorder->shouldReceive('record')->once()->with('checkout_started', '/checkout', ['quantity' => 1, 'value_cents' => 2000]);
        $recorder->shouldReceive('record')->once()->with('shipping_unavailable', '/checkout', [], ['options_count' => 0]);
        $recorder->shouldReceive('record')->once()->with('shipping_quote_requested', '/checkout');
        Mockery::mock('alias:'.RecordOrderAnalytics::class)->shouldReceive('afterCommit')->byDefault();
        config(['analytics.enabled' => true]);

        $product = Product::factory()->create(['price' => 2000, 'promotional_price' => null]);
        app(AddCartItemAction::class)->execute($product->id);
        $page = $this->get(route('store.checkout'))->assertOk();
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $this->get(route('store.checkout'))->assertOk();

        $snapshot = $this->snapshot($page, 'store.checkout-page');
        $summary = $this->update($snapshot, updates: ['form' => [
            'name' => 'Cliente', 'email' => 'cliente@example.test', 'phone' => '11999999999',
            'document' => '52998224725', 'postal_code' => '13077001', 'street' => 'Rua teste',
            'number' => '10', 'neighborhood' => 'Centro', 'city' => 'Campinas', 'state' => 'SP',
        ]])->assertOk();
        $this->assertDatabaseCount('orders', 0);

        $reviewed = $summary->json('components.0.snapshot');
        $this->update($reviewed, 'requestShippingQuote')->assertOk()->assertJsonStructure(['components' => [['effects' => ['redirect']]]]);
        $this->update($reviewed, 'requestShippingQuote')->assertOk()->assertJsonStructure(['components' => [['effects' => ['redirect']]]]);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame('awaiting_quote', Order::query()->sole()->shipping_pricing_status->value);
    }

    public function test_checkout_records_automatic_quote_and_selection_without_recalc_noise(): void
    {
        $recorder = Mockery::mock('alias:'.RecordCommercialEvent::class);
        $recorder->shouldReceive('record')->once()->with('checkout_started', '/checkout', ['quantity' => 1, 'value_cents' => 2000]);
        $recorder->shouldReceive('record')->once()->with('shipping_quote', '/checkout', [], ['options_count' => 1]);
        $recorder->shouldReceive('record')->once()->with('add_shipping_info', '/checkout', ['value_cents' => 0], ['fulfillment_mode' => 'pickup']);
        $recorder->shouldReceive('record')->once()->with('coupon_rejected', '/checkout');
        config(['analytics.enabled' => true, 'shipping.providers.fake' => FakeShippingProvider::class]);
        ShippingIntegration::forProvider('fake')->update(['is_enabled' => true]);
        Http::fake(['viacep.com.br/*' => Http::response(['erro' => true])]);
        $product = Product::factory()->create(['price' => 2000, 'promotional_price' => null, 'preparation_days' => 0]);
        app(AddCartItemAction::class)->execute($product->id);
        $page = $this->get(route('store.checkout'))->assertOk();
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $snapshot = $this->snapshot($page, 'store.checkout-page');

        foreach ([
            ['form.postal_code' => '130'],
            ['form.postal_code' => '13077-001'],
            ['form.postal_code' => '13077001'],
            ['form.number' => '42'],
            ['form.shipping_option' => 'not-a-real-option'],
            ['form.shipping_option' => 'pickup'],
            ['form.shipping_option' => 'pickup'],
        ] as $updates) {
            $snapshot = $this->update($snapshot, updates: $updates)->assertOk()->json('components.0.snapshot');
        }
        $response = $this->update($snapshot, 'applyCoupon', ['couponCode' => 'personal-input@example.test'])->assertOk();
        $this->assertStringContainsString('Cupom não encontrado.', (string) $response->json('components.0.effects.html'));
    }

    public function test_cart_add_requires_a_storefront_origin(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price' => 2000, 'promotional_price' => 1500]);
        $path = route('store.product', $product->slug, absolute: false);
        $recorder = Mockery::mock('alias:'.RecordCommercialEvent::class);
        $recorder->shouldReceive('record')->once()->with('add_to_cart', $path, [
            'product_id' => $product->id,
            'variant_id' => null,
            'category_id' => $product->category_id,
            'quantity' => 1,
            'value_cents' => 1500,
        ], ['unit_price_cents' => 1500, 'quantity_before' => 2, 'quantity_after' => 3]);
        config(['analytics.enabled' => true]);

        app(AddCartItemAction::class)->execute($product->id);
        Livewire::test(ProductPurchase::class, ['productId' => $product->id])->call('add')->assertHasNoErrors();

        $page = $this->get($path)->assertOk();
        $this->update($this->snapshot($page, 'store.product-purchase'), 'add')->assertOk();
    }

    public function test_cart_records_successful_changes_and_clear_only_once(): void
    {
        config(['analytics.enabled' => true]);
        $product = Product::factory()->create(['stock' => 5, 'price' => 2000, 'promotional_price' => 1500]);
        $other = Product::factory()->create();
        $recorder = Mockery::mock('alias:'.RecordCommercialEvent::class);
        $fields = ['product_id' => $product->id, 'variant_id' => null, 'quantity' => 2, 'value_cents' => 3000];
        $recorder->shouldReceive('record')->once()->with('update_cart_quantity', '/carrinho', $fields, [
            'quantity_before' => 1, 'quantity_after' => 2, 'unit_price_cents' => 1500,
        ]);
        $recorder->shouldReceive('record')->once()->with('remove_from_cart', '/carrinho', $fields, [
            'quantity_before' => 2, 'quantity_after' => 0, 'unit_price_cents' => 1500,
        ]);
        $recorder->shouldReceive('record')->once()->with('cart_cleared', '/carrinho', ['quantity' => 1]);
        app(AddCartItemAction::class)->execute($product->id);
        app(AddCartItemAction::class)->execute($other->id);
        $page = $this->get(route('store.cart'))->assertOk();
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $snapshot = $this->snapshot($page, 'store.cart-page');
        $key = $product->id.':none';
        foreach ([['changeQuantity', [$key, -1]], ['changeQuantity', [$key, 1]], ['remove', [$key]], ['remove', [$key]], ['clear', []], ['clear', []]] as [$method, $params]) {
            $snapshot = $this->update($snapshot, $method, params: $params)->assertOk()->json('components.0.snapshot');
        }
    }

    public function test_customer_auth_hooks_only_record_success_without_credentials(): void
    {
        $recorder = Mockery::mock('alias:'.RecordCommercialEvent::class);
        $recorder->shouldReceive('record')->once()->with('customer_logged_in', '/entrar');
        $recorder->shouldReceive('record')->once()->with('customer_logged_out', '/minha-conta/sair');
        config(['analytics.enabled' => true]);
        $customer = Customer::factory()->create();

        $this->post(route('customer.login.store'), ['email' => $customer->email, 'password' => 'invalid'])->assertSessionHasErrors('email');
        $this->post(route('customer.login.store'), ['email' => $customer->email, 'password' => 'password'])->assertRedirect(route('customer.dashboard'));
        $this->post(route('customer.logout'))->assertRedirect(route('home'));
    }

    private function snapshot(TestResponse $page, string $component): string
    {
        $document = new DOMDocument;
        @$document->loadHTML($page->getContent(), LIBXML_NONET);
        $nodes = (new DOMXPath($document))->query('//@*[name()="wire:snapshot"]');
        foreach ($nodes as $node) {
            if (json_decode($node->value, true)['memo']['name'] === $component) {
                return $node->value;
            }
        }

        self::fail('Missing Livewire snapshot for '.$component);
    }

    private function update(string $snapshot, ?string $method = null, array $updates = [], array $params = []): TestResponse
    {
        return $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot,
            'updates' => $updates,
            'calls' => $method === null ? [] : [['path' => '', 'method' => $method, 'params' => $params]],
        ]]], ['X-Livewire' => 'true']);
    }
}
