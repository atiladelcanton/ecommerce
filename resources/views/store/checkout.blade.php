<x-store.layout title="Checkout">
    <div class="store-container py-8 pb-20">
        <x-store.breadcrumb :items="[['label' => 'Carrinho', 'url' => route('store.cart')], ['label' => 'Checkout']]" />
        <h1 class="store-title mt-4 mb-3">Finalizar pedido</h1>
        <p class="mb-8 text-sm text-store-muted">Antes de concluir, consulte a <a class="store-text-link" href="{{ route('store.exchanges') }}" target="_blank" rel="noopener noreferrer">Política de trocas e devoluções</a> e a <a class="store-text-link" href="{{ route('store.privacy') }}" target="_blank" rel="noopener noreferrer">Política de privacidade</a>.</p>
        <livewire:store.checkout-page />
    </div>
</x-store.layout>
