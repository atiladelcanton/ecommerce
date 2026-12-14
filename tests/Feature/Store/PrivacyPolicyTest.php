<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Actions\Settings\SaveInstitutionalPageAction;
use App\Domain\Settings\Models\InstitutionalPage;
use App\Domain\Settings\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PrivacyPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_page_is_public_and_shows_a_neutral_state_without_content(): void
    {
        $this->assertSame(url('/politica-de-privacidade'), route('store.privacy'));

        $this->get('/politica-de-privacidade')->assertOk()
            ->assertSee('Política de privacidade')
            ->assertSee('Política em preparação')
            ->assertSee(route('store.contact'))
            ->assertSee('Política de privacidade');

        $this->assertGuest();
        $this->assertDatabaseCount('institutional_pages', 0);
    }

    public function test_custom_content_replaces_the_neutral_state_and_reflects_updates(): void
    {
        $action = app(SaveInstitutionalPageAction::class);
        $action->execute(InstitutionalPage::KEY_PRIVACY, [
            'title' => 'Privacidade da nossa loja',
            'content' => '<h2>Dados coletados</h2><p>Fale com o atendimento.</p>',
            'seo_title' => 'Privacidade da loja',
            'seo_description' => 'Como tratamos os dados pessoais.',
        ]);

        $response = $this->get('/politica-de-privacidade')->assertOk()
            ->assertSee('Privacidade da nossa loja')
            ->assertSee('Dados coletados')
            ->assertSee('Fale com o atendimento.')
            ->assertDontSee('Política em preparação')
            ->assertSee('Última atualização:');
        $this->assertStringContainsString('<meta name="description" content="Como tratamos os dados pessoais.">', $response->getContent());

        $action->execute(InstitutionalPage::KEY_PRIVACY, [
            'title' => 'Política atualizada',
            'content' => '<p>Conteúdo atualizado imediatamente.</p>',
        ]);

        $this->get('/politica-de-privacidade')->assertOk()
            ->assertSee('Política atualizada')
            ->assertSee('Conteúdo atualizado imediatamente.')
            ->assertDontSee('Dados coletados');
        $this->assertDatabaseCount('institutional_pages', 1);
    }

    public function test_stored_and_rendered_content_is_sanitized_against_xss(): void
    {
        $page = app(SaveInstitutionalPageAction::class)->execute(InstitutionalPage::KEY_PRIVACY, [
            'title' => 'Política segura',
            'content' => '<script>alert(1)</script><style>body{display:none}</style>'
                .'<p style="position:fixed" onclick="alert(2)">Texto seguro</p>'
                .'<a href="javascript:alert(3)">Link</a><iframe src="https://example.com"></iframe>',
        ]);

        $this->assertStringContainsString('<p>Texto seguro</p>', $page->content);
        foreach (['<script', '<style', 'onclick=', 'javascript:', '<iframe'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $page->content);
        }

        $this->get('/politica-de-privacidade')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('onclick="alert(2)"', false)
            ->assertDontSee('javascript:alert(3)', false);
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
    public function test_every_storefront_template_links_to_the_privacy_page_and_cookie_manager(int $template): void
    {
        StoreSetting::query()->create(['store_name' => 'Loja teste', 'template_id' => $template]);
        app(SaveInstitutionalPageAction::class)->execute(InstitutionalPage::KEY_PRIVACY, [
            'title' => 'Política personalizada',
            'content' => '<p>Conteúdo em todos os temas.</p>',
        ]);

        $response = $this->get('/politica-de-privacidade')->assertOk()
            ->assertSee('Política personalizada')
            ->assertSee('Conteúdo em todos os temas.')
            ->assertSee('href="'.route('store.privacy').'"', false)
            ->assertSee('Gerenciar cookies');

        $html = $response->getContent();
        $this->assertStringContainsString('<footer', $html);
        if ($template > 1) {
            $this->assertStringContainsString('store-template-'.$template, $html);
        }
    }

    public function test_register_and_checkout_show_privacy_links_opening_in_a_new_tab(): void
    {
        $this->get('/criar-conta')->assertOk()
            ->assertSee('Política de privacidade')
            ->assertSee('target="_blank"', false)
            ->assertSee('href="'.route('store.privacy').'"', false)
            ->assertSee('O cadastro não exige consentimento para marketing.');

        $this->get('/checkout')->assertOk()
            ->assertSee('Política de privacidade')
            ->assertSee('Política de trocas e devoluções')
            ->assertSee('target="_blank"', false)
            ->assertSee('href="'.route('store.privacy').'"', false);
    }

    public function test_existing_institutional_pages_keep_working_alongside_privacy(): void
    {
        $action = app(SaveInstitutionalPageAction::class);
        $action->execute(InstitutionalPage::KEY_EXCHANGES, [
            'title' => 'Trocas',
            'content' => '<p>Política de trocas.</p>',
        ]);
        $action->execute(InstitutionalPage::KEY_PRIVACY, [
            'title' => 'Privacidade',
            'content' => '<p>Política de privacidade.</p>',
        ]);

        $this->get('/quem-somos')->assertOk()->assertSee('Quem Somos')->assertDontSee('Política de privacidade.');
        $this->get('/politica-de-trocas-e-devolucoes')->assertOk()->assertSee('Política de trocas.');
        $this->get('/politica-de-privacidade')->assertOk()->assertSee('Política de privacidade.');
    }
}
