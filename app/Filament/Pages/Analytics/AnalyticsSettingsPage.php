<?php

declare(strict_types=1);

namespace App\Filament\Pages\Analytics;

use App\Actions\Analytics\UpdateAnalyticsSettingsAction;
use App\Console\AnalyticsMaintenance;
use App\Domain\Access\AdminPermissions;
use App\Domain\Settings\Models\StoreSetting;
use App\Filament\Support\CatalogForm;
use App\Support\Analytics\AnalyticsSettings;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

final class AnalyticsSettingsPage extends Page
{
    protected static ?string $title = 'Configurações';

    protected static ?string $navigationLabel = 'Configurações';

    protected static ?string $slug = 'analytics-configuracoes';

    protected static string|\UnitEnum|null $navigationGroup = 'Analytics';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 13;

    protected string $view = 'filament.pages.analytics.settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return AdminPermissions::check(AdminPermissions::ANALYTICS_SETTINGS);
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
        $settings = StoreSetting::query()->find(StoreSetting::MAIN_ID);
        $this->form->fill([
            'analytics_enabled' => (bool) ($settings?->analytics_enabled ?? true),
            'analytics_exclude_admins' => (bool) ($settings?->analytics_exclude_admins ?? true),
            'analytics_exclude_bots' => (bool) ($settings?->analytics_exclude_bots ?? true),
            'analytics_retention_days' => (int) ($settings?->analytics_retention_days ?? 90),
            'analytics_consolidated_retention_months' => (int) ($settings?->analytics_consolidated_retention_months ?? 24),
            'options' => AnalyticsSettings::options(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(1)->components([
            Section::make('Coleta')
                ->description('A coleta só ocorre com consentimento e com a configuração técnica ativa no servidor.')
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    Toggle::make('analytics_enabled')->label('Ativar analytics da loja')
                        ->helperText(fn (): string => AnalyticsSettings::technicalCollectionEnabled()
                            ? 'Desative para parar novos registros sem remover o histórico já consolidado.'
                            : 'A coleta está desativada tecnicamente por ANALYTICS_ENABLED. Ative no servidor antes de habilitar aqui.')
                        ->disabled(fn (): bool => ! AnalyticsSettings::technicalCollectionEnabled())
                        ->dehydrated(),
                    Toggle::make('analytics_exclude_admins')->label('Não registrar administradores logados')
                        ->helperText('Evita misturar a navegação da equipe com a dos clientes.'),
                    Toggle::make('analytics_exclude_bots')->label('Ignorar robôs conhecidos')
                        ->helperText('Bloqueia agentes automatizados comuns antes de criar identidade analítica.'),
                    Toggle::make('options.monitor_engagement')->label('Monitorar tempo ativo'),
                    Select::make('options.geolocation_provider')->label('Provedor de geolocalização')
                        ->options(fn (): array => config('analytics.geolocation_provider') === 'cloudflare' ? ['none' => 'Desativado', 'cloudflare' => 'Cloudflare'] : ['none' => 'Desativado'])
                        ->helperText(fn (): string => AnalyticsSettings::configuredGeolocationProvider() !== 'cloudflare'
                            ? 'Disponível apenas com ANALYTICS_GEOLOCATION_PROVIDER=cloudflare no servidor e cache de configuração atualizado.'
                            : (AnalyticsSettings::adminGeolocationProvider() === 'cloudflare'
                                ? 'Cloudflare autorizado. A origem ainda precisa ser confiável (peer direto oficial ou X-Analytics-Origin válido).'
                                : 'Cloudflare está autorizado no servidor; selecione Cloudflare e salve para ativar a captura.')),
                    TextInput::make('options.session_minutes')->label('Inatividade da sessão (minutos)')->integer()->minValue(5)->maxValue(120),
                    TextInput::make('options.flush_seconds')->label('Intervalo de envio (segundos)')->integer()->minValue(5)->maxValue(60),
                    TextInput::make('options.batch_size')->label('Eventos por lote')->integer()->minValue(1)->maxValue(20),
                    TextInput::make('options.heartbeat_seconds')->label('Amostragem do tempo ativo (segundos)')->integer()->minValue(15)->maxValue(90),
                ]),
            Section::make('Retenção')
                ->description('O expurgo preserva primeiro a consolidação diária e nunca altera pedidos ou pagamentos.')
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('analytics_retention_days')->label('Eventos brutos (dias)')
                        ->helperText('Entre 30 e 365 dias. Padrão: 90 dias.'),
                    TextInput::make('analytics_consolidated_retention_months')->label('Histórico consolidado (meses)')
                        ->helperText('Entre 6 e 36 meses. Padrão: 24 meses.'),
                    TextInput::make('options.abandonment_hours')->label('Janela de abandono (horas)')->integer()->minValue(1)->maxValue(168),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $settings = CatalogForm::submit(fn (): StoreSetting => app(UpdateAnalyticsSettingsAction::class)->execute($this->form->getState()));
        $this->form->fill([
            'analytics_enabled' => (bool) $settings->analytics_enabled,
            'analytics_exclude_admins' => (bool) $settings->analytics_exclude_admins,
            'analytics_exclude_bots' => (bool) $settings->analytics_exclude_bots,
            'analytics_retention_days' => (int) $settings->analytics_retention_days,
            'analytics_consolidated_retention_months' => (int) $settings->analytics_consolidated_retention_months,
            'options' => AnalyticsSettings::options(),
        ]);
        Notification::make()->success()->title('Configurações de Analytics salvas')->send();
    }

    /** @return array<string, mixed> */
    public function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $lastConsolidation = DB::table('analytics_daily_sessions')->max('consolidated_at');

        return [
            'technicalEnabled' => AnalyticsSettings::technicalCollectionEnabled(),
            'effectiveEnabled' => AnalyticsSettings::enabled(),
            'geolocationProvider' => AnalyticsSettings::geolocationProvider(),
            'retentionDays' => AnalyticsMaintenance::retentionDays(),
            'consolidatedMonths' => AnalyticsMaintenance::consolidatedRetentionMonths(),
            'lastConsolidation' => $lastConsolidation
                ? CarbonImmutable::parse((string) $lastConsolidation, 'UTC')->timezone((string) config('app.timezone'))->format('d/m/Y H:i')
                : null,
        ];
    }
}
