<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\CreateProductAction;
use App\Actions\Catalog\SyncProductVariantsAction;
use App\Actions\Catalog\UpdateProductAction;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Settings\Models\StoreSetting;
use App\Support\Storefront\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ProductSizeGuideTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(array $overrides = []): Product
    {
        return app(CreateProductAction::class)->execute(array_replace([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Produto para teste do guia',
            'availability' => 'immediate',
            'cost_price' => 0,
            'price' => 7990,
        ], $overrides));
    }

    private function guide(): array
    {
        return [
            'basis' => 'garment',
            'instructions' => 'Meça a peça estendida sobre uma superfície plana.',
            'tolerance_cm' => '1.5',
            'rows' => [
                ['size' => 'P', 'measurements' => [
                    ['label' => 'Largura da peça', 'value_cm' => '48.5'],
                    ['label' => 'Comprimento', 'value_cm' => '68'],
                ]],
                ['size' => 'M', 'measurements' => [
                    ['label' => 'Largura da peça', 'value_cm' => '52'],
                    ['label' => 'Comprimento', 'value_cm' => '71.5'],
                ]],
            ],
        ];
    }

    public function test_size_guide_can_be_created_and_edited_without_changing_product_or_variant_commercial_data(): void
    {
        $product = $this->createProduct(['sku' => 'TSHIRT-BASE', 'stock' => 20]);
        app(SyncProductVariantsAction::class)->execute($product, [
            ['attributes' => ['Tamanho' => 'P'], 'sku' => 'TSHIRT-P', 'stock' => 3, 'is_active' => true],
            ['attributes' => ['Tamanho' => 'M'], 'sku' => 'TSHIRT-M', 'stock' => 5, 'is_active' => true],
        ]);
        $variantsBefore = $product->variants()->orderBy('id')->get(['id', 'combination_key', 'sku', 'stock'])
            ->map(fn ($variant): array => [$variant->id, $variant->combination_key, $variant->sku, $variant->stock])->all();

        $product = app(UpdateProductAction::class)->execute($product, ['size_guide' => $this->guide()]);

        $this->assertSame($this->guide(), $product->fresh()->size_guide);
        $this->get(route('store.product', $product->slug))->assertOk()
            ->assertSee('<legend>', false)
            ->assertSee('P')->assertSee('M')
            ->assertSee('Tabela de medidas');
        $this->assertSame('TSHIRT-BASE', $product->fresh()->sku);
        $this->assertSame(20, $product->fresh()->stock);
        $this->assertSame($variantsBefore, $product->variants()->orderBy('id')->get(['id', 'combination_key', 'sku', 'stock'])
            ->map(fn ($variant): array => [$variant->id, $variant->combination_key, $variant->sku, $variant->stock])->all());

        $updatedGuide = $this->guide();
        $updatedGuide['instructions'] = 'Atualização confirmada pelo responsável comercial.';
        app(UpdateProductAction::class)->execute($product, ['size_guide' => $updatedGuide]);
        $this->assertSame($updatedGuide, $product->fresh()->size_guide);
    }

    public function test_empty_guide_is_persisted_as_null_and_invalid_measurements_are_rejected(): void
    {
        $product = $this->createProduct(['size_guide' => ['basis' => null, 'instructions' => '', 'tolerance_cm' => null, 'rows' => []]]);
        $this->assertNull($product->size_guide);

        $invalidGuides = [
            'zero measurement' => array_replace_recursive($this->guide(), ['rows' => [0 => ['measurements' => [0 => ['value_cm' => '0']]]]]),
            'invalid basis' => array_replace($this->guide(), ['basis' => 'unknown']),
            'duplicate size' => array_replace($this->guide(), ['rows' => [$this->guide()['rows'][0], $this->guide()['rows'][0]]]),
            'duplicate measurement label' => array_replace_recursive($this->guide(), ['rows' => [0 => ['measurements' => [1 => ['label' => 'largura da peça']]]]]),
            'missing measurement name' => array_replace_recursive($this->guide(), ['rows' => [0 => ['measurements' => [0 => ['label' => '']]]]]),
        ];

        foreach ($invalidGuides as $label => $guide) {
            try {
                $this->createProduct(['size_guide' => $guide]);
                $this->fail("The invalid guide case [$label] was accepted.");
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors(), "The invalid guide case [$label] must return validation errors.");
            }
        }
    }

    public function test_completed_guide_is_accessible_near_options_across_templates_and_absent_without_data(): void
    {
        $product = $this->createProduct(['size_guide' => $this->guide()]);
        foreach ([1, 2, 3, 4, 5] as $template) {
            StoreSetting::query()->updateOrCreate(['id' => StoreSetting::MAIN_ID], [
                'store_name' => 'Loja teste', 'template_id' => $template,
            ]);
            Template::forgetCurrentRequest();
            $this->get(route('store.product', $product->slug))->assertOk()
                ->assertSee('<details class="product-size-guide">', false)
                ->assertSee('<summary>Tabela de medidas</summary>', false)
                ->assertSee('Medidas da peça')
                ->assertSee('Largura da peça (cm)')
                ->assertSee('48,5 cm')
                ->assertSee('Tolerância informada: ±1,5 cm.')
                ->assertSee('role="region"', false)
                ->assertSee('tabindex="0"', false)
                ->assertSee('<th scope="col">', false)
                ->assertSee('<th scope="row">', false)
                ->assertSee('<caption class="sr-only">', false);
        }

        $withoutGuide = $this->createProduct(['name' => 'Produto sem guia']);
        $this->get(route('store.product', $withoutGuide->slug))->assertOk()
            ->assertDontSee('product-size-guide', false)
            ->assertDontSee('Tabela de medidas');
    }
}
