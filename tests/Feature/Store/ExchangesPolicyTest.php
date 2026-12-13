<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Actions\Settings\SaveInstitutionalPageAction;
use App\Domain\Settings\Models\InstitutionalPage;
use App\Domain\Settings\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ExchangesPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_exchanges_page_is_public_and_shows_a_neutral_state_without_content(): void
    {
        $this->assertSame(url('/politica-de-trocas-e-devolucoes'), route('store.exchanges'));

        $this->get('/politica-de-trocas-e-devolucoes')->assertOk()
            ->assertSee('Política de trocas e devoluções')
            ->assertSee('Política em preparação')
            ->assertSee(route('store.contact'));

        $this->assertDatabaseCount('institutional_pages', 0);
    }

    public function test_custom_content_replaces_the_neutral_state_and_reflects_updates(): void
    {
        $action = app(SaveInstitutionalPageAction::class);
        $action->execute(InstitutionalPage::KEY_EXCHANGES, [
            'title' => 'Trocas e devoluções da loja',
            'content' => '<h2>Como solicitar</h2><p>Fale com o atendimento.</p>',
            'seo_title' => 'Trocas da loja',
            'seo_description' => 'Condições de troca e devolução.',
        ]);

        $response = $this->get('/politica-de-trocas-e-devolucoes')->assertOk()
            ->assertSee('Trocas e devoluções da loja')
            ->assertSee('Como solicitar')
            ->assertSee('Fale com o atendimento.')
            ->assertDontSee('Política em preparação');
        $this->assertStringContainsString('<meta name="description" content="Condições de troca e devolução.">', $response->getContent());

        $action->execute(InstitutionalPage::KEY_EXCHANGES, [
            'title' => 'Política atualizada',
            'content' => '<p>Conteúdo atualizado imediatamente.</p>',
        ]);

        $this->get('/politica-de-trocas-e-devolucoes')->assertOk()
            ->assertSee('Política atualizada')
            ->assertSee('Conteúdo atualizado imediatamente.')
            ->assertDontSee('Como solicitar');
        $this->assertDatabaseCount('institutional_pages', 1);
    }

    public function test_stored_and_rendered_content_is_sanitized_against_xss(): void
    {
        $page = app(SaveInstitutionalPageAction::class)->execute(InstitutionalPage::KEY_EXCHANGES, [
            'title' => 'Política segura',
            'content' => '<script>alert(1)</script><style>body{display:none}</style>'
                .'<p style="position:fixed" onclick="alert(2)">Texto seguro</p>'
                .'<a href="javascript:alert(3)">Link</a><iframe src="https://example.com"></iframe>',
        ]);

        $this->assertStringContainsString('<p>Texto seguro</p>', $page->content);
        foreach (['<script', '<style', 'onclick=', 'javascript:', '<iframe'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $page->content);
        }

        $this->get('/politica-de-trocas-e-devolucoes')->assertOk()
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
    public function test_every_storefront_template_footer_links_to_the_exchanges_page(int $template): void
    {
        StoreSetting::query()->create(['store_name' => 'Loja teste', 'template_id' => $template]);
        app(SaveInstitutionalPageAction::class)->execute(InstitutionalPage::KEY_EXCHANGES, [
            'title' => 'Política personalizada',
            'content' => '<p>Conteúdo em todos os temas.</p>',
        ]);

        $response = $this->get('/politica-de-trocas-e-devolucoes')->assertOk()
            ->assertSee('Política personalizada')
            ->assertSee('Conteúdo em todos os temas.')
            ->assertSee('href="'.route('store.exchanges').'"', false);

        $html = $response->getContent();
        $this->assertStringContainsString('<footer', $html);
        if ($template > 1) {
            $this->assertStringContainsString('store-template-'.$template, $html);
        }
    }

    public function test_checkout_shows_the_policy_link_opening_in_a_new_tab(): void
    {
        $response = $this->get('/checkout')->assertOk()
            ->assertSee('Política de trocas e devoluções')
            ->assertSee('target="_blank"', false)
            ->assertSee('href="'.route('store.exchanges').'"', false);

        $this->assertStringContainsString('rel="noopener noreferrer"', $response->getContent());
    }

    public function test_about_page_keeps_working_alongside_the_exchanges_policy(): void
    {
        app(SaveInstitutionalPageAction::class)->execute(InstitutionalPage::KEY_EXCHANGES, [
            'title' => 'Trocas',
            'content' => '<p>Política de trocas.</p>',
        ]);

        $this->get('/quem-somos')->assertOk()
            ->assertSee('Quem Somos')
            ->assertDontSee('Política de trocas.');

        $this->get('/politica-de-trocas-e-devolucoes')->assertOk()
            ->assertSee('Política de trocas.');
    }
}
