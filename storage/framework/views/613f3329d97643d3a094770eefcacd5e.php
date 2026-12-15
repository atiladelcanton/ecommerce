<?php if (isset($component)) { $__componentOriginalbe28baaac5279f8581803b8157bf8af7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbe28baaac5279f8581803b8157bf8af7 = $attributes; } ?>
<?php $component = App\View\Components\Store\Layout::resolve(['title' => 'Situação do pagamento'] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\Store\Layout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div class="store-container py-12 pb-20">
        <section class="mx-auto max-w-2xl rounded-xl border border-store-border bg-white p-6 sm:p-8">
            <h1 class="store-title">Pagamento do pedido <?php echo e($order->number); ?></h1>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->preorder_review_payment_id !== null): ?>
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
            <p class="mt-4 text-store-muted"><?php echo e($order->payment_status->label()); ?>.</p>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->payment_status === \App\Domain\Payment\Enums\PaymentStatus::PENDING): ?>
                <p class="mt-3 text-sm">A confirmação pode levar algum tempo. Os produtos com estoque controlado permanecem reservados enquanto a cobrança estiver pendente. Uma recusa ou expiração confirmada libera a reserva.</p>
            <?php elseif($order->payment_status === \App\Domain\Payment\Enums\PaymentStatus::APPROVED): ?>
                <p class="mt-3 text-sm text-store-green">Recebemos a confirmação do pagamento.</p>
            <?php else: ?>
                <p class="mt-3 text-sm">A cobrança foi encerrada. Se necessário, entre em contato com a loja.</p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::AWAITING_QUOTE): ?>
                <p class="mt-4 text-sm">O frete ainda está em cotação. Nenhuma cobrança foi iniciada.</p>
            <?php elseif($order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::QUOTED): ?>
                <p class="mt-4 text-sm">A loja já informou o frete. Entre em Minha conta para revisar e aceitar a proposta antes de pagar.</p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php ($currentPayment = $order->payments->sortByDesc('id')->first()); ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->shipping_pricing_status !== \App\Domain\Shipping\Enums\ShippingPricingStatus::AWAITING_QUOTE
                && $order->shipping_pricing_status !== \App\Domain\Shipping\Enums\ShippingPricingStatus::QUOTED
                && $order->payment_status !== \App\Domain\Payment\Enums\PaymentStatus::APPROVED
                && $currentPayment?->gateway === 'asaas'
                && \App\Infrastructure\Payments\AsaasGateway::isCheckoutUrl($currentPayment->checkout_url, $currentPayment->environment)): ?>
                <a class="store-button mt-5 inline-flex" href="<?php echo e($currentPayment->checkout_url); ?>" rel="noopener noreferrer">Ir para pagamento no Asaas</a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
                <p class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert"><?php echo e($errors->first()); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('payment_notice')): ?>
                <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm"><?php echo e(session('payment_notice')); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if((! $currentPayment || in_array($currentPayment->status, [\App\Domain\Payment\Enums\PaymentStatus::FAILED, \App\Domain\Payment\Enums\PaymentStatus::CANCELLED], true))
                && $order->status === \App\Domain\Order\Enums\OrderStatus::RECEIVED
                && ($order->shipping_pricing_status === null || $order->shipping_pricing_status === \App\Domain\Shipping\Enums\ShippingPricingStatus::CONFIRMED)): ?>
                <form method="POST" action="<?php echo e(route('store.order.payment-retry', $order->number)); ?>" class="mt-5">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="store-button">Tentar pagar novamente</button>
                </form>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->payments->contains('needs_review', true)): ?>
                <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm">Pagamento em análise pela loja. Aguarde contato antes de retirar os produtos.</p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->status !== \App\Domain\Order\Enums\OrderStatus::CANCELLED): ?>
                <?php if (isset($component)) { $__componentOriginalbad3543f95a77cfccbafbbd727f79fc1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbad3543f95a77cfccbafbbd727f79fc1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.preorder-dispatch','data' => ['date' => $order->preorder_dispatch_on,'combined' => true,'class' => 'mt-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.preorder-dispatch'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['date' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($order->preorder_dispatch_on),'combined' => true,'class' => 'mt-4']); ?>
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
            <div class="mt-6 flex flex-wrap gap-3"><a class="store-button-secondary" href="<?php echo e(route('store.order.payment-status', $order->number)); ?>">Atualizar situação</a><a class="store-button" href="<?php echo e(route('store.products')); ?>">Continuar comprando</a></div>
        </section>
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
<?php /**PATH /var/www/html/resources/views/store/payment-status.blade.php ENDPATH**/ ?>