<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\CloneSizeGuideAction;
use App\Actions\Catalog\CreateProductAction;
use App\Actions\Catalog\CreateSizeGuideAction;
use App\Actions\Catalog\DeleteSizeGuideAction;
use App\Actions\Catalog\ResolveProductSizeGuideAction;
use App\Actions\Catalog\SaveCustomSizeGuideAsReusableAction;
use App\Actions\Catalog\Storefront\PublicProducts;
use App\Actions\Catalog\UnlinkProductSizeGuideAction;
use App\Actions\Catalog\UpdateProductAction;
use App\Actions\Catalog\UpdateSizeGuideAction;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Settings\Models\StoreSetting;
use App\Support\Storefront\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ReusableSizeGuidesTest extends TestCase
{
    use RefreshDatabase;

    private function guide(string $instruction = 'Meça a peça estendida.'): array
    {
        return [
            'basis' => 'garment',
            'instructions' => $instruction,
            'tolerance_cm' => '1.5',
            'rows' => [
                ['size' => 'P', 'measurements' => [
                    ['label' => 'Largura', 'value_cm' => '48'],
                    ['label' => 'Comprimento', 'value_cm' => '68.5'],
                ]],
                ['size' => 'M', 'measurements' => [
                    ['label' => 'Largura', 'value_cm' => '52'],
                    ['label' => 'Comprimento', 'value_cm' => '71'],
                ]],
            ],
        ];
    }

    private function createProduct(array $overrides = []): Product
    {
        return app(CreateProductAction::class)->execute(array_replace([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Produto com tabela reutilizável',
            'availability' => 'immediate',
            'cost_price' => 0,
            'price' => 7990,
        ], $overrides));
    }

    public function test_reusable_size_guide_can_be_created_linked_updated_and_resolved_on_storefront(): void
    {
        $guide = app(CreateSizeGuideAction::class)->execute(array_merge($this->guide(), ['name' => 'Camiseta adulto']));
        $this->assertSame('Camiseta adulto', $guide->name);
        $this->assertSame('1.50', $guide->tolerance_cm);

        $product = $this->createProduct(['size_guide' => $this->guide('Personalizada antiga')]);
        $product = app(UpdateProductAction::class)->execute($product, ['size_guide_id' => $guide->id, 'size_guide' => $this->guide()]);
        $this->assertSame($guide->id, $product->size_guide_id);
        $this->assertNull($product->size_guide);

        $loaded = app(PublicProducts::class)->query(gallery: true)->whereKey($product->id)->firstOrFail();
        $this->assertTrue($loaded->relationLoaded('sizeGuide'));
        $this->assertSame($guide->id, $loaded->size_guide_id);
        $this->assertSame('Camiseta adulto', $loaded->sizeGuide->name);
        $this->assertSame('garment', app(ResolveProductSizeGuideAction::class)->execute($loaded)['basis']);

        $this->get(route('store.product', $product->slug))->assertOk()
            ->assertSee('Tabela de medidas')
            ->assertSee('Meça a peça estendida.')
            ->assertSee('68,5 cm');

        foreach ([1, 2, 3, 4, 5] as $template) {
            StoreSetting::query()->updateOrCreate(['id' => StoreSetting::MAIN_ID], [
                'store_name' => 'Loja teste', 'template_id' => $template,
            ]);
            Template::forgetCurrentRequest();
            $this->get(route('store.product', $product->slug))->assertOk()
                ->assertSee('Meça a peça estendida.')
                ->assertSee('68,5 cm');
        }

        $updated = app(UpdateSizeGuideAction::class)->execute($guide, array_merge($this->guide('Medição revisada pelo fabricante.'), [
            'name' => 'Camiseta adulto',
            'rows' => [
                ['size' => 'P', 'measurements' => [
                    ['label' => 'Largura', 'value_cm' => '49'],
                ]],
            ],
        ]));
        $this->assertSame($updated->id, $guide->id);
        $this->assertNull($product->fresh()->size_guide);
        $this->get(route('store.product', $product->slug))->assertOk()
            ->assertSee('Medição revisada pelo fabricante.')
            ->assertSee('49 cm')
            ->assertDontSee('68,5 cm');
    }

    public function test_unlink_copies_current_reusable_guide_and_changes_to_source_do_not_affect_custom_copy(): void
    {
        $table = app(CreateSizeGuideAction::class)->execute(array_merge($this->guide(), ['name' => 'Tabela base']));
        $product = $this->createProduct(['size_guide_id' => $table->id]);
        $this->assertNull($product->size_guide);

        $unlinked = app(UnlinkProductSizeGuideAction::class)->execute($product);
        $this->assertNull($unlinked->size_guide_id);
        $this->assertSame($table->toGuideArray(), $unlinked->size_guide);

        app(UpdateSizeGuideAction::class)->execute($table, array_merge($this->guide('Alterada depois do desvínculo.'), ['name' => 'Tabela base']));
        $this->assertSame($table->toGuideArray()['rows'], $unlinked->fresh()->size_guide['rows']);
        $this->assertStringNotContainsString('Alterada depois', (string) $unlinked->fresh()->size_guide['instructions']);
    }

    public function test_unlink_through_update_action_preserves_content_when_only_clearing_link(): void
    {
        $table = app(CreateSizeGuideAction::class)->execute(array_merge($this->guide(), ['name' => 'Tabela para cópia']));
        $product = $this->createProduct(['size_guide_id' => $table->id]);

        $updated = app(UpdateProductAction::class)->execute($product, ['size_guide_id' => null]);

        $this->assertNull($updated->size_guide_id);
        $this->assertSame($table->toGuideArray(), $updated->size_guide);
    }

    public function test_linked_size_guide_cannot_be_deleted_until_unlinked_or_products_are_removed(): void
    {
        $table = app(CreateSizeGuideAction::class)->execute(array_merge($this->guide(), ['name' => 'Tabela vinculada']));
        $product = $this->createProduct(['size_guide_id' => $table->id]);

        try {
            app(DeleteSizeGuideAction::class)->execute($table);
            $this->fail('A tabela vinculada foi excluída.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('vinculada a 1 produto', $exception->errors()['size_guide'][0]);
        }
        $this->assertModelExists($table);

        app(UnlinkProductSizeGuideAction::class)->execute($product);
        app(DeleteSizeGuideAction::class)->execute($table);
        $this->assertModelMissing($table);
    }

    public function test_clone_size_guide_creates_an_independent_copy_without_products(): void
    {
        $original = app(CreateSizeGuideAction::class)->execute(array_merge($this->guide(), ['name' => 'Tabela original']));
        $product = $this->createProduct(['size_guide_id' => $original->id]);

        $clone = app(CloneSizeGuideAction::class)->execute($original);
        $secondClone = app(CloneSizeGuideAction::class)->execute($original);

        $this->assertNotSame($original->id, $clone->id);
        $this->assertSame('Tabela original — Cópia', $clone->name);
        $this->assertSame('Tabela original — Cópia (2)', $secondClone->name);
        $this->assertSame($original->basis, $clone->basis);
        $this->assertSame($original->instructions, $clone->instructions);
        $this->assertSame($original->rows, $clone->rows);
        $this->assertSame(0, $clone->products()->count());
        $this->assertSame(1, $original->products()->count());

        app(UpdateSizeGuideAction::class)->execute($clone, array_merge($this->guide('Somente cópia.'), ['name' => $clone->name]));
        $this->assertSame('Meça a peça estendida.', $original->fresh()->instructions);
        $this->assertSame($original->id, $product->fresh()->size_guide_id);
    }

    public function test_custom_guide_can_be_saved_as_reusable_and_linked_once_without_duplicating_content(): void
    {
        $product = $this->createProduct(['size_guide' => $this->guide()]);
        $table = app(SaveCustomSizeGuideAsReusableAction::class)->execute($product, 'Tabela criada do produto');

        $this->assertSame($table->id, $product->fresh()->size_guide_id);
        $this->assertNull($product->fresh()->size_guide);
        $this->assertSame($this->guide()['rows'], $table->rows);

        try {
            app(CreateSizeGuideAction::class)->execute(array_merge($this->guide(), ['name' => 'Tabela criada do produto']));
            $this->fail('Nome duplicado de tabela foi aceito.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }
    }
}
