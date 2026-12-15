<div class="mx-auto max-w-3xl space-y-6">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->preorder_review_payment_id !== null): ?>
        <h1 class="store-title">Pedido em análise</h1>
        <p class="text-store-muted">Pedido <?php echo e($order->number); ?></p>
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
    <?php else: ?>
    <h1 class="store-title"><?php echo e($order->status === \App\Domain\Order\Enums\OrderStatus::CANCELLED ? 'Pedido cancelado' : ($order->payment_status === \App\Domain\Payment\Enums\PaymentStatus::APPROVED ? 'Pedido confirmado' : 'Revise e conclua seu pedido')); ?></h1>
    <p class="text-store-muted">Pedido <?php echo e($order->number); ?> · <?php echo e($order->customer_name); ?></p>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?><div class="store-cart-error" role="alert"><?php echo e($errors->first()); ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <section class="rounded-xl border border-store-border bg-white p-6">
        <h2 class="font-semibold">Produtos</h2>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <div class="flex justify-between gap-4 border-b border-store-border py-4">
                 <div><p><?php echo e($item->product_name); ?></p><p class="text-sm text-store-muted"><?php echo e($item->variant_name); ?> <?php echo e($item->variant_value); ?></p><p class="text-sm"><?php echo e($item->quantity); ?> × <?php echo e(\App\Support\BrazilianMoney::display($item->unit_price)); ?></p>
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
                 </div>
                <strong><?php echo e(\App\Support\BrazilianMoney::display($item->total)); ?></strong>
            </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </section>
    <section class="rounded-xl border border-store-border bg-white p-6">
        <h2 class="font-semibold">Entrega combinada</h2>
        <p class="mt-3"><?php echo e($order->carrier); ?> · <?php echo e($order->shipping_name); ?></p>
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
        <p class="mt-2 text-store-muted"><?php echo e($order->shipping_description); ?></p>
        <p class="mt-2 whitespace-pre-line"><?php echo e($order->latestShippingQuote->instructions); ?></p>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->address): ?><p class="mt-4 text-sm"><?php echo e($order->address->street); ?>, <?php echo e($order->address->number); ?> · <?php echo e($order->address->city); ?>/<?php echo e($order->address->state); ?> · CEP <?php echo e(\App\Support\BrazilianData::postalCode($order->address->postal_code)); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
         <p class="mt-3 text-sm text-store-muted">Cotação válida até <?php echo e($order->latestShippingQuote->expires_at->format('d/m/Y H:i')); ?>. <?php echo e($order->hasPreorder() ? 'A reserva inicial dura até 24 horas. A disponibilidade será conferida novamente antes do pagamento.' : 'A reserva inicial de estoque dura 24 horas; após esse prazo, a disponibilidade é conferida novamente.'); ?></p>
    </section>
    <section class="rounded-xl border border-store-border bg-white p-6">
        <dl class="space-y-3">
            <div class="flex justify-between"><dt>Produtos</dt><dd><?php echo e(\App\Support\BrazilianMoney::display($order->subtotal_cents)); ?></dd></div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->discount_cents > 0): ?>
                <div class="flex justify-between text-green-700"><dt>Desconto <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->coupon_code): ?>(<?php echo e($order->coupon_code); ?>)<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></dt><dd>− <?php echo e(\App\Support\BrazilianMoney::display($order->discount_cents)); ?></dd></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <div class="flex justify-between"><dt>Frete</dt><dd><?php echo e($order->formattedShipping()); ?></dd></div>
            <div class="flex justify-between border-t border-store-border pt-3 text-lg font-bold"><dt>Total</dt><dd><?php echo e($order->formattedTotal()); ?></dd></div>
        </dl>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->status === \App\Domain\Order\Enums\OrderStatus::CANCELLED): ?>
            <p class="mt-5 text-store-red">Este pedido foi cancelado. Entre em contato com a loja.</p>
        <?php elseif($order->payment_status === \App\Domain\Payment\Enums\PaymentStatus::APPROVED): ?>
            <p class="mt-5 font-semibold text-store-green" role="status">Pagamento confirmado. A loja dará andamento ao pedido.</p>
        <?php elseif($order->status === \App\Domain\Order\Enums\OrderStatus::RECEIVED): ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::CONFIRMED): ?>
                <p class="mt-5 text-sm text-store-muted">Você já aceitou esta cotação. Continue para o pagamento do pedido, sem criar uma segunda compra.</p>
                <button type="button" wire:click="confirmPayment" wire:loading.attr="disabled" class="store-button mt-5 w-full">Continuar para pagamento</button>
            <?php else: ?>
                <p class="mt-5 text-sm text-store-muted">Revise o frete, o prazo e o valor final antes de aceitar. A cobrança será feita pelo checkout seguro do Asaas, se habilitado pela loja.</p>
                <button type="button" wire:click="confirmPayment" wire:loading.attr="disabled" class="store-button mt-5 w-full">Aceitar frete e ir para pagamento</button>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <p class="mt-3 text-xs text-store-muted">O aceite não confirma o pagamento. A loja aguarda a aprovação do provedor.</p>
        <?php else: ?>
            <p class="mt-5 text-store-red">Este pedido não está disponível para pagamento. Entre em contato com a loja.</p>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </section>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/html/resources/views/livewire/store/shipping-quote-checkout.blade.php ENDPATH**/ ?>