@php
    $field = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-white/10 dark:bg-gray-900 dark:text-white';
    $label = 'mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300';
@endphp

<x-filament::section>
    <form wire:submit="applyFilters" class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Filtros</h3>
                <p class="mt-1 text-xs text-gray-500">Período padrão de 30 dias. A comparação usa o intervalo imediatamente anterior.</p>
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-600 dark:text-gray-300">
                <input type="checkbox" wire:model.live="compare" class="rounded border-gray-300 text-primary-600">
                Comparar com período anterior
            </label>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
            <div>
                <label class="{{ $label }}">Período</label>
                <select wire:model.live="period" class="{{ $field }}">
                    <option value="today">Hoje</option>
                    <option value="yesterday">Ontem</option>
                    <option value="7d">Últimos 7 dias</option>
                    <option value="15d">Últimos 15 dias</option>
                    <option value="30d">Últimos 30 dias</option>
                    <option value="90d">Últimos 90 dias</option>
                    <option value="month">Mês atual</option>
                    <option value="last_month">Mês anterior</option>
                    <option value="custom">Personalizado</option>
                </select>
            </div>
            @if ($period === 'custom')
                <div>
                    <label class="{{ $label }}">Data inicial</label>
                    <input type="date" wire:model="startDate" class="{{ $field }}">
                </div>
                <div>
                    <label class="{{ $label }}">Data final</label>
                    <input type="date" wire:model="endDate" class="{{ $field }}">
                </div>
            @endif
            <div>
                <label class="{{ $label }}">Origem</label>
                <select wire:model="source" class="{{ $field }}">
                    <option value="">Todas</option>
                    @foreach ($filterOptions['sources'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Mídia</label>
                <select wire:model="medium" class="{{ $field }}">
                    <option value="">Todas</option>
                    @foreach ($filterOptions['media'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Campanha</label>
                <select wire:model="campaign" class="{{ $field }}">
                    <option value="">Todas</option>
                    @foreach ($filterOptions['campaigns'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Dispositivo</label>
                <select wire:model="device" class="{{ $field }}">
                    <option value="">Todos</option>
                    @foreach ($filterOptions['devices'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Navegador</label>
                <select wire:model="browser" class="{{ $field }}">
                    <option value="">Todos</option>
                    @foreach ($filterOptions['browsers'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">País</label>
                <select wire:model="country" class="{{ $field }}">
                    <option value="">Todos</option>
                    @foreach ($filterOptions['countries'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Estado</label>
                <select wire:model="region" class="{{ $field }}">
                    <option value="">Todos</option>
                    @foreach ($filterOptions['regions'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Cidade</label>
                <select wire:model="city" class="{{ $field }}">
                    <option value="">Todas</option>
                    @foreach ($filterOptions['cities'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Produto</label>
                <select wire:model="productId" class="{{ $field }}">
                    <option value="">Todos</option>
                    @foreach ($filterOptions['products'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Categoria</label>
                <select wire:model="categoryId" class="{{ $field }}">
                    <option value="">Todas</option>
                    @foreach ($filterOptions['categories'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Evento</label>
                <select wire:model="eventName" class="{{ $field }}">
                    <option value="">Todos</option>
                    @foreach ($filterOptions['events'] ?? [] as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @error('period')
            <p class="text-sm text-danger-600">{{ $message }}</p>
        @enderror
        @error('startDate')
            <p class="text-sm text-danger-600">{{ $message }}</p>
        @enderror
        @error('endDate')
            <p class="text-sm text-danger-600">{{ $message }}</p>
        @enderror

        <div class="flex flex-wrap items-center gap-3">
            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="applyFilters">
                Aplicar filtros
            </x-filament::button>
            <x-filament::button type="button" color="gray" wire:click="resetFilters" wire:loading.attr="disabled" wire:target="resetFilters">
                Limpar filtros
            </x-filament::button>
            <span class="text-xs text-gray-500">Exibindo: {{ $periodLabel }} · comparando com {{ $previousLabel }}</span>
        </div>
    </form>
</x-filament::section>
