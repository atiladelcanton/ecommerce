<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Domain\Access\AdminPermissions;
use App\Domain\Access\Models\AdminGroup;
use App\Domain\Settings\Models\InstitutionalPage;
use App\Filament\Pages\PrivacyPolicyPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class PrivacyPolicyAdminTest extends TestCase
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

        $this->assertTrue(PrivacyPolicyPage::canAccess());
        $this->get(PrivacyPolicyPage::getUrl())->assertOk()
            ->assertSee('Política de privacidade')
            ->assertSee('Conteúdo padrão em uso');

        Livewire::test(PrivacyPolicyPage::class)
            ->assertFormSet(['title' => 'Política de privacidade'])
            ->fillForm([
                'title' => 'Privacidade da loja',
                'content' => '<h2>Dados coletados</h2><p>Conteúdo administrável.</p>',
                'seo_title' => 'Como tratamos seus dados',
                'seo_description' => 'Resumo da política de privacidade.',
            ])
            ->call('save')->assertHasNoFormErrors()->assertNotified('Conteúdo salvo')
            ->assertSee('Última atualização');

        $page = InstitutionalPage::query()->sole();
        $this->assertSame('privacy', $page->key);
        $this->assertSame('Privacidade da loja', $page->title);
        $this->assertSame('Como tratamos seus dados', $page->seo_title);
        $this->assertSame('Resumo da política de privacidade.', $page->seo_description);
        $this->assertStringContainsString('<h2>Dados coletados</h2>', $page->content);

        Livewire::test(PrivacyPolicyPage::class)
            ->assertFormSet(['title' => 'Privacidade da loja'])
            ->fillForm(['title' => 'Privacidade atualizada', 'content' => '<p>Segunda versão.</p>'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseCount('institutional_pages', 1);
        $this->assertSame('Privacidade atualizada', $page->fresh()->title);
        $this->assertStringContainsString('Segunda versão.', $page->fresh()->content);
    }

    public function test_admin_form_sanitizes_malicious_html_before_persisting(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PrivacyPolicyPage::class)->fillForm([
            'title' => 'Página segura',
            'content' => '<p onclick="alert(1)">Seguro</p><script>alert(2)</script><a href="javascript:alert(3)">Link</a>',
        ])->call('save')->assertHasNoFormErrors();

        $content = InstitutionalPage::query()->sole()->content;
        $this->assertStringContainsString('Seguro', $content);
        foreach (['<script', 'onclick=', 'javascript:'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $content);
        }
    }

    public function test_title_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PrivacyPolicyPage::class)
            ->fillForm(['title' => ''])
            ->call('save')->assertHasFormErrors(['title' => 'required']);

        $this->assertDatabaseCount('institutional_pages', 0);
    }

    public function test_operational_group_can_edit_content_but_group_without_permission_cannot(): void
    {
        $operator = User::factory()->create([
            'admin_group_id' => AdminGroup::query()->where('slug', 'operacional')->value('id'),
        ]);
        $this->actingAs($operator);
        $this->assertTrue(AdminPermissions::check(AdminPermissions::CONTENT_INSTITUTIONAL));
        $this->assertTrue(PrivacyPolicyPage::canAccess());
        $this->get(PrivacyPolicyPage::getUrl())->assertOk();

        $group = AdminGroup::query()->create([
            'name' => 'Atendimento',
            'slug' => 'atendimento',
            'permissions' => [AdminPermissions::SALES_ORDERS],
        ]);
        $restricted = User::factory()->create(['admin_group_id' => $group->id]);
        $this->actingAs($restricted);
        $this->assertFalse(PrivacyPolicyPage::canAccess());
        $this->get(PrivacyPolicyPage::getUrl())->assertForbidden();
    }

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get(PrivacyPolicyPage::getUrl())->assertRedirect('/admin/login');
    }
}
