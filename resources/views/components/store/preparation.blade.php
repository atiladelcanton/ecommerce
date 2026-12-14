@props(['days' => null, 'label' => 'Preparação'])
@if($days !== null)
    <p {{ $attributes->class('text-sm') }}>{{ $label }}: {{ $days === 0 ? 'sem prazo adicional' : $days.' dia(s) úteis após a confirmação do pagamento' }}.</p>
@endif
