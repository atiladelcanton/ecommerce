<x-filament-panels::page>
    <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 text-sm dark:border-gray-700 dark:bg-gray-900 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-gray-600 dark:text-gray-300">
            @if($lastUpdatedAt)
                Última atualização: <strong class="text-gray-950 dark:text-white">{{ $lastUpdatedAt }}</strong>
            @else
                Conteúdo padrão em uso. Ao salvar, a página passa a exibir o conteúdo personalizado.
            @endif
        </p>
        <a href="{{ $this->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary-600 hover:underline">
            Abrir página no site ↗
        </a>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="save">
            Salvar conteúdo
        </x-filament::button>
    </form>
</x-filament-panels::page>
