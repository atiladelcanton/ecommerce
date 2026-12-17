@props(['order', 'state'])

@php
    $messageClass = match ($state->messageLevel) {
        'success' => 'store-payment-card-message--success',
        'error' => 'store-payment-card-message--error',
        'warning' => 'store-payment-card-message--warning',
        default => 'store-payment-card-message--info',
    };
    $noticeLevel = session('payment_notice_level', 'info');
    $noticeClass = match ($noticeLevel) {
        'success' => 'store-payment-card-message--success',
        'error' => 'store-payment-card-message--error',
        'warning' => 'store-payment-card-message--warning',
        default => 'store-payment-card-message--info',
    };
@endphp

<section {{ $attributes->class('store-account-card store-payment-card') }} aria-label="Pagamento do pedido {{ $order->number }}">
    <div class="store-payment-card-head">
        <h2 class="font-semibold">Pagamento</h2>
        <span class="store-payment-status store-payment-status--{{ $state->status->value }}">{{ $state->statusLabel }}</span>
    </div>

    <dl class="store-payment-card-details">
        <div>
            <dt>Total do pedido</dt>
            <dd class="font-semibold">{{ \App\Support\BrazilianMoney::display($state->totalCents) }}</dd>
        </div>
        @if($state->amountDueCents > 0)
            <div>
                <dt>Valor a pagar</dt>
                <dd class="font-semibold">{{ \App\Support\BrazilianMoney::display($state->amountDueCents) }}</dd>
            </div>
        @endif
        @if($state->methodLabel)
            <div>
                <dt>Forma de pagamento</dt>
                <dd>{{ $state->methodLabel }}</dd>
            </div>
        @endif
        @if($state->expiresAt)
            <div>
                <dt>Cobrança válida até</dt>
                <dd>{{ $state->expiresAt->format('d/m/Y H:i') }}</dd>
            </div>
        @endif
    </dl>

    @if($state->message)
        <p class="store-payment-card-message {{ $messageClass }}" role="status">{{ $state->message }}</p>
    @endif

    @if($errors->any())
        <p class="store-payment-card-message store-payment-card-message--error" role="alert">{{ $errors->first() }}</p>
    @endif

    @if(session('payment_notice'))
        <p class="store-payment-card-message {{ $noticeClass }}" role="status">{{ session('payment_notice') }}</p>
    @endif

    @if($state->canPay)
        <form method="POST" action="{{ route('store.order.payment-retry', $order->number) }}" class="store-payment-card-action">
            @csrf
            <button type="submit" class="store-button">Pagar pedido</button>
        </form>
    @endif

    @if($state->isDemo)
        <p class="store-payment-provider">Pagamento simulado no ambiente de demonstração.</p>
    @elseif($state->providerLabel)
        <p class="store-payment-provider">Pagamento seguro via {{ $state->providerLabel }}.</p>
    @endif
</section>
