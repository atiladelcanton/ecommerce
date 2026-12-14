@php
    use App\Support\Catalog\ProductDescription;
    use App\Support\Storefront\StoreBrand;

    $richContent = $page ? ProductDescription::html($page->content) : '';
    $title = trim((string) ($page?->title ?? '')) ?: 'Política de privacidade';
    $seoTitle = trim((string) ($page?->seo_title ?? '')) ?: $title;
    $seoDescription = trim((string) ($page?->seo_description ?? ''))
        ?: 'Consulte como '.StoreBrand::currentName().' trata dados pessoais, cookies e canais de privacidade.';
    $lastUpdatedAt = $page?->updated_at?->timezone(config('app.timezone'))->format('d/m/Y');
@endphp

<x-store.layout :title="$seoTitle" :description="$seoDescription" :canonical="route('store.privacy')">
    <div class="store-container store-institutional-page">
        <x-store.breadcrumb :items="[['label' => 'Política de privacidade']]" />
        <section class="store-institutional-intro">
            <p class="store-eyebrow">{{ StoreBrand::currentName() }}</p>
            <h1>{{ $title }}</h1>
            @if($lastUpdatedAt)
                <p>Última atualização: {{ $lastUpdatedAt }}.</p>
            @endif
        </section>

        @if($richContent !== '')
            <div class="store-institutional-rich saba-blog-content" id="cookies">{!! $richContent !!}</div>
        @else
            <div class="store-institutional-grid">
                <section class="store-institutional-card" id="cookies">
                    <h2>Política em preparação</h2>
                    <p>A política de privacidade ainda não foi publicada pela loja. A pendência de configuração administrativa foi registrada e o texto definitivo deve ser aprovado pelo responsável pelo tratamento de dados.</p>
                    <p>Enquanto isso, fale com o atendimento para conhecer como seus dados são utilizados ou para exercer seus direitos.</p>
                </section>
            </div>
        @endif

        <div class="store-institutional-actions">
            <a class="store-button" href="{{ route('store.contact') }}">Falar com {{ StoreBrand::currentName() }} <x-heroicon-o-arrow-right class="size-4" /></a>
            <a class="store-text-link" href="{{ route('store.products') }}">Voltar ao catálogo →</a>
        </div>
    </div>
</x-store.layout>
