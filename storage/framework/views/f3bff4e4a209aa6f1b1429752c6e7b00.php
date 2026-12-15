<?php if (isset($component)) { $__componentOriginalbe28baaac5279f8581803b8157bf8af7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbe28baaac5279f8581803b8157bf8af7 = $attributes; } ?>
<?php $component = App\View\Components\Store\Layout::resolve(['title' => 'Pedido recebido'] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\Store\Layout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <?php
        $review = $order->preorder_review_payment_id !== null;
        $title = match (true) {
            $review => 'Pedido em análise',
            $order->status === \App\Domain\Order\Enums\OrderStatus::CANCELLED => 'Pedido cancelado',
            $order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::AWAITING_QUOTE => 'Solicitação de entrega recebida',
            $order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::QUOTED => 'Sua cotação está pronta',
            $order->payment_status === \App\Domain\Payment\Enums\PaymentStatus::APPROVED => 'Pedido confirmado',
            default => 'Pedido recebido — aguardando pagamento',
        };
    ?>
    <div class="store-container py-10 pb-20">
        <div class="mb-8 flex items-start gap-4">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($review): ?>
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-amber-50 text-store-amber"><?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-clock'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'size-6','aria-hidden' => 'true']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?></span>
            <?php else: ?>
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-green-50 text-store-green"><?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-check'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'size-6','aria-hidden' => 'true']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?></span>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <div><h1 class="store-title"><?php echo e($title); ?></h1><p class="mt-3 text-store-muted">Número do pedido: <strong class="text-store-ink"><?php echo e($order->number); ?></strong></p></div>
        </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(app()->environment(['local', 'development']) && $order->payments->contains('is_demo', true)): ?>
            <p class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-store-amber" role="status">Este pedido utilizou pagamento simulado.</p>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
            <section class="min-w-0 rounded-xl border border-store-border bg-white p-5 sm:p-7" aria-labelledby="confirmation-summary-heading">
                <h2 id="confirmation-summary-heading" class="mb-6 text-lg font-semibold">Resumo do pedido</h2>
                <ul class="divide-y divide-store-border">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <li class="flex flex-wrap justify-between gap-3 py-4 text-sm">
                            <div class="min-w-0"><p class="font-semibold wrap-anywhere"><?php echo e($item->product_name); ?></p>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($item->product_sku): ?><p class="mt-1 text-xs text-store-muted">SKU: <?php echo e($item->product_sku); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($item->variant_value): ?><p class="mt-1 text-xs text-store-muted"><?php echo e($item->variant_name); ?>: <?php echo e($item->variant_value); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                 <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if (! ($review)): ?>
                                     <?php if (isset($component)) { $__componentOriginalc5a3f0ede7647daf91af615009720068 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc5a3f0ede7647daf91af615009720068 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.preparation','data' => ['days' => $item->preparation_days]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.preparation'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['days' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($item->preparation_days)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc5a3f0ede7647daf91af615009720068)): ?>
<?php $attributes = $__attributesOriginalc5a3f0ede7647daf91af615009720068; ?>
<?php unset($__attributesOriginalc5a3f0ede7647daf91af615009720068); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc5a3f0ede7647daf91af615009720068)): ?>
<?php $component = $__componentOriginalc5a3f0ede7647daf91af615009720068; ?>
<?php unset($__componentOriginalc5a3f0ede7647daf91af615009720068); ?>
<?php endif; ?>
                                     <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->status !== \App\Domain\Order\Enums\OrderStatus::CANCELLED): ?>
                                         <?php if (isset($component)) { $__componentOriginalbad3543f95a77cfccbafbbd727f79fc1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.preorder-dispatch','data' => ['date' => $item->preorder_dispatch_on]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.preorder-dispatch'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['date' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($item->preorder_dispatch_on)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1)): ?>
<?php $attributes = $__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1; ?>
<?php unset($__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbad3543f95a77cfccbafbbd727f79fc1)): ?>
<?php $component = $__componentOriginalbad3543f95a77cfccbafbbd727f79fc1; ?>
<?php unset($__componentOriginalbad3543f95a77cfccbafbbd727f79fc1); ?>
<?php endif; ?>
                                     <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                 <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <p class="mt-1 text-xs text-store-muted"><?php echo e($item->quantity); ?> × <?php echo e(\App\Support\BrazilianMoney::display($item->unit_price)); ?></p>
                            </div>
                            <span class="shrink-0 font-semibold"><?php echo e(\App\Support\BrazilianMoney::display($item->total)); ?></span>
                        </li>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </ul>
                 <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if (! ($review)): ?>
                     <?php if (isset($component)) { $__componentOriginalc5a3f0ede7647daf91af615009720068 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc5a3f0ede7647daf91af615009720068 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.preparation','data' => ['days' => $order->preparation_days,'label' => 'Preparação do pedido']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.preparation'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['days' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($order->preparation_days),'label' => 'Preparação do pedido']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc5a3f0ede7647daf91af615009720068)): ?>
