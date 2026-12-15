@if (! empty($report['breakdowns']))
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        @foreach ($report['breakdowns'] as $breakdown)
            <x-filament::section :heading="$breakdown['title'] ?? null">
                @if (! empty($breakdown['description']))
                    <p class="mb-4 text-xs leading-5 text-gray-500">{{ $breakdown['description'] }}</p>
                @endif

                @if (! empty($breakdown['rows']))
                    <div class="space-y-3">
                        @foreach ($breakdown['rows'] as $row)
                            <div>
                                <div class="flex items-baseline justify-between gap-3">
                                    <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-100" title="{{ $row['label'] }}">{{ $row['label'] }}</p>
                                    <p class="shrink-0 text-sm font-semibold text-gray-950 dark:text-white">{{ $row['formatted'] }}</p>
                                </div>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                    <div class="h-full rounded-full bg-red-600" style="width: {{ min(100, max(0, (float) ($row['percent'] ?? 0))) }}%"></div>
                                </div>
                                @if (! empty($row['meta']))
                                    <p class="mt-1 text-xs text-gray-500">{{ $row['meta'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ $breakdown['empty'] ?? 'Sem dados.' }}</p>
                @endif
            </x-filament::section>
        @endforeach
    </div>
@endif
