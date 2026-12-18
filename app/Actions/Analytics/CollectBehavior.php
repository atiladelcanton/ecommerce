<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Support\Analytics\AnalyticsSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class CollectBehavior
{
    private const SCHEMA = [
        'page_view' => [], 'view_cart' => [], 'begin_checkout' => [],
        'page_engagement' => ['page_view_id' => 'required|uuid:4', 'engagement_time_ms' => 'required|integer|min:1|max:90000'],
        'view_item' => ['product_id' => 'required', 'category_id' => 'sometimes', 'variant_id' => 'sometimes'],
        'select_item' => ['product_id' => 'required', 'category_id' => 'sometimes', 'variant_id' => 'sometimes'],
        'view_item_list' => ['category_id' => 'sometimes'],
        'select_variant' => ['product_id' => 'required', 'variant_id' => 'required'],
        'view_banner' => ['banner_id' => 'required'], 'banner_click' => ['banner_id' => 'required'],
        'whatsapp_click' => ['product_id' => 'sometimes', 'context' => 'sometimes|in:product,store'],
    ];

    public static function path(string $path): ?string
    {
        if (strlen($path) > 200 || ! preg_match('~\A/(?:produtos|carrinho|checkout|contato|quem-somos|politica-de-privacidade|politica-de-trocas-e-devolucoes|entrar|criar-conta|minha-conta/sair|blog|(?:produto|blog)/[a-z0-9]+(?:-[a-z0-9]+)*)?\z~D', $path)) {
            return null;
        }

        return $path;
    }

    public function validate(array $input): ?array
    {
        $rules = [
            'events' => 'required|array|list|min:1|max:'.max(1, min(20, (int) AnalyticsSettings::options()['batch_size'])),
            'events.*' => 'required|array:id,name,path,at,properties', 'events.*.id' => 'required|uuid:4',
            'events.*.name' => 'required|string|in:'.implode(',', array_keys(self::SCHEMA)),
            'events.*.path' => 'required|string|max:200', 'events.*.at' => 'required|integer|min:1',
            'events.*.properties' => 'present|array',
            'acquisition' => 'sometimes|array:referrer_domain,utm_source,utm_medium,utm_campaign,utm_content,utm_term',
            'acquisition.referrer_domain' => 'sometimes|nullable|string|max:253',
        ];
        foreach (['source', 'medium', 'campaign', 'content', 'term'] as $part) {
            $rules['acquisition.utm_'.$part] = 'sometimes|nullable|string|max:80';
        }
        if (array_diff(array_keys($input), ['events', 'acquisition']) || Validator::make($input, $rules)->fails()) {
            return null;
        }

        foreach ($input['events'] as $event) {
            $schema = self::SCHEMA[$event['name']];
            $propertiesRules = $schema;
            foreach ($propertiesRules as $key => &$rule) {
                if ($key !== 'page_view_id' && str_ends_with($key, '_id')) {
                    $rule .= '|integer|min:1|max:9007199254740991';
                }
            }
            unset($rule);
            if (! self::path($event['path']) || array_diff(array_keys($event['properties']), array_keys($schema))
                || Validator::make($event['properties'], $propertiesRules)->fails()) {
                return null;
            }
        }

        return $input;
    }

    public function execute(Request $request, array $batch): ?bool
    {
        $context = app(AnalyticsSessionContext::class);

        return $context->withVisitor($request, function (int $visitor, array $consent) use ($context, $request, $batch): bool {
            $now = CarbonImmutable::now();
            $received = AnalyticsGuard::at($now);
            $until = (int) $now->getTimestampMs();
            $from = max($until - 300000, (int) CarbonImmutable::parse($consent['decided_at'])->getTimestampMs() - 1000);
            $events = $batch['events'];
            $priority = static fn (array $event): int => match ($event['name']) {
                'page_view' => 0,
                'page_engagement' => 2,
                default => 1,
            };
            usort($events, fn (array $a, array $b): int => [$a['at'], $priority($a)] <=> [$b['at'], $priority($b)]);
            $normalizedIds = array_map(static fn (array $event): string => strtolower($event['id']), $events);
            $existing = DB::table('analytics_events')->whereIn('event_uuid', $normalizedIds)
                ->pluck('event_uuid')->map(static fn ($id): string => strtolower((string) $id))->flip()->all();
            $references = $this->references($events);
            $rows = [];
            $pageViewSeen = [];
            $sessionCounters = [];
            $options = AnalyticsSettings::options();
            foreach ($events as $event) {
                $id = strtolower($event['id']);
                if (isset($existing[$id]) || isset($rows[$id]) || $event['at'] < $from || $event['at'] > $until + 10000
                    || ! $this->referencesValid($event, $references)) {
                    continue;
                }
                $at = AnalyticsGuard::at(CarbonImmutable::createFromTimestampMs(min($until, $event['at']), 'UTC'));
                $engagement = $event['name'] === 'page_engagement';
                if ($engagement && ! $options['monitor_engagement']) {
                    continue;
                }
                $properties = $event['properties'];
                $session = $context->session($request, $visitor, $at, $event['path'], $batch['acquisition'] ?? [], ! $engagement, (int) $options['session_minutes']);
                if ($session === null) {
                    continue;
                }
                if ($engagement) {
                    $parentId = strtolower($properties['page_view_id']);
                    $parent = $rows[$parentId] ?? (array) DB::table('analytics_events')->where('event_uuid', $parentId)->first();
                    if (($parent['event_name'] ?? null) !== 'page_view' || (int) $parent['session_id'] !== (int) $session->id
                        || $parent['page_path'] !== $event['path'] || $parent['occurred_at'] > $at) {
                        continue;
                    }
                    $properties['engagement_time_ms'] = (int) $properties['engagement_time_ms'];
                }
                if ($event['name'] === 'page_view') {
                    $seen = $pageViewSeen[$session->id] ??= DB::table('analytics_events')
                        ->where('session_id', $session->id)->where('event_name', 'page_view')->exists();
                    if (! $seen) {
                        $this->backfillPageView($session, $event['path'], $at, $request, $batch['acquisition'] ?? []);
                    }
                    $pageViewSeen[$session->id] = true;
                    $sessionCounters[$session->id]['page_views'] = ($sessionCounters[$session->id]['page_views'] ?? 0) + 1;
                } elseif ($engagement) {
                    $sessionCounters[$session->id]['engagement_ms'] = ($sessionCounters[$session->id]['engagement_ms'] ?? 0)
                        + (int) $properties['engagement_time_ms'];
                }
                $fields = array_intersect_key($properties, array_flip(['product_id', 'variant_id', 'category_id']));
                $properties = array_diff_key($properties, $fields);
                $rows[$id] = [
                    'event_uuid' => $id, 'session_id' => $session->id, 'event_name' => $event['name'], 'page_path' => $event['path'],
                    'properties' => $properties ? json_encode($properties, JSON_THROW_ON_ERROR) : null,
                    'occurred_at' => $at, 'received_at' => $received,
                ] + $fields + ['product_id' => null, 'variant_id' => null, 'category_id' => null];
                ksort($rows[$id]);
                $context->touch($visitor, $session, $at, $event['name'] === 'page_view' ? $event['path'] : null);
            }
            if ($rows !== []) {
                DB::table('analytics_events')->upsert(array_values($rows), ['event_uuid'], ['event_uuid']);
            }
            foreach ($sessionCounters as $sessionId => $increments) {
                DB::table('analytics_sessions')->where('id', $sessionId)->update([
                    'page_views_count' => DB::raw('page_views_count + '.(int) ($increments['page_views'] ?? 0)),
                    'engagement_ms' => DB::raw('engagement_ms + '.(int) ($increments['engagement_ms'] ?? 0)),
                ]);
            }

            return true;
        });
    }

    private function backfillPageView(object $session, string $path, string $at, Request $request, array $acquisition): void
    {
        $changes = [];
        if ($session->landing_page !== $path) {
            $changes['landing_page'] = $path;
        }
        if ($session->started_at > $at) {
            $changes['started_at'] = $at;
        }
        $emptyOrigin = $session->traffic_source === 'direct_unknown' && $session->referrer_domain === null
            && $session->utm_source === null && $session->utm_medium === null && $session->utm_campaign === null
            && $session->utm_content === null && $session->utm_term === null;
        if ($emptyOrigin) {
            $resolved = app(AnalyticsAcquisition::class)->resolve($request, $acquisition);
            foreach (['traffic_source', 'referrer_domain', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content',
                'utm_term', 'country_code', 'region_code', 'region_name', 'city', 'device_type', 'browser', 'operating_system'] as $key) {
                $value = $resolved[$key] ?? null;
                if ($value !== null && ($session->{$key} === null || ($key === 'traffic_source' && $value !== 'direct_unknown'))) {
                    $changes[$key] = $value;
                }
            }
        }
        if ($changes === []) {
            return;
        }
        DB::table('analytics_sessions')->where('id', $session->id)->update($changes);
        foreach ($changes as $key => $value) {
            $session->{$key} = $value;
        }
        if (array_intersect(array_keys($changes), ['country_code', 'region_code', 'region_name', 'city']) !== []) {
            AnalyticsGeolocationDiagnostic::recordPersistence([
                'country_code' => $session->country_code,
                'region_code' => $session->region_code,
                'region_name' => $session->region_name,
                'city' => $session->city,
            ], 'session_backfilled');
        }
    }

    /** @return array{products: array<int, int>, variants: array<int, int>, categories: array<int, true>, banners: array<int, true>} */
    private function references(array $events): array
    {
        $productIds = [];
        $variantIds = [];
        $categoryIds = [];
        $bannerIds = [];
        foreach ($events as $event) {
            foreach (['product_id', 'variant_id', 'category_id', 'banner_id'] as $field) {
                if (! isset($event['properties'][$field])) {
                    continue;
                }
                $id = (int) $event['properties'][$field];
                match ($field) {
                    'product_id' => $productIds[] = $id,
                    'variant_id' => $variantIds[] = $id,
                    'category_id' => $categoryIds[] = $id,
                    'banner_id' => $bannerIds[] = $id,
                };
            }
        }

        $products = $productIds === [] ? [] : DB::table('products')->whereIn('id', array_unique($productIds))
            ->pluck('category_id', 'id')->map(static fn ($category): int => (int) $category)->all();
        $variants = $variantIds === [] ? [] : DB::table('product_variants')->whereIn('id', array_unique($variantIds))
            ->pluck('product_id', 'id')->map(static fn ($product): int => (int) $product)->all();
        $categories = $categoryIds === [] ? [] : DB::table('categories')->whereIn('id', array_unique($categoryIds))
            ->pluck('id')->mapWithKeys(static fn ($id): array => [(int) $id => true])->all();
        $banners = $bannerIds === [] ? [] : DB::table('banners')->whereIn('id', array_unique($bannerIds))
            ->pluck('id')->mapWithKeys(static fn ($id): array => [(int) $id => true])->all();

        return compact('products', 'variants', 'categories', 'banners');
    }

    private function referencesValid(array $event, array $references): bool
    {
        $properties = $event['properties'];
        $productId = isset($properties['product_id']) ? (int) $properties['product_id'] : null;
        $variantId = isset($properties['variant_id']) ? (int) $properties['variant_id'] : null;
        $categoryId = isset($properties['category_id']) ? (int) $properties['category_id'] : null;
        $bannerId = isset($properties['banner_id']) ? (int) $properties['banner_id'] : null;

        if ($productId !== null && ! array_key_exists($productId, $references['products'])) {
            return false;
        }
        if ($variantId !== null) {
            if (! array_key_exists($variantId, $references['variants'])
                || ($productId !== null && $references['variants'][$variantId] !== $productId)) {
                return false;
            }
        }
        if ($categoryId !== null) {
            if (! isset($references['categories'][$categoryId])
                || ($productId !== null && $references['products'][$productId] !== $categoryId)) {
                return false;
            }
        }
        if ($bannerId !== null && ! isset($references['banners'][$bannerId])) {
            return false;
        }

        return true;
    }
}
