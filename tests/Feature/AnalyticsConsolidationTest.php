<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Analytics\ConsolidateAnalyticsAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AnalyticsConsolidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 15:00:00', 'UTC'));
        config(['analytics.enabled' => true, 'cache.default' => 'array']);
    }

    public function test_consolidation_is_idempotent_and_preserves_search_terms(): void
    {
        $visitor = DB::table('analytics_visitors')->insertGetId([
            'visitor_uuid' => (string) Str::uuid(),
            'first_seen_at' => '2026-12-14 12:00:00.000',
            'last_seen_at' => '2026-12-14 12:30:00.000',
            'identity_expires_at' => '2027-12-14 12:00:00.000',
        ]);
        $session = DB::table('analytics_sessions')->insertGetId([
            'session_uuid' => (string) Str::uuid(),
            'visitor_id' => $visitor,
            'started_at' => '2026-12-14 12:00:00.000',
            'last_activity_at' => '2026-12-14 12:30:00.000',
            'landing_page' => '/produtos',
            'exit_page' => '/carrinho',
            'traffic_source' => 'organic_search',
            'utm_source' => 'google',
            'utm_medium' => 'organic',
            'country_code' => 'BR',
            'region_code' => 'SP',
            'region_name' => 'São Paulo',
            'city' => 'São Paulo',
            'device_type' => 'mobile',
            'browser' => 'Chrome',
            'operating_system' => 'Android',
            'page_views_count' => 3,
            'engagement_ms' => 45000,
        ]);
        $this->event($session, 'page_view', '2026-12-14 12:00:00.000');
        $this->event($session, 'search', '2026-12-14 12:10:00.000', ['search_term' => 'parafusadeira']);

        $result = app(ConsolidateAnalyticsAction::class)->execute(full: true);

        $this->assertSame(1, $result['sessions']);
        $this->assertSame(2, $result['events']);
        $this->assertDatabaseCount('analytics_daily_sessions', 1);
        $this->assertDatabaseCount('analytics_daily_events', 2);
        $this->assertDatabaseHas('analytics_daily_sessions', [
            'session_id' => $session,
            'visitor_id' => $visitor,
            'date' => '2026-12-14',
            'is_engaged' => true,
            'is_bounce' => false,
        ]);
        $this->assertDatabaseHas('analytics_daily_events', [
            'event_name' => 'search',
            'search_term' => 'parafusadeira',
        ]);
        $this->assertSame('2026-12-14', DB::table('analytics_daily_sessions')->value('date'));
        $checkpoint = Cache::store('database')->get(ConsolidateAnalyticsAction::CHECKPOINT);
        $this->assertIsArray($checkpoint);
        $this->assertSame('2026-12-14T12:30:00.000000Z', Carbon::parse($checkpoint['through'], 'UTC')->toISOString());

        app(ConsolidateAnalyticsAction::class)->execute();
        app(ConsolidateAnalyticsAction::class)->execute(full: true);

        $this->assertDatabaseCount('analytics_daily_sessions', 1);
        $this->assertDatabaseCount('analytics_daily_events', 2);
    }

    public function test_prune_keeps_consolidated_history_when_removing_raw_rows(): void
    {
        $visitor = DB::table('analytics_visitors')->insertGetId([
            'visitor_uuid' => (string) Str::uuid(),
            'first_seen_at' => '2026-12-01 12:00:00.000',
            'last_seen_at' => '2026-12-01 12:30:00.000',
            'identity_expires_at' => '2027-12-01 12:00:00.000',
        ]);
        $session = DB::table('analytics_sessions')->insertGetId([
            'session_uuid' => (string) Str::uuid(),
            'visitor_id' => $visitor,
            'started_at' => '2026-12-01 12:00:00.000',
            'last_activity_at' => '2026-12-01 12:30:00.000',
            'landing_page' => '/',
            'exit_page' => '/',
        ]);
        $this->event($session, 'page_view', '2026-12-01 12:00:00.000');

        $this->travelTo(Carbon::parse('2026-12-20 15:00:00', 'UTC'));
        config(['analytics.retention_days' => 7]);

        $this->artisan('analytics:prune')->assertSuccessful();

        $this->assertDatabaseCount('analytics_events', 0);
        $this->assertDatabaseCount('analytics_sessions', 0);
        $this->assertDatabaseCount('analytics_daily_sessions', 1);
        $this->assertDatabaseCount('analytics_daily_events', 1);
    }

    /** @param array<string, mixed>|null $properties */
    private function event(int $session, string $name, string $at, ?array $properties = null): int
    {
        return DB::table('analytics_events')->insertGetId([
            'event_uuid' => (string) Str::uuid(),
            'session_id' => $session,
            'event_name' => $name,
            'page_path' => '/',
            'properties' => $properties === null ? null : json_encode($properties, JSON_THROW_ON_ERROR),
            'occurred_at' => $at,
            'received_at' => $at,
        ]);
    }
}
