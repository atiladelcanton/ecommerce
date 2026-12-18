<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\SizeGuide;
use Illuminate\Support\Facades\DB;

final class UnlinkProductSizeGuideAction
{
    public function execute(Product $model): Product
    {
        return DB::transaction(function () use ($model): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($model->id);
            if ($product->size_guide_id === null) {
                return $product;
            }
            $guide = SizeGuide::query()->lockForUpdate()->find($product->size_guide_id);
            $product->update([
                'size_guide' => $guide?->toGuideArray(),
                'size_guide_id' => null,
            ]);

            return $product->refresh();
        }, 3);
    }
}
