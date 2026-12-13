@php
    use App\Support\Catalog\ProductDescription;
    use App\Support\Storefront\StoreBrand;

    $richContent = $page ? ProductDescription::html($page->content) : '';
    $title = trim((string) ($page?->title ?? '')) ?: 'Política de trocas e devoluções';
    $seoTitle = trim((string) ($page?->seo_title ?? '')) ?: $title;
    $seoDescription = trim((string) ($page?->seo_description ?? ''))
        ?: 'Consulte as condições de troca e devolução de '.StoreBrand::currentName().'.';
@endphp

<x-store.layout :title="$seoTitle" :description="$seoDescription" :canonical="route('store.exchanges')">
    <div class="store-container store-institutional-page">
        <x-store.breadcrumb :items="[['label' => 'Política de trocas e devoluções']]" />
        <section class="store-institutional-intro">
            <p class="store-eyebrow">{{ StoreBrand::currentName() }}</p>
            <h1>{{ $title }}</h1>
        </section>

        @if($richContent !== '')
            <div class="store-institutional-rich saba-blog-content">{!! $richContent !!}</div>
        @else
            <div class="store-institutional-grid">
                <section class="store-institutional-card">
                    <h2>Política em preparação</h2>
                    <p>A política de trocas e devoluções ainda não foi publicada pela loja. Enquanto isso, fale com o atendimento para conhecer as condições aplicáveis ao seu pedido.</p>
                </section>
            </div>
        @endif

        <div class="store-institutional-actions">
            <a class="store-button" href="{{ route('store.products') }}">Conhecer o catálogo <x-heroicon-o-arrow-right class="size-4" /></a>
            <a class="store-text-link" href="{{ route('store.contact') }}">Fale com {{ StoreBrand::currentName() }} →</a>
        </div>
    </div>
</x-store.layout>
