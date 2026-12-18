<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Storefront;

use App\Actions\Catalog\ResolveProductSizeGuideAction;
use App\Domain\Catalog\Enums\ProductAvailability;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Settings\Models\StoreSetting;
use App\Support\Storefront\Links;
use App\Support\Storefront\ProductMetadata;

final class GetProductDetailAction
{
    public function __construct(private readonly PublicProducts $products) {}

    public function execute(string $slug): array
    {
        $product = $this->products->query(gallery: true)->where('slug', $slug)->firstOrFail();
        $settings = StoreSetting::query()->find(StoreSetting::MAIN_ID);
        $url = route('store.product', $product->slug);
        $quoteMessage = fn (?ProductVariant $variant = null): string => "Olá! Tenho interesse neste produto:\n\n{$product->name}"
            .($variant ? "\n{$variant->name}: {$variant->value}" : '')
            ."\n\n{$url}\n\nGostaria de mais informações e de uma cotação.";
        $purchase = app(GetProductPurchaseDataAction::class)->execute($product);
        $canQuote = $product->whatsapp_quote_enabled && ! $purchase['isPreorder'] && $product->availability !== ProductAvailability::COMING_SOON;
        $variantQuoteUrls = $canQuote
            ? $product->variants->where('is_active', true)->mapWithKeys(fn (ProductVariant $variant): array => [
                $variant->id => Links::whatsapp($settings?->whatsapp, $quoteMessage($variant)),
            ])->filter()->all()
            : [];

        return [
            'product' => $product,
            'sizeGuide' => app(ResolveProductSizeGuideAction::class)->execute($product),
            'related' => $this->products->query()->where('category_id', $product->category_id)->whereKeyNot($product->id)->latest()->limit(4)->get(),
            'youtubeEmbed' => Links::youtube($product->youtube_url),
            'quoteUrl' => $canQuote && $product->variants->where('is_active', true)->isEmpty()
                ? Links::whatsapp($settings?->whatsapp, $quoteMessage()) : null,
            'variantQuoteUrls' => $variantQuoteUrls,
            'structuredData' => ProductMetadata::make($product, $url, $purchase),
        ];
    }
}
