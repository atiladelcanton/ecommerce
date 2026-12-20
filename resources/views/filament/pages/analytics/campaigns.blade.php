<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(24rem,0.9fr)]">
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
                <div class="mb-4 flex items-center justify-between">
                    <div><h2 class="text-base font-semibold">Campanhas de divulgação</h2><p class="text-sm text-gray-500">Organize a divulgação orgânica e acompanhe os links compartilhados.</p></div>
                    <x-filament::button size="sm" color="gray" wire:click="newCampaign">Nova campanha</x-filament::button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 text-gray-500 dark:border-white/10"><tr><th class="py-2 pr-3">Campanha</th><th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Links</th><th class="py-2"></th></tr></thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @forelse ($campaigns as $item)
                                <tr><td class="py-3 pr-3"><div class="font-medium">{{ $item->name }}</div><div class="text-xs text-gray-500">{{ $item->identifier }}</div></td>
                                    <td class="py-3 pr-3">{{ $item->status === 'active' ? 'Ativa' : 'Arquivada' }}</td><td class="py-3 pr-3">{{ $item->links_count }}</td>
                                    <td class="py-3 text-right whitespace-nowrap"><x-filament::button size="xs" color="gray" wire:click="editCampaign({{ $item->id }})">Abrir</x-filament::button>
                                        @if ($item->status === 'active') <x-filament::button size="xs" color="gray" wire:click="archiveCampaign({{ $item->id }})">Arquivar</x-filament::button> @endif
                                    </td></tr>
                            @empty <tr><td colspan="4" class="py-8 text-center text-gray-500">Cadastre uma campanha para começar a criar links.</td></tr> @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
                <h2 class="mb-4 text-base font-semibold">{{ $selectedCampaignId ? 'Editar campanha' : 'Cadastrar campanha' }}</h2>
                <form wire:submit="saveCampaign" class="space-y-4">
                    {{ $this->campaignForm }}
                    <x-filament::button type="submit">Salvar campanha</x-filament::button>
                </form>
            </section>
        </div>

        @if ($campaign)
            <section class="space-y-5 rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div><h2 class="text-lg font-semibold">Desempenho: {{ $campaign->name }}</h2><p class="text-sm text-gray-500">Identificador estável: {{ $campaign->identifier }}. Período consolidado.</p></div>
                    <div class="flex items-end gap-3"><label class="text-xs text-gray-500">De<input type="date" wire:model.live="from" class="mt-1 block rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800"></label>
                        <label class="text-xs text-gray-500">Até<input type="date" wire:model.live="to" class="mt-1 block rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800"></label>
                    </div>
                </div>
                <p class="text-sm text-gray-500">A coleta depende do consentimento de análise; visitantes que recusaram podem não aparecer. Visitantes, sessões e visualizações são medidas dentro da loja, não cliques externos.</p>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ([['Visitantes únicos', number_format($metrics['visitors'], 0, ',', '.')], ['Sessões', number_format($metrics['sessions'], 0, ',', '.')], ['Visualizações', number_format($metrics['views'], 0, ',', '.')], ['Adições ao carrinho', number_format($metrics['additions'], 0, ',', '.')], ['Checkouts iniciados', number_format($metrics['checkouts'], 0, ',', '.')], ['Pedidos criados', number_format($metrics['orders'], 0, ',', '.')], ['Compras aprovadas', number_format($metrics['purchases'], 0, ',', '.')], ['Conversão', number_format($metrics['conversion'], 1, ',', '.').'%'], ['Receita atribuída', \App\Support\Analytics\AnalyticsFormat::money($metrics['revenue'])]] as [$label, $value])
                        <div class="rounded-lg border border-gray-200 p-4 dark:border-white/10"><div class="text-xs text-gray-500">{{ $label }}</div><div class="mt-1 text-lg font-semibold">{{ $value }}</div></div>
                    @endforeach
                </div>

                @if ($campaign->status === 'active')
                    <form wire:submit="generateLink" class="space-y-4 border-t border-gray-200 pt-5 dark:border-white/10">
                        {{ $this->linkForm }}
                        <x-filament::button type="submit">Gerar link de divulgação</x-filament::button>
                    </form>
                @else <p class="border-t border-gray-200 pt-4 text-sm text-gray-500 dark:border-white/10">Campanha arquivada. Os links divulgados continuam funcionando e o histórico permanece disponível.</p> @endif

                <div class="overflow-x-auto border-t border-gray-200 pt-5 dark:border-white/10">
                    <h3 class="mb-3 font-semibold">Links desta campanha</h3>
                    <table class="w-full text-left text-sm"><thead class="border-b border-gray-200 text-gray-500 dark:border-white/10"><tr><th class="py-2 pr-3">Canal e formato</th><th class="py-2 pr-3">Link direto</th><th class="py-2 pr-3">Status</th><th class="py-2"></th></tr></thead><tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($campaign->links as $link)
                            <tr><td class="py-3 pr-3">{{ $link->label }}<div class="text-xs text-gray-500">{{ $link->utm_source }} / {{ $link->utm_medium }} / {{ $link->utm_content }}</div></td>
                                <td class="max-w-xl truncate py-3 pr-3 font-mono text-xs" title="{{ $link->destination_url }}">{{ $link->destination_url }}</td><td class="py-3 pr-3">{{ $link->status === 'active' ? 'Ativo' : 'Arquivado' }}</td>
                                <td class="py-3 text-right whitespace-nowrap"><x-filament::button size="xs" color="gray" x-on:click="navigator.clipboard.writeText(@js($link->destination_url))">Copiar</x-filament::button>
                                    @if ($link->status === 'active') <x-filament::button size="xs" color="gray" wire:click="archiveLink({{ $link->id }})">Arquivar</x-filament::button> @endif
                                </td></tr>
                        @empty <tr><td colspan="4" class="py-6 text-center text-gray-500">Ainda não há links nesta campanha.</td></tr> @endforelse
                    </tbody></table>
                </div>
                <div class="grid gap-5 lg:grid-cols-2">
                    <div><h3 class="mb-2 font-semibold">Evolução diária</h3><div class="max-h-64 space-y-1 overflow-y-auto">@forelse ($metrics['series'] as $day)
                        <div class="flex justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-white/5"><span>{{ \Illuminate\Support\Carbon::parse($day->date)->format('d/m/Y') }}</span><span>{{ (int) $day->visitors }} visitantes · {{ (int) $day->sessions }} sessões · {{ $day->orders }} pedidos · {{ $day->purchases }} compras</span></div>
                    @empty <p class="text-sm text-gray-500">Sem sessões no período selecionado.</p> @endforelse</div></div>
                    <div><h3 class="mb-2 font-semibold">Desempenho por link</h3><div class="space-y-2">@forelse ($metrics['links'] as $row)
                        <div class="flex justify-between gap-4 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-white/5"><span>{{ $row->utm_source }} · {{ $row->utm_content }}</span><span>{{ number_format((int) $row->sessions, 0, ',', '.') }} sessões · {{ number_format((int) $row->visitors, 0, ',', '.') }} visitantes</span></div>
                    @empty <p class="text-sm text-gray-500">Sem dados consolidados para o período.</p> @endforelse</div></div>
                    <div><h3 class="mb-2 font-semibold">Produtos divulgados</h3><div class="space-y-2">@forelse ($metrics['products'] as $row)
                        <div class="flex justify-between gap-4 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-white/5"><span>{{ $row->name }}</span><span>{{ (int) $row->views }} visualizações · {{ (int) $row->additions }} adições</span></div>
                    @empty <p class="text-sm text-gray-500">Sem visualizações de produto associadas.</p> @endforelse</div></div>
                </div>
                <div class="text-sm"><a class="text-primary-600 underline" href="{{ route('filament.admin.pages.ajuda', ['topico' => 'analytics-campanhas']) }}">Ajuda desta tela: campanhas e links</a></div>
            </section>
        @else
            <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500">Selecione ou cadastre uma campanha para gerar links e consultar resultados.</div>
        @endif
    </div>
</x-filament-panels::page>
