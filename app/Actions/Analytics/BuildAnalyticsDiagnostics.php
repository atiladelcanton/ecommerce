<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Console\AnalyticsMaintenance;
use App\Support\Analytics\AnalyticsSettings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class BuildAnalyticsDiagnostics
{
    /** @return array<string, mixed> */
    public function execute(): array
    {
        $timezone = (string) config('app.timezone', 'America/Sao_Paulo');
        $technical = AnalyticsSettings::technicalCollectionEnabled();
        $effective = AnalyticsSettings::enabled();
        $warnings = [];

        if (! $technical) {
            $warnings[] = 'A coleta técnica está desativada por ANALYTICS_ENABLED no servidor.';
        } elseif (! $effective) {
            $warnings[] = 'A coleta está desativada nas configurações administrativas.';
        }

        $data = [
            'checked_at' => CarbonImmutable::now($timezone)->format('d/m/Y H:i'),
            'technical_enabled' => $technical,
            'effective_enabled' => $effective,
            'geolocation_provider' => AnalyticsSettings::geolocationProvider(),
            'geolocation' => [
                'server_provider' => AnalyticsSettings::configuredGeolocationProvider(),
                'admin_provider' => AnalyticsSettings::adminGeolocationProvider(),
                'effective_provider' => AnalyticsSettings::geolocationProvider(),
                'direct_peer_enabled' => (bool) config('analytics.cloudflare_direct_peer', true),
                'shared_secret_configured' => is_string(config('analytics.cloudflare_secret'))
                    && config('analytics.cloudflare_secret') !== '',
                'trusted_proxies_configured' => $this->trustedProxiesConfigured(),
                'last_resolution' => AnalyticsGeolocationDiagnostic::lastResolution(),
                'last_persistence' => AnalyticsGeolocationDiagnostic::lastPersistence(),
            ],
            'retention_days' => AnalyticsMaintenance::retentionDays(),
            'consolidated_months' => AnalyticsMaintenance::consolidatedRetentionMonths(),
            'warnings' => $warnings,
        ];

        try {
            $cache = Cache::store('database');
            $data['maintenance'] = $this->maintenanceStatus($cache, $timezone);
            $data['counts'] = $this->counts();
            $data['last_event'] = $this->localTime(DB::table('analytics_events')->max('received_at'), $timezone);
            $data['last_consolidation'] = $this->localTime(DB::table('analytics_daily_sessions')->max('consolidated_at'), $timezone);
            $data['history'] = [
                'from' => DB::table('analytics_daily_sessions')->min('date'),
                'to' => DB::table('analytics_daily_sessions')->max('date'),
            ];
            $data['pending_attributions'] = $this->pendingAttributions();
            $data['sessions_with_country'] = (int) DB::table('analytics_sessions')->whereNotNull('country_code')->count();
            $data['purchases'] = (int) DB::table('analytics_events')->where('event_name', 'purchase')->count();
            $data['events_by_type'] = DB::table('analytics_events')->selectRaw('event_name, COUNT(*) as aggregate')
                ->groupBy('event_name')->orderByDesc('aggregate')->limit(12)->pluck('aggregate', 'event_name')
                ->map(fn ($count): int => (int) $count)->all();
            $data['scheduler'] = $this->schedulerStatus();

            if (($data['counts']['daily_sessions'] ?? 0) === 0) {
                $warnings[] = 'Ainda não há consolidação diária. Verifique o scheduler e o comando analytics:consolidate.';
            }
            if ($data['last_event'] === null) {
                $warnings[] = 'Nenhum evento bruto foi recebido até agora.';
            }
            if ($data['scheduler']['missing'] !== []) {
                $warnings[] = 'Agendamentos ausentes: '.implode(', ', $data['scheduler']['missing']).'.';
            }
            if ($data['geolocation_provider'] === 'none') {
                $warnings[] = 'Geolocalização desativada; localização ficará limitada a dados ausentes.';
            }
            foreach ($this->geolocationWarnings($data['geolocation']) as $warning) {
                $warnings[] = $warning;
            }
            $data['warnings'] = array_values(array_unique($warnings));
        } catch (Throwable) {
            $data['unavailable'] = true;
            $data['warnings'][] = 'Não foi possível ler o banco ou o cache de manutenção agora.';
        }

        return $data;
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        $tables = [
            'visitors' => 'analytics_visitors',
            'sessions' => 'analytics_sessions',
            'events' => 'analytics_events',
            'attributions' => 'analytics_order_attributions',
            'daily_sessions' => 'analytics_daily_sessions',
            'daily_events' => 'analytics_daily_events',
        ];
        $counts = [];
        foreach ($tables as $key => $table) {
            $counts[$key] = Schema::hasTable($table) ? (int) DB::table($table)->count() : 0;
        }

        return $counts;
    }

    /** @return array<string, array<string, mixed>> */
    private function maintenanceStatus(mixed $cache, string $timezone): array
    {
        $statuses = [];
        foreach ([AnalyticsMaintenance::CONSOLIDATE, AnalyticsMaintenance::PRUNE, AnalyticsMaintenance::RECONCILE] as $task) {
            foreach (['success', 'failure'] as $outcome) {
                $value = $cache->get(AnalyticsMaintenance::statusKey($task, $outcome));
                if (! is_array($value)) {
                    continue;
                }
                $statuses[$task][$outcome] = [
                    'at' => $this->localTime($value['at'] ?? null, $timezone),
                    'counts' => is_array($value['counts'] ?? null) ? $value['counts'] : [],
                    'code' => $value['code'] ?? null,
                ];
            }
        }

        return $statuses;
    }

    /** @return array{registered: list<string>, missing: list<string>, expressions: array<string, string>} */
    private function schedulerStatus(): array
    {
        $commands = [
            'analytics:consolidate' => 'analytics:consolidate',
            'analytics:prune' => 'analytics:prune',
            'analytics:reconcile' => 'analytics:reconcile',
        ];
        $registered = [];
        $expressions = [];
        foreach (app(Schedule::class)->events() as $event) {
            foreach ($commands as $key => $command) {
                if (is_string($event->command) && str_contains($event->command, $command)) {
                    $registered[] = $key;
                    $expressions[$key] = (string) $event->expression;
                }
            }
        }
        $registered = array_values(array_unique($registered));

        return [
            'registered' => $registered,
            'missing' => array_values(array_diff(array_keys($commands), $registered)),
            'expressions' => $expressions,
        ];
    }

    private function pendingAttributions(): int
    {
        $now = CarbonImmutable::now('UTC');
        $retention = AnalyticsMaintenance::retentionDays();

        return (int) DB::table('analytics_order_attributions as a')
            ->join('analytics_sessions as s', 's.id', '=', 'a.session_id')
            ->join('analytics_visitors as v', 'v.id', '=', 's.visitor_id')
            ->whereNull('a.purchase_recorded_at')
            ->whereNull('v.revoked_at')
            ->where('a.created_at', '>', $now->subDays($retention)->format('Y-m-d H:i:s.v'))
            ->where('a.consent_expires_at', '>', $now->format('Y-m-d H:i:s.v'))
            ->where('v.identity_expires_at', '>', $now->format('Y-m-d H:i:s.v'))
            ->count();
    }

    private function localTime(mixed $value, string $timezone): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return CarbonImmutable::parse($value, 'UTC')->timezone($timezone)->format('d/m/Y H:i');
    }

    private function trustedProxiesConfigured(): bool
    {
        $proxies = config('trustedproxy.proxies');

        return (is_string($proxies) && trim($proxies) !== '') || (is_array($proxies) && $proxies !== []);
    }

    /** @param array<string, mixed> $geolocation
     * @return list<string>
     */
    private function geolocationWarnings(array $geolocation): array
    {
        $warnings = [];
        if (($geolocation['server_provider'] ?? 'none') !== 'cloudflare') {
            $warnings[] = 'Geolocalização não autorizada no servidor: ANALYTICS_GEOLOCATION_PROVIDER precisa ser cloudflare (e o cache de configuração precisa estar atualizado).';
        } elseif (($geolocation['admin_provider'] ?? 'none') !== 'cloudflare') {
            $warnings[] = 'Cloudflare está autorizado no servidor, mas a geolocalização está desativada nas configurações administrativas. Selecione Cloudflare em Analytics → Configurações e salve.';
        }

        $last = $geolocation['last_resolution'] ?? null;
        if (! is_array($last)) {
            return $warnings;
        }
        $headers = is_array($last['headers_present'] ?? null) ? $last['headers_present'] : [];
        if (! in_array(true, array_map(static fn (mixed $value): bool => $value === true, $headers), true)) {
            $warnings[] = 'Os cabeçalhos geográficos do Cloudflare não chegaram à última coleta recebida pelo Laravel.';
        }
        $outcome = $last['outcome'] ?? null;
        if ($outcome === 'untrusted_origin') {
            $warnings[] = 'Os cabeçalhos chegaram, mas a origem da requisição não foi considerada confiável. Verifique o peer direto Cloudflare ou o segredo X-Analytics-Origin.';
        } elseif ($outcome === 'invalid_or_missing_country') {
            $warnings[] = 'Os cabeçalhos chegaram, mas o país estava ausente ou foi descartado pela validação.';
        } elseif ($outcome === 'missing_headers') {
            $warnings[] = 'Nenhum dos quatro cabeçalhos geográficos do Cloudflare chegou à última coleta.';
        }
        if (in_array($outcome, ['resolved'], true)
            && is_array($geolocation['last_persistence'] ?? null)
            && ($geolocation['last_persistence']['written'] ?? false) === false) {
            $warnings[] = 'A última verificação resolveu localização, mas a última sessão gravada ficou sem localização.';
        }

        return $warnings;
    }
}
