<?php

declare(strict_types=1);

namespace App\Http\Controllers\Analytics;

use App\Actions\Analytics\AnalyticsGuard;
use App\Actions\Analytics\AnalyticsIdentity;
use App\Actions\Analytics\CollectBehavior;
use App\Support\Analytics\AnalyticsSettings;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use JsonException;

final class CollectAnalyticsController
{
    public function __invoke(Request $request, CollectBehavior $collector): Response
    {
        if (! AnalyticsSettings::enabled()) {
            return $this->response(404);
        }
        $content = $request->getContent();
        if (! $request->isJson()) {
            return $this->response(415);
        }
        if (strlen($content) > 16384) {
            return $this->response(413);
        }

        $status = AnalyticsGuard::attempt(function () use ($request, $collector, $content): int {
            $identity = app(AnalyticsIdentity::class)->authorized($request);
            if ($identity === null) {
                return 403;
            }
            $limiter = new RateLimiter(Cache::store('database'));
            $network = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
            $result = $limiter->attempt('analytics:network:'.$network, 300, fn () => $limiter->attempt(
                'analytics:browser:'.$identity[0]['uuid'], 60, function () use ($request, $collector, $content): int {
                    try {
                        $payload = json_decode($content, true, 32, JSON_THROW_ON_ERROR);
                    } catch (JsonException) {
                        return 422;
                    }
                    if (! is_array($payload)) {
                        return 422;
                    }
                    $batch = $collector->validate($payload);

                    return $batch === null ? 422 : ($collector->execute($request, $batch) ? 204 : 403);
                }, 60,
            ), 60);

            return is_int($result) ? $result : 429;
        });

        return $this->response($status ?? 503);
    }

    private function response(int $status): Response
    {
        return response()->noContent($status)->header('Cache-Control', 'no-store');
    }
}
