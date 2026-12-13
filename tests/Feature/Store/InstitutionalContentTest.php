<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Actions\Settings\SaveInstitutionalPageAction;
use App\Domain\Settings\Models\InstitutionalPage;
use App\Domain\Settings\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class InstitutionalContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_route_stays_public_and_keeps_config_fallback_without_custom_content(): void
    {
        $this->assertSame(url('/quem-somos'), route('store.about'));

        $this->get('/quem-somos')->assertOk()
            ->assertSee('Quem Somos')
            ->assertSee('Conheça nosso catálogo e encontre produtos, variações e condições de compra em um só lugar.')
            ->assertSee('Produtos para diferentes necessidades')
            ->assertSee('Atendimento especializado');

        $this->assertDatabaseCount('institutional_pages', 0);
    }

    public function test_custom_content_replaces_fallback_and_reflects_updates_without_cache(): void
    {
        $action = app(SaveInstitutionalPageAction::class);
        $action->execute(InstitutionalPage::KEY_ABOUT, [
            'title' => 'Nossa história',
            'content' => '<h2>Origem</h2><p>Conteúdo <strong>novo</strong>.</p>',
            'seo_title' => 'História da loja',
            'seo_description' => 'Descrição personalizada.',
        ]);

        $response = $this->get('/quem-somos')->assertOk()
            ->assertSee('Nossa história')
            ->assertSee('Origem')
            ->assertSee('Conteúdo')
            ->assertSee('História da loja')
            ->assertDontSee('Produtos para diferentes necessidades');
        $this->assertStringContainsString('<meta name="description" content="Descrição personalizada.">', $response->getContent());

        $action->execute(InstitutionalPage::KEY_ABOUT, [
            'title' => 'Nossa história atualizada',
            'content' => '<p>Atualizado imediatamente.</p>',
        ]);

        $this->get('/quem-somos')->assertOk()
            ->assertSee('Nossa história atualizada')
            ->assertSee('Atualizado imediatamente.')
            ->assertDontSee('Origem');
        $this->assertDatabaseCount('institutional_pages', 1);
    }

    public function test_stored_and_rendered_content_is_sanitized_against_xss(): void
    {
        $page = app(SaveInstitutionalPageAction::class)->execute(InstitutionalPage::KEY_ABOUT, [
            'title' => 'Segurança',
            'content' => '<script>alert(1)</script><style>body{display:none}</style>'
                .'<p style="position:fixed" onclick="alert(2)">Texto seguro</p>'
                .'<a href="javascript:alert(3)">Link</a><a href="data:text/html,bad">Outro</a>'
                .'<iframe src="https://example.com"></iframe><svg onload="alert(4)"></svg>'
                .'<img src="bad" onerror="alert(5)">',
        ]);

        $this->assertStringContainsString('<p>Texto seguro</p>', $page->content);
        foreach (['<script', '<style', 'onclick=', 'onload=', 'onerror=', 'javascript:', 'data:text/html', '<iframe', '<svg', '<img'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $page->content);
        }

        $this->get('/quem-somos')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('onclick="alert(2)"', false)
            ->assertDontSee('javascript:alert(3)', false)
            ->assertDontSee('onload="alert(4)"', false)
            ->assertDontSee('onerror="alert(5)"', false);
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
    public function test_custom_content_renders_within_every_storefront_template(int $template): void
    {
        StoreSetting::query()->create(['store_name' => 'Loja teste', 'template_id' => $template]);
        app(SaveInstitutionalPageAction::class)->execute(InstitutionalPage::KEY_ABOUT, [
            'title' => 'Quem somos personalizado',
            'content' => '<p>Conteúdo em todos os temas.</p>',
        ]);

        $response = $this->get('/quem-somos')->assertOk()
            ->assertSee('Quem somos personalizado')
            ->assertSee('Conteúdo em todos os temas.');

        $html = $response->getContent();
        $this->assertStringContainsString('<header', $html);
        $this->assertStringContainsString('<footer', $html);
        if ($template > 1) {
            $this->assertStringContainsString('store-template-'.$template, $html);
        }
    }
}
