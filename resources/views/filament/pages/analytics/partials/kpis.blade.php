@if (! empty($report['kpis']))
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($report['kpis'] as $kpi)
            <x-filament::section>
                <div class="space-y-1">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $kpi['label'] }}</p>
                    <div class="flex flex-wrap items-baseline gap-2">
                        <p class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $kpi['value'] }}</p>
                        @if (! empty($kpi['trend']))
                            <span class="text-xs font-semibold {{ $kpi['trend']['class'] }}">
                                {{ $kpi['trend']['icon'] }} {{ $kpi['trend']['label'] }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs leading-5 text-gray-500">{{ $kpi['description'] }}</p>
                </div>
            </x-filament::section>
        @endforeach
    </div>
@endif
