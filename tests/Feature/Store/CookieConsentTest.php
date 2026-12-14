<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Domain\Customer\Models\Customer;
use App\Domain\Settings\Models\StoreSetting;
use App\Infrastructure\Cart\SessionCart;
use App\Support\Consent\CookieConsent;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CookieConsentTest extends TestCase
{
    use RefreshDatabase;

    private function xpath(string $html): DOMXPath
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function bannerIsHidden(string $html): bool
    {
        return $this->xpath($html)->query('//*[@data-cookie-consent and @hidden]')->length === 1;
    }

    public function test_first_access_shows_the_shared_notice_and_does_not_store_a_preference(): void
    {
        $response = $this->get('/')->assertOk()
            ->assertSee('Cookies e privacidade')
            ->assertSee('Usamos cookies estritamente necessários')
            ->assertSee('Política de privacidade')
            ->assertSee('Entendi')
            ->assertSee('Gerenciar cookies')
            ->assertCookieMissing(CookieConsent::cookieName());

        $this->assertFalse($this->bannerIsHidden($response->getContent()));
        $this->assertSame(1, $this->xpath($response->getContent())->query('//*[@data-cookie-consent]')->length);
    }

    public function test_acknowledgement_is_persisted_with_date_version_and_expiry(): void
    {
        $response = $this->from('/')->post(route('store.cookie-consent'), ['action' => 'acknowledge'])
            ->assertRedirect('/');

        $cookie = $response->getCookie(CookieConsent::cookieName());
        $this->assertNotNull($cookie);
        $state = json_decode($cookie->getValue(), true);

        $this->assertSame(CookieConsent::SCHEMA, $state['schema']);
        $this->assertSame(1, $state['version']);
        $this->assertTrue($state['necessary']);
        $this->assertSame([], $state['accepted']);
        $this->assertNotEmpty($state['decided_at']);
        $this->assertNotEmpty($state['expires_at']);
        $this->assertTrue(now()->lt($state['expires_at']));
    }

    public function test_a_valid_preference_hides_the_notice_on_the_next_navigation(): void
    {
        $state = CookieConsent::buildState();

        $response = $this->withCookie(CookieConsent::cookieName(), json_encode($state))
            ->get('/')->assertOk();

        $this->assertTrue($this->bannerIsHidden($response->getContent()));
    }

    public function test_missing_expired_invalid_json_and_old_version_preferences_show_the_notice_again(): void
    {
        $state = CookieConsent::buildState();

        $expired = $state;
        $expired['expires_at'] = now()->subDay()->toIso8601String();
        $this->assertFalse($this->bannerIsHidden($this->withCookie(CookieConsent::cookieName(), json_encode($expired))->get('/')->getContent()));

        $oldVersion = $state;
        $oldVersion['version'] = 0;
        $this->assertFalse($this->bannerIsHidden($this->withCookie(CookieConsent::cookieName(), json_encode($oldVersion))->get('/')->getContent()));

        $this->assertFalse($this->bannerIsHidden($this->withCookie(CookieConsent::cookieName(), 'not-json')->get('/')->getContent()));
    }

    public function test_a_new_notice_version_requires_a_new_manifestation(): void
    {
        $state = CookieConsent::buildState();
        $this->withCookie(CookieConsent::cookieName(), json_encode($state))->get('/')->assertOk();

        StoreSetting::query()->create(['store_name' => 'Loja', 'cookie_consent_version' => 2]);

        $response = $this->withCookie(CookieConsent::cookieName(), json_encode($state))->get('/')->assertOk();
        $this->assertFalse($this->bannerIsHidden($response->getContent()));
    }

    public function test_optional_categories_can_be_accepted_rejected_personalized_and_revoked(): void
    {
        config(['cookies.categories.functional.enabled' => true]);
        StoreSetting::query()->create(['store_name' => 'Loja']);

        $this->get('/')->assertOk()
            ->assertSee('Aceitar todos')
            ->assertSee('Rejeitar opcionais')
            ->assertSee('Personalizar preferências');

        $accept = $this->from('/')->post(route('store.cookie-consent'), ['action' => 'accept_optional'])->assertRedirect('/');
        $accepted = json_decode($accept->getCookie(CookieConsent::cookieName())->getValue(), true);
        $this->assertSame(['functional'], $accepted['accepted']);
        $this->assertTrue($this->bannerIsHidden($this->withCookie(CookieConsent::cookieName(), json_encode($accepted))->get('/')->getContent()));

        $reject = $this->from('/')->post(route('store.cookie-consent'), ['action' => 'reject_optional'])->assertRedirect('/');
        $rejected = json_decode($reject->getCookie(CookieConsent::cookieName())->getValue(), true);
        $this->assertSame([], $rejected['accepted']);
        $this->assertTrue($this->bannerIsHidden($this->withCookie(CookieConsent::cookieName(), json_encode($rejected))->get('/')->getContent()));

        $personalized = $this->from('/')->post(route('store.cookie-consent'), [
            'action' => 'save_preferences',
            'categories' => ['functional', 'unknown-category'],
        ])->assertRedirect('/');
        $preferences = json_decode($personalized->getCookie(CookieConsent::cookieName())->getValue(), true);
        $this->assertSame(['functional'], $preferences['accepted']);

        $revoked = $this->from('/')->post(route('store.cookie-consent'), ['action' => 'reject_optional'])->assertRedirect('/');
        $revokedState = json_decode($revoked->getCookie(CookieConsent::cookieName())->getValue(), true);
        $this->assertSame([], $revokedState['accepted']);
    }

    public function test_custom_notice_text_is_used_and_rendered_as_plain_text(): void
    {
        StoreSetting::query()->create([
            'store_name' => 'Loja',
            'cookie_notice_title' => 'Privacidade e cookies',
            'cookie_notice_message' => 'Mensagem personalizada <script>alert(1)</script>',
            'cookie_notice_categories' => 'Apenas cookies necessários.',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Privacidade e cookies')
            ->assertSee('Mensagem personalizada')
            ->assertSee('Apenas cookies necessários.')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_consent_keeps_session_authentication_and_cart_working(): void
    {
        $customer = Customer::factory()->create();
        $cart = [
            '1:none' => ['product_id' => 1, 'product_variant_id' => null, 'quantity' => 2],
        ];

        $this->actingAs($customer, 'customer')
            ->withSession([SessionCart::SESSION_KEY => $cart])
            ->from('/carrinho')
            ->post(route('store.cookie-consent'), ['action' => 'acknowledge'])
            ->assertRedirect('/carrinho');

        $this->assertAuthenticatedAs($customer, 'customer');
        $this->assertSame($cart, session(SessionCart::SESSION_KEY));
    }

    public function test_json_requests_receive_the_persisted_preferences(): void
    {
        $response = $this->postJson(route('store.cookie-consent'), ['action' => 'acknowledge'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('preferences.accepted', []);

        $this->assertNotNull($response->getCookie(CookieConsent::cookieName()));
    }

    public static function templates(): array
    {
        return [
            'tema padrão' => [1],
            'Mercatto' => [2],
            'Horizonte' => [3],
            'Essência' => [4],
            'Pulso' => [5],
        ];
    }

    #[DataProvider('templates')]
    public function test_cookie_notice_is_compatible_with_every_storefront_template(int $template): void
    {
        StoreSetting::query()->create(['store_name' => 'Loja', 'template_id' => $template]);

        $response = $this->get('/')->assertOk()
            ->assertSee('data-cookie-consent', false)
            ->assertSee('Gerenciar cookies')
            ->assertSee('href="'.route('store.privacy').'"', false);

        if ($template > 1) {
            $this->assertStringContainsString('store-template-'.$template, $response->getContent());
        }
    }
}
