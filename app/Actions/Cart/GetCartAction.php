<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Actions\Catalog\ResolveProductOfferAction;
use App\Domain\Cart\CartItem;
use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Services\InventoryAvailability;
use App\Domain\Catalog\Services\PreorderAvailability;
use App\Domain\Catalog\Services\ProductPreparation;
use App\Infrastructure\Cart\SessionCart;
use Illuminate\Validation\ValidationException;

final class GetCartAction
{
    public function __construct(
        private readonly SessionCart $cart,
        private readonly GetCartProductAction $products,
        private readonly ValidateCartProduct $validateProduct,
    ) {}

    public function execute(): array
    {
        $stored = $this->cart->items();
        $result = $this->summarize($stored);
        if (count($result['items']) !== count($stored)) {
            $this->cart->replace(array_map(fn (array $line): CartItem => $line['item'], $result['items']));
        }

        return $result;
    }

    /** @param array<string, CartItem> $stored */
    public function summarize(array $stored, bool $validateStock = false): array
    {
        $products = $stored === [] ? collect() : $this->products->query()
            ->whereKey(array_map(fn (CartItem $item): int => $item->productId, $stored))->get()->keyBy('id');
        $items = [];
        $subtotal = 0;
        $count = 0;
        $preparation = $stored === [] ? new ProductPreparation(null) : ProductPreparation::current();

        foreach ($stored as $key => $item) {
            $product = $products->get($item->productId);
            try {
                if (! $product) {
                    continue;
                }
                $variant = $this->validateProduct->execute($product, $item->productVariantId, $preparation);
            } catch (ValidationException $exception) {
                if ($product?->availability === ProductAvailability::COMING_SOON || isset($exception->errors()['preparation_days']) || $product?->availability === ProductAvailability::PREORDER) {
                    $variant = $product->variants->firstWhere('id', $item->productVariantId);
                    $offer = app(ResolveProductOfferAction::class)->execute($product, $variant);
                    $items[$key] = ['item' => $item, 'product' => $product, 'variant' => $variant, 'unitPrice' => $offer->pricing->finalPrice(), 'subtotal' => 0, 'offer' => $offer, 'blocked' => true, 'blockedReason' => $exception->validator->errors()->first()];
                }

                continue;
            }

            $offer = app(ResolveProductOfferAction::class)->execute($product, $variant);
            $unitPrice = $offer->pricing->finalPrice();
            $lineSubtotal = $item->subtotal($unitPrice);
            $dispatch = $product->availability === ProductAvailability::PREORDER ? $product->preorder_dispatch_on?->toDateString() : null;
            if ($subtotal > PHP_INT_MAX - $lineSubtotal) {
                throw ValidationException::withMessages(['quantity' => 'O valor total excede o limite permitido. Reduza a quantidade.']);
            }
            $subtotal += $lineSubtotal;
            $count += $item->quantity;
            $items[$key] = ['item' => $item, 'product' => $product, 'variant' => $variant, 'unitPrice' => $unitPrice, 'subtotal' => $lineSubtotal, 'offer' => $offer, 'preparationDays' => $preparation->days($product)];
            if ($dispatch !== null) {
                $items[$key]['preorderDispatchOn'] = $dispatch;
            }
        }

        $pools = [];
        $stockError = null;
        foreach ($items as $line) {
            if ($line['blocked'] ?? false) {
                continue;
            }
            if (isset($line['preorderDispatchOn'])) {
                $product = $line['product'];
                $poolKey = 'preorder:'.$product->id;
                $pools[$poolKey] = ($pools[$poolKey] ?? 0) + $line['item']->quantity;
                if ($problem = app(PreorderAvailability::class)->problem($product, $pools[$poolKey])) {
                    if ($validateStock) {
                        throw ValidationException::withMessages(['quantity' => $problem]);
                    }
                    $stockError = $problem;
                }

                continue;
            }
            $inventory = app(InventoryAvailability::class);
            $pool = $inventory->pool($line['product'], $line['variant']);
            if ($pool) {
                $poolKey = $pool::class.':'.$pool->id;
                $pools[$poolKey] = ($pools[$poolKey] ?? 0) + $line['item']->quantity;
                try {
                    $inventory->assertQuantity($line['product'], $line['variant'], $pools[$poolKey]);
                } catch (ValidationException $exception) {
                    if ($validateStock) {
                        throw $exception;
                    }
                    $stockError = $exception->getMessage();
                }
            }
        }

        $known = collect($items)->pluck('preparationDays')->filter(fn ($days) => $days !== null);
        $regularCount = collect($items)->filter(fn ($line) => ! isset($line['preorderDispatchOn']))->count();
        $latestDispatch = collect($items)->pluck('preorderDispatchOn')->filter()->max();

        return array_merge([
            'items' => $items, 'subtotal' => $subtotal, 'count' => $count,
            'preparationDays' => $known->isNotEmpty() && $known->count() === $regularCount ? $known->max() : null,
            'hasPositivePreparation' => $known->max() > 0,
        ], $latestDispatch !== null ? ['preorderDispatchOn' => $latestDispatch] : [], $stockError !== null ? ['stockError' => $stockError] : []);
    }
}
