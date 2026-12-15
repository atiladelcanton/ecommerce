<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Analytics\AnalyticsGuard;
use App\Actions\Analytics\RecordCommercialEvent;
use App\Actions\Cart\ClearCartAction;
use App\Actions\Cart\GetCartAction;
use App\Actions\Cart\GetCartProductAction;
use App\Actions\Cart\RemoveCartItemAction;
use App\Actions\Cart\UpdateCartQuantityAction;
use App\Actions\Catalog\ResolveProductOfferAction;
use App\Domain\Cart\CartItem;
use App\Infrastructure\Cart\SessionCart;
use App\Support\Analytics\AnalyticsSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class CartPage extends Component
{
    #[Locked]
    public bool $onStorefront = false;

    public function mount(): void
    {
        $this->onStorefront = request()->routeIs('store.cart');
    }

    public function changeQuantity(string $key, int $delta, UpdateCartQuantityAction $action): void
    {
        $this->resetValidation();
        $cart = $this->tracksCommerce() ? app(SessionCart::class) : null;
        $before = $cart?->items()[$key] ?? null;
        $action->adjust($key, $delta);
        $after = $cart?->items()[$key] ?? null;
        if ($before && $after && $before->quantity !== $after->quantity) {
            $this->recordItem('update_cart_quantity', $before, $after->quantity);
        }
        $this->dispatch('cart-updated');
    }

    public function remove(string $key, RemoveCartItemAction $action): void
    {
        $this->resetValidation();
        $item = $this->tracksCommerce() ? (app(SessionCart::class)->items()[$key] ?? null) : null;
        $action->execute($key);
        if ($item) {
            $this->recordItem('remove_from_cart', $item, 0);
        }
        $this->dispatch('cart-updated');
    }

    public function clear(ClearCartAction $action): void
    {
        $this->resetValidation();
        $items = $this->tracksCommerce() ? app(SessionCart::class)->items() : [];
        $action->execute();
        if ($items !== []) {
            RecordCommercialEvent::record('cart_cleared', '/carrinho', [
                'quantity' => array_sum(array_map(fn (CartItem $item): int => $item->quantity, $items)),
            ]);
        }
        $this->dispatch('cart-updated');
    }

    public function render(): View
    {
        return view('livewire.store.cart-page', ['cart' => app(GetCartAction::class)->execute()]);
    }

    private function tracksCommerce(): bool
    {
        return AnalyticsSettings::enabled() && $this->onStorefront && request()->routeIs('*livewire.update');
    }

    private function recordItem(string $name, CartItem $item, int $after): void
    {
        $quantity = $after ?: $item->quantity;
        $fields = [
            'product_id' => $item->productId,
            'variant_id' => $item->productVariantId,
            'quantity' => $quantity,
        ];
        $properties = ['quantity_before' => $item->quantity, 'quantity_after' => $after];
        $product = AnalyticsGuard::attempt(fn () => app(GetCartProductAction::class)->query()->find($item->productId));
        $variant = $product?->variants->firstWhere('id', $item->productVariantId);
        if ($product && ($item->productVariantId === null || $variant)) {
            $price = AnalyticsGuard::attempt(fn () => app(ResolveProductOfferAction::class)->execute($product, $variant)->pricing->finalPrice());
            if ($price !== null && $price <= intdiv(PHP_INT_MAX, $quantity)) {
                $properties['unit_price_cents'] = $price;
                $fields['value_cents'] = $price * $quantity;
            }
        }
        RecordCommercialEvent::record($name, '/carrinho', $fields, $properties);
    }
}
