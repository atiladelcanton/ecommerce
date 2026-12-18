<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\CloneProductAction;
use App\Actions\Catalog\CreateSizeGuideAction;
use App\Actions\Catalog\SyncProductVariantsAction;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductImage;
use App\Domain\Catalog\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

final class CloneProductTest extends TestCase
{
    use RefreshDatabase;

    private function guide(): array
    {
        return [
            'basis' => 'garment',
            'instructions' => 'Medir a peça estendida.',
            'tolerance_cm' => '1',
            'rows' => [
                ['size' => 'P', 'measurements' => [
                    ['label' => 'Largura', 'value_cm' => '48'],
                ]],
            ],
        ];
    }

    private function sourceProduct(array $overrides = []): Product
    {
        return Product::factory()->create(array_replace([
            'name' => 'Produto Original',
            'slug' => 'produto-original',
            'sku' => 'ORIG-001',
            'short_description' => 'Resumo original',
            'description' => 'Descrição original',
            'seo_title' => 'SEO original',
            'seo_description' => 'Descrição SEO original',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'cost_price' => 50000,
            'price' => 129990,
            'promotional_price' => 115000,
            'stock' => 10,
            'weight' => '1.250',
            'height' => '20.00',
            'width' => '30.00',
            'length' => '40.00',
            'preparation_days' => 3,
            'whatsapp_quote_enabled' => true,
            'is_active' => true,
            'is_featured' => true,
            'size_guide' => $this->guide(),
        ], $overrides));
    }

    public function test_clone_copies_product_data_variations_guide_and_images_with_zero_stock_and_blank_identifiers(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/original-a.jpg', 'imagem-a');
        Storage::disk('public')->put('products/original-b.png', 'imagem-b');
        $source = $this->sourceProduct();
        ProductImage::query()->create(['product_id' => $source->id, 'path' => 'products/original-a.jpg', 'alt_text' => 'Frente', 'sort_order' => 1, 'is_primary' => true]);
        ProductImage::query()->create(['product_id' => $source->id, 'path' => 'products/original-b.png', 'alt_text' => 'Verso', 'sort_order' => 2, 'is_primary' => false]);
        app(SyncProductVariantsAction::class)->execute($source, [[
            'attributes' => ['Modelo' => 'Padrão'],
            'sku' => 'ORIG-VAR-1',
            'price' => 90000,
            'promotional_price' => 85000,
            'stock' => 4,
            'is_active' => true,
            'weight' => '1.100',
            'height' => '10.00',
            'width' => '11.00',
            'length' => '12.00',
        ]]);
        $archived = ProductVariant::query()->create([
            'product_id' => $source->id,
            'name' => 'Modelo', 'value' => 'Arquivada',
            'attributes' => ['Modelo' => 'Arquivada'],
            'combination_key' => hash('sha256', 'arquivada'),
            'sku' => 'ORIG-ARQ', 'stock' => 7, 'is_active' => false, 'sort_order' => 5,
            'price' => 80000,
        ]);

        $clone = app(CloneProductAction::class)->execute($source, [
            'copy_images' => true,
            'request_id' => 'req-full-clone-1',
        ]);

        $this->assertNotSame($source->id, $clone->id);
        $this->assertSame('Produto Original — Cópia', $clone->name);
        $this->assertNotSame($source->slug, $clone->slug);
        $this->assertNotSame('', $clone->slug);
        $this->assertNull($clone->sku);
        $this->assertFalse($clone->is_active);
        $this->assertFalse($clone->is_featured);
        $this->assertSame(0, $clone->stock);
        $this->assertSame($source->category_id, $clone->category_id);
        $this->assertSame($source->cost_price, $clone->cost_price);
        $this->assertSame($source->price, $clone->price);
        $this->assertSame($source->promotional_price, $clone->promotional_price);
        $this->assertSame($source->short_description, $clone->short_description);
        $this->assertSame($source->description, $clone->description);
        $this->assertSame($source->seo_title, $clone->seo_title);
        $this->assertSame($source->seo_description, $clone->seo_description);
        $this->assertSame($source->youtube_url, $clone->youtube_url);
        $this->assertSame($source->weight, $clone->weight);
        $this->assertSame($source->height, $clone->height);
        $this->assertSame($source->width, $clone->width);
        $this->assertSame($source->length, $clone->length);
        $this->assertSame($source->preparation_days, $clone->preparation_days);
        $this->assertSame($source->whatsapp_quote_enabled, $clone->whatsapp_quote_enabled);
        $this->assertSame($source->size_guide, $clone->size_guide);
        $this->assertNull($clone->size_guide_id);

        $variants = $clone->variants()->get();
        $this->assertCount(1, $variants);
        $variant = $variants->sole();
        $this->assertTrue($variant->is_active);
        $this->assertSame('Modelo', $variant->name);
        $this->assertSame('Padrão', $variant->value);
        $this->assertSame(['Modelo' => 'Padrão'], $variant->attributes);
        $this->assertSame(0, $variant->stock);
        $this->assertNull($variant->sku);
        $this->assertSame(90000, $variant->price);
        $this->assertSame(85000, $variant->promotional_price);
        $this->assertSame('1.100', $variant->weight);
        $this->assertSame('10.00', $variant->height);
        $this->assertSame('11.00', $variant->width);
        $this->assertSame('12.00', $variant->length);
        $this->assertModelExists($archived);
        $this->assertNull($clone->variants()->where('sku', 'ORIG-ARQ')->first());

        $images = $clone->images()->get();
        $this->assertCount(2, $images);
        $this->assertSame(['Frente', 'Verso'], $images->pluck('alt_text')->all());
        $this->assertSame([true, false], $images->pluck('is_primary')->all());
        $sourcePaths = $source->images()->pluck('path')->all();
        $clonePaths = $images->pluck('path')->all();
        $this->assertSame([], array_intersect($sourcePaths, $clonePaths));
        $this->assertSame('imagem-a', Storage::disk('public')->get($clonePaths[0]));
        $this->assertSame('imagem-b', Storage::disk('public')->get($clonePaths[1]));
        $this->assertSame('imagem-a', Storage::disk('public')->get('products/original-a.jpg'));
        $this->assertSame('imagem-b', Storage::disk('public')->get('products/original-b.png'));

        $source->refresh();
        $this->assertSame(10, $source->stock);
        $this->assertTrue($source->is_active);
        $this->assertTrue($source->is_featured);
        $this->assertSame(4, ProductVariant::query()->where('product_id', $source->id)->where('sku', 'ORIG-VAR-1')->sole()->stock);
    }

