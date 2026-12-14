<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\Settings\UpdateCookieConsentSettingsAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Settings\Models\StoreSetting;
use App\Filament\Support\CatalogForm;
use App\Support\Consent\CookieConsent;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class CookieConsentSettingsPage extends Page
{
    protected static ?string $title = 'Cookies e consentimento';

    protected static ?string $navigationLabel = 'Cookies e consentimento';

    protected static ?string $slug = 'conteudo/cookies-e-consentimento';

    protected static string|\UnitEnum|null $navigationGroup = 'Conteúdo da loja';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.cookie-consent-settings';

    public ?array $data = [];

    public ?string $lastUpdatedAt = null;

    public int $consentVersion = 1;

    public static function canAccess(): bool
    {
        return AdminPermissions::check(AdminPermissions::CONTENT_INSTITUTIONAL);
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);

        $settings = CookieConsent::settings();
        $this->form->fill([
            'cookie_notice_title' => $settings?->cookie_notice_title ?: CookieConsent::defaultTitle(),
            'cookie_notice_message' => $settings?->cookie_notice_message ?: CookieConsent::defaultMessage(),
            'cookie_notice_categories' => $settings?->cookie_notice_categories ?: CookieConsent::defaultCategoriesInfo(),
        ]);
        $this->lastUpdatedAt = $settings?->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H:i');
        $this->consentVersion = CookieConsent::version();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(1)->components([
            Section::make('Aviso de cookies')
                ->description('Texto exibido no aviso compartilhado pelos templates. A mensagem é texto simples: não é possível cadastrar JavaScript ou HTML.')
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('cookie_notice_title')->label('Título do aviso')->required()->maxLength(255)
                        ->columnSpanFull(),
                    Textarea::make('cookie_notice_message')->label('Mensagem informativa')->rows(5)->maxLength(3000)
                        ->columnSpanFull()
                        ->helperText('Explique o que é necessário para a loja funcionar. Não prometa conformidade jurídica nem descreva integrações que a loja não utiliza.'),
                ]),
            Section::make('Categorias utilizadas')
                ->description('Descreva apenas categorias efetivamente usadas. Categorias opcionais só aparecem quando habilitadas na configuração técnica do mecanismo.')
                ->schema([
                    Textarea::make('cookie_notice_categories')->label('Informações sobre as categorias')->rows(5)->maxLength(3000)
                        ->columnSpanFull()
                        ->helperText('Aparece dentro de "O que usamos nesta loja". A lista técnica das categorias ativas é exibida automaticamente.'),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);

        $data = $this->form->getState();
        $settings = CatalogForm::submit(
            fn (): StoreSetting => app(UpdateCookieConsentSettingsAction::class)->execute($data),
        );

        $this->form->fill([
            'cookie_notice_title' => $settings->cookie_notice_title ?: CookieConsent::defaultTitle(),
            'cookie_notice_message' => $settings->cookie_notice_message ?: CookieConsent::defaultMessage(),
            'cookie_notice_categories' => $settings->cookie_notice_categories ?: CookieConsent::defaultCategoriesInfo(),
        ]);
        $this->lastUpdatedAt = $settings->updated_at?->timezone(config('app.timezone'))->format('d/m/Y H:i');
        $this->consentVersion = CookieConsent::version();

        Notification::make()->success()->title('Aviso salvo')->send();
    }

    public function publicUrl(): string
    {
        return route('store.privacy').'#cookies';
    }

    /** @return array<string, array{label: string, description: string, required: bool, enabled: bool}> */
    public function enabledCategories(): array
    {
        return CookieConsent::enabledCategories();
    }

    /** @return array<string, array{label: string, description: string, required: bool, enabled: bool}> */
    public function optionalCategories(): array
    {
        return CookieConsent::optionalCategories();
    }
}
