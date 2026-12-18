@props(['settings', 'contact', 'storeName', 'whatsappUrl', 'logoUrl' => null])
@php($contactChannels = $contact->hasChannels())
@php($socialLinks = $contact->socialLinks())
@if($whatsappUrl)
<section class="bg-store-soft border-y border-store-border">
    <div class="store-container py-12 flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
        <div><p class="store-eyebrow">Vamos conversar</p><h2 class="store-title mt-2">Encontre os produtos certos para você.</h2><p class="mt-3 text-store-muted">Fale com {{ $storeName }} e tire suas dúvidas sobre os produtos.</p></div>
        <a class="store-button shrink-0" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Falar pelo WhatsApp <x-heroicon-o-arrow-up-right class="size-4" /></a>
    </div>
</section>
@endif
<footer class="store-container pt-16 pb-6">
    <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
        <div>@if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $storeName }}" width="160" height="56">@else<span class="store-brand-text store-brand-text--footer">{{ $storeName }}</span>@endif<p class="mt-5 max-w-xs text-sm leading-7 text-store-muted">Conheça nosso catálogo, escolha suas opções e converse com nossa equipe quando precisar.</p></div>
        <div><h2 class="font-semibold mb-5">Explore</h2><nav aria-label="Navegação do rodapé" class="flex flex-col gap-3 text-sm text-store-muted"><a href="{{ route('home') }}">Início</a><a href="{{ route('store.products') }}">Produtos</a><a href="{{ route('store.exchanges') }}">Política de trocas e devoluções</a><a href="{{ route('store.privacy') }}">Política de privacidade</a><a href="{{ route('store.privacy') }}#cookies" data-cookie-consent-open>Gerenciar cookies</a><a href="{{ route('home') }}#categorias">Categorias</a>@if($settings?->blog_enabled)<a href="{{ route('store.blog.index') }}">Blog</a>@endif</nav></div>
        @if($contactChannels)
            <div><h2 class="font-semibold mb-5">Contato</h2><div class="flex flex-col gap-3 text-sm text-store-muted">
                @if($contact->phoneUrl())<a href="{{ $contact->phoneUrl() }}">{{ $contact->phone() }}</a>@endif
                @if($whatsappUrl)<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>@endif
                @if($contact->email())<a class="break-words" href="mailto:{{ $contact->email() }}">{{ $contact->email() }}</a>@endif
                @if($contact->cityLine())<span>{{ $contact->cityLine() }}</span>@endif
            </div></div>
        @endif
        @if($socialLinks !== [])
            <div><h2 class="font-semibold mb-5">Acompanhe {{ $storeName }}</h2><div class="flex flex-col gap-3 text-sm text-store-muted">
                @foreach($socialLinks as $label => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $label }} ↗</a>
                @endforeach
            </div></div>
        @endif
    </div>
    <div class="border-t border-store-border mt-12 pt-6 text-xs text-store-muted flex flex-wrap justify-between gap-3"><span>© {{ date('Y') }} {{ $storeName }}</span>@if($contact->cnpj())<span>CNPJ {{ $contact->cnpj() }}</span>@endif</div>
</footer>
