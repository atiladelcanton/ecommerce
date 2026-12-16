@php
    $primaryImage = $product->images->first();
    $framing = \App\Support\Storefront\ProductImageFraming::forPath($primaryImage?->path);
@endphp
<article class="store-product-card wh-product-card" data-product-id="{{ $product->id }}">
    <a href="{{ route('store.product', $product->slug) }}" class="store-product-card-link" data-analytics-item="{{ $product->id }}" data-category-id="{{ $product->category_id }}">
        <div class="wh-product-picture">
            @if($primaryImage)
                <img src="{{ Storage::disk('public')->url($primaryImage->path) }}" alt="{{ $primaryImage->alt_text ?: $product->name }}" loading="lazy" width="500" height="500" @if($framing) class="{{ $framing['class'] }}" style="{{ $framing['style'] }}" @endif>
            @else
                <div class="wh-product-no-image"><x-heroicon-o-photo class="size-10" aria-hidden="true" /><span>Imagem não disponível</span></div>
            @endif
            @if($product->has_promotion)<span class="store-discount">-{{ $product->discount_percentage }}%</span>@endif
        </div>
        <div class="wh-product-info">
            <span class="wh-product-category">{{ $product->category->name }}</span>
            <h3>{{ $product->name }}</h3>
            <div class="wh-product-availability"><x-store.availability-badge :availability="$product->availability" :dispatch-on="$product->preorder_dispatch_on" /></div>
            <x-store.price :product="$product" />
            <span class="wh-product-detail-link">Ver detalhes <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></span>
        </div>
    </a>
</article>
