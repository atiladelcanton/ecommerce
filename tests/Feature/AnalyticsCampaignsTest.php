<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Analytics\AnalyticsAcquisition;
use App\Actions\Analytics\GenerateAnalyticsCampaignLinkAction;
use App\Actions\Analytics\SaveAnalyticsCampaignAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Access\Models\AdminGroup;
use App\Domain\Analytics\Models\AnalyticsCampaign;
use App\Filament\Pages\Analytics\Campaigns;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

final class AnalyticsCampaignsTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaign_identifier_remains_stable_after_rename(): void
    {
        $action = app(SaveAnalyticsCampaignAction::class);
        $campaign = $action->execute(['name' => 'Lançamento Verão', 'status' => 'active']);
        $renamed = $action->execute(['name' => 'Nova coleção', 'status' => 'active'], $campaign);

        self::assertSame('lancamento-verao', $renamed->identifier);
        self::assertSame('Nova coleção', $renamed->name);
    }

    public function test_link_generation_preserves_other_query_parameters_and_replaces_utm(): void
    {
        Config::set('app.url', 'https://loja.test');
        $campaign = AnalyticsCampaign::query()->create(['name' => 'Campanha', 'identifier' => 'campanha', 'status' => 'active']);
        $data = ['destination_type' => 'custom', 'custom_url' => 'https://loja.test/?ref=menu&utm_source=old&utm_campaign=old&UTM_MEDIUM=old',
            'channel' => 'instagram', 'placement' => 'stories', 'content' => 'lancamento especial'];
        $action = app(GenerateAnalyticsCampaignLinkAction::class);
        $link = $action->execute($campaign, $data);
        $again = $action->execute($campaign, $data);
        parse_str((string) parse_url($link->destination_url, PHP_URL_QUERY), $query);

        self::assertSame($link->id, $again->id);
        self::assertSame('menu', $query['ref']);
        self::assertSame('instagram', $query['utm_source']);
        self::assertSame('social', $query['utm_medium']);
        self::assertSame('campanha', $query['utm_campaign']);
        self::assertArrayNotHasKey('UTM_MEDIUM', $query);
        self::assertSame('lancamento especial', $query['utm_content']);
        self::assertSame(1, $campaign->links()->count());
        $this->get(parse_url($link->destination_url, PHP_URL_PATH).'?'.parse_url($link->destination_url, PHP_URL_QUERY))->assertOk();
        $otherLink = $action->execute($campaign, array_replace($data, ['custom_url' => 'https://loja.test/produtos?ref=menu']));
        parse_str((string) parse_url($otherLink->destination_url, PHP_URL_QUERY), $otherQuery);
        self::assertNotSame($query['utm_content'], $otherQuery['utm_content']);
    }

    public function test_external_custom_domain_is_rejected(): void
    {
        $campaign = AnalyticsCampaign::query()->create(['name' => 'Campanha', 'identifier' => 'campanha', 'status' => 'active']);

        $this->expectException(ValidationException::class);
        app(GenerateAnalyticsCampaignLinkAction::class)->execute($campaign, ['destination_type' => 'custom',
            'custom_url' => 'https://evil.example/steal', 'channel' => 'whatsapp', 'placement' => 'status']);
    }

    public function test_acquisition_classifier_recognizes_generated_messaging_and_referral_mediums(): void
    {
        $messaging = app(AnalyticsAcquisition::class)->resolve(Request::create('/?utm_source=whatsapp&utm_medium=messaging'), []);
        $referral = app(AnalyticsAcquisition::class)->resolve(Request::create('/?utm_source=sites-parceiros&utm_medium=referral'), []);

        self::assertSame('messaging', $messaging['traffic_source']);
        self::assertSame('referral', $referral['traffic_source']);
    }

    public function test_campaign_report_uses_consolidated_sessions_and_approved_purchase_events_once(): void
    {
        $this->actingAs(User::factory()->create());
        $campaign = AnalyticsCampaign::query()->create(['name' => 'Campanha real', 'identifier' => 'campanha-real', 'status' => 'active']);
        $date = now((string) config('app.timezone'))->toDateString();
        DB::table('analytics_daily_sessions')->insert([
            'date' => $date, 'session_id' => 701, 'visitor_id' => 801, 'started_at' => now('UTC'),
            'landing_page' => '/', 'exit_page' => '/produto/item', 'traffic_source' => 'social', 'utm_source' => 'instagram',
            'utm_medium' => 'social', 'utm_campaign' => 'campanha-real', 'utm_content' => 'stories', 'page_views_count' => 2,
            'engagement_ms' => 0, 'is_bounce' => false, 'is_engaged' => true, 'consolidated_at' => now('UTC'),
        ]);
        foreach ([['page_view', null, null], ['add_to_cart', null, null], ['order_created', 901, 12900], ['purchase', 901, 12900]] as [$name, $orderId, $value]) {
            DB::table('analytics_daily_events')->insert([
                'date' => $date, 'event_uuid' => (string) Str::uuid(), 'session_id' => 701, 'visitor_id' => 801,
                'event_name' => $name, 'page_path' => '/', 'order_id' => $orderId, 'value_cents' => $value,
                'occurred_at' => now('UTC'), 'consolidated_at' => now('UTC'),
            ]);
        }

        Livewire::test(Campaigns::class)->set('selectedCampaignId', $campaign->id)
            ->assertSee('Campanha real')->assertSee('R$ 129,00')->assertSee('Compras aprovadas');
    }

    public function test_analytics_view_permission_protects_campaign_page_and_management(): void
    {
        $group = AdminGroup::query()->where('slug', 'operacional')->firstOrFail();
        $user = User::factory()->create();
        $user->adminGroup()->associate($group)->save();
        $this->actingAs($user);

        self::assertTrue(AdminPermissions::check(AdminPermissions::ANALYTICS_VIEW));
        self::assertTrue(AdminPermissions::check(AdminPermissions::ANALYTICS_CAMPAIGNS));
        $response = $this->get(Campaigns::getUrl());
        $response->assertOk()->assertSee('Campanhas de divulgação');
        Livewire::test(Campaigns::class)->assertSee('Cadastrar campanha');
    }
}
