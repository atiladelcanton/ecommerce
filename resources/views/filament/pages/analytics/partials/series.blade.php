@php
    $series = $report['series'] ?? null;
    $max = 1;
    if ($series !== null) {
        foreach ($series['datasets'] as $dataset) {
            $max = max($max, (int) collect($dataset['data'])->max());
        }
    }
@endphp

@if ($series !== null && ! empty($series['labels']))
    <x-filament::section heading="Evolução no período">
        <div class="flex flex-wrap gap-4">
            @foreach ($series['datasets'] as $dataset)
                <span class="inline-flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $dataset['color'] }}"></span>
                    {{ $dataset['label'] }}
                </span>
            @endforeach
        </div>

        <div class="mt-5 overflow-x-auto pb-2">
            <div class="flex h-56 min-w-full items-end gap-1">
                @foreach ($series['labels'] as $index => $label)
                    <div class="flex min-w-7 flex-1 flex-col items-center justify-end gap-1">
                        <div class="flex h-44 items-end gap-0.5">
                            @foreach ($series['datasets'] as $dataset)
                                @php $value = (int) ($dataset['data'][$index] ?? 0); @endphp
                                <div class="w-1.5 rounded-t"
                                     title="{{ $dataset['label'] }}: {{ number_format($value, 0, ',', '.') }}"
                                     style="height: {{ $value > 0 ? max(2, ($value / $max) * 100) : 0 }}%; background-color: {{ $dataset['color'] }};"></div>
                            @endforeach
                        </div>
                        <span class="whitespace-nowrap text-[10px] text-gray-500">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </x-filament::section>
@endif
