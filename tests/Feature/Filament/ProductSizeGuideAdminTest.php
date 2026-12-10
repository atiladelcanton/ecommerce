<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class ProductSizeGuideAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        $this->actingAs(User::factory()->create());
    }

    private function guide(string $instruction): array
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
            'name' => 'Camiseta de teste',
            'category_id' => Category::factory()->create()->id,
            'availability' => 'immediate',
            'cost_price' => '0,00',
            'price' => '79,90',
            'is_active' => true,
            'is_featured' => false,
            'whatsapp_quote_enabled' => false,
        ], $overrides);
    }

    public function test_admin_can_create_and_edit_a_product_size_guide(): void
    {
        $initialGuide = $this->guide('Meça a peça estendida.');
        Livewire::test(CreateProduct::class)
            ->fillForm($this->productData(['size_guide' => $initialGuide]))
            ->call('create')->assertHasNoFormErrors();

        $product = Product::query()->sole();
        $this->assertSame($initialGuide, $product->size_guide);

        $editedGuide = $this->guide('Meça conforme a orientação confirmada para este modelo.');
        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['size_guide' => $editedGuide])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame($editedGuide, $product->fresh()->size_guide);
    }
}
