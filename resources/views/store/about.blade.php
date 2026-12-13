@php
    use App\Support\Catalog\ProductDescription;
    use App\Support\Storefront\StoreBrand;

    $about = is_array($content ?? null) ? $content : [];
    $richContent = $page ? ProductDescription::html($page->content) : '';
    $title = trim((string) ($page?->title ?? '')) ?: (trim((string) ($about['title'] ?? '')) ?: 'Quem Somos');
    $seoTitle = trim((string) ($page?->seo_title ?? '')) ?: $title;
    $seoDescription = trim((string) ($page?->seo_description ?? ''))
        ?: 'Conheça '.StoreBrand::currentName().' e os produtos disponíveis na loja.';
@endphp

<x-store.layout :title="$seoTitle" :description="$seoDescription" :canonical="route('store.about')">
    <div class="store-container store-institutional-page">
        <x-store.breadcrumb :items="[['label' => 'Quem Somos']]" />
        <section class="store-institutional-intro">
            <p class="store-eyebrow">{{ StoreBrand::currentName() }}</p>
            <h1>{{ $title }}</h1>
            @if($richContent === '' && filled($about['introduction'] ?? null))
                <p>{{ $about['introduction'] }}</p>
            @endif
        </section>

        @if($richContent !== '')
            <div class="store-institutional-rich saba-blog-content">{!! $richContent !!}</div>
        @else
            <div class="store-institutional-grid">
                @foreach((array) ($about['sections'] ?? []) as $section)
                    <section class="store-institutional-card">
                        <h2>{{ $section['title'] }}</h2>
                        <p>{{ $section['text'] }}</p>
                    </section>
                @endforeach
            </div>
        @endif

        <div class="store-institutional-actions">
            <a class="store-button" href="{{ route('store.products') }}">Conhecer o catálogo <x-heroicon-o-arrow-right class="size-4" /></a>
            <a class="store-text-link" href="{{ route('store.contact') }}">Fale com {{ StoreBrand::currentName() }} →</a>
        </div>
    </div>
</x-store.layout>
