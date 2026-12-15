<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Support\Analytics\AnalyticsSettings;
use App\Support\Consent\CookieConsent;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

final class AnalyticsIdentity
{
    public const COOKIE = 'saba_analytics_visitor';

    public function authorized(Request $request): ?array
    {
        if (! AnalyticsSettings::enabled() || ! $request->hasSession()
            || $request->is('admin', 'admin/*', 'webhooks/*', 'influencers/*')
            || (AnalyticsSettings::excludeAdmins() && auth('web')->check())
            || (AnalyticsSettings::excludeBots() && preg_match('/bot\b|crawler|spider|headless|slurp|preview|facebookexternalhit/i', (string) $request->userAgent()))) {
            return null;
        }

        $consent = CookieConsent::current();
        $identity = $this->read($request);

        return $identity && in_array('analytics', $consent['accepted'] ?? [], true)
            ? [$identity, $consent] : null;
    }

    public function preferenceCookie(Request $request, array $state): ?Cookie
    {
        $identity = $this->read($request);
        if (in_array('analytics', $state['accepted'], true)) {
            if ($identity !== null) {
                $revoked = AnalyticsGuard::attempt(fn (): bool => DB::table('analytics_visitors')
                    ->where('visitor_uuid', $identity['uuid'])->whereNotNull('revoked_at')->exists());
                if (! $revoked) {
                    return null;
                }
            }

            $days = max(1, min(365, (int) config('analytics.visitor_days')));

            return cookie(self::COOKIE, json_encode([
                'uuid' => (string) Str::uuid(),
                'expires' => AnalyticsGuard::at(CarbonImmutable::now()->addDays($days)),
            ], JSON_THROW_ON_ERROR), $days * 1440, '/', null, $request->isSecure(), true, false, 'lax');
        }

        if ($identity !== null) {
            // The old cookie is cleared even if the analytics database is unavailable.
            // The consent cookie is still persisted so the visitor's choice is respected.
            AnalyticsGuard::attempt(function () use ($identity): void {
                $now = AnalyticsGuard::at();
                DB::table('analytics_visitors')->upsert([
                    'visitor_uuid' => $identity['uuid'], 'first_seen_at' => $now, 'last_seen_at' => $now,
                    'identity_expires_at' => $identity['expires'], 'revoked_at' => $now,
                ], ['visitor_uuid'], ['revoked_at']);
            });
        }

        return $request->cookies->has(self::COOKIE)
            ? cookie(self::COOKIE, '', -1, '/', null, $request->isSecure(), true, false, 'lax') : null;
    }

    private function read(Request $request): ?array
    {
        $cookie = $request->cookie(self::COOKIE);
        $data = is_string($cookie) ? json_decode($cookie, true) : null;
        if (! is_array($data) || ! is_string($data['uuid'] ?? null) || ! Str::isUuid($data['uuid'], 4)
            || ! is_string($data['expires'] ?? null)) {
            return null;
        }
        try {
            $expires = CarbonImmutable::parse($data['expires'], 'UTC');
        } catch (\Throwable) {
            return null;
        }

        return $expires->isFuture() ? $data : null;
    }
}
