<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Domain\Access\AdminPermissions;
use App\Domain\Access\Models\AdminGroup;
use App\Domain\Settings\Models\StoreSetting;
use App\Filament\Pages\CookieConsentSettingsPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class CookieConsentAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        app()->setLocale('pt_BR');
    }

    public function test_administrator_can_save_the_notice_and_relevant_changes_increment_the_version(): void
    {
        $this->actingAs(User::factory()->create());
        $this->assertTrue(CookieConsentSettingsPage::canAccess());

        $this->get(CookieConsentSettingsPage::getUrl())->assertOk()
            ->assertSee('Cookies e consentimento')
            ->assertSee('Nenhuma categoria opcional está ativa');

        Livewire::test(CookieConsentSettingsPage::class)
            ->assertFormSet(['cookie_notice_title' => 'Cookies e privacidade'])
            ->fillForm([
                'cookie_notice_title' => 'Nossa política de cookies',
                'cookie_notice_message' => 'Usamos apenas o necessário para a loja funcionar.',
                'cookie_notice_categories' => 'Somente cookies necessários.',
            ])
            ->call('save')->assertHasNoFormErrors()->assertNotified('Aviso salvo')
            ->assertSet('consentVersion', 1);

        $settings = StoreSetting::query()->sole();
        $this->assertSame('Nossa política de cookies', $settings->cookie_notice_title);
        $this->assertSame('Usamos apenas o necessário para a loja funcionar.', $settings->cookie_notice_message);
        $this->assertSame(1, $settings->cookie_consent_version);

        Livewire::test(CookieConsentSettingsPage::class)
            ->fillForm(['cookie_notice_message' => 'Mensagem revisada com nova finalidade.'])
            ->call('save')->assertHasNoFormErrors()->assertSet('consentVersion', 2);

        $this->assertSame(2, $settings->fresh()->cookie_consent_version);

        Livewire::test(CookieConsentSettingsPage::class)
            ->fillForm(['cookie_notice_message' => 'Mensagem revisada com nova finalidade.'])
            ->call('save')->assertHasNoFormErrors()->assertSet('consentVersion', 2);

        $this->assertSame(2, $settings->fresh()->cookie_consent_version);
        $this->assertDatabaseCount('store_settings', 1);
    }

    public function test_title_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CookieConsentSettingsPage::class)
            ->fillForm(['cookie_notice_title' => ''])
            ->call('save')->assertHasFormErrors(['cookie_notice_title' => 'required']);

        $this->assertDatabaseCount('store_settings', 0);
    }

    public function test_plain_text_fields_escape_script_content_on_the_public_notice(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CookieConsentSettingsPage::class)->fillForm([
            'cookie_notice_title' => 'Aviso <script>alert(1)</script>',
            'cookie_notice_message' => 'Mensagem <script>alert(2)</script>',
            'cookie_notice_categories' => 'Categoria <img src=x onerror=alert(3)>',
        ])->call('save')->assertHasNoFormErrors();

        $this->get('/')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(3)>', false);
    }

    public function test_operational_group_can_access_but_group_without_permission_cannot(): void
    {
        $operator = User::factory()->create([
            'admin_group_id' => AdminGroup::query()->where('slug', 'operacional')->value('id'),
        ]);
        $this->actingAs($operator);
        $this->assertTrue(CookieConsentSettingsPage::canAccess());
        $this->get(CookieConsentSettingsPage::getUrl())->assertOk();

        $group = AdminGroup::query()->create([
            'name' => 'Atendimento',
            'slug' => 'atendimento',
            'permissions' => [AdminPermissions::SALES_ORDERS],
        ]);
        $restricted = User::factory()->create(['admin_group_id' => $group->id]);
        $this->actingAs($restricted);
        $this->assertFalse(CookieConsentSettingsPage::canAccess());
        $this->get(CookieConsentSettingsPage::getUrl())->assertForbidden();
    }

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get(CookieConsentSettingsPage::getUrl())->assertRedirect('/admin/login');
    }
}