    public function test_clone_reuses_linked_size_guide_and_can_omit_it(): void
    {
        $table = app(CreateSizeGuideAction::class)->execute(array_merge($this->guide(), ['name' => 'Tabela compartilhada']));
        $source = $this->sourceProduct(['size_guide' => null, 'size_guide_id' => $table->id]);

        $linkedClone = app(CloneProductAction::class)->execute($source, ['copy_size_guide' => true]);
        $this->assertSame($table->id, $linkedClone->size_guide_id);
        $this->assertNull($linkedClone->size_guide);

        $withoutGuide = app(CloneProductAction::class)->execute($source, ['copy_size_guide' => false]);
        $this->assertNull($withoutGuide->size_guide_id);
        $this->assertNull($withoutGuide->size_guide);
    }

    public function test_clone_copies_a_custom_size_guide_independently(): void
    {
        $source = $this->sourceProduct();
        $clone = app(CloneProductAction::class)->execute($source);
        $originalGuide = $source->size_guide;

        $source->update(['size_guide' => array_replace($originalGuide, ['instructions' => 'Alterada apenas na origem.'])]);

        $this->assertSame($originalGuide, $clone->fresh()->size_guide);
        $this->assertSame('Alterada apenas na origem.', $source->fresh()->size_guide['instructions']);
    }

    public function test_clone_options_apply_new_price_category_and_can_omit_content_shipping_variations_and_preorder(): void
    {
        $source = $this->sourceProduct([
            'availability' => 'preorder',
            'preorder_starts_at' => now()->subDay(),
            'preorder_ends_at' => now()->addWeek(),
            'preorder_dispatch_on' => now()->addDays(10)->toDateString(),
            'preorder_limit' => 5,
            'preorder_unlimited' => false,
        ]);
        app(SyncProductVariantsAction::class)->execute($source, [[
            'attributes' => ['Cor' => 'Preto'], 'sku' => 'PRE-VAR', 'stock' => 2, 'is_active' => true,
        ]]);
        $targetCategory = Category::factory()->create();

        $clone = app(CloneProductAction::class)->execute($source, [
            'copy_categories' => false,
            'category_id' => $targetCategory->id,
            'copy_prices' => false,
            'price' => 45000,
            'copy_content' => false,
            'copy_shipping' => false,
            'copy_variations' => false,
            'copy_size_guide' => false,
            'copy_preorder' => false,
        ]);

        $this->assertSame($targetCategory->id, $clone->category_id);
        $this->assertSame(0, $clone->cost_price);
        $this->assertSame(45000, $clone->price);
        $this->assertNull($clone->promotional_price);
        $this->assertNull($clone->short_description);
        $this->assertNull($clone->description);
        $this->assertNull($clone->seo_title);
        $this->assertNull($clone->seo_description);
        $this->assertNull($clone->youtube_url);
        $this->assertNull($clone->weight);
        $this->assertNull($clone->height);
        $this->assertNull($clone->width);
        $this->assertNull($clone->length);
        $this->assertNull($clone->size_guide);
        $this->assertNull($clone->size_guide_id);
        $this->assertSame('immediate', $clone->availability->value);
        $this->assertNull($clone->preorder_starts_at);
        $this->assertNull($clone->preorder_ends_at);
        $this->assertNull($clone->preorder_dispatch_on);
        $this->assertNull($clone->preorder_limit);
        $this->assertFalse($clone->preorder_unlimited);
        $this->assertCount(0, $clone->variants()->get());
        $this->assertCount(0, $clone->images()->get());

        $preorderClone = app(CloneProductAction::class)->execute($source, ['copy_preorder' => true]);
        $this->assertSame('preorder', $preorderClone->availability->value);
        $this->assertSame(5, $preorderClone->preorder_limit);
        $this->assertFalse($preorderClone->preorder_unlimited);
        $this->assertSame($source->preorder_dispatch_on->toDateString(), $preorderClone->preorder_dispatch_on->toDateString());
        $this->assertSame(0, $preorderClone->stock);
    }

