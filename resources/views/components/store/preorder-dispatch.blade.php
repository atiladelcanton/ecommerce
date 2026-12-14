@props(['date' => null, 'combined' => false])

@if($date)
    @php($dispatch = $date instanceof \DateTimeInterface ? $date : \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $date))
    <p {{ $attributes->class('mt-1 text-sm text-store-muted') }}>
        Pré-venda · {{ $combined ? 'Expedição conjunta prevista:' : 'Expedição prevista:' }}
        <time datetime="{{ $dispatch->format('Y-m-d') }}">{{ $dispatch->format('d/m/Y') }}</time>.
        @if($combined) Todos os itens seguem juntos, a partir da data acima e depois que os demais produtos estiverem prontos. O transporte começa após a expedição. @endif
    </p>
@endif
