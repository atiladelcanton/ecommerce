@php
    use App\Support\Consent\CookieConsent;

    $consentSettings = CookieConsent::settings();
    $preferences = CookieConsent::current();
    $title = trim((string) ($consentSettings?->cookie_notice_title ?? '')) ?: CookieConsent::defaultTitle();
    $message = trim((string) ($consentSettings?->cookie_notice_message ?? '')) ?: CookieConsent::defaultMessage();
    $categoriesInfo = trim((string) ($consentSettings?->cookie_notice_categories ?? '')) ?: CookieConsent::defaultCategoriesInfo();
    $categories = CookieConsent::enabledCategories();
    $optionalCategories = CookieConsent::optionalCategories();
    $hasOptional = $optionalCategories !== [];
    $accepted = $preferences['accepted'] ?? [];
    $decidedAt = isset($preferences['decided_at'])
        ? \Carbon\CarbonImmutable::parse($preferences['decided_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i')
        : null;
@endphp

<section
    class="store-cookie-consent"
    data-cookie-consent
    data-cookie-version="{{ CookieConsent::version() }}"
    data-cookie-accepted="{{ json_encode($accepted) }}"
    @if(array_key_exists('analytics', $optionalCategories)) data-cookie-analytics-option @endif
    aria-labelledby="cookie-consent-title"
    @if($preferences) hidden @endif
>
    <div class="store-cookie-consent-card">
        <div class="store-cookie-consent-copy">
            <p class="store-eyebrow">Privacidade</p>
            <h2 id="cookie-consent-title" tabindex="-1" data-cookie-consent-heading>{{ $title }}</h2>
            <p class="store-cookie-consent-message">{!! nl2br(e($message)) !!}</p>
            <p class="store-cookie-consent-links">
                <a class="store-text-link" href="{{ route('store.privacy') }}" target="_blank" rel="noopener noreferrer">Política de privacidade</a>
            </p>
            <details class="store-cookie-consent-details">
                <summary>O que usamos nesta loja</summary>
                <ul>
                    @foreach($categories as $key => $category)
                        <li><strong>{{ $category['label'] }}:</strong> {{ $category['description'] }}</li>
                    @endforeach
                </ul>
                <p>{!! nl2br(e($categoriesInfo)) !!}</p>
            </details>
            <p class="store-cookie-consent-status" data-cookie-consent-status role="status" aria-live="polite">
                @if($decidedAt)
                    Ciência registrada em {{ $decidedAt }}.
                @endif
            </p>
        </div>

        <form method="POST" action="{{ route('store.cookie-consent') }}" class="store-cookie-consent-actions" data-cookie-consent-form>
            @csrf
            <input type="hidden" name="version" value="{{ CookieConsent::version() }}">

            @if($hasOptional)
                <div class="store-cookie-consent-options" data-cookie-consent-options hidden>
                    @foreach($optionalCategories as $key => $category)
                        <label class="store-cookie-consent-option">
                            <input type="checkbox" name="categories[]" value="{{ $key }}" @checked(in_array($key, $accepted, true))>
                            <span><strong>{{ $category['label'] }}</strong><small>{{ $category['description'] }}</small></span>
                        </label>
                    @endforeach
                </div>
                <div class="store-cookie-consent-buttons">
                    <button type="submit" name="action" value="accept_optional" class="store-button">Aceitar todos</button>
                    <button type="submit" name="action" value="reject_optional" class="store-button">Rejeitar opcionais</button>
                    <button type="button" class="store-text-link" data-cookie-consent-customize>Personalizar preferências</button>
                    <button type="submit" name="action" value="save_preferences" class="store-button" data-cookie-consent-save hidden>Salvar preferências</button>
                </div>
            @else
                <div class="store-cookie-consent-buttons">
                    <button type="submit" name="action" value="acknowledge" class="store-button">Entendi</button>
                </div>
            @endif
        </form>
    </div>
</section>
