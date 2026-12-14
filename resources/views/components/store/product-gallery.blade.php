@props(['product'])
<div class="product-detail-gallery" x-data="productGallery({{ $product->images->count() }})" role="region" aria-label="Fotos de {{ $product->name }}">
    <div class="product-detail-gallery-stage">
        @if($product->images->isNotEmpty())
            <button type="button" class="product-detail-gallery-trigger" x-ref="trigger" aria-label="Ampliar foto de {{ $product->name }}" aria-haspopup="dialog"
                @click="open($event)" @pointermove="preview($event)" @pointerleave="hover = null">
                @foreach($product->images as $image)
                    <img data-gallery-photo x-show="selected === {{ $loop->index }}" :style="(selected === {{ $loop->index }} && hover) || {}"
                        @if(!$loop->first) x-cloak loading="lazy" @else fetchpriority="high" @endif src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" width="800" height="800" class="size-full object-contain">
                @endforeach
                <span class="product-gallery-zoom-indicator" aria-hidden="true"><x-heroicon-o-magnifying-glass-plus class="size-5" /></span>
            </button>
        @else
            <div class="h-full flex flex-col items-center justify-center gap-4 text-store-muted"><x-heroicon-o-photo class="size-16 opacity-40" /><span>Imagem não disponível</span></div>
        @endif
    </div>
    @if($product->images->count() > 1)
        <div class="product-detail-thumbnails" aria-label="Miniaturas do produto">
            @foreach($product->images as $image)
                <button type="button" class="product-detail-thumbnail" :aria-pressed="selected === {{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" @click="select({{ $loop->index }})" aria-label="Ver foto {{ $loop->iteration }} de {{ $product->name }}">
                    <img src="{{ Storage::disk('public')->url($image->path) }}" alt="" width="88" height="88" class="size-full object-contain" loading="lazy">
                </button>
            @endforeach
        </div>
    @endif
    @if($product->images->isNotEmpty())
        <dialog class="product-gallery-lightbox" x-ref="dialog" aria-label="Fotos ampliadas de {{ $product->name }}" @close="closed()" @keydown="key($event)" @click.self="outside()">
            <div class="product-gallery-lightbox-layout">
                <div class="product-gallery-toolbar" @touchend="tapControl($event)">
                    <span class="product-gallery-counter" aria-live="polite">Foto <span x-text="selected + 1">1</span> de {{ $product->images->count() }}</span>
                    <button type="button" @click="$refs.dialog.close()" aria-label="Fechar visualizador" autofocus><x-heroicon-o-x-mark class="size-6" /></button>
                </div>
                <div class="product-gallery-viewer" x-ref="viewer" :class="{ 'is-zoomed': scale > 1 }"
                    @click.self="outside()" @pointerdown="pointerDown($event)" @pointermove="pointerMove($event)" @pointerup="pointerEnd($event)"
                    @pointercancel="pointerEnd($event)" @lostpointercapture="pointerEnd($event)">
                    <img x-ref="expanded" x-show="frame && !failed" :src="source" :alt="caption" :style="imageStyle" draggable="false"
                        @load="measure()" x-on:error="failed = true">
                    <span x-show="failed" role="status">Imagem não disponível</span>
                </div>
                <div class="product-gallery-toolbar" aria-label="Controles da galeria" @touchend="tapControl($event)">
                    @if($product->images->count() > 1)
                        <button type="button" @click="next(-1)" aria-label="Foto anterior"><x-heroicon-o-chevron-left class="size-6" /></button>
                    @endif
                    <button type="button" @click="zoom(scale - .5)" :disabled="scale <= 1" aria-label="Reduzir ampliação"><x-heroicon-o-minus class="size-5" /></button>
                    <output class="product-gallery-counter" aria-label="Nível de ampliação" x-text="`${Math.round(scale * 100)}%`">100%</output>
                    <button type="button" @click="zoom(scale + .5)" :disabled="scale >= maxZoom" aria-label="Aumentar ampliação"><x-heroicon-o-plus class="size-5" /></button>
                    @if($product->images->count() > 1)
                        <button type="button" @click="next(1)" aria-label="Próxima foto"><x-heroicon-o-chevron-right class="size-6" /></button>
                    @endif
                </div>
            </div>
        </dialog>
    @endif
</div>
