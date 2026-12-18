<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class CloneProductAction
{
    public function execute(Product $model, array $options = []): Product
    {
        $requestId = isset($options['request_id']) && is_string($options['request_id']) ? trim($options['request_id']) : '';
        if ($requestId === '') {
            return $this->perform($model, $options);
        }
        $key = 'catalog:clone-product:'.$model->id.':'.$requestId;
        $lock = Cache::lock($key, 30);

        return $lock->block(5, function () use ($model, $options, $key): Product {
            $cachedId = Cache::get($key.':result');
            if (is_numeric($cachedId)) {
                $cached = Product::query()->find((int) $cachedId);
                if ($cached) {
                    return $cached;
                }
            }
            $clone = $this->perform($model, $options);
            Cache::put($key.':result', $clone->id, now()->addMinutes(10));

            return $clone;
        });
    }

    private function perform(Product $model, array $options): Product
    {
        $copyImages = (bool) ($options['copy_images'] ?? false);
        $copyCategories = (bool) ($options['copy_categories'] ?? true);
        $copyPrices = (bool) ($options['copy_prices'] ?? true);
        $copyContent = (bool) ($options['copy_content'] ?? true);
        $copyShipping = (bool) ($options['copy_shipping'] ?? true);
        $copyVariations = (bool) ($options['copy_variations'] ?? true);
        $copySizeGuide = (bool) ($options['copy_size_guide'] ?? true);
        $copyPreorder = (bool) ($options['copy_preorder'] ?? false);
        $newPrice = $options['price'] ?? null;
        $categoryId = $options['category_id'] ?? null;

        $copiedPaths = [];
        try {
            return DB::transaction(function () use (
                $model, $copyImages, $copyCategories, $copyPrices, $copyContent,
                $copyShipping, $copyVariations, $copySizeGuide, $copyPreorder,
                $newPrice, $categoryId, &$copiedPaths
            ): Product {
                $source = Product::query()->lockForUpdate()->findOrFail($model->id);
                $source->load(['variants' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id'), 'images']);

                $targetCategoryId = $copyCategories ? $source->category_id : $categoryId;
                if (! is_numeric($targetCategoryId) || ! Category::query()->whereKey((int) $targetCategoryId)->exists()) {
                    throw ValidationException::withMessages(['category_id' => 'Selecione a categoria do novo produto.']);
                }

                if (! $copyPrices) {
                    if (! is_int($newPrice) || $newPrice < 1) {
                        throw ValidationException::withMessages(['price' => 'Informe um novo preço de venda maior que zero.']);
                    }
                }

                $preorder = $copyPreorder
                    && $source->availability === ProductAvailability::PREORDER
                    && ! ($source->preorder_ends_at?->lte(now()) ?? false)
                    && ! ($source->preorder_dispatch_on?->lt(today()) ?? false);
                $data = [
                    'category_id' => (int) $targetCategoryId,
                    'name' => $this->copyName($source->name),
                    'slug' => $this->uniqueSlug($source->name),
                    'sku' => null,
                    'short_description' => $copyContent ? $source->short_description : null,
                    'description' => $copyContent ? $source->description : null,
                    'seo_title' => $copyContent ? $source->seo_title : null,
                    'seo_description' => $copyContent ? $source->seo_description : null,
                    'youtube_url' => $copyContent ? $source->youtube_url : null,
                    'availability' => $preorder ? ProductAvailability::PREORDER->value : ($source->availability === ProductAvailability::PREORDER ? ProductAvailability::IMMEDIATE->value : $source->availability->value),
                    'preparation_days' => $source->preparation_days,
                    'preorder_starts_at' => $preorder ? $source->preorder_starts_at?->toDateTimeString() : null,
                    'preorder_ends_at' => $preorder ? $source->preorder_ends_at?->toDateTimeString() : null,
                    'preorder_dispatch_on' => $preorder ? $source->preorder_dispatch_on?->toDateString() : null,
                    'preorder_limit' => $preorder ? $source->preorder_limit : null,
                    'preorder_unlimited' => $preorder ? (bool) $source->preorder_unlimited : false,
                    'cost_price' => $copyPrices ? (int) $source->cost_price : 0,
                    'price' => $copyPrices ? (int) $source->price : (int) $newPrice,
                    'promotional_price' => $copyPrices ? $source->promotional_price : null,
                    'stock' => 0,
                    'weight' => $copyShipping ? $source->weight : null,
                    'height' => $copyShipping ? $source->height : null,
                    'width' => $copyShipping ? $source->width : null,
                    'length' => $copyShipping ? $source->length : null,
                    'size_guide_id' => $copySizeGuide ? $source->size_guide_id : null,
                    'size_guide' => $copySizeGuide && $source->size_guide_id === null ? $source->size_guide : null,
                    'is_active' => false,
                    'is_featured' => false,
                    'whatsapp_quote_enabled' => (bool) $source->whatsapp_quote_enabled,
                ];

                $validated = app(ValidateCatalogData::class)->product($data);
                $product = Product::query()->create($validated);

                if ($copyVariations && $source->variants->isNotEmpty()) {
                    $rows = $source->variants->map(fn ($variant): array => [
                        'attributes' => $variant->characteristics(),
                        'sku' => null,
                        'price' => $copyPrices ? $variant->price : null,
                        'promotional_price' => $copyPrices ? $variant->promotional_price : null,
                        'stock' => 0,
                        'is_active' => true,
                        'weight' => $variant->weight,
                        'height' => $variant->height,
                        'width' => $variant->width,
                        'length' => $variant->length,
                    ])->all();
                    app(SyncProductVariantsAction::class)->execute($product, $rows);
                }

                if ($copyImages) {
                    $disk = Storage::disk('public');
                    foreach ($source->images as $image) {
                        if (! is_string($image->path) || $image->path === '' || ! $disk->exists($image->path)) {
                            throw new RuntimeException('Não foi possível copiar uma das imagens do produto original.');
                        }
                        $extension = pathinfo($image->path, PATHINFO_EXTENSION);
                        $newPath = 'products/'.Str::uuid().($extension !== '' ? '.'.$extension : '');
                        if (! $disk->copy($image->path, $newPath)) {
                            throw new RuntimeException('Não foi possível copiar uma das imagens do produto original.');
                        }
                        $copiedPaths[] = $newPath;
                        ProductImage::query()->create([
                            'product_id' => $product->id,
                            'path' => $newPath,
                            'alt_text' => $image->alt_text,
                            'sort_order' => $image->sort_order,
                            'is_primary' => $image->is_primary,
                        ]);
                    }
                }

                return $product->refresh();
            }, 3);
        } catch (Throwable $exception) {
            if ($copiedPaths !== []) {
                Storage::disk('public')->delete($copiedPaths);
            }
            throw $exception;
        }
    }

    private function copyName(string $originalName): string
    {
        $candidate = $this->candidate($originalName, ' — Cópia');
        if (! Product::query()->where('name', $candidate)->exists()) {
            return $candidate;
        }
        for ($number = 2; ; $number++) {
            $candidate = $this->candidate($originalName, ' — Cópia ('.$number.')');
            if (! Product::query()->where('name', $candidate)->exists()) {
                return $candidate;
            }
        }
    }

    private function candidate(string $originalName, string $suffix): string
    {
        return mb_substr($originalName, 0, max(0, 255 - mb_strlen($suffix))).$suffix;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base === '' ? 'produto' : mb_substr($base, 0, 240);
        $candidate = $base;
        for ($number = 2; Product::query()->where('slug', $candidate)->exists(); $number++) {
            $suffix = '-'.$number;
            $candidate = mb_substr($base, 0, 255 - mb_strlen($suffix)).$suffix;
        }

        return $candidate;
    }
}
