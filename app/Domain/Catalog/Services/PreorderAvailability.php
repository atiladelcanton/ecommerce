<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Services;

use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\InventoryReservation;
use App\Domain\Catalog\Models\Product;
use Illuminate\Validation\ValidationException;

final class PreorderAvailability
{
    public const POOL = 'preorder';

    public const EXHAUSTED = 'Capacidade insuficiente para esta pré-venda.';

    public function problem(Product $product, int $quantity = 1, bool $locked = false): ?string
    {
        if (! $product->is_active || $product->availability !== ProductAvailability::PREORDER || ! $this->configured($product)
            || $product->preorder_dispatch_on->lt(today())) {
            return 'Pré-venda indisponível.';
        }
        if ($product->preorder_starts_at?->isFuture()) {
            return 'A pré-venda ainda não começou.';
        }
        if ($product->preorder_ends_at?->lte(now())) {
            return 'A pré-venda foi encerrada.';
        }

        return $this->fits($product, $quantity, $locked) ? null : self::EXHAUSTED;
    }

    public function configured(Product $product): bool
    {
        $dispatch = $product->preorder_dispatch_on;
        $start = $product->preorder_starts_at;
        $end = $product->preorder_ends_at;

        return $dispatch !== null && ($product->preorder_unlimited ? $product->preorder_limit === null : $product->preorder_limit > 0)
            && (! $start || ! $end || $start->lt($end))
            && (! $start || $start->lt($dispatch->addDay())) && (! $end || $end->lte($dispatch->addDay()));
    }

    public function fits(Product $product, int $quantity, bool $locked): bool
    {
        return $product->preorder_unlimited || $quantity <= (int) $product->preorder_limit - $this->committed($product, $locked);
    }

    /** Locked writers already own the parent product row; use a current read on MySQL. */
    public function committed(Product $product, bool $locked = false): int
    {
        $query = InventoryReservation::query()->where('product_id', $product->id)->where('pool_type', self::POOL)
            ->whereNull('released_at')->where(fn ($q) => $q->whereNotNull('consumed_at')->orWhere('payment_hold', true)->orWhere('expires_at', '>', now()));

        return (int) ($locked ? $query->orderBy('id')->lockForUpdate()->get(['quantity'])->sum('quantity') : $query->sum('quantity'));
    }

    public function assertConfiguration(array $changes, ?Product $before): void
    {
        $after = new Product;
        if ($before) {
            $after->setRawAttributes($before->getAttributes());
        }
        $after->fill($changes);
        if ($after->availability !== ProductAvailability::PREORDER) {
            return;
        }
        if (! $this->configured($after) || (($before?->availability !== ProductAvailability::PREORDER || $after->isDirty('preorder_dispatch_on')) && $after->preorder_dispatch_on->lt(today()))) {
            throw ValidationException::withMessages(['preorder_dispatch_on' => 'Informe uma data de expedição válida, uma janela coerente e um limite positivo ou sem limite explícito.']);
        }
        if ($before && ! $after->preorder_unlimited && $after->preorder_limit < $this->committed($before, locked: true)) {
            throw ValidationException::withMessages(['preorder_limit' => 'O limite não pode ficar abaixo das unidades já comprometidas.']);
        }
    }
}
