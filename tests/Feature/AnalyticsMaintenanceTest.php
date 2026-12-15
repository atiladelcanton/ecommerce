<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Analytics\RecordOrderAnalytics;
use App\Console\AnalyticsMaintenance;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class AnalyticsMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 00:15:00.456', 'UTC'));
        config(['analytics.retention_days' => 7, 'analytics.enabled' => false, 'cache.default' => 'array']);
    }

    public function test_prune_uses_utc_and_does_not_cascade_through_current_data_or_remove_live_tombstones(): void
    {
        $cutoff = '2026-12-07 00:15:00.456';
        $fresh = '2026-12-07 00:15:00.457';
        $liveTombstone = $this->visitor($cutoff, revoked: $cutoff);
        $expiredTombstone = $this->visitor($cutoff, expires: '2026-12-14 00:15:00.456', revoked: $cutoff);
        $oldSession = $this->analyticsSession($liveTombstone, $cutoff);
        $this->event($oldSession, $cutoff);
        $oldAttribution = $this->attribution($oldSession, $cutoff);

        $activeWithEvent = $this->visitor($cutoff);
        $sessionWithEvent = $this->analyticsSession($activeWithEvent, $cutoff);
        $recentEvent = $this->event($sessionWithEvent, $fresh);

        $activeWithAttribution = $this->visitor($cutoff);
        $sessionWithAttribution = $this->analyticsSession($activeWithAttribution, $cutoff);
        $recentAttribution = $this->attribution($sessionWithAttribution, $fresh, '2026-12-13 00:00:00.000');

        $this->artisan('analytics:prune')->assertSuccessful();

        $this->assertDatabaseMissing('analytics_sessions', ['id' => $oldSession]);
        $this->assertDatabaseMissing('analytics_visitors', ['id' => $expiredTombstone]);
        $this->assertDatabaseMissing('analytics_order_attributions', ['order_id' => $oldAttribution]);
        $this->assertDatabaseHas('orders', ['id' => $oldAttribution]);
        $this->assertDatabaseHas('analytics_visitors', ['id' => $liveTombstone]);
        $this->assertDatabaseHas('analytics_events', ['id' => $recentEvent]);
        $this->assertDatabaseHas('analytics_order_attributions', ['order_id' => $recentAttribution]);
        $this->assertSame([
            'at' => '2026-12-14T00:15:00+00:00',
            'counts' => ['events' => 1, 'attributions' => 1, 'sessions' => 1, 'visitors' => 1],
        ], Cache::store('database')->get(AnalyticsMaintenance::statusKey('prune', 'success')));
    }

    public function test_prune_bounds_work_and_leaves_parents_of_rows_in_the_backlog(): void
    {
        $old = '2026-12-01 00:00:00.000';
        $session = $this->analyticsSession($this->visitor($old), $old);
        foreach (array_chunk(range(1, 2001), 100) as $batch) {
            DB::table('analytics_events')->insert(array_map(fn (int $id): array => $this->eventData($session, $old), $batch));
        }

        $this->artisan('analytics:prune')->expectsOutput('events: 2000')->assertSuccessful();
        $this->assertDatabaseCount('analytics_events', 1);
        $this->assertDatabaseHas('analytics_sessions', ['id' => $session]);

        $this->artisan('analytics:prune')->expectsOutput('events: 1')->assertSuccessful();
        $this->assertDatabaseCount('analytics_events', 0);
        $this->assertDatabaseMissing('analytics_sessions', ['id' => $session]);
    }

    public function test_reconcile_honors_flag_and_shared_database_lock_and_records_sanitized_outcomes(): void
    {
        $action = new class
        {
            public int $calls = 0;

            public bool $fail = false;

            public function reconcile(): int
            {
                $this->calls++;
                if ($this->fail) {
                    throw new RuntimeException('private-identifier-in-exception');
                }

                return 3;
            }
        };
        $this->app->instance(RecordOrderAnalytics::class, $action);

        $this->artisan('analytics:reconcile')->expectsOutput('Analytics is disabled; reconciliation skipped.')->assertSuccessful();
        config(['analytics.enabled' => true]);
        $cache = Cache::store('database');
        $lock = $cache->lock(AnalyticsMaintenance::LOCK, 60);
        $this->assertTrue($lock->get());

        try {
            foreach (['analytics:prune', 'analytics:reconcile'] as $command) {
                $this->artisan($command)->expectsOutput('Analytics maintenance is already running; skipped.')->assertSuccessful();
            }
            $this->assertSame(0, $action->calls);
            $this->assertDatabaseCount('cache', 0);
        } finally {
            $lock->release();
        }

        $this->artisan('analytics:reconcile')->expectsOutput('purchases_recorded: 3')->assertSuccessful();
        $action->fail = true;
        $this->artisan('analytics:reconcile')->expectsOutput('Analytics maintenance failed.')
            ->doesntExpectOutputToContain('private-identifier-in-exception')->assertFailed();

        $this->assertSame(2, $action->calls);
        $this->assertSame(['purchases_recorded' => 3], $cache->get(AnalyticsMaintenance::statusKey('reconcile', 'success'))['counts']);
        $this->assertSame([
            'at' => '2026-12-14T00:15:00+00:00',
            'code' => 'maintenance_failed',
        ], $cache->get(AnalyticsMaintenance::statusKey('reconcile', 'failure')));
        $this->assertDatabaseCount('cache_locks', 0);
    }

    public function test_diagnosis_reports_only_aggregate_pending_rows_within_the_windows(): void
    {
        $recent = '2026-12-10 00:00:00.000';
        $session = $this->analyticsSession($this->visitor($recent), $recent);
        $revokedSession = $this->analyticsSession($this->visitor($recent, revoked: $recent), $recent);
        $this->attribution($session, $recent);
        $this->attribution($session, '2026-12-07 00:15:00.456');
        $this->attribution($session, $recent, '2026-12-14 00:15:00.456');
        $this->attribution($revokedSession, $recent);

        $this->artisan('analytics:diagnose')
            ->expectsOutput('Analytics enabled: no')
            ->expectsOutput('Retention (days): 7')
            ->expectsOutput('prune last success: not recorded')
            ->expectsOutput('Pending attributions within retention and consent windows: 1')
            ->assertSuccessful();
        $this->assertDatabaseCount('analytics_order_attributions', 4);
        $this->assertDatabaseCount('cache', 0);
    }

    public function test_scheduler_runs_prune_hourly_and_gates_reconciliation(): void
    {
        $events = collect($this->app->make(Schedule::class)->events());
        $prune = $events->first(fn ($event) => str_ends_with($event->command, ' analytics:prune'));
        $reconcile = $events->first(fn ($event) => str_ends_with($event->command, ' analytics:reconcile'));

        $this->assertSame('0 * * * *', $prune->expression);
        $this->assertSame('UTC', $prune->timezone);
        $this->assertTrue($prune->filtersPass($this->app));
        $this->assertSame('*/5 * * * *', $reconcile->expression);
        $this->assertSame('UTC', $reconcile->timezone);
        $this->assertFalse($reconcile->filtersPass($this->app));

        config(['analytics.enabled' => true]);
        $this->assertTrue($reconcile->filtersPass($this->app));
    }

    private function visitor(string $seen, string $expires = '2027-01-01 00:00:00.000', ?string $revoked = null): int
    {
        return DB::table('analytics_visitors')->insertGetId([
            'visitor_uuid' => (string) Str::uuid(),
            'first_seen_at' => $seen,
            'last_seen_at' => $seen,
            'identity_expires_at' => $expires,
            'revoked_at' => $revoked,
        ]);
    }

    private function analyticsSession(int $visitor, string $at): int
    {
        return DB::table('analytics_sessions')->insertGetId([
            'session_uuid' => (string) Str::uuid(),
            'visitor_id' => $visitor,
            'started_at' => $at,
            'last_activity_at' => $at,
            'landing_page' => '/',
            'exit_page' => '/',
        ]);
    }

    private function event(int $session, string $received): int
    {
        return DB::table('analytics_events')->insertGetId($this->eventData($session, $received));
    }

    private function eventData(int $session, string $received): array
    {
        return [
            'event_uuid' => (string) Str::uuid(),
            'session_id' => $session,
            'event_name' => 'page_view',
            'page_path' => '/',
            'occurred_at' => '2026-12-01 00:00:00.000',
            'received_at' => $received,
        ];
    }

    private function attribution(int $session, string $created, string $expires = '2027-01-01 00:00:00.000'): int
    {
        $order = DB::table('orders')->insertGetId([
            'checkout_token' => (string) Str::uuid(),
            'checkout_session_hash' => str_repeat('0', 64),
            'customer_name' => 'Test',
            'customer_email' => 'test@example.test',
            'customer_phone' => '00000000000',
            'customer_document' => '00000000000',
            'status' => 'pending',
            'payment_status' => 'pending',
            'subtotal_cents' => 100,
            'shipping_cents' => 0,
            'total_cents' => 100,
            'shipping_option_id' => 'test',
            'shipping_name' => 'Test',
            'shipping_description' => 'Test',
        ]);
        DB::table('analytics_order_attributions')->insert([
            'order_id' => $order,
            'session_id' => $session,
            'consent_version' => 1,
            'consent_expires_at' => $expires,
            'created_at' => $created,
        ]);

        return $order;
    }
}
