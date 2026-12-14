@props(['availability', 'dispatchOn' => null])
<span @class(['store-availability', 'store-available' => $availability === \App\Domain\Catalog\Enums\ProductAvailability::IMMEDIATE, 'store-on-demand' => in_array($availability, [\App\Domain\Catalog\Enums\ProductAvailability::ON_DEMAND, \App\Domain\Catalog\Enums\ProductAvailability::PREORDER], true), 'store-unavailable' => $availability === \App\Domain\Catalog\Enums\ProductAvailability::UNAVAILABLE, 'store-coming-soon' => $availability === \App\Domain\Catalog\Enums\ProductAvailability::COMING_SOON])><span aria-hidden="true">●</span> {{ $availability === \App\Domain\Catalog\Enums\ProductAvailability::COMING_SOON ? 'Lançamento em breve' : $availability->label() }}</span>
@if($availability === \App\Domain\Catalog\Enums\ProductAvailability::PREORDER && $dispatchOn)
    <p class="mt-1 text-xs text-store-muted">Expedição prevista: <time datetime="{{ $dispatchOn->format('Y-m-d') }}">{{ $dispatchOn->format('d/m/Y') }}</time></p>
@endif
