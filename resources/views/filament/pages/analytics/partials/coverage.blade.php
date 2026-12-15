@php $coverage = $report['coverage'] ?? null; @endphp
@if (($showCoverage ?? true) && $coverage !== null)
    @if (! $coverage['has_data'])
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Ainda não há dados consolidados. A coleta depende de consentimento e a consolidação roda a cada 15 minutos.
        </div>
    @elseif ($coverage['insufficient'])
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Histórico consolidado disponível a partir de {{ \Carbon\CarbonImmutable::parse($coverage['first_date'])->format('d/m/Y') }}. O período solicitado é maior do que a retenção disponível.
        </div>
    @elseif ($coverage['stale'] && ($coverage['last_date'] ?? null) !== null)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            A consolidação mais recente é de {{ \Carbon\CarbonImmutable::parse($coverage['last_date'])->format('d/m/Y') }}. Os números podem estar defasados em até 15 minutos.
        </div>
    @endif
@endif

@if (! empty($report['note']))
    <p class="text-xs leading-5 text-gray-500">{{ $report['note'] }}</p>
@endif
