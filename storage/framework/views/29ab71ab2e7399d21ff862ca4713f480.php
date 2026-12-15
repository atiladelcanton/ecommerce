<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['availability', 'dispatchOn' => null]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['availability', 'dispatchOn' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['store-availability', 'store-available' => $availability === \App\Domain\Catalog\Enums\ProductAvailability::IMMEDIATE, 'store-on-demand' => in_array($availability, [\App\Domain\Catalog\Enums\ProductAvailability::ON_DEMAND, \App\Domain\Catalog\Enums\ProductAvailability::PREORDER], true), 'store-unavailable' => $availability === \App\Domain\Catalog\Enums\ProductAvailability::UNAVAILABLE, 'store-coming-soon' => $availability === \App\Domain\Catalog\Enums\ProductAvailability::COMING_SOON]); ?>"><span aria-hidden="true">●</span> <?php echo e($availability === \App\Domain\Catalog\Enums\ProductAvailability::COMING_SOON ? 'Lançamento em breve' : $availability->label()); ?></span>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($availability === \App\Domain\Catalog\Enums\ProductAvailability::PREORDER && $dispatchOn): ?>
    <p class="mt-1 text-xs text-store-muted">Expedição prevista: <time datetime="<?php echo e($dispatchOn->format('Y-m-d')); ?>"><?php echo e($dispatchOn->format('d/m/Y')); ?></time></p>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /var/www/html/resources/views/components/store/availability-badge.blade.php ENDPATH**/ ?>