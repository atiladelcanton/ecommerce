<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Analytics\BuildAnalyticsDiagnostics;
use App\Actions\Analytics\BuildAnalyticsReport;
use App\Domain\Analytics\ValueObjects\AnalyticsFilters;
use App\Domain\Analytics\ValueObjects\AnalyticsPeriod;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AnalyticsReportsTest extends TestCase
{
    use RefreshDatabase;

    private BuildAnalyticsReport $report;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 15:00:00', 'UTC'));
        config(['analytics.enabled' => true]);
        $this->report = app(BuildAnalyticsReport::class);
        $this->seedFacts();
    }

    public function test_overview_uses_daily_facts_and_commercial_events(): void
    {
        $data = $this->report->overview($this->period(), $this->filters());

        $this->assertSame('2026-12-08', $data['period']['start']);
        $this->assertSame('2026-12-14', $data['period']['end']);
        $this->assertSame('2', $data['kpis'][0]['value']);
        $this->assertSame('2', $data['kpis'][1]['value']);
        $this->assertSame('R$ 129,90', $data['kpis'][3]['value']);
        $this->assertSame('1', $data['kpis'][4]['value']);
        $this->assertCount(7, $data['series']['labels']);
        $this->assertSame([2, 2, 1], array_map(
            fn (array $dataset): int => array_sum($dataset['data']),
            $data['series']['datasets'],
        ));
    }

    public function test_all_report_pages_build_from_the_same_consolidated_base(): void
    {
        foreach (['realtime', 'audience', 'acquisition', 'locations', 'technology', 'navigation', 'searches', 'products', 'events', 'conversion', 'retention'] as $method) {
            $data = $this->report->{$method}($this->period(), $this->filters());
            $this->assertIsArray($data, $method);
            $this->assertArrayHasKey('kpis', $data, $method);
            $this->assertArrayHasKey('coverage', $data, $method);
        }
    }

    public function test_searches_and_locations_expose_aggregated_dimensions(): void
    {
        $searches = $this->report->searches($this->period(), $this->filters());
        $this->assertSame('2', $searches['kpis'][0]['value']);
        $terms = collect($searches['table']['rows'])->pluck(0)->all();
        $this->assertContains('furadeira', $terms);
        $this->assertContains('serra circular', $terms);

        $locations = $this->report->locations($this->period(), $this->filters());
        $this->assertSame('BR', $locations['breakdowns'][0]['rows'][0]['label']);
        $this->assertSame('São Paulo', $locations['breakdowns'][2]['rows'][0]['label']);
    }

    public function test_filters_narrow_sessions_and_events(): void
    {
        $data = $this->report->overview($this->period(), $this->filters(['device' => 'mobile']));
        $this->assertSame('1', $data['kpis'][0]['value']);
        $this->assertSame('1', $data['kpis'][1]['value']);

        $desktop = $this->report->overview($this->period(), $this->filters(['device' => 'desktop']));
        $this->assertSame('1', $desktop['kpis'][0]['value']);
        $this->assertSame('R$ 129,90', $desktop['kpis'][3]['value']);

        $searches = $this->report->overview($this->period(), $this->filters(['eventName' => 'search']));
        $this->assertSame('R$ 0,00', $searches['kpis'][3]['value']);
        $this->assertSame('0', $searches['kpis'][4]['value']);
    }

    public function test_product_filter_uses_matching_order_items_in_breakdowns(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['id' => 10, 'category_id' => $category->id]);
        Product::factory()->create(['id' => 11, 'category_id' => $category->id]);

        DB::table('order_items')->insert([
            [
                'order_id' => 1, 'product_id' => $product->id, 'product_name' => $product->name,
                'regular_unit_price' => 10000, 'unit_price' => 10000, 'quantity' => 1, 'total' => 10000,
                'created_at' => '2026-12-11 12:10:00', 'updated_at' => '2026-12-11 12:10:00',
            ],
            [
                'order_id' => 1, 'product_id' => 11, 'product_name' => 'Outro produto',
                'regular_unit_price' => 2990, 'unit_price' => 2990, 'quantity' => 1, 'total' => 2990,
                'created_at' => '2026-12-11 12:10:00', 'updated_at' => '2026-12-11 12:10:00',
            ],
        ]);

        $data = $this->report->overview($this->period(), $this->filters(['productId' => '10']));
        $this->assertSame('R$ 100,00', $data['kpis'][3]['value']);

        $desktop = collect($data['breakdowns'][1]['rows'])->firstWhere('label', 'Computador');
        $this->assertSame(1, $desktop['orders']);
        $this->assertSame(10000, $desktop['revenue_cents']);
    }

    public function test_retention_marks_only_matured_cohorts_and_diagnostics_are_safe(): void
    {
        $retention = $this->report->retention($this->period(), $this->filters());
        $this->assertSame('2', $retention['kpis'][4]['value']);
        $this->assertNotEmpty($retention['table']['rows']);
        $this->assertSame('—', $retention['kpis'][1]['value']);
        $this->assertSame('—', $retention['table']['rows'][0][3]);

        $diagnostics = app(BuildAnalyticsDiagnostics::class)->execute();
        $this->assertTrue($diagnostics['technical_enabled']);
        $this->assertSame(2, $diagnostics['counts']['daily_sessions']);
        $this->assertArrayHasKey('scheduler', $diagnostics);
        $this->assertArrayNotHasKey('secret', $diagnostics);
    }

    public function test_late_paid_order_keeps_original_origin_without_inflating_conversion_or_revenue(): void
    {
        DB::table('analytics_daily_events')->where('event_name', 'purchase')->update([
            'date' => '2026-12-14', 'occurred_at' => '2026-12-14 10:00:00.000', 'value_cents' => 999,
        ]);
        $duplicate = (array) DB::table('analytics_daily_events')->where('event_name', 'purchase')->first();
        unset($duplicate['id']);
        DB::table('analytics_daily_events')->insert(array_replace($duplicate, ['event_uuid' => (string) Str::uuid()]));
        $session = (array) DB::table('analytics_daily_sessions')->where('session_id', 2)->first();
        unset($session['id']);
        DB::table('analytics_daily_sessions')->insert(array_replace($session, ['date' => '2026-12-12']));

        $today = $this->report->overview(AnalyticsPeriod::fromPreset('today'), $this->filters(['device' => 'desktop']));
        $this->assertSame('R$ 129,90', $today['kpis'][3]['value']);
        $this->assertSame('1', $today['kpis'][4]['value']);
        $this->assertSame('—', $today['kpis'][5]['value']);
        $range = $this->report->overview($this->period(), $this->filters(['device' => 'desktop']));
        $this->assertSame('1', $range['kpis'][1]['value']);
        $this->assertSame('100,0%', $range['kpis'][5]['value']);
        $this->assertSame(12990, $range['breakdowns'][1]['rows'][0]['revenue_cents']);

        DB::table('payments')->where('order_id', 1)->update(['environment' => 'sandbox']);
        $sandbox = $this->report->overview($this->period(), $this->filters());
        $this->assertSame('0', $sandbox['kpis'][4]['value']);
        $this->assertSame('R$ 0,00', $sandbox['kpis'][3]['value']);
    }

    public function test_funnel_requires_ordered_events_and_a_purchase_of_the_same_order(): void
    {
        $steps = fn (): array => array_column($this->report->conversion($this->period(), $this->filters())['funnel']['steps'], 'value');
        $this->assertSame([2, 1, 0, 0, 0, 0], $steps());
        $view = (array) DB::table('analytics_daily_events')->where('event_name', 'view_item')->first();
        unset($view['id']);
        DB::table('analytics_daily_events')->insert(array_replace($view, [
            'event_uuid' => (string) Str::uuid(), 'session_id' => 2, 'visitor_id' => 2,
            'date' => '2026-12-11', 'occurred_at' => '2026-12-11 12:07:00.000',
        ]));
        $this->assertSame([2, 2, 1, 1, 1, 1], $steps());
        DB::table('analytics_daily_events')->where('event_name', 'order_created')->update(['order_id' => 99]);
        $this->assertSame([2, 2, 1, 1, 1, 0], $steps());
        $this->assertSame(0.0, $this->report->conversion($this->period(), $this->filters())['funnel']['checkout_abandonment']);
        DB::table('analytics_daily_events')->where('event_name', 'order_created')->delete();
        $this->assertSame(100.0, $this->report->conversion($this->period(), $this->filters())['funnel']['checkout_abandonment']);
    }

    private function period(): AnalyticsPeriod
    {
        return AnalyticsPeriod::fromPreset('7d');
    }

    /** @param array<string, mixed> $input */
    private function filters(array $input = []): AnalyticsFilters
    {
        return AnalyticsFilters::fromArray($input);
    }

    private function seedFacts(): void
    {
        DB::table('orders')->insert([
            'id' => 1, 'number' => 'SABA-000001', 'checkout_token' => (string) Str::uuid(),
            'checkout_session_hash' => str_repeat('a', 64), 'customer_name' => 'Cliente',
            'customer_email' => 'cliente@example.com', 'customer_phone' => '11999999999',
            'customer_document' => '12345678901', 'status' => 'paid', 'payment_status' => 'approved',
            'subtotal_cents' => 12990, 'shipping_cents' => 0, 'discount_cents' => 0, 'total_cents' => 12990,
            'shipping_option_id' => 'pickup', 'shipping_name' => 'Retirada', 'shipping_description' => 'Retirada na loja',
            'created_at' => '2026-12-11 12:10:00', 'updated_at' => '2026-12-11 12:10:00',
        ]);
        DB::table('payments')->insert([
            'order_id' => 1, 'gateway' => 'asaas', 'environment' => 'production', 'external_id' => 'checkout-1',
            'status' => 'approved', 'provider_status' => 'PAID', 'amount_cents' => 12990, 'is_demo' => false,
        ]);
        $sessions = [
            ['id' => 1, 'visitor' => 1, 'date' => '2026-12-10', 'device' => 'mobile', 'source' => 'organic_search', 'city' => 'São Paulo', 'page_views' => 3, 'engagement' => 45000],
            ['id' => 2, 'visitor' => 2, 'date' => '2026-12-11', 'device' => 'desktop', 'source' => 'paid_campaign', 'city' => 'Campinas', 'page_views' => 2, 'engagement' => 12000],
        ];
        foreach ($sessions as $session) {
            DB::table('analytics_daily_sessions')->insert([
                'date' => $session['date'],
                'session_id' => $session['id'],
                'visitor_id' => $session['visitor'],
                'started_at' => $session['date'].' 12:00:00.000',
                'landing_page' => '/',
                'exit_page' => '/checkout',
                'traffic_source' => $session['source'],
                'utm_source' => $session['source'] === 'paid_campaign' ? 'google' : null,
                'utm_medium' => $session['source'] === 'paid_campaign' ? 'cpc' : null,
                'utm_campaign' => $session['source'] === 'paid_campaign' ? 'dezembro' : null,
                'country_code' => 'BR',
                'region_code' => 'SP',
                'region_name' => 'São Paulo',
                'city' => $session['city'],
                'device_type' => $session['device'],
                'browser' => 'Chrome',
                'operating_system' => 'Android',
                'page_views_count' => $session['page_views'],
                'engagement_ms' => $session['engagement'],
                'is_bounce' => false,
                'is_engaged' => true,
                'consolidated_at' => '2026-12-14 14:45:00.000',
            ]);
        }

        $events = [
            [1, 'page_view', '/', null, null, '2026-12-10 12:00:00.000'],
            [2, 'page_view', '/produto/furadeira', null, null, '2026-12-11 12:00:00.000'],
            [1, 'search', '/busca', null, 'furadeira', '2026-12-10 12:05:00.000'],
            [1, 'search_no_results', '/busca', null, 'serra circular', '2026-12-10 12:06:00.000'],
            [1, 'view_item', '/produto/furadeira', 10, null, '2026-12-10 12:07:00.000'],
            [2, 'add_to_cart', '/carrinho', 10, null, '2026-12-11 12:08:00.000'],
            [2, 'checkout_started', '/checkout', null, null, '2026-12-11 12:09:00.000'],
            [2, 'order_created', '/pedido/1', null, null, '2026-12-11 12:10:00.000'],
            [2, 'purchase', '/pedido/1', 10, null, '2026-12-11 12:11:00.000'],
        ];
        foreach ($events as [$session, $name, $path, $productId, $term, $at]) {
            DB::table('analytics_daily_events')->insert([
                'date' => substr($at, 0, 10),
                'event_uuid' => (string) Str::uuid(),
                'session_id' => $session,
                'visitor_id' => $session,
                'event_name' => $name,
                'page_path' => $path,
                'product_id' => $productId,
                'order_id' => in_array($name, ['purchase', 'order_created'], true) ? 1 : null,
                'value_cents' => $name === 'purchase' ? 12990 : null,
                'search_term' => $term,
                'occurred_at' => $at,
                'consolidated_at' => '2026-12-14 14:45:00.000',
            ]);
        }
    }
}
