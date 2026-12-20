<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Infrastructure\Analytics\CloudflareLocation;
use Illuminate\Http\Request;

final class AnalyticsAcquisition
{
    public function resolve(Request $request, array $input): array
    {
        $result = [];
        foreach (['source', 'medium', 'campaign', 'content', 'term'] as $part) {
            $key = 'utm_'.$part;
            $raw = $input[$key] ?? $request->query($key);
            $value = is_scalar($raw) ? trim((string) $raw) : '';
            $result[$key] = preg_match('/\A[\pL\pM0-9 _.-]{1,80}\z/u', $value)
                && strlen(preg_replace('/\D/', '', $value)) < 8 ? $value : null;
        }

        $referrer = $input['referrer_domain'] ?? $this->referrerFromRequest($request);
        $referrer = is_string($referrer) ? strtolower(trim($referrer)) : '';
        $host = preg_replace('/^www\./', '', strtolower($request->getHost()));
        $referrer = filter_var($referrer, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) && str_contains($referrer, '.')
            && ! filter_var($referrer, FILTER_VALIDATE_IP) && preg_replace('/^www\./', '', $referrer) !== $host ? $referrer : null;
        $search = $referrer && preg_match('/(^|\.)(google\.[a-z]{2,3}(?:\.[a-z]{2,3})?|bing\.com|duckduckgo\.com|yahoo\.com|search\.yahoo\.com)$/', $referrer);
        $social = $referrer && preg_match('/(^|\.)(facebook\.com|instagram\.com|tiktok\.com|linkedin\.com|youtube\.com|pinterest\.com|x\.com)$/', $referrer);
        $medium = strtolower($result['utm_medium'] ?? '');
        $result['referrer_domain'] = $referrer;
        $result['traffic_source'] = match (true) {
            in_array($medium, ['email', 'e-mail', 'newsletter'], true) => 'email',
            in_array($medium, ['cpc', 'ppc', 'paid_search', 'paid'], true) => $search || $medium === 'paid_search' ? 'paid_search' : 'paid_campaign',
            in_array($medium, ['paid_social', 'display', 'cpm'], true) => 'paid_campaign',
            $medium === 'messaging' => 'messaging',
            $medium === 'referral' => 'referral',
            $social || $medium === 'social' => 'social',
            $search || $medium === 'organic' => 'organic_search',
            $referrer !== null => 'referral',
            $result['utm_source'] !== null || $medium !== '' => 'other',
            default => 'direct_unknown',
        };

        $ua = (string) $request->userAgent();
        $result['device_type'] = match (true) {
            preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua) === 1 => 'tablet',
            preg_match('/Mobile|iPhone/i', $ua) === 1 => 'mobile',
            preg_match('/Windows NT|Macintosh|X11|CrOS/i', $ua) === 1 => 'desktop',
            default => null,
        };
        foreach (['browser' => ['Edge' => 'Edg', 'Opera' => 'OPR', 'Samsung' => 'SamsungBrowser', 'Firefox' => 'Firefox|FxiOS', 'Chrome' => 'Chrome|CriOS', 'Safari' => 'Safari'],
            'operating_system' => ['Android' => 'Android', 'iOS' => 'iPhone|iPad', 'Windows' => 'Windows', 'ChromeOS' => 'CrOS', 'macOS' => 'Macintosh', 'Linux' => 'Linux']] as $key => $options) {
            $result[$key] = null;
            foreach ($options as $label => $pattern) {
                if (preg_match('/'.$pattern.'/i', $ua)) {
                    $result[$key] = $label;
                    break;
                }
            }
        }

        return $result + app(CloudflareLocation::class)->resolve($request);
    }

    private function referrerFromRequest(Request $request): ?string
    {
        $referer = $request->headers->get('Referer');
        if (! is_string($referer) || $referer === '') {
            return null;
        }
        $host = parse_url($referer, PHP_URL_HOST);

        return is_string($host) ? $host : null;
    }
}
