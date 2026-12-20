<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Actions\Analytics\AnalyticsGeolocationDiagnostic;
use App\Domain\Access\AdminPermissions;
use App\Domain\Access\Models\AdminGroup;
use App\Filament\Pages\Analytics\Acquisition;
use App\Filament\Pages\Analytics\AnalyticsSettingsPage;
use App\Filament\Pages\Analytics\Audience;
use App\Filament\Pages\Analytics\Campaigns;
use App\Filament\Pages\Analytics\Conversion;
use App\Filament\Pages\Analytics\Diagnostics;
use App\Filament\Pages\Analytics\Events;
use App\Filament\Pages\Analytics\Locations;
use App\Filament\Pages\Analytics\Navigation;
use App\Filament\Pages\Analytics\Overview;
use App\Filament\Pages\Analytics\Products;
use App\Filament\Pages\Analytics\Realtime;
use App\Filament\Pages\Analytics\Retention;
use App\Filament\Pages\Analytics\Searches;
use App\Filament\Pages\Analytics\Technology;
use App\Models\User;
use App\Support\Analytics\AnalyticsSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

final class AnalyticsPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    public function test_administrator_can_open_all_analytics_pages(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            Overview::class, Realtime::class, Audience::class, Acquisition::class, Campaigns::class, Locations::class,
            Technology::class, Navigation::class, Searches::class, Products::class, Events::class,
            Conversion::class, Retention::class, AnalyticsSettingsPage::class, Diagnostics::class,
        ] as $page) {
            $this->get($page::getUrl())->assertOk();
        }
    }

    public function test_diagnostics_page_shows_sanitized_geolocation_check(): void
    {
        $this->actingAs(User::factory()->create());
        AnalyticsGeolocationDiagnostic::recordResolution([
            'checked_at' => '2026-12-17T12:00:00+00:00',
            'server_provider' => 'cloudflare',
            'admin_provider' => 'cloudflare',
            'effective_provider' => 'cloudflare',
            'direct_peer_enabled' => true,
            'shared_secret_configured' => false,
            'shared_secret_header_present' => false,
            'shared_secret_valid' => false,
            'peer_present' => true,
            'peer_is_cloudflare' => true,
            'peer_is_trusted_proxy' => false,
            'trusted' => true,
            'trust_reason' => 'cloudflare_peer',
            'headers_present' => ['CF-IPCountry' => true, 'CF-Region' => true, 'CF-Region-Code' => true, 'CF-IPCity' => true],
            'fields' => [
                'country_code' => ['present' => true, 'valid' => true, 'value' => 'BR'],
                'region_code' => ['present' => true, 'valid' => true, 'value' => 'SP'],
                'region_name' => ['present' => true, 'valid' => true, 'value' => 'São Paulo'],
                'city' => ['present' => true, 'valid' => true, 'value' => 'Campinas'],
            ],
            'outcome' => 'resolved',
        ]);
        AnalyticsGeolocationDiagnostic::recordPersistence([
            'country_code' => 'BR', 'region_code' => 'SP', 'region_name' => 'São Paulo', 'city' => 'Campinas',
        ], 'session_created');

        $this->get(Diagnostics::getUrl())->assertOk()
            ->assertSee('Geolocalização — última verificação')
            ->assertSee('Localização resolvida')
            ->assertSee('Campinas')
            ->assertDontSee('198.51.100.30');
    }

    public function test_realtime_hides_consolidated_period_filters(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(Overview::getUrl())->assertOk()->assertSee('Comparar com período anterior');
        $this->get(Realtime::getUrl())->assertOk()->assertDontSee('Comparar com período anterior');
    }

    public function test_search_ranking_can_be_sorted_paginated_and_compared(): void
    {
        $this->actingAs(User::factory()->create());
        $day = now()->toDateString();
        foreach (range(1, 17) as $id) {
            DB::table('analytics_daily_events')->insert([
                'date' => $day, 'event_uuid' => (string) Str::uuid(), 'session_id' => 1, 'visitor_id' => 1,
                'event_name' => 'search', 'page_path' => '/produtos', 'search_term' => sprintf('produto-%02d', $id),
                'occurred_at' => $day.' 12:00:00', 'consolidated_at' => $day.' 12:00:00',
            ]);
        }

        Livewire::test(Searches::class)
            ->assertSee('Comparação de períodos')
            ->call('sortTable', 0)->assertSet('sortColumn', 0)->assertSet('sortDescending', false)
            ->call('nextPage', 'analyticsPage')->assertSet('paginators.analyticsPage', 2)
            ->call('sortTable', 0)->assertSet('sortDescending', true)->assertSet('paginators.analyticsPage', 1)
            ->set('compare', false)->assertDontSee('Comparação de períodos');
    }

    public function test_operational_group_sees_reports_but_not_settings(): void
    {
        $group = AdminGroup::query()->where('slug', 'operacional')->sole();
        $this->actingAs(User::factory()->create(['admin_group_id' => $group->id]));

        $this->assertTrue(Overview::canAccess());
        $this->assertTrue(Diagnostics::canAccess());
        $this->assertTrue(Campaigns::canAccess());
        $this->assertFalse(AnalyticsSettingsPage::canAccess());

        $this->get(Overview::getUrl())->assertOk();
        $this->get(AnalyticsSettingsPage::getUrl())->assertForbidden();
    }

    public function test_settings_persist_with_validation(): void
    {
        config(['analytics.enabled' => true]);
        $this->actingAs(User::factory()->create());

        Livewire::test(AnalyticsSettingsPage::class)
            ->fillForm([
                'analytics_enabled' => true,
                'analytics_exclude_admins' => false,
                'analytics_exclude_bots' => true,
                'analytics_retention_days' => 120,
                'analytics_consolidated_retention_months' => 18,
                'options.abandonment_hours' => 48,
                'options.monitor_engagement' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('store_settings', [
            'id' => 1,
            'analytics_enabled' => true,
            'analytics_exclude_admins' => false,
            'analytics_retention_days' => 120,
            'analytics_consolidated_retention_months' => 18,
        ]);
        $this->assertSame(48, AnalyticsSettings::abandonmentHours());
        $this->assertFalse(AnalyticsSettings::options()['monitor_engagement']);

        Livewire::test(AnalyticsSettingsPage::class)
            ->fillForm([
                'analytics_enabled' => true,
                'analytics_exclude_admins' => true,
                'analytics_exclude_bots' => true,
                'analytics_retention_days' => 10,
                'analytics_consolidated_retention_months' => 18,
            ])
            ->call('save')
            ->assertHasFormErrors(['analytics_retention_days']);
    }

    public function test_custom_group_requires_both_analytics_permissions(): void
    {
        $group = AdminGroup::query()->create([
            'name' => 'Leitura',
            'slug' => 'leitura',
            'permissions' => [AdminPermissions::ANALYTICS_VIEW],
        ]);
        $this->actingAs(User::factory()->create(['admin_group_id' => $group->id]));

        $this->assertTrue(Overview::canAccess());
        $this->assertFalse(AnalyticsSettingsPage::canAccess());
        $this->assertFalse(Campaigns::canAccess());
    }
}
