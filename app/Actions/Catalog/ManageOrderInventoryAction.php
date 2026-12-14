<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Catalog\Services\InventoryAvailability;
use App\Domain\Catalog\Services\PreorderAvailability;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageOrderInventoryAction
{
    public function __construct(private readonly InventoryAvailability $availability, private readonly PreorderAvailability $preorder) {}

    public function reserve(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $items = $order->items()->orderBy('product_id')->orderBy('product_variant_id')->get();
            $products = Product::query()->whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $variants = ProductVariant::query()->whereIn('id', $items->pluck('product_variant_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $existing = InventoryReservation::query()->where('order_item_id', $item->id)->lockForUpdate()->first();
                if ($existing && ($existing->consumed_at || ($existing->released_at === null && ($existing->payment_hold || $existing->expires_at->isFuture())))) {
                    continue;
                }
                $product = $products->get($item->product_id);
                $variant = $variants->get($item->product_variant_id);
                if ($item->availability_snapshot === ProductAvailability::PREORDER->value) {
                    $problem = $product ? $this->preorder->problem($product, $item->quantity, locked: true) : 'Pré-venda indisponível.';
                    if ($problem || $product->preorder_dispatch_on?->toDateString() !== $item->preorder_dispatch_on?->toDateString()
                        || ($item->variant_value !== null && (! $variant?->is_active || $variant->characteristics() != $item->variant_attributes_snapshot))) {
                        throw ValidationException::withMessages(['preorder' => $problem ?? 'As condições desta pré-venda mudaram.']);
                    }
                    InventoryReservation::query()->updateOrCreate(['order_item_id' => $item->id], [
                        'product_id' => $product->id, 'product_variant_id' => $variant?->id, 'pool_type' => PreorderAvailability::POOL,
                        'quantity' => $item->quantity, 'expires_at' => now()->addHours(24), 'released_at' => null, 'payment_hold' => false,
                    ]);

                    continue;
                }
                if ($product?->availability === ProductAvailability::PREORDER) {
                    throw ValidationException::withMessages(['stock' => 'A modalidade deste item mudou.']);
                }
                if (! $product || ! $product->is_active || ! $product->availability->isPurchasable() || ($item->product_variant_id && (! $variant || ! $variant->is_active))) {
                    throw ValidationException::withMessages(['cart' => 'Um dos itens não está mais disponível. Revise seu carrinho.']);
                }
                $this->availability->assertQuantity($product, $variant, $item->quantity);
                $pool = $this->availability->pool($product, $variant);
                if (! $pool) {
                    continue;
                }
                if ($existing) {
                    // Restore the same reservation after its 24-hour initial hold expires.
                    // The locked inventory pool was checked again above.
                    $existing->update(['released_at' => null, 'expires_at' => now()->addHours(24), 'payment_hold' => false]);
                } else {
                    InventoryReservation::query()->create([
                        'order_item_id' => $item->id, 'product_id' => $product->id,
                        'product_variant_id' => $pool instanceof ProductVariant ? $pool->id : null,
                        'pool_type' => $pool instanceof ProductVariant ? 'variant' : 'product',
                        'quantity' => $item->quantity, 'expires_at' => now()->addHours(24),
                    ]);
                }
            }
        }, 3);
    }

    public function consume(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $items = $order->items()->get()->keyBy('id');
            // Always lock parents before variants, including in payments and cancellations.
            $products = Product::query()->whereIn('id', $items->pluck('product_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $variants = ProductVariant::query()->whereIn('id', $items->pluck('product_variant_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $rows = $this->reservations($order);
            if ($order->hasPreorder() && ($order->status === OrderStatus::CANCELLED || $items->contains(fn ($item) => $item->availability_snapshot === ProductAvailability::PREORDER->value && ! $rows->contains('order_item_id', $item->id)))) {
                throw ValidationException::withMessages(['preorder' => 'Pré-venda cancelada ou sem registro de reserva.']);
            }
            foreach ($rows as $row) {
                if ($row->consumed_at) {
                    continue;
                }
                if ($row->pool_type === PreorderAvailability::POOL) {
                    $product = $products->get($row->product_id);
                    $valid = ! $row->released_at && ($row->payment_hold || $row->expires_at->gt(now()));
                    $item = $items->get($row->order_item_id);
                    if (! $valid && (! $product?->is_active || $product->availability !== ProductAvailability::PREORDER
                        || ! $this->preorder->configured($product) || $product->preorder_dispatch_on->lt(today())
                        || $product->preorder_dispatch_on->toDateString() !== $item->preorder_dispatch_on?->toDateString()
                        || ($item->variant_value !== null && (! ($variant = $variants->get($item->product_variant_id))?->is_active || $variant->characteristics() != $item->variant_attributes_snapshot))
                        || ! $this->preorder->fits($product, $row->quantity, locked: true))) {
                        throw ValidationException::withMessages(['preorder' => PreorderAvailability::EXHAUSTED]);
                    }
                    $row->update(['consumed_at' => now(), 'released_at' => null]);

                    continue;
                }
                $pool = $row->pool_type === 'variant' ? $variants->get($row->product_variant_id) : $products->get($row->product_id);
                $expired = $row->released_at || (! $row->payment_hold && $row->expires_at->lte(now()));
                $recoverable = false;
                if ($expired && $order->hasPreorder()) {
                    $item = $items->get($row->order_item_id);
                    $product = $products->get($item->product_id);
                    $variant = $variants->get($item->product_variant_id);
                    $recoverable = $product?->is_active && $pool !== null && $pool->is($this->availability->pool($product, $variant))
                        && ($item->variant_value === null || ($variant?->is_active && $variant->characteristics() == $item->variant_attributes_snapshot));
                }
                if (! $pool || ($expired && ! $recoverable) || $this->availability->available($pool, $row->order_item_id, locked: $order->hasPreorder()) < $row->quantity) {
                    throw ValidationException::withMessages(['stock' => 'A reserva expirou ou o estoque não está mais disponível. Entre em contato com a loja.']);
                }
                $pool->decrement('stock', $row->quantity);
                $row->update(['consumed_at' => now(), 'released_at' => null]);
            }
        }, 3);
    }

    public function cancel(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $items = $order->items()->get();
            $products = Product::query()->whereIn('id', $items->pluck('product_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $variants = ProductVariant::query()->whereIn('id', $items->pluck('product_variant_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $rows = $this->reservations($order);
            foreach ($rows as $row) {
                if ($row->pool_type === PreorderAvailability::POOL) {
                    if ($order->payment_status === PaymentStatus::APPROVED && ! $order->preorder_financial_resolved_at) {
                        continue;
                    }
                    $row->released_at ??= now();
                    $row->save();

                    continue;
                }
                if ($row->consumed_at && ! $row->restored_at) {
                    $pool = $row->pool_type === 'variant' ? $variants->get($row->product_variant_id) : $products->get($row->product_id);
                    $pool?->increment('stock', $row->quantity);
                    $row->restored_at = now();
                }
                $row->released_at ??= now();
                $row->save();
            }
        }, 3);
    }

    /** Keep the already verified stock reserved while a remote checkout is awaiting its webhook. */
    public function holdForPayment(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->reserve($order);
            InventoryReservation::query()->whereIn('order_item_id', $order->items()->select('id'))
                ->whereNull('released_at')->whereNull('consumed_at')
                ->update(['payment_hold' => true]);
        }, 3);
    }

    /** Never release stock on a local timer; only on a terminal provider confirmation. */
    public function releasePaymentHold(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            Order::query()->lockForUpdate()->findOrFail($order->id);
            InventoryReservation::query()->whereIn('order_item_id', $order->items()->select('id'))
                ->whereNull('consumed_at')->whereNull('released_at')
                ->update(['payment_hold' => false, 'released_at' => now()]);
        }, 3);
    }

    public function expire(): int
    {
        return InventoryReservation::query()->whereNull('consumed_at')->whereNull('released_at')->where('payment_hold', false)->where('expires_at', '<=', now())->update(['released_at' => now()]);
    }

    private function reservations(Order $order): Collection
    {
        return InventoryReservation::query()->whereIn('order_item_id', $order->items()->select('id'))->orderBy('id')->lockForUpdate()->get();
    }
}
