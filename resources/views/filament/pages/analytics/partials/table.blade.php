@if (! empty($report['table']))
    @php $table = $report['table']; @endphp
    <x-filament::section :heading="$table['title'] ?? null" :description="$table['description'] ?? null">
        @if (! empty($table['rows']))
            <div class="-mx-4 overflow-x-auto sm:mx-0">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                    <thead>
                        <tr>
                            @foreach ($table['columns'] as $column)
                                <th scope="col" class="whitespace-nowrap px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500"
                                    @if ($showFilters) aria-sort="{{ $sortColumn === $loop->index ? ($sortDescending ? 'descending' : 'ascending') : 'none' }}" @endif>
                                    @if ($showFilters)
                                        <button type="button" class="cursor-pointer hover:underline" wire:click="sortTable({{ $loop->index }})">
                                            {{ $column }}{{ $sortColumn === $loop->index ? ($sortDescending ? ' ↓' : ' ↑') : '' }}
                                        </button>
                                    @else
                                        {{ $column }}
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($table['rows'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-200">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (($table['pagination'] ?? null)?->hasPages())
                <div class="mt-4">
                    <x-filament::pagination :paginator="$table['pagination']" />
                </div>
            @endif
            @if ($showFilters)
                <p class="mt-3 text-xs text-gray-500">A ordenação se aplica às linhas retornadas neste relatório.</p>
            @endif
        @else
            <p class="text-sm text-gray-500">{{ $table['empty'] ?? 'Sem dados.' }}</p>
        @endif
    </x-filament::section>
@endif
