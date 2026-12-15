<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ConsolidateAnalyticsAction
{
    public const CHECKPOINT = 'analytics:consolidation:checkpoint';

    private const OVERLAP_MINUTES = 30;

    private const BATCH_SIZE = 500;

    /** @return array{days: int, sessions: int, events: int} */
    public function execute(bool $full = false): array
    {
        $timezone = (string) config('app.timezone', 'America/Sao_Paulo');
        $now = CarbonImmutable::now('UTC');
        $cache = Cache::store('database');
        $checkpoint = $full ? null : $this->checkpoint($cache);
        $through = $this->through();
        $dates = $checkpoint === null
            ? $this->allDates($timezone)
            : $this->changedDates($checkpoint, $through, $timezone);

        $dates[] = CarbonImmutable::now($timezone)->toDateString();
        $dates = array_values(array_unique($dates));
        sort($dates);

        $sessions = 0;
        $events = 0;
        foreach ($dates as $date) {
            [$sessionsProcessed, $eventsProcessed] = $this->consolidateDate($date, $timezone);
            $sessions += $sessionsProcessed;
            $events += $eventsProcessed;
        }

        $cache->forever(self::CHECKPOINT, ['through' => $through, 'at' => $now->toIso8601String()]);

        return ['days' => count($dates), 'sessions' => $sessions, 'events' => $events];
    }

    /** @return array{0: int, 1: int} */
    private function consolidateDate(string $date, string $timezone): array
    {
        $start = CarbonImmutable::parse($date, $timezone)->startOfDay()->utc();
        $end = CarbonImmutable::parse($date, $timezone)->endOfDay()->utc();
        $from = $start->format('Y-m-d H:i:s.v');
        $to = $end->format('Y-m-d H:i:s.v');
        $consolidatedAt = CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.v');
        $sessionsProcessed = 0;
        $eventsProcessed = 0;

        DB::table('analytics_sessions')->select([
            'id', 'visitor_id', 'started_at', 'landing_page', 'exit_page', 'referrer_domain',
            'traffic_source', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
            'country_code', 'region_code', 'region_name', 'city', 'device_type', 'browser',
            'operating_system', 'page_views_count', 'engagement_ms',
        ])->whereBetween('started_at', [$from, $to])->orderBy('id')->chunkById(self::BATCH_SIZE, function ($rows) use ($date, $consolidatedAt, &$sessionsProcessed): void {
            $values = [];
            foreach ($rows as $row) {
                $pageViews = max(0, (int) $row->page_views_count);
                $engagement = max(0, (int) $row->engagement_ms);
                $engaged = $pageViews >= 2 || $engagement >= 10000;
                $values[] = [
                    'date' => $date,
                    'session_id' => (int) $row->id,
                    'visitor_id' => (int) $row->visitor_id,
                    'started_at' => $row->started_at,
                    'landing_page' => (string) $row->landing_page,
                    'exit_page' => (string) $row->exit_page,
                    'referrer_domain' => $row->referrer_domain,
                    'traffic_source' => (string) $row->traffic_source,
                    'utm_source' => $row->utm_source,
                    'utm_medium' => $row->utm_medium,
                    'utm_campaign' => $row->utm_campaign,
                    'utm_content' => $row->utm_content,
                    'utm_term' => $row->utm_term,
                    'country_code' => $row->country_code,
                    'region_code' => $row->region_code,
                    'region_name' => $row->region_name,
                    'city' => $row->city,
                    'device_type' => $row->device_type,
                    'browser' => $row->browser,
                    'operating_system' => $row->operating_system,
                    'page_views_count' => $pageViews,
                    'engagement_ms' => $engagement,
                    'is_bounce' => ! $engaged,
                    'is_engaged' => $engaged,
                    'consolidated_at' => $consolidatedAt,
                ];
            }
            if ($values !== []) {
                DB::transaction(function () use ($values, $date): void {
                    DB::table('analytics_daily_sessions')->upsert(
                        $values,
                        ['date', 'session_id'],
                        ['visitor_id', 'started_at', 'landing_page', 'exit_page', 'referrer_domain', 'traffic_source',
                            'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'country_code',
                            'region_code', 'region_name', 'city', 'device_type', 'browser', 'operating_system',
                            'page_views_count', 'engagement_ms', 'is_bounce', 'is_engaged', 'consolidated_at'],
                    );
                    DB::table('analytics_daily_sessions')->whereIn('session_id', array_column($values, 'session_id'))
                        ->where('date', '!=', $date)->delete();
                }, 3);
                $sessionsProcessed += count($values);
            }
        });

        DB::table('analytics_events as event')
            ->join('analytics_sessions as session', 'session.id', '=', 'event.session_id')
            ->select([
                'event.id', 'event.event_uuid', 'event.session_id', 'session.visitor_id', 'event.event_name',
                'event.page_path', 'event.product_id', 'event.variant_id', 'event.category_id',
                'event.order_id', 'event.quantity', 'event.value_cents', 'event.properties',
                'event.occurred_at',
            ])->whereBetween('event.occurred_at', [$from, $to])->orderBy('event.id')
            ->chunkById(self::BATCH_SIZE, function ($rows) use ($date, $consolidatedAt, &$eventsProcessed): void {
                $values = [];
                foreach ($rows as $row) {
                    $properties = is_string($row->properties) ? json_decode($row->properties, true) : null;
                    $searchTerm = is_array($properties) && is_string($properties['search_term'] ?? null)
                        ? mb_substr($properties['search_term'], 0, 80) : null;
                    $values[] = [
                        'date' => $date,
                        'event_uuid' => (string) $row->event_uuid,
                        'session_id' => (int) $row->session_id,
                        'visitor_id' => (int) $row->visitor_id,
                        'event_name' => (string) $row->event_name,
                        'page_path' => (string) $row->page_path,
                        'product_id' => $row->product_id,
                        'variant_id' => $row->variant_id,
                        'category_id' => $row->category_id,
                        'order_id' => $row->order_id,
                        'quantity' => $row->quantity,
                        'value_cents' => $row->value_cents,
                        'search_term' => $searchTerm,
                        'result_count' => in_array($row->event_name, ['search', 'search_no_results'], true) && is_int($properties['result_count'] ?? null) ? $properties['result_count'] : null,
                        'engagement_ms' => $row->event_name === 'page_engagement' && is_int($properties['engagement_time_ms'] ?? null) ? $properties['engagement_time_ms'] : null,
                        'occurred_at' => $row->occurred_at,
                        'consolidated_at' => $consolidatedAt,
                    ];
                }
                if ($values !== []) {
                    DB::table('analytics_daily_events')->upsert(
                        $values,
                        ['event_uuid'],
                        ['date', 'session_id', 'visitor_id', 'event_name', 'page_path', 'product_id',
                            'variant_id', 'category_id', 'order_id', 'quantity', 'value_cents', 'search_term',
                            'result_count', 'engagement_ms', 'occurred_at', 'consolidated_at'],
                    );
                    $eventsProcessed += count($values);
                }
            }, 'event.id', 'id');

        return [$sessionsProcessed, $eventsProcessed];
    }

    /** @return list<string> */
    private function allDates(string $timezone): array
    {
        $bounds = DB::table('analytics_sessions')->selectRaw('MIN(started_at) as first_at, MAX(started_at) as last_at')->first();
        $eventBounds = DB::table('analytics_events')->selectRaw('MIN(occurred_at) as first_at, MAX(occurred_at) as last_at')->first();
        $first = collect([$bounds->first_at ?? null, $eventBounds->first_at ?? null])->filter()->min();
        $last = collect([$bounds->last_at ?? null, $eventBounds->last_at ?? null])->filter()->max();
        if (! is_string($first) || ! is_string($last)) {
            return [];
        }

        return $this->dateRange($first, $last, $timezone);
    }

    /** @return list<string> */
    private function changedDates(string $checkpoint, string $through, string $timezone): array
    {
        $from = CarbonImmutable::parse($checkpoint, 'UTC')->subMinutes(self::OVERLAP_MINUTES)->format('Y-m-d H:i:s.v');
        $events = DB::table('analytics_events')->whereBetween('received_at', [$from, $through])
            ->selectRaw('MIN(occurred_at) as first_at, MAX(occurred_at) as last_at')->first();
        $sessions = DB::table('analytics_sessions')->whereBetween('last_activity_at', [$from, $through])
            ->selectRaw('MIN(started_at) as first_at, MAX(started_at) as last_at')->first();
        $first = collect([$events->first_at ?? null, $sessions->first_at ?? null])->filter()->min();
        $last = collect([$events->last_at ?? null, $sessions->last_at ?? null])->filter()->max();
        if (! is_string($first) || ! is_string($last)) {
            return [];
        }

        return $this->dateRange($first, $last, $timezone);
    }

    /** @return list<string> */
    private function dateRange(string $first, string $last, string $timezone): array
    {
        $start = CarbonImmutable::parse($first, 'UTC')->timezone($timezone)->startOfDay();
        $end = CarbonImmutable::parse($last, 'UTC')->timezone($timezone)->startOfDay();
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        if ((int) $start->diffInDays($end) > 800) {
            $start = $end->subDays(800);
        }

        $dates = [];
        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $dates[] = $date->toDateString();
        }

        return $dates;
    }

    private function checkpoint(mixed $cache): ?string
    {
        try {
            $value = $cache->get(self::CHECKPOINT);

            return is_array($value) && is_string($value['through'] ?? null) ? $value['through'] : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function through(): string
    {
        $through = DB::table('analytics_events')->max('received_at');
        $sessions = DB::table('analytics_sessions')->max('last_activity_at');
        $values = collect([$through, $sessions])->filter()->all();
        if ($values === []) {
            return CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.v');
        }

        return (string) max($values);
    }
}
