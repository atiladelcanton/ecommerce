<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-4">
        <x-filament::section>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Coleta técnica</p>
            <p class="mt-1 text-lg font-semibold {{ $technicalEnabled ? 'text-emerald-600' : 'text-red-600' }}">
                {{ $technicalEnabled ? 'Ativa no servidor' : 'Desativada no servidor' }}
            </p>
            <p class="mt-1 text-xs text-gray-500">Chave ANALYTICS_ENABLED</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Coleta efetiva</p>
            <p class="mt-1 text-lg font-semibold {{ $effectiveEnabled ? 'text-emerald-600' : 'text-red-600' }}">
                {{ $effectiveEnabled ? 'Ativa' : 'Inativa' }}
            </p>
            <p class="mt-1 text-xs text-gray-500">Técnica + configuração da loja; cada visitante ainda precisa consentir</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Eventos brutos</p>
            <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $retentionDays }} dias</p>
            <p class="mt-1 text-xs text-gray-500">Histórico consolidado: {{ $consolidatedMonths }} meses</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Geolocalização</p>
            <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $geolocationProvider === 'none' ? 'Desativada' : ucfirst($geolocationProvider) }}</p>
            <p class="mt-1 text-xs text-gray-500">Definida tecnicamente no servidor</p>
        </x-filament::section>
    </div>

    @if (! $technicalEnabled)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            A coleta está desativada tecnicamente. O formulário não consegue habilitar novos registros até que ANALYTICS_ENABLED seja ativado no servidor.
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex flex-wrap items-center gap-3">
            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="save">
                Salvar configurações
            </x-filament::button>
            <span class="text-xs text-gray-500">
                Última consolidação: {{ $lastConsolidation ?? 'ainda não registrada' }}
            </span>
        </div>
    </form>

    <x-filament::section heading="Privacidade e retenção">
        <p class="text-sm leading-6 text-gray-600 dark:text-gray-300">
            Analytics só registra dados após consentimento de análise. Identidades são pseudônimas, com prazo próprio. Pedidos e pagamentos continuam usando seus registros comerciais; o expurgo analítico nunca apaga pedidos, clientes ou valores financeiros. A exclusão de eventos brutos só acontece depois da consolidação diária correspondente.
        </p>
    </x-filament::section>
</x-filament-panels::page>
