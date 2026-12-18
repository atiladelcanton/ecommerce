@php $d = $diagnostics; @endphp

<x-filament-panels::page>
    <div class="space-y-6">
        @if (! empty($d['warnings']))
            <div class="space-y-2">
                @foreach ($d['warnings'] as $warning)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $warning }}</div>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-filament::section>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Coleta efetiva</p>
                <p class="mt-1 text-lg font-semibold {{ $d['effective_enabled'] ? 'text-emerald-600' : 'text-red-600' }}">{{ $d['effective_enabled'] ? 'Ativa' : 'Inativa' }}</p>
                <p class="mt-1 text-xs text-gray-500">Técnica: {{ $d['technical_enabled'] ? 'ativa' : 'inativa' }}</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Último evento recebido</p>
                <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $d['last_event'] ?? 'Nenhum' }}</p>
                <p class="mt-1 text-xs text-gray-500">Última consolidação: {{ $d['last_consolidation'] ?? '—' }}</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Retenção</p>
                <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $d['retention_days'] }} dias</p>
                <p class="mt-1 text-xs text-gray-500">Consolidado: {{ $d['consolidated_months'] }} meses</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Geolocalização</p>
                <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $d['geolocation_provider'] === 'none' ? 'Desativada' : ucfirst($d['geolocation_provider']) }}</p>
                <p class="mt-1 text-xs text-gray-500">Sessões com país: {{ number_format($d['sessions_with_country'] ?? 0, 0, ',', '.') }}</p>
            </x-filament::section>
        </div>

        @php
            $geo = $d['geolocation'] ?? null;
            $lastResolution = is_array($geo['last_resolution'] ?? null) ? $geo['last_resolution'] : null;
            $lastPersistence = is_array($geo['last_persistence'] ?? null) ? $geo['last_persistence'] : null;
            $outcomeLabels = [
                'resolved' => 'Localização resolvida',
                'disabled_server' => 'Desativada no servidor',
                'disabled_admin' => 'Desativada nas configurações administrativas',
                'untrusted_origin' => 'Origem não considerada confiável',
                'invalid_or_missing_country' => 'País ausente ou inválido',
                'missing_headers' => 'Cabeçalhos geográficos ausentes',
            ];
            $trustLabels = [
                'cloudflare_peer' => 'Peer direto Cloudflare',
                'shared_secret' => 'Segredo X-Analytics-Origin',
                'untrusted' => 'Não confiável',
            ];
        @endphp
        @if ($geo)
            <x-filament::section heading="Geolocalização — última verificação" description="Última tentativa sanitizada. Nenhum IP, coordenada, cookie, token ou segredo é exibido.">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div class="space-y-2 text-sm">
                        <p><span class="text-gray-500">Provedor no servidor:</span> <strong class="text-gray-900 dark:text-white">{{ $geo['server_provider'] === 'cloudflare' ? 'Cloudflare' : 'Desativado' }}</strong></p>
                        <p><span class="text-gray-500">Provedor administrativo:</span> <strong class="text-gray-900 dark:text-white">{{ $geo['admin_provider'] === 'cloudflare' ? 'Cloudflare' : 'Desativado' }}</strong></p>
                        <p><span class="text-gray-500">Provedor efetivo:</span> <strong class="text-gray-900 dark:text-white">{{ $geo['effective_provider'] === 'cloudflare' ? 'Cloudflare' : 'Desativado' }}</strong></p>
                        <p><span class="text-gray-500">Peer direto Cloudflare habilitado:</span> {{ $geo['direct_peer_enabled'] ? 'Sim' : 'Não' }}</p>
                        <p><span class="text-gray-500">Segredo compartilhado configurado:</span> {{ $geo['shared_secret_configured'] ? 'Sim' : 'Não' }}</p>
                        <p><span class="text-gray-500">Proxies confiáveis do Laravel configurados:</span> {{ $geo['trusted_proxies_configured'] ? 'Sim' : 'Não' }}</p>
                    </div>
                    @if ($lastResolution)
                        <div class="space-y-2 text-sm">
                            <p><span class="text-gray-500">Última verificação:</span> {{ $lastResolution['checked_at'] ?? '—' }}</p>
                            <p><span class="text-gray-500">Resultado:</span> <strong class="text-gray-900 dark:text-white">{{ $outcomeLabels[$lastResolution['outcome'] ?? ''] ?? ($lastResolution['outcome'] ?? '—') }}</strong></p>
                            <p><span class="text-gray-500">Origem confiável:</span> {{ ($lastResolution['trusted'] ?? false) ? 'Sim' : 'Não' }} ({{ $trustLabels[$lastResolution['trust_reason'] ?? ''] ?? 'Não confiável' }})</p>
                            <p><span class="text-gray-500">Peer Cloudflare / proxy confiável:</span> {{ ($lastResolution['peer_is_cloudflare'] ?? false) ? 'Sim' : 'Não' }} / {{ ($lastResolution['peer_is_trusted_proxy'] ?? false) ? 'Sim' : 'Não' }}</p>
                            <p><span class="text-gray-500">Cabeçalho de segredo recebido / válido:</span> {{ ($lastResolution['shared_secret_header_present'] ?? false) ? 'Sim' : 'Não' }} / {{ ($lastResolution['shared_secret_valid'] ?? false) ? 'Sim' : 'Não' }}</p>
                        </div>
                    @else
                        <p class="text-sm text-gray-500">Nenhuma tentativa de resolução registrada ainda. Faça uma visita consentida à vitrine e aguarde o envio do coletor.</p>
                    @endif
                </div>

                @if ($lastResolution)
                    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Cabeçalhos recebidos</p>
                            <dl class="mt-2 grid grid-cols-2 gap-2 text-sm">
                                @foreach (['CF-IPCountry' => 'CF-IPCountry', 'CF-Region' => 'CF-Region', 'CF-Region-Code' => 'CF-Region-Code', 'CF-IPCity' => 'CF-IPCity'] as $key => $label)
                                    <dt class="text-gray-600 dark:text-gray-300">{{ $label }}</dt>
                                    <dd class="font-medium {{ ($lastResolution['headers_present'][$key] ?? false) ? 'text-emerald-600' : 'text-red-600' }}">{{ ($lastResolution['headers_present'][$key] ?? false) ? 'Recebido' : 'Ausente' }}</dd>
                                @endforeach
                            </dl>
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Campos resolvidos</p>
                            <dl class="mt-2 grid grid-cols-2 gap-2 text-sm">
                                @foreach (['country_code' => 'País', 'region_code' => 'Código de estado', 'region_name' => 'Estado/região', 'city' => 'Cidade'] as $key => $label)
                                    @php($field = $lastResolution['fields'][$key] ?? [])
                                    <dt class="text-gray-600 dark:text-gray-300">{{ $label }}</dt>
                                    <dd class="font-medium text-gray-900 dark:text-white">
                                        @if (! ($field['present'] ?? false))
                                            Ausente
                                        @elseif (! ($field['valid'] ?? false))
                                            Descartado pela validação
                                        @else
                                            {{ $field['value'] ?? '—' }}
                                        @endif
                                    </dd>
                                @endforeach
                            </dl>
                        </div>
                    </div>
                @endif

                <div class="mt-5 rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-white/10">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Persistência da última sessão</p>
                    @if ($lastPersistence)
                        <p class="mt-1 text-gray-700 dark:text-gray-200">
                            {{ $lastPersistence['recorded_at'] ?? '—' }} · {{ $lastPersistence['source'] === 'session_backfilled' ? 'localização complementada em sessão existente' : 'sessão criada' }} ·
                            gravado: <strong>{{ ($lastPersistence['written'] ?? false) ? 'Sim' : 'Não' }}</strong>
                        </p>
                        <p class="text-xs text-gray-500">
                            País: {{ $lastPersistence['country_code'] ?? '—' }} · Estado: {{ $lastPersistence['region_name'] ?? '—' }} · Cidade: {{ $lastPersistence['city'] ?? '—' }}
                        </p>
                    @else
                        <p class="mt-1 text-gray-500">Nenhuma sessão analítica foi gravada desde que o diagnóstico começou a registrar.</p>
                    @endif
                </div>
            </x-filament::section>
        @endif

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <x-filament::section heading="Volumes">
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    @foreach ([
                        'Visitantes' => $d['counts']['visitors'] ?? 0,
                        'Sessões' => $d['counts']['sessions'] ?? 0,
                        'Eventos brutos' => $d['counts']['events'] ?? 0,
                        'Atribuições' => $d['counts']['attributions'] ?? 0,
                        'Sessões diárias' => $d['counts']['daily_sessions'] ?? 0,
                        'Eventos diários' => $d['counts']['daily_events'] ?? 0,
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">{{ $label }}</dt>
                            <dd class="text-base font-semibold text-gray-950 dark:text-white">{{ number_format((int) $value, 0, ',', '.') }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-4 text-xs text-gray-500">
                    Histórico consolidado: {{ $d['history']['from'] ?? 'sem início' }} a {{ $d['history']['to'] ?? 'sem fim' }}.
                    Atribuições pendentes dentro das janelas: {{ number_format($d['pending_attributions'] ?? 0, 0, ',', '.') }}.
                </p>
            </x-filament::section>

            <x-filament::section heading="Manutenção">
                <div class="space-y-3 text-sm">
                    @forelse (($d['maintenance'] ?? []) as $task => $outcomes)
                        <div>
                            <p class="font-medium text-gray-800 dark:text-gray-100">{{ ucfirst($task) }}</p>
                            @foreach ($outcomes as $outcome => $status)
                                <p class="text-xs text-gray-500">
                                    {{ $outcome === 'success' ? 'Sucesso' : 'Falha' }}: {{ $status['at'] ?? '—' }}
                                    @if (! empty($status['code']))
                                        · código {{ $status['code'] }}
                                    @endif
                                    @if (! empty($status['counts']))
                                        · {{ collect($status['counts'])->map(fn ($count, $name) => $name.': '.$count)->implode(', ') }}
                                    @endif
                                </p>
                            @endforeach
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Nenhuma execução de manutenção registrada.</p>
                    @endforelse
                </div>
            </x-filament::section>
        </div>

        <x-filament::section heading="Scheduler" description="Os comandos abaixo precisam estar registrados no cron do Laravel.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach (($d['scheduler']['expressions'] ?? []) as $command => $expression)
                    <div class="rounded-lg border border-gray-200 px-3 py-2 dark:border-white/10">
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-100">{{ $command }}</p>
                        <p class="text-xs text-gray-500">{{ $expression }}</p>
                    </div>
                @endforeach
            </div>
            @if (! empty($d['scheduler']['missing']))
                <p class="mt-3 text-sm text-red-600">Ausentes: {{ implode(', ', $d['scheduler']['missing']) }}</p>
            @endif
        </x-filament::section>

        @if (! empty($d['events_by_type']))
            <x-filament::section heading="Eventos por tipo">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($d['events_by_type'] as $name => $count)
                        <div class="flex items-center justify-between rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-white/10">
                            <span class="text-gray-700 dark:text-gray-200">{{ $name }}</span>
                            <span class="font-semibold text-gray-950 dark:text-white">{{ number_format((int) $count, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        <p class="text-xs text-gray-500">Verificado em {{ $d['checked_at'] }}. Nenhum segredo, IP ou dado pessoal é exibido nesta página.</p>
    </div>
</x-filament-panels::page>
