<?php

declare(strict_types=1);

namespace Tests\Feature\Order;

use App\Actions\Cart\AddCartItemAction;
use App\Actions\Cart\GetCartAction;
use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Actions\Order\ConfirmQuotedOrderAction;
use App\Actions\Order\CreateInitialOrderAction;
use App\Actions\Order\GetCheckoutTokenAction;
use App\Actions\Order\TransitionOrderStatusAction;
use App\Actions\Shipping\GetOrderShippingQuoteLinkAction;
use App\Actions\Shipping\QuoteShippingAction;
use App\Actions\Shipping\ToggleShippingIntegrationAction;
use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\PreorderAvailability;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shipping\Enums\ShippingPricingStatus;
use App\Domain\Shipping\Models\ShippingIntegration;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\PreorderTestCase;

final class PreorderCheckoutIntegrationTest extends PreorderTestCase
{
    public function test_sale_window_and_variant_capacity_are_enforced_and_unpaid_cancellation_releases_capacity(): void
    {
        $product = $this->preorder(['preorder_starts_at' => now()->addHour()]);
        $red = $product->variants()->create(['name' => 'Cor', 'value' => 'Red', 'stock' => 8]);
        $blue = $product->variants()->create(['name' => 'Cor', 'value' => 'Blue', 'stock' => 9]);
        $cart = app(AddCartItemAction::class);
        $this->assertValidationError('preorder', fn () => $cart->execute($product->id, $red->id));

        $this->travel(1)->hour();
        $cart->execute($product->id, $red->id, 2);
        $this->assertValidationError('quantity', fn () => $cart->execute($product->id, $blue->id), PreorderAvailability::EXHAUSTED);
        $order = $this->requestQuote();
        $reservation = $this->reservation($order);
        $this->assertSame('preorder', $reservation->pool_type);
        $this->assertSame(2, $reservation->quantity);
        $this->assertFalse($reservation->payment_hold);
        $this->assertNull($reservation->consumed_at);
        $this->assertValidationError('preorder', fn () => $cart->execute($product->id, $blue->id));

        app(TransitionOrderStatusAction::class)->execute($order, OrderStatus::CANCELLED);
        $this->assertNotNull($reservation->fresh()->released_at);
        $cart->execute($product->id, $blue->id, 2);
        $this->travel(1)->hour();
        $this->assertValidationError('cart', fn () => $this->requestQuote());
        $this->assertTrue(collect(app(GetCartAction::class)->execute()['items'])->sole()['blocked']);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(8, $red->fresh()->stock);
        $this->assertSame(9, $blue->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_valid_quote_and_reservation_can_be_accepted_after_the_sale_closes(): void
    {
        $product = $this->preorder();
        app(AddCartItemAction::class)->execute($product->id, quantity: 2);
        $order = $this->requestQuote();
        $quote = $this->publishQuote($order);
        $link = app(GetOrderShippingQuoteLinkAction::class)->execute($quote);
        $dispatch = $product->preorder_dispatch_on->toDateString();

        $this->travel(3)->hours();
        $product->update(['price' => 20000, 'preorder_dispatch_on' => today()->addWeeks(2)]);
        $this->get($link)->assertOk();
        $this->assertDatabaseCount('payments', 0);
        $confirm = app(ConfirmQuotedOrderAction::class);
        $paid = $confirm->execute($order->number, $quote->revision, $link);
        $confirm->execute($order->number, $quote->revision, $link);

        $this->assertSame(OrderStatus::PAID, $paid->status);
        $this->assertSame(ShippingPricingStatus::CONFIRMED, $paid->shipping_pricing_status);
        $this->assertSame(22500, $paid->total_cents);
        $this->assertSame($dispatch, $paid->preorder_dispatch_on->toDateString());
        $this->assertSame($dispatch, $paid->items()->sole()->preorder_dispatch_on->toDateString());
        $this->assertNotNull($quote->fresh()->accepted_at);
        $this->assertNotNull($this->reservation($order)->consumed_at);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertDatabaseCount('payments', 1);
        Http::assertNothingSent();
    }

    public function test_valid_quote_cannot_reacquire_an_expired_preorder_reservation_after_closing(): void
    {
        $product = $this->preorder();
        app(AddCartItemAction::class)->execute($product->id);
        $order = $this->requestQuote();
        $quote = $this->publishQuote($order);
        $link = app(GetOrderShippingQuoteLinkAction::class)->execute($quote);

        $this->travel(25)->hours();
        $this->assertSame(1, app(ManageOrderInventoryAction::class)->expire());
        $this->assertSame(0, app(PreorderAvailability::class)->committed($product));
        $this->assertValidationError('preorder', fn () => app(ConfirmQuotedOrderAction::class)->execute($order->number, $quote->revision, $link));
        $this->assertNotNull($this->reservation($order)->released_at);
        $this->assertNull($quote->fresh()->accepted_at);
        $this->assertSame(ShippingPricingStatus::QUOTED, $order->fresh()->shipping_pricing_status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_expired_quote_cannot_be_accepted_after_closing_even_while_capacity_is_reserved(): void
    {
        $product = $this->preorder();
        app(AddCartItemAction::class)->execute($product->id);
        $order = $this->requestQuote();
        $quote = $this->publishQuote($order, validHours: 3);
        $link = app(GetOrderShippingQuoteLinkAction::class)->execute($quote);

        $this->travel(4)->hours();
        $this->assertSame(1, app(PreorderAvailability::class)->committed($product));
        $this->get($link)->assertForbidden();
        try {
            app(ConfirmQuotedOrderAction::class)->execute($order->number, $quote->revision, $link);
            $this->fail('An expired quote must not reach payment.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertNull($quote->fresh()->accepted_at);
        $this->assertSame(ShippingPricingStatus::QUOTED, $order->fresh()->shipping_pricing_status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_mixed_checkout_disallows_enabled_pickup_and_consumes_each_inventory_pool_separately(): void
    {
        ShippingIntegration::forProvider('local_pickup')->update(['is_enabled' => true, 'configuration' => ['address' => 'SABA']]);
        $regular = Product::factory()->create(['stock' => 5]);
        $early = $this->preorder(['preorder_dispatch_on' => today()->addDays(5)]);
        $late = $this->preorder();
        $cart = app(AddCartItemAction::class);
        $cart->execute($regular->id, quantity: 2);
        $regularOptions = app(QuoteShippingAction::class)->execute(app(GetCartAction::class)->execute(), '13077001');
        $this->assertContains('local_pickup:pickup', array_column($regularOptions, 'id'));
        app(ToggleShippingIntegrationAction::class)->execute('local_pickup');
        $this->assertValidationError('shipping_option', fn () => app(CreateInitialOrderAction::class)->execute(
            $this->checkoutInput() + ['shipping_option' => 'local_pickup:pickup'], app(GetCheckoutTokenAction::class)->execute(),
        ));
        app(ToggleShippingIntegrationAction::class)->execute('local_pickup');

        $cart->execute($early->id);
        $cart->execute($late->id);
        $this->assertSame($late->preorder_dispatch_on->toDateString(), app(GetCartAction::class)->execute()['preorderDispatchOn']);
        $this->assertValidationError('shipping_option', fn () => app(CreateInitialOrderAction::class)->execute(
            $this->checkoutInput() + ['shipping_option' => 'local_pickup:pickup'], app(GetCheckoutTokenAction::class)->execute(),
        ));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('inventory_reservations', 0);

        $order = $this->requestQuote();
        $quote = $this->publishQuote($order);
        $link = app(GetOrderShippingQuoteLinkAction::class)->execute($quote);
        $paid = app(ConfirmQuotedOrderAction::class)->execute($order->number, $quote->revision, $link);

        $this->assertSame(PaymentStatus::APPROVED, $paid->payment_status);
        $this->assertSame($late->preorder_dispatch_on->toDateString(), $paid->preorder_dispatch_on->toDateString());
        $items = $paid->items()->get()->keyBy('product_id');
        $this->assertSame(ProductAvailability::IMMEDIATE->value, $items[$regular->id]->availability_snapshot);
        $this->assertNull($items[$regular->id]->preorder_dispatch_on);
        $this->assertSame($early->preorder_dispatch_on->toDateString(), $items[$early->id]->preorder_dispatch_on->toDateString());
        $this->assertSame(3, $regular->fresh()->stock);
        $this->assertSame(0, $early->fresh()->stock);
        $this->assertSame(0, $late->fresh()->stock);
        $this->assertSame(2, InventoryReservation::query()->where('pool_type', 'preorder')->whereNotNull('consumed_at')->count());
        $this->assertSame(1, InventoryReservation::query()->where('pool_type', 'product')->whereNotNull('consumed_at')->count());
        Http::assertNothingSent();
    }
}
