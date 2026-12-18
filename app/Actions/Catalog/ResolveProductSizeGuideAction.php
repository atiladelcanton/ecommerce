<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Models\Product;

final class ResolveProductSizeGuideAction
{
    public function execute(Product $product): ?array
    {
        if ($product->size_guide_id !== null) {
            $guide = $product->relationLoaded('sizeGuide')
                ? $product->getRelation('sizeGuide')
                : $product->sizeGuide()->first();

            return $guide?->toGuideArray();
        }

        return is_array($product->size_guide) ? $product->size_guide : null;
    }
}
