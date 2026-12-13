<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Domain\Access\AdminPermissions;
use App\Domain\Access\Models\AdminGroup;
use App\Domain\Settings\Models\InstitutionalPage;
use App\Filament\Pages\ExchangesPolicyPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class ExchangesPolicyAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        app()->setLocale('pt_BR');
    }

    public function test_administrator_can_create_update_and_see_the_last_update_date(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertTrue(ExchangesPolicyPage::canAccess());
        $this->get(ExchangesPolicyPage::getUrl())->assertOk()
            ->assertSee('Política de trocas e devoluções')
            ->assertSee('Conteúdo padrão em uso');

        Livewire::test(ExchangesPolicyPage::class)
            ->assertFormSet(['title' => 'Política de trocas e devoluções'])
            ->fillForm([
                'title' => 'Trocas e devoluções',
                'content' => '<h2>Como solicitar</h2><p>Conteúdo administrável.</p>',
                'seo_title' => 'Trocas e devoluções',
                'seo_description' => 'Condições e prazos de troca.',
            ])
            ->call('save')->assertHasNoFormErrors()->assertNotified('Conteúdo salvo')
            ->assertSee('Última atualização');

        $page = InstitutionalPage::query()->sole();
        $this->assertSame('exchanges', $page->key);
        $this->assertSame('Trocas e devoluções', $page->title);
        $this->assertSame('Trocas e devoluções', $page->seo_title);
        $this->assertSame('Condições e prazos de troca.', $page->seo_description);
        $this->assertStringContainsString('<h2>Como solicitar</h2>', $page->content);

        Livewire::test(ExchangesPolicyPage::class)
            ->assertFormSet(['title' => 'Trocas e devoluções'])
            ->fillForm(['title' => 'Política atualizada', 'content' => '<p>Segunda versão.</p>'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseCount('institutional_pages', 1);
        $this->assertSame('Política atualizada', $page->fresh()->title);
        $this->assertStringContainsString('Segunda versão.', $page->fresh()->content);
    }

    public function test_admin_form_sanitizes_malicious_html_and_requires_a_title(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ExchangesPolicyPage::class)
            ->fillForm(['title' => ''])
            ->call('save')->assertHasFormErrors(['title' => 'required']);
        $this->assertDatabaseCount('institutional_pages', 0);

        Livewire::test(ExchangesPolicyPage::class)->fillForm([
            'title' => 'Página segura',
            'content' => '<p onclick="alert(1)">Seguro</p><script>alert(2)</script><a href="javascript:alert(3)">Link</a>',
        ])->call('save')->assertHasNoFormErrors();

        $content = InstitutionalPage::query()->sole()->content;
        $this->assertStringContainsString('Seguro', $content);
        foreach (['<script', 'onclick=', 'javascript:'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $content);
        }
    }

    public function test_operational_group_can_edit_but_group_without_permission_cannot(): void
    {
        $operator = User::factory()->create([
            'admin_group_id' => AdminGroup::query()->where('slug', 'operacional')->value('id'),
        ]);
        $this->actingAs($operator);
        $this->assertTrue(AdminPermissions::check(AdminPermissions::CONTENT_INSTITUTIONAL));
        $this->assertTrue(ExchangesPolicyPage::canAccess());
        $this->get(ExchangesPolicyPage::getUrl())->assertOk();

        $group = AdminGroup::query()->create([
            'name' => 'Atendimento',
            'slug' => 'atendimento',
            'permissions' => [AdminPermissions::SALES_ORDERS],
        ]);
        $restricted = User::factory()->create(['admin_group_id' => $group->id]);
        $this->actingAs($restricted);
        $this->assertFalse(ExchangesPolicyPage::canAccess());
        $this->get(ExchangesPolicyPage::getUrl())->assertForbidden();
    }

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get(ExchangesPolicyPage::getUrl())->assertRedirect('/admin/login');
    }
}
