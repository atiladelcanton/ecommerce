@props(['template', 'settings', 'contact', 'storeName', 'whatsappUrl', 'logoUrl' => null])
@php($contactChannels = $contact->hasChannels())
@php($socialLinks = $contact->socialLinks())
<footer class="ct-footer">
    <div class="store-container ct-footer-grid">
        <div class="ct-footer-brand">
            <a href="{{ route('home') }}">@if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $storeName }}" width="160" height="56">@else<span class="store-brand-text store-brand-text--footer">{{ $storeName }}</span>@endif</a>
            <p>Encontre o que você procura. Um catálogo completo, uma compra simples.</p>
        </div>
        <div><h2>Explore</h2><nav aria-label="Menu institucional"><a href="{{ route('home') }}">Início</a><a href="{{ route('store.products') }}">Produtos</a><a href="{{ route('store.about') }}">Quem Somos</a><a href="{{ route('store.exchanges') }}">Política de trocas e devoluções</a><a href="{{ route('store.privacy') }}">Política de privacidade</a><a href="{{ route('store.privacy') }}#cookies" data-cookie-consent-open>Gerenciar cookies</a>@if($settings?->blog_enabled)<a href="{{ route('store.blog.index') }}">Blog</a>@endif</nav></div>
        <div><h2>Sua compra</h2><nav aria-label="Sua conta e compras"><a href="{{ route('store.cart') }}">Meu carrinho</a><a href="{{ auth('customer')->check() ? route('customer.dashboard') : route('customer.login') }}">Minha conta</a><a href="{{ route('store.contact') }}">Atendimento</a></nav></div>
        @if($contactChannels || $socialLinks !== [])
            <div><h2>Contato</h2><div class="ct-footer-links">
                @if($contact->phoneUrl())<a href="{{ $contact->phoneUrl() }}">{{ $contact->phone() }}</a>@endif
                @if($contact->email())<a href="mailto:{{ $contact->email() }}">{{ $contact->email() }}</a>@endif
                @if($whatsappUrl)<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>@endif
                @foreach($socialLinks as $label => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $label }} ↗</a>
                @endforeach
            </div></div>
        @endif
    </div>
    <div class="store-container ct-footer-bottom"><span>© {{ date('Y') }} {{ $storeName }}. Todos os direitos reservados.</span>@if($contact->cnpj())<span>CNPJ {{ $contact->cnpj() }}</span>@endif</div>
</footer>
