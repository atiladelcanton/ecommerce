<?php

declare(strict_types=1);

namespace App\Support\Consent;

use App\Support\Analytics\AnalyticsSettings;
use App\Domain\Settings\Models\StoreSetting;
use App\Support\Storefront\StoreBrand;
use Carbon\CarbonImmutable;
use Throwable;

final class CookieConsent
{
    public const SCHEMA = 1;

    public static function cookieName(): string
    {
        return (string) config('cookies.consent_cookie', 'saba_cookie_consent');
    }

    public static function lifetimeDays(): int
    {
        return max(1, (int) config('cookies.consent_lifetime_days', 180));
    }

    public static function settings(): ?StoreSetting
    {
        return StoreBrand::settings();
    }

    public static function version(): int
    {
        return max(1, (int) (self::settings()?->cookie_consent_version ?? 1));
    }

    /** @return array<string, array{label: string, description: string, required: bool, enabled: bool}> */
    public static function categories(): array
    {
        $configured = config('cookies.categories', []);
        $categories = [];

        foreach (is_array($configured) ? $configured : [] as $key => $category) {
            if (! is_string($key) || ! is_array($category)) {
                continue;
            }

            $required = $key === 'necessary' || (bool) ($category['required'] ?? false);
            $categories[$key] = [
                'label' => (string) ($category['label'] ?? ucfirst($key)),
                'description' => (string) ($category['description'] ?? ''),
                'required' => $required,
                'enabled' => $key === 'analytics' ? (bool) AnalyticsSettings::enabled() : ($required || (bool) ($category['enabled'] ?? false)),
            ];
        }

        return $categories;
    }

    /** @return array<string, array{label: string, description: string, required: bool, enabled: bool}> */
    public static function enabledCategories(): array
    {
        return array_filter(self::categories(), static fn (array $category): bool => $category['enabled']);
    }

    /** @return array<string, array{label: string, description: string, required: bool, enabled: bool}> */
    public static function optionalCategories(): array
    {
        return array_filter(self::enabledCategories(), static fn (array $category): bool => ! $category['required']);
    }

    /** @return array{schema: int, version: int, decided_at: string, expires_at: string, necessary: bool, accepted: list<string>} */
    public static function buildState(array $acceptedOptional = []): array
    {
        $allowed = array_keys(self::optionalCategories());
        $accepted = array_values(array_intersect($allowed, array_values(array_filter($acceptedOptional, 'is_string'))));
        $now = CarbonImmutable::now();

        return [
            'schema' => self::schema(),
            'version' => self::version(),
            'decided_at' => $now->toIso8601String(),
            'expires_at' => $now->addDays(self::lifetimeDays())->toIso8601String(),
            'necessary' => true,
            'accepted' => $accepted,
        ];
    }

    /**
     * Returns the current, valid preference or null when the visitor must decide
     * again (missing, expired, tampered, outdated version or unknown category).
     *
     * @return array{schema: int, version: int, decided_at: string, expires_at: string, necessary: bool, accepted: list<string>}|null
     */
    public static function current(): ?array
    {
        $raw = request()->cookie(self::cookieName());

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);

        if (! is_array($data)) {
            return null;
        }

        if (($data['schema'] ?? null) !== self::schema() || ($data['necessary'] ?? null) !== true) {
            return null;
        }

        if ((int) ($data['version'] ?? 0) !== self::version()) {
            return null;
        }

        try {
            $expiresAt = CarbonImmutable::parse((string) ($data['expires_at'] ?? ''));
            $decidedAt = CarbonImmutable::parse((string) ($data['decided_at'] ?? ''));
        } catch (Throwable) {
            return null;
        }

        if ($expiresAt->isPast() || $decidedAt->isFuture()) {
            return null;
        }

        $accepted = $data['accepted'] ?? [];
        if (! is_array($accepted)) {
            return null;
        }

        $allowed = array_keys(self::optionalCategories());
        $accepted = array_values(array_filter($accepted, 'is_string'));

        if (count($accepted) !== count(array_unique($accepted)) || array_diff($accepted, $allowed) !== []) {
            return null;
        }

        return [
            'schema' => self::schema(),
            'version' => self::version(),
            'decided_at' => $decidedAt->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
            'necessary' => true,
            'accepted' => $accepted,
        ];
    }

    public static function hasValidPreference(): bool
    {
        return self::current() !== null;
    }

    public static function defaultTitle(): string
    {
        return 'Cookies e privacidade';
    }

    public static function defaultMessage(): string
    {
        if (AnalyticsSettings::enabled()) {
            return 'Cookies essenciais mantêm a sessão, o carrinho e a segurança. Com sua autorização, cookies analíticos ajudam a entender o uso da loja. Você pode recusar ou alterar sua escolha a qualquer momento.';
        }

        return 'Usamos cookies estritamente necessários para manter sua sessão, o carrinho, o checkout e a segurança da loja. Nenhum cookie opcional de análise ou marketing está ativo.';
    }

    public static function defaultCategoriesInfo(): string
    {
        if (AnalyticsSettings::enabled()) {
            return 'Os cookies essenciais são obrigatórios para o funcionamento da loja. Cookies analíticos são opcionais.';
        }

        return 'São utilizados apenas cookies estritamente necessários ao funcionamento da loja. Nenhuma categoria opcional está ativa nesta instalação.';
    }

    private static function schema(): int
    {
        return AnalyticsSettings::enabled() ? 2 : self::SCHEMA;
    }
}
