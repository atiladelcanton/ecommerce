<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Storefront;

use App\Domain\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class PublicProducts
{
    public function query(bool $gallery = false): Builder
    {
        $columns = [
            'id', 'category_id', 'name', 'slug', 'sku', 'short_description', 'description',
            'youtube_url', 'availability', 'stock', 'price', 'promotional_price', 'whatsapp_quote_enabled', 'created_at',
            'is_active', 'weight', 'height', 'width', 'length', 'preparation_days',
            'preorder_starts_at', 'preorder_ends_at', 'preorder_dispatch_on', 'preorder_limit', 'preorder_unlimited',
        ];
        if ($gallery) {
            $columns[] = 'size_guide';
            $columns[] = 'size_guide_id';
        }
        $relations = [
            'variants' => fn ($q) => $q->withSum(['reservations as reserved_stock' => fn ($r) => $r->whereNull('consumed_at')->whereNull('released_at')->where('expires_at', '>', now())], 'quantity'),
            'category:id,name,slug,is_active',
            'images' => function (HasMany $query) use ($gallery): void {
                $query->select(['id', 'product_id', 'path', 'alt_text', 'is_primary', 'sort_order']);
                if (! $gallery) {
                    $query->limit(1);
                }
            },
        ];
        if ($gallery) {
            $relations['sizeGuide'] = fn ($q) => $q->select(['id', 'name', 'basis', 'instructions', 'tolerance_cm', 'rows']);
        }

        return Product::query()->active()->select($columns)
            ->withSum(['reservations as reserved_stock' => fn ($q) => $q->whereNull('consumed_at')->whereNull('released_at')->where('expires_at', '>', now())], 'quantity')
            ->with($relations);
    }
}