<?php $attributes = $__attributesOriginalc5a3f0ede7647daf91af615009720068; ?>
<?php unset($__attributesOriginalc5a3f0ede7647daf91af615009720068); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc5a3f0ede7647daf91af615009720068)): ?>
<?php $component = $__componentOriginalc5a3f0ede7647daf91af615009720068; ?>
<?php unset($__componentOriginalc5a3f0ede7647daf91af615009720068); ?>
<?php endif; ?>
                     <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->status !== \App\Domain\Order\Enums\OrderStatus::CANCELLED): ?>
                         <?php if (isset($component)) { $__componentOriginalbad3543f95a77cfccbafbbd727f79fc1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.preorder-dispatch','data' => ['date' => $order->preorder_dispatch_on,'combined' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.preorder-dispatch'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['date' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($order->preorder_dispatch_on),'combined' => true]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1)): ?>
<?php $attributes = $__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1; ?>
<?php unset($__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbad3543f95a77cfccbafbbd727f79fc1)): ?>
<?php $component = $__componentOriginalbad3543f95a77cfccbafbbd727f79fc1; ?>
<?php unset($__componentOriginalbad3543f95a77cfccbafbbd727f79fc1); ?>
<?php endif; ?>
                     <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                 <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <dl class="mt-4 border-t border-store-border pt-4 text-sm">
                    <div class="flex justify-between gap-4 py-2"><dt>Subtotal</dt><dd><?php echo e(\App\Support\BrazilianMoney::display($order->subtotal_cents)); ?></dd></div>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->discount_cents > 0): ?><div class="flex justify-between gap-4 py-2 text-green-700"><dt>Desconto <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->coupon_code): ?>(<?php echo e($order->coupon_code); ?>)<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></dt><dd>− <?php echo e(\App\Support\BrazilianMoney::display($order->discount_cents)); ?></dd></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <div class="flex justify-between gap-4 py-2"><dt>Frete</dt><dd><?php echo e($order->formattedShipping()); ?></dd></div>
                    <div class="mt-3 flex justify-between gap-4 border-t border-store-border pt-4 text-lg font-semibold"><dt>Total</dt><dd><?php echo e($order->formattedTotal()); ?></dd></div>
                </dl>
            </section>
            <div class="grid min-w-0 gap-6">
                <section class="rounded-xl border border-store-border bg-white p-5 sm:p-6" aria-labelledby="confirmation-customer-heading">
                    <h2 id="confirmation-customer-heading" class="mb-4 font-semibold">Dados do cliente</h2>
                    <dl class="grid gap-3 text-sm wrap-anywhere">
                        <div><dt class="text-xs text-store-muted">Nome</dt><dd><?php echo e($order->customer_name); ?></dd></div>
                        <div><dt class="text-xs text-store-muted">E-mail</dt><dd><?php echo e($order->customer_email); ?></dd></div>
                        <div><dt class="text-xs text-store-muted">Telefone</dt><dd><?php echo e($order->customer_phone); ?></dd></div>
                        <div><dt class="text-xs text-store-muted">CPF/CNPJ</dt><dd><?php echo e($order->customer_document); ?></dd></div>
                    </dl>
                </section>
                <section class="rounded-xl border border-store-border bg-white p-5 sm:p-6" aria-labelledby="confirmation-delivery-heading">
                    <h2 id="confirmation-delivery-heading" class="mb-4 font-semibold">Endereço e forma de entrega</h2>
                    <address class="text-sm leading-6 not-italic wrap-anywhere">
                        <?php echo e($order->address->street); ?>, <?php echo e($order->address->number); ?><br>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->address->complement): ?><?php echo e($order->address->complement); ?><br><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php echo e($order->address->neighborhood); ?><br>
                        <?php echo e($order->address->city); ?> / <?php echo e($order->address->state); ?><br>
                        CEP: <?php echo e($order->address->postal_code); ?>

                    </address>
                    <p class="mt-4 text-sm font-semibold"><?php echo e($order->shipping_name); ?></p>
                     <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if (! ($review)): ?><p class="mt-1 text-xs leading-5 text-store-muted"><?php echo e($order->shipping_description); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </section>
                <section class="rounded-xl border border-store-border bg-store-soft p-5 sm:p-6" aria-labelledby="confirmation-payment-heading">
                    <h2 id="confirmation-payment-heading" class="mb-3 font-semibold">Pagamento</h2>
                     <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($review): ?>
                         <?php if (isset($component)) { $__componentOriginalbab0cf6eb204485a8b3d61da916a6b2f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbab0cf6eb204485a8b3d61da916a6b2f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.preorder-payment-review','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.preorder-payment-review'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbab0cf6eb204485a8b3d61da916a6b2f)): ?>
<?php $attributes = $__attributesOriginalbab0cf6eb204485a8b3d61da916a6b2f; ?>
<?php unset($__attributesOriginalbab0cf6eb204485a8b3d61da916a6b2f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbab0cf6eb204485a8b3d61da916a6b2f)): ?>
<?php $component = $__componentOriginalbab0cf6eb204485a8b3d61da916a6b2f; ?>
<?php unset($__componentOriginalbab0cf6eb204485a8b3d61da916a6b2f); ?>
<?php endif; ?>
                     <?php elseif($order->payment_status === \App\Domain\Payment\Enums\PaymentStatus::APPROVED): ?>
                         <p class="text-sm text-store-green">Pagamento aprovado. <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if (! ($order->hasPreorder())): ?> Sua compra seguirá para preparação. <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></p>
                    <?php elseif($order->status === \App\Domain\Order\Enums\OrderStatus::CANCELLED): ?>
                        <p class="text-sm text-store-muted">Este pedido foi cancelado. Entre em contato com a loja caso tenha dúvidas sobre o pagamento.</p>
                    <?php elseif($order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::AWAITING_QUOTE): ?>
                        <p class="text-sm text-store-muted">Aguardando cotação do frete. Nenhum pagamento foi realizado.</p>
                         <p class="mt-3 text-sm"><?php echo e($order->hasPreorder() ? 'A reserva inicial dura até 24 horas. A disponibilidade será conferida novamente antes do pagamento.' : 'Os itens com estoque controlado ficam reservados inicialmente por 24 horas.'); ?> A loja informará o valor do frete; depois você poderá aceitar a proposta e pagar.</p>
                    <?php elseif($order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::QUOTED): ?>
                        <p class="text-sm text-store-muted">Frete cotado. Revise o prazo e o valor, aceite a proposta e prossiga para o pagamento.</p>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->latestShippingQuote && $order->latestShippingQuote->expires_at->isFuture() && ! $order->latestShippingQuote->superseded_at): ?>
                            <a class="store-button mt-4 inline-flex" href="<?php echo e(app(\App\Actions\Shipping\GetOrderShippingQuoteLinkAction::class)->execute($order->latestShippingQuote)); ?>">Revisar cotação e pagar</a>
                        <?php else: ?>
                            <p class="mt-3 text-sm text-store-red">A cotação venceu. Solicite uma nova proposta à loja.</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php else: ?>
                        <p class="text-sm text-store-muted">O valor final foi definido. O pedido ainda não está pago.</p>
                        <?php ($latestPayment = $order->payments->sortByDesc('id')->first()); ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($latestPayment?->gateway === 'asaas' && \App\Infrastructure\Payments\AsaasGateway::isCheckoutUrl($latestPayment->checkout_url, $latestPayment->environment)): ?>
                            <a class="store-button mt-4 inline-flex" href="<?php echo e($latestPayment->checkout_url); ?>" rel="noopener noreferrer">Ir para pagamento no Asaas</a>
                        <?php elseif(! $latestPayment || in_array($latestPayment->status, [\App\Domain\Payment\Enums\PaymentStatus::FAILED, \App\Domain\Payment\Enums\PaymentStatus::CANCELLED], true)): ?>
                            <form class="mt-4" method="POST" action="<?php echo e(route('store.order.payment-retry', $order->number)); ?>"><?php echo csrf_field(); ?> <button class="store-button" type="submit">Tentar pagamento</button></form>
                        <?php else: ?>
                            <p class="mt-3 text-sm">Sua cobrança está em preparação ou análise. Verifique a situação antes de tentar novamente.</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <a class="store-text-link mt-3 inline-block" href="<?php echo e(route('store.order.payment-status', $order->number)); ?>">Acompanhar pagamento</a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </section>
            </div>
        </div>
         <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $review && $order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::AWAITING_QUOTE): ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($shippingContactUrl): ?>
                <a href="<?php echo e($shippingContactUrl); ?>" target="_blank" rel="noopener noreferrer" class="store-button mt-6">Conversar sobre a entrega pelo WhatsApp</a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="<?php echo e(route('store.products')); ?>" class="store-button-secondary">Continuar comprando</a>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth('customer')->check()): ?>
                <a href="<?php echo e(route('customer.order', $order->number)); ?>" class="store-button">Acompanhar este pedido</a>
            <?php else: ?>
                <a href="<?php echo e(route('customer.register', ['email' => $order->customer_email])); ?>" class="store-button">Criar conta e acompanhar pedido</a>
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
<?php /**PATH /var/www/html/resources/views/store/order-confirmation.blade.php ENDPATH**/ ?>