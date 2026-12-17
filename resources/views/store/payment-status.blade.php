<x-store.layout title="Situação do pagamento">
    <div class="store-container py-12 pb-20">
        <section class="mx-auto max-w-2xl rounded-xl border border-store-border bg-white p-6 sm:p-8">
            <h1 class="store-title">Pagamento do pedido {{ $order->number }}</h1>
            @if($order->preorder_review_payment_id !== null)
                <x-store.preorder-payment-review />
            @else
                <x-store.payment-card :order="$order" :state="$state" class="store-payment-card--plain mt-4" />
                @if($order->status !== \App\Domain\Order\Enums\OrderStatus::CANCELLED)
                    <x-store.preorder-dispatch :date="$order->preorder_dispatch_on" combined class="mt-4" />
                @endif
            @endif
            <div class="mt-6 flex flex-wrap gap-3"><a class="store-button-secondary" href="{{ route('store.order.payment-status', $order->number) }}">Atualizar situação</a><a class="store-button" href="{{ route('store.products') }}">Continuar comprando</a></div>
        </section>
    </div>
</x-store.layout>
