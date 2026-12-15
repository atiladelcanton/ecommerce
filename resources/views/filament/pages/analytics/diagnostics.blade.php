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
