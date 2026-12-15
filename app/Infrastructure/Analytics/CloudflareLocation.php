<?php

declare(strict_types=1);

namespace App\Infrastructure\Analytics;

use App\Support\Analytics\AnalyticsSettings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

final class CloudflareLocation
{
    // Official Cloudflare lists: https://www.cloudflare.com/ips/
    private const CIDRS = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public function resolve(Request $request): array
    {
        if (AnalyticsSettings::geolocationProvider() !== 'cloudflare') {
            return [];
        }

        $secret = config('analytics.cloudflare_secret');
        $peer = $request->server('REMOTE_ADDR');
        $trusted = (is_string($secret) && $secret !== '' && hash_equals($secret, (string) $request->header('X-Analytics-Origin')))
            || (config('analytics.cloudflare_direct_peer') && is_string($peer) && IpUtils::checkIp($peer, self::CIDRS));
        $country = strtoupper((string) $request->header('CF-IPCountry'));
        if (! $trusted || ! preg_match('/\A[A-Z]{2}\z/D', $country) || in_array($country, ['XX', 'T1'], true)) {
            return [];
        }

        return [
            'country_code' => $country,
            'region_code' => $this->clean($request->header('CF-Region-Code'), 12),
            'region_name' => $this->clean($request->header('CF-Region'), 80),
            'city' => $this->clean($request->header('CF-IPCity'), 80),
        ];
    }

    private function clean(?string $value, int $limit): ?string
    {
        $value = trim((string) $value);

        return mb_strlen($value) <= $limit && preg_match("/\\A[\\pL\\pM0-9 .'-]+\\z/u", $value) ? $value : null;
    }
}
