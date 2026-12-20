<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Domain\Analytics\Models\AnalyticsCampaign;
use App\Domain\Analytics\Models\AnalyticsCampaignLink;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class GenerateAnalyticsCampaignLinkAction
{
    private const PLACEMENTS = [
        'instagram' => ['stories' => 'social', 'feed' => 'social', 'reels' => 'social', 'bio' => 'social'],
        'facebook' => ['publicacao' => 'social', 'stories' => 'social', 'grupo' => 'social'],
        'whatsapp' => ['status' => 'messaging', 'grupo' => 'messaging', 'mensagem' => 'messaging'],
        'tiktok' => ['video' => 'social', 'bio' => 'social'],
        'youtube' => ['descricao-video' => 'social', 'shorts' => 'social'],
        'email' => ['newsletter' => 'email', 'mensagem' => 'email'],
        'telegram' => ['postagem' => 'messaging'],
        'sites-parceiros' => ['artigo' => 'referral', 'banner' => 'referral'],
        'outro' => ['divulgacao' => 'referral'],
    ];

    public function execute(AnalyticsCampaign $campaign, array $data): AnalyticsCampaignLink
    {
        $destination = $this->destination($data);
        [$source, $medium] = $this->channel((string) $data['channel'], (string) $data['placement'], (string) ($data['custom_channel'] ?? ''));
        $content = filled($data['content'] ?? null) ? trim((string) $data['content']) : (string) $data['placement'];
        $content = mb_substr($content, 0, 80);
        if (! preg_match('/\A[\pL\pM0-9 _.-]{1,80}\z/u', $content) || strlen((string) preg_replace('/\D/', '', $content)) >= 8) {
            throw ValidationException::withMessages(['data.content' => 'Use letras, espaços, hífen, ponto ou sublinhado no conteúdo; evite sequências longas de números.']);
        }
        $normalizedDestination = $this->withoutUtm($destination);
        $sameDimensionsExist = $campaign->links()->where('utm_source', $source)->where('utm_medium', $medium)
            ->where(function ($query) use ($content): void {
                $query->where('utm_content', $content)->orWhere('utm_content', 'like', $content.'-%');
            })->get(['destination_url'])->contains(fn (AnalyticsCampaignLink $link): bool => $this->withoutUtm($link->destination_url) !== $normalizedDestination);
        if ($sameDimensionsExist) {
            $suffix = substr(strtr(substr(hash('sha256', $normalizedDestination), 0, 7), '0123456789abcdef', 'abcdefghijklmnop'), 0, 7);
            $content = mb_substr($content, 0, 72).'-'.$suffix;
        }
        $url = $this->withUtm($destination, [
            'utm_source' => $source,
            'utm_medium' => $medium,
            'utm_campaign' => $campaign->identifier,
            'utm_content' => $content,
        ]);
        $labelChannel = $data['channel'] === 'outro' ? trim((string) $data['custom_channel']) : (string) $data['channel'];
        $label = ucfirst(str_replace('-', ' ', $labelChannel)).' · '.ucfirst(str_replace('-', ' ', (string) $data['placement']));

        return $campaign->links()->firstOrCreate([
            'link_hash' => hash('sha256', $url),
        ], ['destination_url' => $url, 'utm_source' => $source, 'utm_medium' => $medium,
            'utm_content' => $content, 'label' => mb_substr($label, 0, 120), 'status' => 'active']);
    }

    private function destination(array $data): string
    {
        $path = match ($data['destination_type']) {
            'home' => route('home', absolute: false),
            'product' => route('store.product', Product::query()->where('is_active', true)->findOrFail((int) $data['product_id'])->slug, absolute: false),
            'category' => '/produtos?categoria='.rawurlencode((string) Category::query()->where('is_active', true)->findOrFail((int) $data['category_id'])->slug),
            'about' => route('store.about', absolute: false),
            'exchange' => route('store.exchanges', absolute: false),
            'privacy' => route('store.privacy', absolute: false),
            'catalog' => route('store.products', absolute: false),
            'custom' => trim((string) ($data['custom_url'] ?? '')),
            default => throw ValidationException::withMessages(['data.destination_type' => 'Escolha uma página pública da loja.']),
        };

        return $this->validatedPublicUrl($path);
    }

    private function validatedPublicUrl(string $value): string
    {
        $parts = parse_url($value);
        if (! is_array($parts) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw ValidationException::withMessages(['data.custom_url' => 'Informe uma URL pública válida da loja.']);
        }
        $configured = parse_url((string) config('app.url'));
        $canonicalHost = strtolower((string) ($configured['host'] ?? request()->getHost()));
        $host = strtolower((string) ($parts['host'] ?? $canonicalHost));
        $allowed = [$canonicalHost];
        if (! in_array($host, $allowed, true) || (isset($parts['scheme']) && ! in_array(strtolower($parts['scheme']), ['http', 'https'], true))) {
            throw ValidationException::withMessages(['data.custom_url' => 'A URL deve pertencer ao domínio público desta loja.']);
        }
        $path = (string) ($parts['path'] ?? '/');
        if (! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\x00-\x20]/', $path)) {
            throw ValidationException::withMessages(['data.custom_url' => 'A URL informada não é segura.']);
        }
        $query = (string) ($parts['query'] ?? '');
        parse_str($query, $queryParameters);
        foreach (array_keys($queryParameters) as $key) {
            if (preg_match('/token|password|secret|email|cpf|cnpj|phone|session|signature|api[_-]?key|authorization/i', (string) $key)) {
                throw ValidationException::withMessages(['data.custom_url' => 'Remova informações pessoais ou códigos de acesso da URL.']);
            }
        }
        if (strlen($query) > 1800) {
            throw ValidationException::withMessages(['data.custom_url' => 'A URL personalizada é muito longa.']);
        }

        $scheme = strtolower((string) ($configured['scheme'] ?? request()->getScheme()));
        $port = isset($configured['port']) ? ':'.$configured['port'] : '';

        return $scheme.'://'.$canonicalHost.$port.$path.($query !== '' ? '?'.$query : '');
    }

    private function channel(string $channel, string $placement, string $customChannel = ''): array
    {
        if (! isset(self::PLACEMENTS[$channel][$placement])) {
            throw ValidationException::withMessages(['data.placement' => 'Escolha um formato de divulgação válido para o canal.']);
        }
        if ($channel === 'outro') {
            $source = Str::slug(trim($customChannel));
            if ($source === '' || strlen($source) > 80) {
                throw ValidationException::withMessages(['data.custom_channel' => 'Informe o nome do canal personalizado.']);
            }

            return [$source, self::PLACEMENTS[$channel][$placement]];
        }

        return [$channel, self::PLACEMENTS[$channel][$placement]];
    }

    private function withUtm(string $url, array $utm): string
    {
        $parts = parse_url($url);
        parse_str((string) ($parts['query'] ?? ''), $query);
        foreach (array_keys($query) as $key) {
            if (str_starts_with(strtolower((string) $key), 'utm_')) {
                unset($query[$key]);
            }
        }
        foreach ($utm as $key => $value) {
            $query[$key] = $value;
        }
        $authority = (string) ($parts['host'] ?? parse_url((string) config('app.url'), PHP_URL_HOST) ?? request()->getHost());
        if (isset($parts['port'])) {
            $authority .= ':'.$parts['port'];
        }
        $scheme = (string) ($parts['scheme'] ?? request()->getScheme());
        $base = $scheme.'://'.$authority.(string) ($parts['path'] ?? '/');

        return $base.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function withoutUtm(string $url): string
    {
        $parts = parse_url($url);
        parse_str((string) ($parts['query'] ?? ''), $query);
        foreach (array_keys($query) as $key) {
            if (str_starts_with(strtolower((string) $key), 'utm_')) {
                unset($query[$key]);
            }
        }
        $base = strtolower((string) ($parts['scheme'] ?? parse_url((string) config('app.url'), PHP_URL_SCHEME))).'://'
            .strtolower((string) ($parts['host'] ?? parse_url((string) config('app.url'), PHP_URL_HOST)))
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .(string) ($parts['path'] ?? '/');

        return $base.($query !== [] ? '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
    }
}
