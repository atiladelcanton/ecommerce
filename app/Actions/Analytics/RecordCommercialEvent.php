<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Support\Analytics\AnalyticsSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RecordCommercialEvent
{
    private const EVENTS = [
        'add_to_cart', 'remove_from_cart', 'update_cart_quantity',
        'cart_cleared', 'checkout_started', 'begin_checkout', 'shipping_quote', 'shipping_unavailable',
        'shipping_quote_requested', 'add_shipping_info', 'coupon_applied', 'coupon_rejected',
        'coupon_removed', 'customer_logged_in', 'customer_logged_out', 'customer_registered',
    ];

    private const ID_FIELDS = ['product_id', 'variant_id', 'category_id', 'order_id'];

    /**
     * Records a backend-originated event inside the current consented analytics session.
     * Local validation remains the caller's responsibility; all analytics work fails open.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $properties
     */
    public static function record(string $name, string $path, array $fields = [], array $properties = []): void
    {
        if (! AnalyticsSettings::enabled() || ! in_array($name, self::EVENTS, true)) {
            return;
        }
        $path = CollectBehavior::path($path);
        if ($path === null) {
            return;
        }
        $fields = self::fields($fields);
        if ($fields === null) {
            return;
        }
        $properties = self::properties($properties);
        if ($properties === null) {
            return;
        }

        AnalyticsGuard::attempt(function () use ($name, $path, $fields, $properties): void {
            app(AnalyticsSessionContext::class)->withCurrent(request(), $path, function (int $sessionId) use ($name, $path, $fields, $properties): void {
                $at = AnalyticsGuard::at();
                DB::table('analytics_events')->insert(array_merge([
                    'event_uuid' => (string) Str::uuid(),
                    'session_id' => $sessionId,
                    'event_name' => $name,
                    'page_path' => $path,
                    'occurred_at' => $at,
                    'received_at' => $at,
                ], $fields, [
                    'properties' => $properties === [] ? null : json_encode($properties, JSON_THROW_ON_ERROR),
                ]));
            });
        });
    }

    /** @return array<string, int|null>|null */
    private static function fields(array $input): ?array
    {
        if (array_diff(array_keys($input), array_merge(self::ID_FIELDS, ['quantity', 'value_cents'])) !== []) {
            return null;
        }
        $clean = [];
        foreach ($input as $key => $value) {
            if ($value === null) {
                continue;
            }
            $integer = filter_var($value, FILTER_VALIDATE_INT);
            if ($integer === false) {
                return null;
            }
            if (in_array($key, self::ID_FIELDS, true)) {
                if ($integer < 1 || $integer > 9_007_199_254_740_991) {
                    return null;
                }
            } elseif ($integer < 0 || $integer > 9_007_199_254_740_991) {
                return null;
            }
            $clean[$key] = $integer;
        }

        return $clean;
    }

    /** @return array<string, scalar>|null */
    private static function properties(array $input): ?array
    {
        if (count($input) > 20) {
            return null;
        }
        $clean = [];
        foreach ($input as $key => $value) {
            if (! is_string($key) || ! preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $key)) {
                return null;
            }
            if (is_string($value)) {
                $value = trim($value);
                if ($value === '' || mb_strlen($value) > 120 || preg_match('/[\p{C}]/u', $value)
                    || ($key === 'search_term' && ! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $value))) {
                    return null;
                }
            } elseif (is_int($value)) {
                if (abs($value) > 9_007_199_254_740_991) {
                    return null;
                }
            } elseif (! is_bool($value) && $value !== null) {
                return null;
            }
            $clean[$key] = $value;
        }

        return $clean;
    }
}
