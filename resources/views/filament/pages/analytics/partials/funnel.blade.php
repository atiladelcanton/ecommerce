@if (! empty($report['funnel']['steps']))
    <x-filament::section heading="Funil de conversão" description="Cada etapa exige as anteriores na mesma sessão e em ordem. A compra precisa corresponder a um pedido criado no percurso.">
        <div class="space-y-4">
            @foreach ($report['funnel']['steps'] as $step)
                <div>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-100">{{ $step['label'] }}</p>
                        <p class="text-sm text-gray-500">
                            <span class="font-semibold text-gray-950 dark:text-white">{{ $step['formatted'] }}</span>
                            · {{ number_format($step['from_first'], 1, ',', '.') }}% do topo
                            · {{ number_format($step['from_previous'], 1, ',', '.') }}% da etapa anterior
                        </p>
                    </div>
                    <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                        <div class="h-full rounded-full bg-red-600" style="width: {{ min(100, max(0, (float) $step['from_first'])) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>
@endif
