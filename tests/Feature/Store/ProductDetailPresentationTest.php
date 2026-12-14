<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Actions\Catalog\Storefront\GetProductPurchaseDataAction;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductImage;
use App\Domain\Settings\Models\StoreSetting;
use App\Livewire\Store\ProductPurchase;
use App\Support\BrazilianMoney;
use App\Support\Storefront\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class ProductDetailPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotion_uses_existing_domain_values_and_visible_price_labels(): void
    {
        $product = Product::factory()->create(['price' => 1290000, 'promotional_price' => 1150000]);

        $this->get(route('store.product', $product->slug))->assertOk()
            ->assertSee('store-product-detail', false)
            ->assertSeeInOrder(['De:', BrazilianMoney::display($product->regular_price), 'Por:', BrazilianMoney::display($product->final_price)])
            ->assertSee('Economize '.$product->discount_percentage.'%')
            ->assertSee('<del>'.BrazilianMoney::display($product->regular_price).'</del>', false);
    }

    public function test_regular_product_has_no_promotion_selector_or_empty_content_sections(): void
    {
        $product = Product::factory()->create(['sku' => null]);

        $this->get(route('store.product', $product->slug))->assertOk()
            ->assertSee(BrazilianMoney::display($product->final_price))
            ->assertDontSee('product-detail-original', false)->assertDontSee('Economize')
            ->assertDontSee('data-color-selector', false)->assertDontSee('SKU:')
            ->assertDontSee('product-description-title', false)
            ->assertDontSee('product-video-title', false)
            ->assertDontSee('product-related-title', false);
    }

    public function test_gallery_preserves_images_and_only_shows_thumbnails_for_multiple_photos(): void
    {
        $product = Product::factory()->create();
        $url = route('store.product', $product->slug);
        $this->get($url)->assertOk()->assertSee('Imagem não disponível')
            ->assertDontSee('class="product-gallery-lightbox"', false);

        ProductImage::factory()->for($product)->create(['is_primary' => true, 'alt_text' => 'Equipamento completo']);

        $this->get($url)->assertOk()->assertSee('Equipamento completo')
            ->assertSee('object-contain', false)->assertDontSee('product-detail-thumbnails', false)
            ->assertSee('Fechar visualizador')->assertSee('Aumentar ampliação')->assertDontSee('Próxima foto');

        ProductImage::factory()->for($product)->create(['alt_text' => 'Vista lateral']);
        foreach ([1, 2, 3, 4, 5] as $theme) {
            StoreSetting::query()->updateOrCreate(['id' => 1], ['store_name' => 'Loja teste', 'template_id' => $theme]);
            Template::forgetCurrentRequest();
            $this->get($url)->assertOk()->assertSee('product-detail-thumbnails', false)
                ->assertSee('Ver foto 2 de '.$product->name)
                ->assertSee('@click="select(1)"', false)
                ->assertSee('x-data="productGallery(2)"', false)
                ->assertSee('Próxima foto')->assertSeeInOrder(['Equipamento completo', 'Vista lateral']);
        }
    }

    public function test_description_video_and_related_cards_use_existing_data(): void
    {
        $product = Product::factory()->create([
            'description' => 'Detalhes técnicos do equipamento.',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
        Product::factory()->count(5)->create(['category_id' => $product->category_id]);

        $response = $this->get(route('store.product', $product->slug))->assertOk()
            ->assertSee('Descrição')->assertSee($product->description)
            ->assertSee('Veja o produto em detalhes')
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('loading="lazy"', false)->assertSee('Você também pode gostar');

        $this->assertCount(4, $response->viewData('related'));
        $this->assertFalse($response->viewData('related')->contains('id', $product->id));
    }

    public function test_coming_soon_product_is_presented_without_purchase_or_variant_requirement_in_every_theme(): void
    {
        $product = Product::factory()->create([
            'availability' => 'coming_soon', 'is_active' => true, 'is_featured' => true,
            'whatsapp_quote_enabled' => true, 'short_description' => 'Descrição do lançamento', 'price' => 7990,
        ]);
        ProductImage::factory()->for($product)->create(['alt_text' => 'Imagem do lançamento', 'is_primary' => true]);
        $product->variants()->create(['name' => 'Cor', 'value' => 'Preto', 'stock' => null]);
        $product->variants()->create(['name' => 'Tamanho', 'value' => 'P', 'stock' => null]);

        foreach ([1, 2, 3, 4, 5] as $theme) {
            StoreSetting::query()->updateOrCreate(['id' => 1], ['store_name' => 'Loja teste', 'template_id' => $theme]);
            Template::forgetCurrentRequest();
            $this->get('/')->assertOk()->assertSee('Lançamento em breve');
            $this->get(route('store.product', $product->slug))->assertOk()
                ->assertSee('Lançamento em breve')
                ->assertSee('Avise-me no lançamento')
                ->assertSee(route('store.launch-interest', $product->slug))
                ->assertSee('Descrição do lançamento')
                ->assertSee('Imagem do lançamento')
                ->assertSee(BrazilianMoney::display(7990))
                ->assertSee('Preto')->assertSee('P')
                ->assertDontSee('Adicionar ao carrinho')
                ->assertDontSee('Cotar pelo WhatsApp')
                ->assertSee('OutOfStock');
        }
    }

    public function test_product_preparation_is_rendered_in_every_theme(): void
    {
        $product = Product::factory()->create(['availability' => 'on_demand', 'stock' => 0, 'preparation_days' => 3]);
        foreach ([1, 2, 3, 4, 5] as $theme) {
            StoreSetting::query()->updateOrCreate(['id' => 1], ['store_name' => 'Loja teste', 'template_id' => $theme]);
            Template::forgetCurrentRequest();
            $this->get(route('store.product', $product->slug))->assertOk()
                ->assertSee('Preparação: 3 dia(s) úteis após a confirmação do pagamento')
                ->assertDontSee('Avise-me no lançamento')->assertDontSee('schema.org/PreOrder');
        }
    }

    public function test_open_preorder_is_presented_in_cards_and_product_detail_in_all_five_templates(): void
    {
        $now = now()->toImmutable();
        $dispatch = $now->addWeek();
        $product = Product::factory()->create([
            'availability' => 'preorder', 'stock' => 91, 'is_featured' => true, 'whatsapp_quote_enabled' => true,
            'preorder_starts_at' => $now->subDay(), 'preorder_ends_at' => $now->addDay(),
            'preorder_dispatch_on' => $dispatch->toDateString(), 'preorder_limit' => 4, 'preorder_unlimited' => false,
        ]);
        $variant = $product->variants()->create(['name' => 'Cor', 'value' => 'Preto', 'stock' => 87]);

        foreach ([1, 2, 3, 4, 5] as $theme) {
            StoreSetting::query()->updateOrCreate(['id' => 1], ['store_name' => 'Loja teste', 'template_id' => $theme, 'whatsapp' => '5511999999999']);
            Template::forgetCurrentRequest();
            $this->get('/')->assertOk()->assertSee('Pré-venda')->assertSee($dispatch->format('d/m/Y'));
            $this->get(route('store.product', $product->slug))->assertOk()
                ->assertSee('Pré-venda')->assertSee($dispatch->format('d/m/Y'))
                ->assertSee('Período da pré-venda')->assertSee('schema.org/PreOrder')
                ->assertDontSee('Cotar pelo WhatsApp')->assertDontSee('Preparação:');
        }

        $data = app(GetProductPurchaseDataAction::class)->execute($product, variantId: $variant->id);
        $this->assertTrue($data['canPurchase']);
        $this->assertNull($data['available']);
        Livewire::test(ProductPurchase::class, ['productId' => $product->id])
            ->call('selectOption', 0, 'Preto')
            ->assertSet('productVariantId', $variant->id)
            ->assertSee('Opção selecionada')
            ->assertDontSee('em estoque');
    }

    public function test_preorder_outside_its_window_is_not_advertised_as_purchasable(): void
    {
        $now = now()->toImmutable();
        $product = Product::factory()->create([
            'availability' => 'preorder', 'stock' => 91, 'whatsapp_quote_enabled' => true,
            'preorder_starts_at' => $now->addDay(), 'preorder_ends_at' => $now->addDays(2),
            'preorder_dispatch_on' => $now->addWeek()->toDateString(), 'preorder_unlimited' => true,
        ]);

        $data = app(GetProductPurchaseDataAction::class)->execute($product);
        $this->assertFalse($data['canPurchase']);
        $this->assertNotNull($data['preorderProblem']);
        $this->get(route('store.product', $product->slug))->assertOk()
            ->assertSee('schema.org/OutOfStock')->assertDontSee('schema.org/PreOrder')
            ->assertSee($data['preorderProblem'])->assertDontSee('Cotar pelo WhatsApp');
    }
}
