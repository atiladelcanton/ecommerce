<x-filament-panels::page>
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div class="rounded-xl border border-gray-200 bg-white p-4 text-sm dark:border-gray-700 dark:bg-gray-900">
            <p class="text-gray-600 dark:text-gray-300">
                @if($lastUpdatedAt)
                    Última atualização: <strong class="text-gray-950 dark:text-white">{{ $lastUpdatedAt }}</strong>
                @else
                    Aviso padrão em uso. Ao salvar, a loja passa a exibir o texto personalizado.
                @endif
            </p>
            <p class="mt-2 text-gray-600 dark:text-gray-300">
                Versão das informações: <strong class="text-gray-950 dark:text-white">{{ $consentVersion }}</strong>.
                Ao alterar título, mensagem ou categorias, a versão aumenta e os visitantes são convidados a manifestar novamente.
            </p>
            <a href="{{ $this->publicUrl() }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block font-semibold text-primary-600 hover:underline">
                Ver aviso e política no site ↗
            </a>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 text-sm dark:border-gray-700 dark:bg-gray-900">
            <p class="font-semibold text-gray-950 dark:text-white">Categorias ativas</p>
            <ul class="mt-2 space-y-1 text-gray-600 dark:text-gray-300">
                @foreach($this->enabledCategories() as $category)
                    <li>
                        <strong class="text-gray-950 dark:text-white">{{ $category['label'] }}</strong>
                        @if($category['required'])<span class="text-xs">(sempre ativa)</span>@endif
                    </li>
                @endforeach
            </ul>
            @if($this->optionalCategories() === [])
                <p class="mt-3 text-gray-600 dark:text-gray-300">Nenhuma categoria opcional está ativa nesta instalação. O aviso apenas registra ciência dos cookies necessários.</p>
            @endif
        </div>
    </div>

    <form wire:submit="save" class="mt-6 space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="save">
            Salvar aviso
        </x-filament::button>
    </form>
</x-filament-panels::page>
