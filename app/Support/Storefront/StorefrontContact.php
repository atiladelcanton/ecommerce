<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use App\Domain\Settings\Models\StoreSetting;

final class StorefrontContact
{
    private function __construct(private readonly ?StoreSetting $settings) {}

    public static function from(?StoreSetting $settings): self
    {
        return new self($settings);
    }

    public function phone(): ?string
    {
        return $this->visible('show_phone') ? $this->filled($this->settings?->phone) : null;
    }

    public function phoneUrl(): ?string
    {
        $phone = $this->phone();
        $digits = preg_replace('/[^+0-9]/', '', $phone ?? '');

        return $digits !== '' ? 'tel:'.$digits : null;
    }

    public function whatsapp(): ?string
    {
        return $this->visible('show_whatsapp') ? $this->filled($this->settings?->whatsapp) : null;
    }

    public function whatsappUrl(): ?string
    {
        return $this->visible('show_whatsapp') ? Links::whatsapp($this->settings?->whatsapp) : null;
    }

    public function email(): ?string
    {
        return $this->visible('show_email') ? $this->filled($this->settings?->email) : null;
    }

    /** @return list<string> */
    public function addressLines(): array
    {
        if (! $this->visible('show_address')) {
            return [];
        }
        $hasValue = static fn (?string $value): bool => $value !== null && trim($value) !== '';
        $settings = $this->settings;

        return array_values(array_filter([
            implode(', ', array_filter([$settings?->street, $settings?->number], $hasValue)),
            $settings?->complement,
            $settings?->neighborhood,
            implode(' / ', array_filter([$settings?->city, $settings?->state], $hasValue)),
            $settings?->zip_code ? 'CEP '.$settings->zip_code : null,
        ], $hasValue));
    }

    public function cityLine(): ?string
    {
        if (! $this->visible('show_address')) {
            return null;
        }
        $city = $this->filled($this->settings?->city);
        $state = $this->filled($this->settings?->state);

        return $city === null ? null : $city.($state !== null ? ' / '.$state : '');
    }

    public function cnpj(): ?string
    {
        return $this->visible('show_cnpj') ? $this->filled($this->settings?->cnpj) : null;
    }

    /** @return array<string, string> */
    public function socialLinks(): array
    {
        if (! $this->visible('show_social_links')) {
            return [];
        }
        $links = [];
        foreach (['instagram_url' => 'Instagram', 'facebook_url' => 'Facebook', 'youtube_url' => 'YouTube'] as $field => $label) {
            $url = $this->filled($this->settings?->{$field} ?? null);
            if ($url !== null) {
                $links[$label] = $url;
            }
        }

        return $links;
    }

    public function hasChannels(): bool
    {
        return $this->phoneUrl() !== null
            || $this->whatsappUrl() !== null
            || $this->email() !== null
            || $this->addressLines() !== [];
    }

    private function visible(string $field): bool
    {
        return (bool) ($this->settings?->{$field} ?? true);
    }

    private function filled(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
