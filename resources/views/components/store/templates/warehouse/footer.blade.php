@props(['settings', 'contact', 'storeName', 'whatsappUrl', 'logoUrl' => null])
@php($contactChannels = $contact->hasChannels())
<footer class="wh-footer">
    <div class="store-container wh-footer-grid">
        <div class="wh-footer-brand">@if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $storeName }}" width="160" height="56">@else<span class="store-brand-text store-brand-text--footer">{{ $storeName }}</span>@endif<p>Um catálogo completo para encontrar os produtos que você procura.</p></div>
        <div><h2>Institucional</h2><nav aria-label="Informações institucionais"><a href="{{ route('store.about') }}">Quem Somos</a><a href="{{ route('store.exchanges') }}">Política de trocas e devoluções</a><a href="{{ route('store.privacy') }}">Política de privacidade</a><a href="{{ route('store.privacy') }}#cookies" data-cookie-consent-open>Gerenciar cookies</a><a href="{{ route('store.contact') }}">Contato</a>@if($settings?->blog_enabled)<a href="{{ route('store.blog.index') }}">Blog</a>@endif</nav></div>
        <div><h2>Minha conta</h2><nav aria-label="Conta e compras"><a href="{{ route('store.products') }}">Comprar produtos</a><a href="{{ route('store.products', ['promocao' => 1]) }}">Ofertas</a><a href="{{ auth('customer')->check() ? route('customer.dashboard') : route('customer.login') }}">Minha conta</a><a href="{{ route('store.cart') }}">Meu carrinho</a></nav></div>
        @if($contactChannels)
            <div><h2>Atendimento</h2><div class="wh-footer-links">
                @if($contact->phoneUrl())<a href="{{ $contact->phoneUrl() }}">{{ $contact->phone() }}</a>@endif
                @if($contact->email())<a href="mailto:{{ $contact->email() }}">{{ $contact->email() }}</a>@endif
                @if($whatsappUrl)<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>@endif
                @if($contact->cityLine())<span>{{ $contact->cityLine() }}</span>@endif
            </div></div>
        @endif
    </div>
    <div class="store-container wh-footer-bottom"><span>© {{ date('Y') }} {{ $storeName }}. Todos os direitos reservados.</span>@if($contact->cnpj())<span>CNPJ {{ $contact->cnpj() }}</span>@endif</div>
</footer>
