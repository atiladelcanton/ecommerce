<?php

declare(strict_types=1);

namespace App\Infrastructure\Analytics;

use App\Actions\Analytics\AnalyticsGeolocationDiagnostic;
use App\Support\Analytics\AnalyticsSettings;
use Carbon\CarbonImmutable;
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

    private const FIELD_LIMITS = ['region_code' => 12, 'region_name' => 80, 'city' => 80];

    public function resolve(Request $request): array
    {
        $serverProvider = AnalyticsSettings::configuredGeolocationProvider();
        $adminProvider = AnalyticsSettings::adminGeolocationProvider();
        $effectiveProvider = $serverProvider === 'cloudflare' && $adminProvider === 'cloudflare' ? 'cloudflare' : 'none';

        $peer = $this->header($request, 'REMOTE_ADDR');
        $peer = $peer === null ? null : trim($peer);
        $peerPresent = $peer !== null && $peer !== '';
        $peerIsCloudflare = $peerPresent && IpUtils::checkIp($peer, self::CIDRS);
        $trustedProxies = $request->getTrustedProxies();
        $peerIsTrustedProxy = $peerPresent && $trustedProxies !== [] && IpUtils::checkIp($peer, $trustedProxies);

        $directPeerEnabled = (bool) config('analytics.cloudflare_direct_peer', true);
        $secret = config('analytics.cloudflare_secret');
        $secretConfigured = is_string($secret) && $secret !== '';
        $originHeader = $this->header($request, 'X-Analytics-Origin');
        $originHeaderPresent = $originHeader !== null && trim($originHeader) !== '';
        $secretValid = $secretConfigured && $originHeaderPresent && hash_equals($secret, (string) $originHeader);

        $directPeerTrusted = $directPeerEnabled && $peerIsCloudflare;
        $trusted = $secretValid || $directPeerTrusted;
        $trustReason = match (true) {
            $secretValid => 'shared_secret',
            $directPeerTrusted => 'cloudflare_peer',
            default => 'untrusted',
        };

        $headersPresent = [];
        foreach (['CF-IPCountry', 'CF-Region', 'CF-Region-Code', 'CF-IPCity'] as $header) {
            $value = $this->header($request, $header);
            $headersPresent[$header] = $value !== null && trim($value) !== '';
        }

        $countryRaw = $this->header($request, 'CF-IPCountry');
        $country = strtoupper(trim((string) $countryRaw));
        $countryPresent = $countryRaw !== null && trim($countryRaw) !== '';
        $countryValid = $countryPresent && preg_match('/\A[A-Z]{2}\z/D', $country) === 1
            && ! in_array($country, ['XX', 'T1'], true);
        $fields = [
            'country_code' => ['present' => $countryPresent, 'valid' => $countryValid, 'value' => $countryValid ? $country : null],
            'region_code' => $this->field($this->header($request, 'CF-Region-Code'), 'region_code'),
            'region_name' => $this->field($this->header($request, 'CF-Region'), 'region_name'),
            'city' => $this->field($this->header($request, 'CF-IPCity'), 'city'),
        ];

        $outcome = match (true) {
            $serverProvider !== 'cloudflare' => 'disabled_server',
            $adminProvider !== 'cloudflare' => 'disabled_admin',
            ! $trusted => 'untrusted_origin',
            ! in_array(true, $headersPresent, true) => 'missing_headers',
            ! $countryValid => 'invalid_or_missing_country',
            default => 'resolved',
        };

        AnalyticsGeolocationDiagnostic::recordResolution([
            'checked_at' => CarbonImmutable::now('UTC')->toIso8601String(),
            'server_provider' => $serverProvider,
            'admin_provider' => $adminProvider,
            'effective_provider' => $effectiveProvider,
            'direct_peer_enabled' => $directPeerEnabled,
            'shared_secret_configured' => $secretConfigured,
            'shared_secret_header_present' => $originHeaderPresent,
            'shared_secret_valid' => $secretValid,
            'peer_present' => $peerPresent,
            'peer_is_cloudflare' => $peerIsCloudflare,
            'peer_is_trusted_proxy' => $peerIsTrustedProxy,
            'trusted' => $trusted,
            'trust_reason' => $trustReason,
            'headers_present' => $headersPresent,
            'fields' => $fields,
            'outcome' => $outcome,
        ]);

        if ($outcome !== 'resolved') {
            return [];
        }

        return [
            'country_code' => $fields['country_code']['value'],
            'region_code' => $fields['region_code']['value'],
            'region_name' => $fields['region_name']['value'],
            'city' => $fields['city']['value'],
        ];
    }

    private function header(Request $request, string $name): ?string
    {
        if (strtoupper($name) === 'REMOTE_ADDR') {
            $value = $request->server($name);

            return is_string($value) ? $value : null;
        }
        $value = $request->headers->get($name);

        return is_string($value) ? $value : null;
    }

    /** @return array{present: bool, valid: bool, value: ?string} */
    private function field(?string $raw, string $name): array
    {
        $present = $raw !== null && trim($raw) !== '';
        $value = $this->clean($raw, self::FIELD_LIMITS[$name]);

        return ['present' => $present, 'valid' => $value !== null, 'value' => $value];
    }

    private function clean(?string $value, int $limit): ?string
    {
        $value = trim((string) $value);

        return $value !== '' && mb_strlen($value) <= $limit && preg_match("/\\A[\\pL\\pM0-9 .'-]+\\z/u", $value) === 1
            ? $value : null;
    }
}
