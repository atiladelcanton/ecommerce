<?php if (isset($component)) { $__componentOriginalbe28baaac5279f8581803b8157bf8af7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbe28baaac5279f8581803b8157bf8af7 = $attributes; } ?>
<?php $component = App\View\Components\Store\Layout::resolve(['title' => 'Meus endereços'] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\Store\Layout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div class="store-container store-account-page">
        <div class="store-account-heading">
            <div><p class="store-eyebrow">Área do cliente</p><h1 class="store-title mt-2">Meus endereços</h1><p class="mt-2 text-sm text-store-muted">Gerencie os endereços usados no checkout.</p></div>
            <a class="store-button" href="<?php echo e(route('customer.addresses.create')); ?>">+ Adicionar endereço</a>
        </div>
        <?php if (isset($component)) { $__componentOriginalb1b82393644a8f02fbf14470e9e44fd1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb1b82393644a8f02fbf14470e9e44fd1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.customer-nav','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.customer-nav'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb1b82393644a8f02fbf14470e9e44fd1)): ?>
<?php $attributes = $__attributesOriginalb1b82393644a8f02fbf14470e9e44fd1; ?>
<?php unset($__attributesOriginalb1b82393644a8f02fbf14470e9e44fd1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb1b82393644a8f02fbf14470e9e44fd1)): ?>
<?php $component = $__componentOriginalb1b82393644a8f02fbf14470e9e44fd1; ?>
<?php unset($__componentOriginalb1b82393644a8f02fbf14470e9e44fd1); ?>
<?php endif; ?>
        <div class="mt-6 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $addresses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $address): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <article class="store-account-card flex min-h-52 flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div><h2 class="font-semibold"><?php echo e($address->label ?: 'Endereço'); ?></h2><p class="mt-2 text-sm leading-6 text-store-muted"><?php echo e($address->formattedLine()); ?><br><?php echo e($address->neighborhood); ?> · <?php echo e($address->city); ?>/<?php echo e($address->state); ?><br>CEP <?php echo e(\App\Support\BrazilianData::postalCode($address->postal_code)); ?></p></div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($address->is_default): ?><span class="rounded-full bg-red-50 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-store-red">Principal</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                    <div class="mt-auto flex flex-wrap gap-3 pt-5">
                        <a class="store-text-link" href="<?php echo e(route('customer.addresses.edit', $address)); ?>">Editar</a>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if (! ($address->is_default)): ?>
                            <form method="POST" action="<?php echo e(route('customer.addresses.default', $address)); ?>"><?php echo csrf_field(); ?><button class="store-text-link" type="submit">Tornar principal</button></form>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <form method="POST" action="<?php echo e(route('customer.addresses.destroy', $address)); ?>" onsubmit="return confirm('Remover este endereço?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="text-sm font-semibold text-store-red hover:underline" type="submit">Excluir</button></form>
                    </div>
                </article>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                <div class="store-account-card md:col-span-2 xl:col-span-3 text-center"><p class="text-store-muted">Você ainda não possui endereços cadastrados.</p><a class="store-button mt-5" href="<?php echo e(route('customer.addresses.create')); ?>">Cadastrar primeiro endereço</a></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbe28baaac5279f8581803b8157bf8af7)): ?>
<?php $attributes = $__attributesOriginalbe28baaac5279f8581803b8157bf8af7; ?>
<?php unset($__attributesOriginalbe28baaac5279f8581803b8157bf8af7); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbe28baaac5279f8581803b8157bf8af7)): ?>
<?php $component = $__componentOriginalbe28baaac5279f8581803b8157bf8af7; ?>
<?php unset($__componentOriginalbe28baaac5279f8581803b8157bf8af7); ?>
<?php endif; ?>
<?php /**PATH /var/www/html/resources/views/store/customer/addresses/index.blade.php ENDPATH**/ ?>