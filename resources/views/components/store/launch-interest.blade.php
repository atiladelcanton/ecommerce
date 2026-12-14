@props(['product'])

<section id="avise-me" class="space-y-3" aria-labelledby="launch-interest-title">
    <h2 id="launch-interest-title" class="font-semibold">Avise-me no lançamento</h2>
    @if(session('launch_interest_received'))
        <dialog
            x-data
            x-init="$el.showModal()"
            aria-labelledby="launch-interest-confirmation-title"
            aria-describedby="launch-interest-confirmation-message"
            class="store-launch-confirmation"
        >
            <h2 id="launch-interest-confirmation-title">Solicitação recebida</h2>
            <p id="launch-interest-confirmation-message">
                O aviso não reserva unidades. Se quiser cancelar antes do envio, <a class="store-text-link" href="{{ route('store.contact') }}">entre em contato com a loja</a>.
            </p>
            <form method="dialog">
                <button type="submit" class="store-button" autofocus>Entendi</button>
            </form>
        </dialog>
    @endif
    <form method="post" action="{{ route('store.launch-interest', $product->slug) }}" class="space-y-3">
        @csrf
        <label class="block">Nome (opcional)<input name="name" autocomplete="name" maxlength="255" value="{{ is_string(old('name')) ? old('name') : '' }}" class="store-input"></label>
        @error('name')<p role="alert">{{ $message }}</p>@enderror
        <label class="block">E-mail<input name="email" type="email" autocomplete="email" maxlength="254" required value="{{ is_string(old('email')) ? old('email') : '' }}" class="store-input"></label>
        @error('email')<p role="alert">{{ $message }}</p>@enderror
        <p>Usaremos estes dados apenas para enviar o aviso deste produto. Leia a <a class="underline" href="{{ route('store.privacy') }}" target="_blank" rel="noopener">política de privacidade</a>.</p>
        <label class="block"><input type="checkbox" name="interest" value="1" required> {{ \App\Domain\Catalog\Models\LaunchInterest::CONSENT_TEXT }}</label>
        @error('interest')<p role="alert">{{ $message }}</p>@enderror
        <button type="submit" class="store-button">Solicitar aviso</button>
    </form>
</section>
