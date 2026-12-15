<x-filament-panels::page>
    <div class="space-y-6" @if (($report['poll'] ?? null) !== null) wire:poll.{{ $report['poll'] }}.visible @endif>
        @if ($showFilters ?? true)
            @include('filament.pages.analytics.partials.filters')
        @endif

        @include('filament.pages.analytics.partials.coverage', ['showCoverage' => $showFilters])
        @include('filament.pages.analytics.partials.kpis')
        @if ($comparison !== [])
            <x-filament::section heading="Comparação de períodos" description="Mesmos filtros de dimensão nos dois intervalos. Intervalos sem histórico completo aparecem com —.">
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($comparison as $range)
                        <div>
                            <p class="font-semibold">{{ $range['label'] }}</p>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $range['visitors'] }} visitantes · {{ $range['sessions'] }} sessões · {{ $range['events'] }} eventos</p>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
        @include('filament.pages.analytics.partials.series')
        @include('filament.pages.analytics.partials.funnel')
        @include('filament.pages.analytics.partials.breakdowns')
        @include('filament.pages.analytics.partials.table')
    </div>
</x-filament-panels::page>
