<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Support\Analytics\AnalyticsSettings;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AnalyticsSessionContext
{
    public function withCurrent(Request $request, string $path, Closure $callback): mixed
    {
        return $this->withVisitor($request, function (int $visitor, array $consent) use ($request, $path, $callback): mixed {
            $at = AnalyticsGuard::at();
            $session = $this->session($request, $visitor, $at, $path);
            if ($session === null) {
                return null;
            }
            $this->touch($visitor, $session, $at);

            return $callback((int) $session->id, $consent);
        });
    }

    public function withVisitor(Request $request, Closure $callback): mixed
    {
        $authorized = app(AnalyticsIdentity::class)->authorized($request);
        if ($authorized === null) {
            return null;
        }
        [$identity, $consent] = $authorized;

        return DB::transaction(function () use ($identity, $consent, $callback): mixed {
            $visitors = DB::table('analytics_visitors');
            $visitor = (clone $visitors)->where('visitor_uuid', $identity['uuid'])->first();
            if ($visitor === null) {
                $now = AnalyticsGuard::at();
                $visitors->upsert([
                    'visitor_uuid' => $identity['uuid'], 'first_seen_at' => $now, 'last_seen_at' => $now,
                    'identity_expires_at' => $identity['expires'],
                ], ['visitor_uuid'], ['visitor_uuid']);
            }
            $visitor = $visitors->where('visitor_uuid', $identity['uuid'])->lockForUpdate()->first();
            if ($visitor === null || $visitor->revoked_at !== null || $visitor->identity_expires_at <= AnalyticsGuard::at()) {
                return null;
            }

            return $callback((int) $visitor->id, $consent);
        }, 3);
    }

    public function session(Request $request, int $visitor, string $at, string $path, array $acquisition = [], bool $canCreate = true, ?int $sessionMinutes = null): ?object
    {
        $sessions = DB::table('analytics_sessions')->where('visitor_id', $visitor);
        $latest = (clone $sessions)->orderByDesc('started_at')->first();
        $minutes = max(5, min(120, $sessionMinutes ?? (int) AnalyticsSettings::options()['session_minutes']));
        $from = AnalyticsGuard::at(CarbonImmutable::parse($at, 'UTC')->subMinutes($minutes));
        if ($latest && $latest->started_at > $at) {
            $previous = (clone $sessions)->where('started_at', '<=', $at)->orderByDesc('started_at')->first();

            // Late activity can join an established older interval, but cannot extend it.
            return $previous && $previous->last_activity_at >= $at ? $previous : null;
        }
        if ($latest && $latest->last_activity_at > $from) {
            return $latest;
        }
        if (! $canCreate) {
            return null;
        }

        $attributes = [
            'session_uuid' => (string) Str::uuid(), 'visitor_id' => $visitor, 'started_at' => $at,
            'last_activity_at' => $at, 'landing_page' => $path, 'exit_page' => $path,
        ] + app(AnalyticsAcquisition::class)->resolve($request, $acquisition);
        $id = DB::table('analytics_sessions')->insertGetId($attributes);
        AnalyticsGeolocationDiagnostic::recordPersistence($attributes, 'session_created');

        return $sessions->where('id', $id)->first();
    }

    public function touch(int $visitor, object $session, string $at, ?string $page = null): void
    {
        $changes = [];
        if ($page !== null && ($session->last_page_at === null || $session->last_page_at < $at)) {
            $changes += ['exit_page' => $page, 'last_page_at' => $at];
        }
        if ($session->last_activity_at < $at) {
            $changes['last_activity_at'] = $at;
            DB::table('analytics_visitors')->where('id', $visitor)->where('last_seen_at', '<', $at)->update(['last_seen_at' => $at]);
        }
        if ($changes !== []) {
            DB::table('analytics_sessions')->where('id', $session->id)->update($changes);
        }
    }
}
