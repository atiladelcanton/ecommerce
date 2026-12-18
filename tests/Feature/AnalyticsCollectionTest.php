<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Analytics\AnalyticsGeolocationDiagnostic;
use App\Actions\Analytics\AnalyticsIdentity;
use App\Actions\Analytics\BuildAnalyticsDiagnostics;
use App\Actions\Analytics\BuildAnalyticsReport;
use App\Domain\Analytics\ValueObjects\AnalyticsFilters;
use App\Domain\Analytics\ValueObjects\AnalyticsPeriod;
use App\Domain\Catalog\Models\Product;
use App\Domain\Settings\Models\StoreSetting;
use App\Filament\Pages\Analytics\Searches;
use App\Livewire\Store\ProductList;
use App\Livewire\Store\SearchAutocomplete;
use App\Models\User;
use App\Support\Consent\CookieConsent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

final class AnalyticsCollectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-15 15:00:00.125', 'UTC'));
        $this->withCredentials();
        config(['analytics.enabled' => true]);
    }

    public function test_collection_is_disabled_or_requires_consent_and_identity(): void
    {
        config(['analytics.enabled' => false]);
        $response = $this->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNotFound();
        $this->assertNoStore($response);
        $this->assertDatabaseCount('analytics_visitors', 0);

        config(['analytics.enabled' => true]);
        $response = $this->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertForbidden();
        $this->assertNoStore($response);

        $this->withCookie(CookieConsent::cookieName(), json_encode(CookieConsent::buildState(['analytics']), JSON_THROW_ON_ERROR))
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertForbidden();
        $this->assertDatabaseCount('analytics_visitors', 0);
        $this->assertDatabaseCount('analytics_events', 0);
    }

    public function test_valid_batch_creates_visitor_session_and_event_once_and_sanitizes_acquisition_and_device(): void
    {
        $uuid = (string) Str::uuid();
        $product = Product::factory()->create();
        $pageView = $this->event(['properties' => []]);
        $viewItem = $this->event([
            'name' => 'view_item',
            'properties' => ['product_id' => $product->id, 'category_id' => $product->category_id],
        ]);
        $payload = $this->payload([$viewItem, $pageView], [
            'acquisition' => [
                'utm_source' => 'Google Ads',
                'utm_medium' => 'cpc',
                'utm_campaign' => 'verao-2026',
                'utm_term' => '12345678@example.test',
                'referrer_domain' => 'google.com',
            ],
        ]);

        $response = $this->withTracking($uuid)
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1')
            ->postJson(route('store.analytics.collect'), $payload)
            ->assertNoContent();
        $this->assertNoStore($response);

        $visitor = DB::table('analytics_visitors')->where('visitor_uuid', $uuid)->sole();
        $session = DB::table('analytics_sessions')->where('visitor_id', $visitor->id)->sole();
        $this->assertSame('Google Ads', $session->utm_source);
        $this->assertSame('cpc', $session->utm_medium);
        $this->assertSame('verao-2026', $session->utm_campaign);
        $this->assertNull($session->utm_term);
        $this->assertSame('paid_search', $session->traffic_source);
        $this->assertSame('google.com', $session->referrer_domain);
        $this->assertSame('mobile', $session->device_type);
        $this->assertSame('Safari', $session->browser);
        $this->assertSame('iOS', $session->operating_system);
        $this->assertSame('/produtos', $session->landing_page);
        $this->assertSame(1, (int) $session->page_views_count);
        $this->assertDatabaseCount('analytics_events', 2);
        $this->assertDatabaseHas('analytics_events', ['event_uuid' => $viewItem['id'], 'event_name' => 'view_item', 'product_id' => $product->id]);

        // Replaying the same UUIDs is acknowledged without another row or counter increment.
        $this->postJson(route('store.analytics.collect'), $payload)->assertNoContent();
        $this->assertDatabaseCount('analytics_events', 2);
        $this->assertSame(1, (int) DB::table('analytics_sessions')->where('id', $session->id)->value('page_views_count'));
    }

    public function test_malformed_oversized_and_invalid_payloads_are_rejected_without_storage(): void
    {
        $uuid = (string) Str::uuid();
        $this->withTracking($uuid);
        $uri = route('store.analytics.collect');

        $this->assertNoStore($this->call('POST', $uri, [], [], [], ['CONTENT_TYPE' => 'text/plain', 'HTTP_ACCEPT' => 'application/json'], '{}')
            ->assertStatus(415));
        $this->assertNoStore($this->call('POST', $uri, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], str_repeat('a', 16385))
            ->assertStatus(413));
        $this->postJson($uri, ['events' => [['name' => 'page_view']]])->assertStatus(422);
        $this->postJson($uri, $this->payload([$this->event(['name' => 'purchase'])]))->assertStatus(422);
        $this->postJson($uri, $this->payload([$this->event(['path' => '/pedido/123?token=secret'])]))->assertStatus(422);
        $this->postJson($uri, $this->payload([$this->event(['properties' => ['unknown' => 1]])]))->assertStatus(422);
        $this->postJson($uri, $this->payload([$this->event(), $this->event()], ['extra' => true]))->assertStatus(422);
        $this->postJson($uri, ['events' => array_fill(0, 21, $this->event())])->assertStatus(422);

        $this->assertDatabaseCount('analytics_visitors', 0);
        $this->assertDatabaseCount('analytics_sessions', 0);
        $this->assertDatabaseCount('analytics_events', 0);
    }

    public function test_consent_mints_identity_revocation_tombstones_and_reacceptance_uses_a_new_identity(): void
    {
        $accept = $this->post(route('store.cookie-consent'), ['action' => 'accept_optional'])->assertRedirect();
        $consent = json_decode($accept->getCookie(CookieConsent::cookieName())->getValue(), true);
        $identity = json_decode($accept->getCookie(AnalyticsIdentity::COOKIE)->getValue(), true);
        $this->assertSame(['analytics'], $consent['accepted']);
        $this->assertTrue(Str::isUuid($identity['uuid']));
        $this->assertSame(['analytics'], $this->acceptedFromConsentCookie($accept));

        $this->withCookie(CookieConsent::cookieName(), json_encode($consent, JSON_THROW_ON_ERROR))
            ->withCookie(AnalyticsIdentity::COOKIE, json_encode($identity, JSON_THROW_ON_ERROR))
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();

        $this->assertDatabaseHas('analytics_visitors', ['visitor_uuid' => $identity['uuid'], 'revoked_at' => null]);

        $reject = $this->withCookie(AnalyticsIdentity::COOKIE, json_encode($identity, JSON_THROW_ON_ERROR))
            ->post(route('store.cookie-consent'), ['action' => 'reject_optional'])
            ->assertRedirect();
        $this->assertSame([], json_decode($reject->getCookie(CookieConsent::cookieName())->getValue(), true)['accepted']);
        $this->assertSame('', $reject->getCookie(AnalyticsIdentity::COOKIE)->getValue());
        $this->assertNotNull(DB::table('analytics_visitors')->where('visitor_uuid', $identity['uuid'])->value('revoked_at'));

        // A retried old request or a stale acceptance cannot reuse the revoked identity.
        $rejectedConsent = json_decode($reject->getCookie(CookieConsent::cookieName())->getValue(), true);
        $this->withCookie(CookieConsent::cookieName(), json_encode($rejectedConsent, JSON_THROW_ON_ERROR))
            ->withCookie(AnalyticsIdentity::COOKIE, json_encode($identity, JSON_THROW_ON_ERROR))
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertForbidden();
        $this->withCookie(CookieConsent::cookieName(), json_encode($consent, JSON_THROW_ON_ERROR))
            ->withCookie(AnalyticsIdentity::COOKIE, json_encode($identity, JSON_THROW_ON_ERROR))
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertForbidden();

        $again = $this->withCookie(CookieConsent::cookieName(), json_encode($rejectedConsent, JSON_THROW_ON_ERROR))
            ->withCookie(AnalyticsIdentity::COOKIE, json_encode($identity, JSON_THROW_ON_ERROR))
            ->post(route('store.cookie-consent'), ['action' => 'accept_optional'])
            ->assertRedirect();
        $replacement = json_decode($again->getCookie(AnalyticsIdentity::COOKIE)->getValue(), true);
        $this->assertNotSame($identity['uuid'], $replacement['uuid']);
        $this->assertDatabaseStillRevoked($identity['uuid']);
    }

    public function test_backfill_counters_references_engagement_and_session_rollover(): void
    {
        $uuid = (string) Str::uuid();
        $product = Product::factory()->create();
        $slug = '/produto/'.$product->slug;
        $this->withTracking($uuid);

        $item = $this->event(['name' => 'view_item', 'path' => $slug, 'properties' => ['product_id' => $product->id]]);
        $this->postJson(route('store.analytics.collect'), $this->payload([$item]))->assertNoContent();
        $firstSession = DB::table('analytics_sessions')->sole();
        $this->assertSame('direct_unknown', $firstSession->traffic_source);

        $pageView = $this->event(['at' => $item['at'] + 1000]);
        $this->postJson(route('store.analytics.collect'), $this->payload([$pageView], [
            'acquisition' => ['referrer_domain' => 'google.com.br'],
        ]))->assertNoContent();

        $session = DB::table('analytics_sessions')->where('id', $firstSession->id)->sole();
        $this->assertSame('/produtos', $session->landing_page);
        $this->assertSame('organic_search', $session->traffic_source);
        $this->assertSame('google.com.br', $session->referrer_domain);
        $this->assertSame(1, (int) $session->page_views_count);

        $engagement = $this->event([
            'name' => 'page_engagement',
            'at' => $pageView['at'] + 2000,
            'properties' => ['page_view_id' => $pageView['id'], 'engagement_time_ms' => 1500],
        ]);
        $secondView = $this->event(['at' => $pageView['at'] + 3000]);
        $invalidProduct = $this->event(['name' => 'view_item', 'path' => $slug, 'properties' => ['product_id' => 999999]]);
        $invalidBanner = $this->event(['name' => 'view_banner', 'path' => '/', 'properties' => ['banner_id' => 999999]]);
        $this->postJson(route('store.analytics.collect'), $this->payload([$engagement, $secondView, $invalidProduct, $invalidBanner]))
            ->assertNoContent();

        $session = DB::table('analytics_sessions')->where('id', $firstSession->id)->sole();
        $this->assertSame(2, (int) $session->page_views_count);
        $this->assertSame(1500, (int) $session->engagement_ms);
        $this->assertDatabaseHas('analytics_events', ['event_uuid' => $engagement['id'], 'event_name' => 'page_engagement']);
        $this->assertDatabaseMissing('analytics_events', ['event_uuid' => $invalidProduct['id']]);
        $this->assertDatabaseMissing('analytics_events', ['event_uuid' => $invalidBanner['id']]);

        $this->travelTo(Carbon::parse('2026-12-15 15:31:00.125', 'UTC'));
        $lateView = $this->event();
        $this->postJson(route('store.analytics.collect'), $this->payload([$lateView]))->assertNoContent();
        $this->assertDatabaseCount('analytics_sessions', 2);
        $this->assertDatabaseCount('analytics_events', 5);
    }

    public function test_cloudflare_location_requires_a_trusted_peer_or_shared_secret_and_never_stores_ip(): void
    {
        config([
            'analytics.geolocation_provider' => 'cloudflare',
            'analytics.cloudflare_direct_peer' => true,
            'analytics.cloudflare_secret' => 'shared-origin-secret',
        ]);
        $headers = [
            'CF-IPCountry' => 'br',
            'CF-Region-Code' => 'SP',
            'CF-Region' => 'São Paulo',
            'CF-IPCity' => 'Campinas',
            'CF-Connecting-IP' => '198.51.100.25',
            'User-Agent' => 'Mozilla/5.0',
        ];

        $trustedUuid = (string) Str::uuid();
        $this->withTracking($trustedUuid)
            ->withServerVariables(['REMOTE_ADDR' => '173.245.48.10'])
            ->withHeaders($headers)
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();
        $trustedVisitor = DB::table('analytics_visitors')->where('visitor_uuid', $trustedUuid)->sole();
        $trustedSession = DB::table('analytics_sessions')->where('visitor_id', $trustedVisitor->id)->sole();
        $this->assertSame('BR', $trustedSession->country_code);
        $this->assertSame('SP', $trustedSession->region_code);
        $this->assertSame('São Paulo', $trustedSession->region_name);
        $this->assertSame('Campinas', $trustedSession->city);

        $untrustedUuid = (string) Str::uuid();
        $this->withTracking($untrustedUuid)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
            ->withHeaders($headers)
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();
        $untrustedVisitor = DB::table('analytics_visitors')->where('visitor_uuid', $untrustedUuid)->sole();
        $untrustedSession = DB::table('analytics_sessions')->where('visitor_id', $untrustedVisitor->id)->sole();
        $this->assertNull($untrustedSession->country_code);
        $this->assertNull($untrustedSession->city);

        config(['analytics.cloudflare_direct_peer' => false]);
        $secretUuid = (string) Str::uuid();
        $this->withTracking($secretUuid)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
            ->withHeaders($headers + ['X-Analytics-Origin' => 'shared-origin-secret'])
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();
        $secretVisitor = DB::table('analytics_visitors')->where('visitor_uuid', $secretUuid)->sole();
        $this->assertSame('BR', DB::table('analytics_sessions')->where('visitor_id', $secretVisitor->id)->value('country_code'));

        $wrongUuid = (string) Str::uuid();
        $this->withTracking($wrongUuid)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
            ->withHeaders($headers + ['X-Analytics-Origin' => 'wrong-secret'])
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();
        $wrongVisitor = DB::table('analytics_visitors')->where('visitor_uuid', $wrongUuid)->sole();
        $this->assertNull(DB::table('analytics_sessions')->where('visitor_id', $wrongVisitor->id)->value('country_code'));
        $this->assertStringNotContainsString('198.51.100.25', json_encode(DB::table('analytics_sessions')->get(), JSON_THROW_ON_ERROR));
    }

    public function test_storefront_search_hook_persists_only_the_consented_public_term(): void
    {
        Product::factory()->create(['name' => 'Bota', 'slug' => 'bota']);
        $uuid = (string) Str::uuid();

        $this->withTracking($uuid)->get($this->searchUrl('BOTA'))->assertOk();
        $this->assertDatabaseHas('analytics_events', ['event_name' => 'search', 'page_path' => '/produtos']);
        $event = DB::table('analytics_events')->where('event_name', 'search')->sole();
        $properties = json_decode($event->properties, true);
        ksort($properties);
        $this->assertSame(['result_count' => 1, 'search_context' => 'header', 'search_term' => 'bota'], $properties);
    }

    public function test_submitted_searches_flow_to_the_report_without_retries_or_livewire_duplicates(): void
    {
        Product::factory()->create(['name' => 'Tinta Azul', 'slug' => 'tinta-azul']);
        $submitted = $this->searchUrl('TINTA AZUL');
        $this->get($submitted)->assertOk()->assertSee('1 produto encontrado');
        $this->assertDatabaseCount('analytics_events', 0);
        $this->withTracking((string) Str::uuid());

        $this->get(route('store.products', ['busca' => 'TINTA AZUL']))->assertOk();
        Livewire::test(SearchAutocomplete::class)->set('term', 'tin')->set('term', 'tinta');
        Livewire::withQueryParams(['busca' => 'TINTA AZUL'])->test(ProductList::class)->set('sort', 'menor-preco')->call('$refresh');
        $this->assertDatabaseCount('analytics_events', 0);

        $this->get($submitted)->assertOk();
        $this->artisan('analytics:consolidate')->assertSuccessful();
        $this->get($submitted)->assertOk();
        $this->get($this->searchUrl('TINTA AZUL', ['busca_origem' => 'autocomplete_results']))->assertOk();
        foreach (['verniz inexistente', 'cliente@example.test', '123.456.789-00', '(11) 98765-4321', 'senha=segredo'] as $term) {
            $this->get($this->searchUrl($term))->assertOk()->assertSee('0 produtos encontrados');
        }
        // A public catalog label may also be available when storefront filters exclude the product.
        $this->get($this->searchUrl('TINTA AZUL', ['categoria' => 'outra']))->assertOk();
        $this->assertDatabaseCount('analytics_events', 8);
        $this->assertDatabaseCount('analytics_sessions', 1);
        $hidden = DB::table('analytics_events')->where('event_name', 'search_no_results')->get();
        $this->assertSame(5, $hidden->filter(function ($event): bool {
            $properties = json_decode($event->properties, true);
            ksort($properties);

            return $properties === ['result_count' => 0, 'search_context' => 'header'];
        })->count());

        $this->artisan('analytics:consolidate')->assertSuccessful();
        $this->artisan('analytics:consolidate')->assertSuccessful();
        $this->assertDatabaseCount('analytics_daily_events', 8);
        $report = app(BuildAnalyticsReport::class);
        $today = AnalyticsPeriod::fromPreset('today');
        $data = $report->searches($today, AnalyticsFilters::fromArray([]));
        $this->assertSame(['8', '6', '75,0%', '1', '2', '1', '0,3', '5'], array_column($data['kpis'], 'value'));
        $this->assertSame(['tinta-azul', '3', '1', '1', '1', '33,3%', '0,7', '2'], $data['table']['rows'][0]);
        $this->assertSame('6', $report->searches($today, AnalyticsFilters::fromArray(['eventName' => 'search_no_results']))['kpis'][0]['value']);
        $this->assertSame('0', $report->searches($today, AnalyticsFilters::fromArray(['source' => 'organic_search']))['kpis'][0]['value']);

        $this->actingAs(User::factory()->create())->get(Searches::getUrl(panel: 'admin'))
            ->assertOk()->assertSee('tinta-azul')->assertSee('75,0%')->assertSee('Buscas sem termo exibido')
            ->assertDontSee('cliente@example.test')->assertDontSee('verniz inexistente');
    }

    public function test_geolocation_diagnostic_records_sanitized_resolution_and_persistence(): void
    {
        AnalyticsGeolocationDiagnostic::forget();
        config([
            'analytics.geolocation_provider' => 'cloudflare',
            'analytics.cloudflare_direct_peer' => true,
            'analytics.cloudflare_secret' => 'shared-origin-secret',
        ]);
        $headers = [
            'CF-IPCountry' => 'br',
            'CF-Region-Code' => 'SP',
            'CF-Region' => 'São Paulo',
            'CF-IPCity' => 'Campinas',
            'CF-Connecting-IP' => '198.51.100.25',
            'User-Agent' => 'Mozilla/5.0',
        ];

        $uuid = (string) Str::uuid();
        $this->withTracking($uuid)
            ->withServerVariables(['REMOTE_ADDR' => '173.245.48.10'])
            ->withHeaders($headers)
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();

        $last = AnalyticsGeolocationDiagnostic::lastResolution();
        $this->assertIsArray($last);
        $this->assertSame('resolved', $last['outcome']);
        $this->assertTrue($last['trusted']);
        $this->assertSame('cloudflare_peer', $last['trust_reason']);
        $this->assertSame(
            ['CF-IPCountry' => true, 'CF-Region' => true, 'CF-Region-Code' => true, 'CF-IPCity' => true],
            $last['headers_present'],
        );
        $this->assertSame('BR', $last['fields']['country_code']['value']);
        $this->assertSame('SP', $last['fields']['region_code']['value']);
        $this->assertSame('São Paulo', $last['fields']['region_name']['value']);
        $this->assertSame('Campinas', $last['fields']['city']['value']);

        $persistence = AnalyticsGeolocationDiagnostic::lastPersistence();
        $this->assertIsArray($persistence);
        $this->assertSame('session_created', $persistence['source']);
        $this->assertTrue($persistence['written']);
        $this->assertSame('BR', $persistence['country_code']);
        $this->assertSame('SP', $persistence['region_code']);
        $this->assertSame('São Paulo', $persistence['region_name']);
        $this->assertSame('Campinas', $persistence['city']);

        $serialized = json_encode([$last, $persistence], JSON_THROW_ON_ERROR);
        foreach (['173.245.48.10', '198.51.100.25', 'shared-origin-secret'] as $secretValue) {
            $this->assertStringNotContainsString($secretValue, $serialized);
        }
    }

    public function test_geolocation_diagnostic_shows_disabled_untrusted_and_validated_discards(): void
    {
        AnalyticsGeolocationDiagnostic::forget();
        config(['analytics.geolocation_provider' => 'none']);
        $headers = [
            'CF-IPCountry' => 'br',
            'CF-Region-Code' => 'SP',
            'CF-Region' => 'São Paulo',
            'CF-IPCity' => 'Campinas',
            'User-Agent' => 'Mozilla/5.0',
        ];

        $disabledUuid = (string) Str::uuid();
        $this->withTracking($disabledUuid)
            ->withServerVariables(['REMOTE_ADDR' => '173.245.48.10'])
            ->withHeaders($headers)
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();
        $disabledSession = DB::table('analytics_sessions')->where('visitor_id', DB::table('analytics_visitors')->where('visitor_uuid', $disabledUuid)->value('id'))->sole();
        $this->assertNull($disabledSession->country_code);

        $disabled = AnalyticsGeolocationDiagnostic::lastResolution();
        $this->assertSame('disabled_server', $disabled['outcome']);
        $this->assertTrue($disabled['headers_present']['CF-IPCountry']);
        $this->assertSame('BR', $disabled['fields']['country_code']['value']);
        $this->assertFalse(AnalyticsGeolocationDiagnostic::lastPersistence()['written']);

        config([
            'analytics.geolocation_provider' => 'cloudflare',
            'analytics.cloudflare_direct_peer' => false,
            'analytics.cloudflare_secret' => null,
        ]);
        $untrustedUuid = (string) Str::uuid();
        $this->withTracking($untrustedUuid)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
            ->withHeaders($headers)
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();
        $untrustedSession = DB::table('analytics_sessions')->where('visitor_id', DB::table('analytics_visitors')->where('visitor_uuid', $untrustedUuid)->value('id'))->sole();
        $this->assertNull($untrustedSession->country_code);

        $untrusted = AnalyticsGeolocationDiagnostic::lastResolution();
        $this->assertSame('untrusted_origin', $untrusted['outcome']);
        $this->assertFalse($untrusted['trusted']);
        $this->assertSame('untrusted', $untrusted['trust_reason']);
        $this->assertTrue($untrusted['headers_present']['CF-IPCity']);
        $this->assertStringNotContainsString('198.51.100.30', json_encode($untrusted, JSON_THROW_ON_ERROR));

        config(['analytics.cloudflare_direct_peer' => true]);
        $invalidUuid = (string) Str::uuid();
        $this->withTracking($invalidUuid)
            ->withServerVariables(['REMOTE_ADDR' => '173.245.48.10'])
            ->withHeaders(array_replace($headers, ['CF-IPCity' => str_repeat('x', 81)]))
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();
        $invalidSession = DB::table('analytics_sessions')->where('visitor_id', DB::table('analytics_visitors')->where('visitor_uuid', $invalidUuid)->value('id'))->sole();
        $this->assertSame('BR', $invalidSession->country_code);
        $this->assertNull($invalidSession->city);

        $invalid = AnalyticsGeolocationDiagnostic::lastResolution();
        $this->assertSame('resolved', $invalid['outcome']);
        $this->assertTrue($invalid['fields']['city']['present']);
        $this->assertFalse($invalid['fields']['city']['valid']);
        $this->assertNull($invalid['fields']['city']['value']);
        $this->assertTrue(AnalyticsGeolocationDiagnostic::lastPersistence()['written']);
        $this->assertNull(AnalyticsGeolocationDiagnostic::lastPersistence()['city']);
    }

    public function test_analytics_diagnostics_explain_server_and_admin_geolocation_state(): void
    {
        AnalyticsGeolocationDiagnostic::forget();
        config([
            'analytics.enabled' => true,
            'analytics.geolocation_provider' => 'cloudflare',
            'analytics.cloudflare_direct_peer' => false,
        ]);
        StoreSetting::query()->firstOrCreate(['id' => StoreSetting::MAIN_ID], ['store_name' => 'Loja']);
        DB::table('store_settings')->where('id', StoreSetting::MAIN_ID)->update([
            'analytics_enabled' => true,
            'analytics_options' => json_encode(['geolocation_provider' => 'none'], JSON_THROW_ON_ERROR),
        ]);

        $uuid = (string) Str::uuid();
        $this->withTracking($uuid)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
            ->withHeaders(['CF-IPCountry' => 'BR', 'User-Agent' => 'Mozilla/5.0'])
            ->postJson(route('store.analytics.collect'), $this->payload([$this->event()]))
            ->assertNoContent();

        $diagnostics = app(BuildAnalyticsDiagnostics::class)->execute();
        $this->assertSame('cloudflare', $diagnostics['geolocation']['server_provider']);
        $this->assertSame('none', $diagnostics['geolocation']['admin_provider']);
        $this->assertSame('none', $diagnostics['geolocation']['effective_provider']);
        $this->assertSame('disabled_admin', $diagnostics['geolocation']['last_resolution']['outcome']);
        $this->assertTrue(collect($diagnostics['warnings'])->contains(
            fn (string $warning): bool => str_contains($warning, 'configurações administrativas'),
        ));
        $this->assertArrayNotHasKey('secret', $diagnostics);
        $this->assertStringNotContainsString('198.51.100.30', json_encode($diagnostics, JSON_THROW_ON_ERROR));
        $this->artisan('analytics:diagnose')->assertSuccessful();
    }

    private function searchUrl(string $term, array $extra = []): string
    {
        return route('store.products', $extra + ['busca' => $term, 'busca_id' => (string) Str::uuid(), 'busca_origem' => 'header']);
    }

    private function assertNoStore(TestResponse $response): void
    {
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    private function withTracking(string $uuid): static
    {
        $state = CookieConsent::buildState(['analytics']);

        return $this->withCookie(CookieConsent::cookieName(), json_encode($state, JSON_THROW_ON_ERROR))
            ->withCookie(AnalyticsIdentity::COOKIE, json_encode([
                'uuid' => $uuid,
                'expires' => now('UTC')->addDays(10)->format('Y-m-d H:i:s.v'),
            ], JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    private function payload(array $events, array $extra = []): array
    {
        return ['events' => $events] + $extra;
    }

    /** @return array<string, mixed> */
    private function event(array $overrides = []): array
    {
        return array_replace([
            'id' => (string) Str::uuid(),
            'name' => 'page_view',
            'path' => '/produtos',
            'at' => (int) now('UTC')->getTimestampMs(),
            'properties' => [],
        ], $overrides);
    }

    /** @return list<string> */
    private function acceptedFromConsentCookie(TestResponse $response): array
    {
        return json_decode($response->getCookie(CookieConsent::cookieName())->getValue(), true)['accepted'];
    }

    private function assertDatabaseStillRevoked(string $uuid): void
    {
        $this->assertNotNull(DB::table('analytics_visitors')->where('visitor_uuid', $uuid)->value('revoked_at'));
    }
}