    public function test_clone_requires_valid_price_and_category_when_their_copies_are_disabled(): void
    {
        $source = $this->sourceProduct();

        try {
            app(CloneProductAction::class)->execute($source, ['copy_prices' => false, 'price' => null]);
            $this->fail('Clonagem sem preço foi aceita.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('price', $exception->errors());
        }

        try {
            app(CloneProductAction::class)->execute($source, ['copy_categories' => false, 'category_id' => 999999]);
            $this->fail('Clonagem sem categoria válida foi aceita.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('category_id', $exception->errors());
        }
        $this->assertSame(1, Product::query()->count());
    }

    public function test_clone_request_id_is_idempotent_and_repeated_clones_get_unique_names_and_slugs(): void
    {
        $source = $this->sourceProduct();

        $first = app(CloneProductAction::class)->execute($source, ['request_id' => 'same-request']);
        $repeated = app(CloneProductAction::class)->execute($source, ['request_id' => 'same-request']);
        $second = app(CloneProductAction::class)->execute($source, ['request_id' => 'other-request']);
        $third = app(CloneProductAction::class)->execute($source, ['request_id' => 'third-request']);

        $this->assertSame($first->id, $repeated->id);
        $this->assertNotSame($first->id, $second->id);
        $this->assertSame('Produto Original — Cópia', $first->name);
        $this->assertSame('Produto Original — Cópia (2)', $second->name);
        $this->assertSame('Produto Original — Cópia (3)', $third->name);
        $this->assertCount(3, array_unique([$first->slug, $second->slug, $third->slug]));
        $this->assertSame(4, Product::query()->count());
    }

    public function test_image_copy_failure_rolls_back_records_and_removes_only_new_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/original-good.jpg', 'boa');
        $source = $this->sourceProduct();
        ProductImage::query()->create(['product_id' => $source->id, 'path' => 'products/original-good.jpg', 'alt_text' => 'Boa', 'sort_order' => 1, 'is_primary' => true]);
        ProductImage::query()->create(['product_id' => $source->id, 'path' => 'products/missing.jpg', 'alt_text' => 'Ausente', 'sort_order' => 2, 'is_primary' => false]);
        $filesBefore = Storage::disk('public')->allFiles();

        try {
            app(CloneProductAction::class)->execute($source, ['copy_images' => true]);
            $this->fail('Clonagem com imagem ausente foi aceita.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('imagens', $exception->getMessage());
        }

        $this->assertSame(1, Product::query()->count());
        $this->assertSame(0, ProductVariant::query()->where('product_id', '!=', $source->id)->count());
        $this->assertSame($filesBefore, Storage::disk('public')->allFiles());
        $this->assertSame(2, ProductImage::query()->where('product_id', $source->id)->count());
    }

    public function test_clone_does_not_reactivate_an_expired_preorder_window(): void
    {
        $source = $this->sourceProduct([
            'availability' => 'preorder',
            'preorder_starts_at' => now()->subWeeks(2),
            'preorder_ends_at' => now()->subWeek(),
            'preorder_dispatch_on' => now()->addWeek()->toDateString(),
            'preorder_limit' => 4,
            'preorder_unlimited' => false,
        ]);

        $clone = app(CloneProductAction::class)->execute($source, ['copy_preorder' => true]);

        $this->assertSame('immediate', $clone->availability->value);
        $this->assertNull($clone->preorder_starts_at);
        $this->assertNull($clone->preorder_ends_at);
        $this->assertNull($clone->preorder_dispatch_on);
        $this->assertFalse($clone->is_active);
        $this->assertSame('preorder', $source->fresh()->availability->value);
    }
}
