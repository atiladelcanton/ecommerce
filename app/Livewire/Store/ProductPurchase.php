<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Analytics\AnalyticsGuard;
use App\Actions\Analytics\RecordCommercialEvent;
use App\Actions\Cart\AddCartItemAction;
use App\Actions\Cart\GetCartProductAction;
use App\Actions\Catalog\ResolveProductOfferAction;
use App\Actions\Catalog\Storefront\GetProductPurchaseDataAction;
use App\Domain\Cart\CartItem;
use App\Infrastructure\Cart\SessionCart;
use App\Support\Analytics\AnalyticsSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class ProductPurchase extends Component
{
    #[Locked]
    public int $productId;

    #[Locked]
    public ?string $quoteUrl = null;

    #[Locked]
    public array $variantQuoteUrls = [];

    #[Locked]
    public ?array $sizeGuide = null;

    public ?int $productVariantId = null;

    public array $selectedAttributes = [];

    #[Locked]
    public array $previousAttributes = [];

    public bool $added = false;

    #[Locked]
    public bool $onStorefront = false;

    public function mount(): void
    {
        $this->onStorefront = request()->routeIs('store.product');
    }

    public function add(AddCartItemAction $action): void
    {
        if ($this->selectedAttributes !== []) {
            $data = app(GetProductPurchaseDataAction::class)->execute(app(GetCartProductAction::class)->execute($this->productId), $this->selectedAttributes);
            $this->productVariantId = $data['selectedVariant']?->id;
        }
        $this->added = false;
        $this->resetValidation();
        $cart = AnalyticsSettings::enabled() && $this->onStorefront && request()->routeIs('*livewire.update')
            ? app(SessionCart::class) : null;
        $key = $cart ? (new CartItem($this->productId, $this->productVariantId, 1))->key() : '';
        $before = $cart?->items()[$key]->quantity ?? 0;
        try {
            $action->execute($this->productId, $this->productVariantId);
        } catch (ValidationException $exception) {
            $variantError = isset($exception->errors()['productVariantId']);
            $this->dispatch('toast',
                type: $variantError ? 'warning' : 'error',
                title: $variantError ? 'Selecione uma opção' : 'Não foi possível adicionar',
                message: $variantError && $this->productVariantId === null
                    ? 'Escolha uma das opções disponíveis para este produto antes de adicioná-lo ao carrinho.'
                    : $exception->validator->errors()->first(),
            );

            throw $exception;
        }
        $this->added = true;
        $this->dispatch('cart-updated');

        $product = app(GetCartProductAction::class)->execute($this->productId);
        $variant = $product->variants->firstWhere('id', $this->productVariantId);
        $after = $cart?->items()[$key]->quantity ?? 0;
        if ($after > $before) {
            AnalyticsGuard::attempt(function () use ($product, $variant, $before, $after): void {
                $price = app(ResolveProductOfferAction::class)->execute($product, $variant)->pricing->finalPrice();
                RecordCommercialEvent::record('add_to_cart', route('store.product', $product->slug, absolute: false), [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'category_id' => $product->category_id,
                    'quantity' => $after - $before,
                    'value_cents' => $price * ($after - $before),
                ], [
                    'unit_price_cents' => $price,
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                ]);
            });
        }
        $description = $product->name.($variant ? ' — '.$variant->name.': '.$variant->value : '');
        $this->dispatch('toast',
            type: 'success',
            title: 'Produto adicionado',
            message: $description.' foi adicionado ao carrinho.',
            actionLabel: 'Ver carrinho',
            actionUrl: route('store.cart', absolute: false),
        );
    }

    /** Clickable options replace the former collection of dropdowns. */
    public function selectOption(int $index, string $value): void
    {
        $product = app(GetCartProductAction::class)->execute($this->productId);
        $data = app(GetProductPurchaseDataAction::class)->execute($product, array_slice($this->selectedAttributes, 0, $index));
        if ($data['selectionMode'] !== 'attributes' || ! isset($data['fields'][$index])) {
            return;
        }

        $option = collect($data['fields'][$index]['values'])
            ->first(fn (array $choice): bool => $choice['value'] === $value && $choice['available']);
        if (! $option) {
            return;
        }

        $this->selectedAttributes = array_slice($this->selectedAttributes, 0, $index);
        $this->selectedAttributes[$index] = $option['value'];
        $this->syncSelectedVariant();
    }

    /** Select an already-existing complete variant with one click. */
    public function selectCombination(int $variantId): void
    {
        $product = app(GetCartProductAction::class)->execute($this->productId);
        $data = app(GetProductPurchaseDataAction::class)->execute($product);
        if ($data['selectionMode'] !== 'combinations'
            || ! collect($data['combinations'])->contains(fn (array $choice): bool => $choice['id'] === $variantId && $choice['available'])) {
            return;
        }

        $variant = $product->variants->firstWhere('id', $variantId);
        $attributes = [];
        foreach ($variant->characteristics() as $name => $value) {
            $attributes[mb_strtolower((string) $name)] = (string) $value;
        }
        $this->selectedAttributes = array_map(
            fn (array $field): string => $attributes[mb_strtolower($field['name'])],
            $data['fields'],
        );
        $this->syncSelectedVariant();
    }

    public function updatedSelectedAttributes(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            foreach ($this->selectedAttributes as $index => $selected) {
                if (($this->previousAttributes[$index] ?? null) !== $selected) {
                    $key = (string) $index;
                    break;
                }
            }
        }
        foreach (array_keys($this->selectedAttributes) as $index) {
            if ($key !== null && (int) $index > (int) $key) {
                unset($this->selectedAttributes[$index]);
            }
        }
        $this->syncSelectedVariant();
    }

    private function syncSelectedVariant(): void
    {
        $this->previousAttributes = $this->selectedAttributes;
        $data = app(GetProductPurchaseDataAction::class)->execute(
            app(GetCartProductAction::class)->execute($this->productId),
            $this->selectedAttributes,
        );
        $this->productVariantId = $data['selectedVariant']?->id;
        $this->resetValidation();
    }

    public function render(): View
    {
        $product = app(GetCartProductAction::class)->execute($this->productId);

        return view('livewire.store.product-purchase', array_merge(['product' => $product], app(GetProductPurchaseDataAction::class)->execute($product, $this->selectedAttributes, $this->productVariantId)));
    }
}
