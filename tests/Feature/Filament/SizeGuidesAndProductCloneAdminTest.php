<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Actions\Catalog\CreateSizeGuideAction;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductImage;
use App\Domain\Catalog\Models\SizeGuide;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\SizeGuides\Pages\CreateSizeGuide;
use App\Filament\Resources\SizeGuides\Pages\EditSizeGuide;
use App\Filament\Resources\SizeGuides\Pages\ListSizeGuides;
use App\Filament\Resources\SizeGuides\SizeGuideResource;
use App\Filament\Support\AdminHelpContext;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

final class SizeGuidesAndProductCloneAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        app()->setLocale('pt_BR');
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
    }

    private function guide(string $instruction = 'Meça a peça estendida.'): array
    {
        return [
            'basis' => 'garment',
            'instructions' => $instruction,
            'tolerance_cm' => '1',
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

    private function productData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Camiseta administrativa',
            'category_id' => Category::factory()->create()->id,
            'availability' => 'immediate',
            'cost_price' => '0,00',
            'price' => '79,90',
            'is_active' => true,
            'is_featured' => false,
            'whatsapp_quote_enabled' => false,
        ], $overrides);
    }

    public function test_admin_creates_edits_and_clones_size_guides_and_links_products(): void
    {
        $this->assertSame('tabelas-de-medidas', AdminHelpContext::topicForRoute('filament.admin.resources.size-guides.index'));

        Livewire::test(CreateSizeGuide::class)
            ->fillForm(array_merge(['name' => 'Camiseta adulto'], $this->guide()))
            ->call('create')->assertHasNoFormErrors();
        $table = SizeGuide::query()->where('name', 'Camiseta adulto')->sole();

        Livewire::test(CreateProduct::class)
            ->fillForm($this->productData([
                'size_guide_mode' => 'reusable',
                'size_guide_id' => $table->id,
            ]))
            ->call('create')->assertHasNoFormErrors();
        $product = Product::query()->sole();
        $this->assertSame($table->id, $product->size_guide_id);
        $this->assertNull($product->size_guide);

        Livewire::test(ListSizeGuides::class)
            ->assertCanSeeTableRecords([$table])
            ->assertTableColumnStateSet('products_count', 1, $table);

        Livewire::test(EditSizeGuide::class, ['record' => $table->id])
            ->assertSee('vinculada a 1 produto')
            ->fillForm(array_merge(['name' => 'Camiseta adulto atualizada'], $this->guide('Orientação revisada da tabela.')))
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('Orientação revisada da tabela.', $table->fresh()->instructions);
        $this->get(route('store.product', $product->slug))->assertOk()
            ->assertSee('Orientação revisada da tabela.')
            ->assertSee('68,5 cm');

        $component = Livewire::test(ListSizeGuides::class)
            ->callAction(TestAction::make('cloneSizeGuide')->table($table));
        $clone = SizeGuide::query()->where('name', 'Camiseta adulto atualizada — Cópia')->sole();
        $component->assertRedirect(SizeGuideResource::getUrl('edit', ['record' => $clone]));
        $this->assertSame($table->rows, $clone->rows);
        $this->assertSame(0, $clone->products()->count());

        Livewire::test(EditSizeGuide::class, ['record' => $table->id])
            ->callAction('delete')->assertNotified('Não foi possível excluir');
        $this->assertModelExists($table);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm([
                'size_guide_mode' => 'custom',
                'size_guide_id' => null,
                'size_guide' => $table->toGuideArray(),
            ])
            ->call('save')->assertHasNoFormErrors();
        $this->assertNull($product->fresh()->size_guide_id);
        $this->assertSame($table->toGuideArray(), $product->fresh()->size_guide);

        Livewire::test(EditSizeGuide::class, ['record' => $table->id])
            ->callAction('delete')->assertNotified();
        $this->assertModelMissing($table);
    }

    public function test_product_form_accepts_custom_guide_and_saves_it_as_reusable_without_losing_content(): void
    {
        $component = Livewire::test(CreateProduct::class)
            ->fillForm($this->productData(['size_guide_mode' => 'custom', 'size_guide' => $this->guide()]))
            ->callAction(TestAction::make('saveCustomAsReusable')->schemaComponent(), [
                'guide_name' => 'Tabela salva pela tela do produto',
            ]);

        $table = SizeGuide::query()->where('name', 'Tabela salva pela tela do produto')->sole();
        $this->assertSame($this->guide()['rows'], $table->rows);

        $component->call('create')->assertHasNoFormErrors();
        $product = Product::query()->sole();
        $this->assertSame($table->id, $product->size_guide_id);
        $this->assertNull($product->size_guide);
    }

    public function test_product_form_requires_guide_selection_in_reusable_mode_and_allows_unlink_action(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm($this->productData(['size_guide_mode' => 'reusable', 'size_guide_id' => null]))
            ->call('create')
            ->assertHasFormErrors(['size_guide_id']);

        $table = app(CreateSizeGuideAction::class)->execute(array_merge($this->guide(), ['name' => 'Tabela para desvincular']));
        $product = Product::query()->create([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Produto vinculado', 'slug' => 'produto-vinculado',
            'availability' => 'immediate', 'cost_price' => 0, 'price' => 7990,
            'is_active' => true, 'is_featured' => false, 'whatsapp_quote_enabled' => false,
            'size_guide_id' => $table->id,
        ]);

        $component = Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertFormSet(['size_guide_mode' => 'reusable', 'size_guide_id' => $table->id]);
        $component->callAction(TestAction::make('unlinkSizeGuide')->schemaComponent());
        $this->assertSame('custom', $component->get('data.size_guide_mode'));
        $this->assertSame($table->toGuideArray(), $component->get('data.size_guide'));
        $this->assertNull($component->get('data.size_guide_id'));
        $component->call('save')->assertHasNoFormErrors();
        $this->assertNull($product->fresh()->size_guide_id);
        $this->assertSame($table->toGuideArray()['rows'], $product->fresh()->size_guide['rows']);
    }

    public function test_admin_clones_a_product_from_list_with_default_options_and_from_edit_with_new_price(): void
    {
        $category = Category::factory()->create();
        $targetCategory = Category::factory()->create();
        Storage::disk('public')->put('products/source.jpg', 'foto-original');
        $source = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Máquina Clonável',
            'slug' => 'maquina-clonavel',
            'sku' => 'MAQ-001',
            'price' => 129990,
            'cost_price' => 50000,
            'promotional_price' => 115000,
            'stock' => 8,
            'weight' => '10.000',
            'height' => '20.00',
            'width' => '30.00',
            'length' => '40.00',
            'is_active' => true,
            'is_featured' => true,
        ]);
        ProductImage::query()->create([
            'product_id' => $source->id,
            'path' => 'products/source.jpg',
            'alt_text' => 'Foto principal',
            'sort_order' => 1,
            'is_primary' => true,
        ]);

        $list = Livewire::test(ListProducts::class)
            ->callAction(TestAction::make('cloneProduct')->table($source));
        $defaultClone = Product::query()->where('name', 'Máquina Clonável — Cópia')->sole();
        $list->assertRedirect(ProductResource::getUrl('edit', ['record' => $defaultClone]));
        $this->assertFalse($defaultClone->is_active);
        $this->assertFalse($defaultClone->is_featured);
        $this->assertSame(0, $defaultClone->stock);
        $this->assertNull($defaultClone->sku);
        $this->assertSame(129990, $defaultClone->price);
        $this->assertCount(0, $defaultClone->images()->get());
        $this->assertSame(8, $source->fresh()->stock);

        $edit = Livewire::test(EditProduct::class, ['record' => $source->id])
            ->callAction(TestAction::make('cloneProduct'), [
                'copy_prices' => false,
                'price' => '450,00',
                'copy_categories' => false,
                'category_id' => $targetCategory->id,
                'copy_images' => true,
            ]);
        $customClone = Product::query()->where('name', 'Máquina Clonável — Cópia (2)')->sole();
        $edit->assertRedirect(ProductResource::getUrl('edit', ['record' => $customClone]));
        $this->assertSame(45000, $customClone->price);
        $this->assertSame(0, $customClone->cost_price);
        $this->assertNull($customClone->promotional_price);
        $this->assertSame($targetCategory->id, $customClone->category_id);
        $images = $customClone->images()->get();
        $this->assertCount(1, $images);
        $this->assertNotSame('products/source.jpg', $images->first()->path);
        $this->assertSame('foto-original', Storage::disk('public')->get($images->first()->path));
        $this->assertSame('foto-original', Storage::disk('public')->get('products/source.jpg'));
    }
}
