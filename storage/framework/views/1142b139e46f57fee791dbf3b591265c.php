<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['template', 'settings', 'storeName', 'whatsappUrl', 'logoUrl' => null]));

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

foreach (array_filter((['template', 'settings', 'storeName', 'whatsappUrl', 'logoUrl' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<footer class="ct-footer">
    <div class="store-container ct-footer-grid">
        <div class="ct-footer-brand">
            <a href="<?php echo e(route('home')); ?>"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($logoUrl): ?><img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($storeName); ?>" width="160" height="56"><?php else: ?><span class="store-brand-text store-brand-text--footer"><?php echo e($storeName); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></a>
            <p>Encontre o que você procura. Um catálogo completo, uma compra simples.</p>
        </div>
        <div><h2>Explore</h2><nav aria-label="Menu institucional"><a href="<?php echo e(route('home')); ?>">Início</a><a href="<?php echo e(route('store.products')); ?>">Produtos</a><a href="<?php echo e(route('store.about')); ?>">Quem Somos</a><a href="<?php echo e(route('store.exchanges')); ?>">Política de trocas e devoluções</a><a href="<?php echo e(route('store.privacy')); ?>">Política de privacidade</a><a href="<?php echo e(route('store.privacy')); ?>#cookies" data-cookie-consent-open>Gerenciar cookies</a><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($settings?->blog_enabled): ?><a href="<?php echo e(route('store.blog.index')); ?>">Blog</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></nav></div>
        <div><h2>Sua compra</h2><nav aria-label="Sua conta e compras"><a href="<?php echo e(route('store.cart')); ?>">Meu carrinho</a><a href="<?php echo e(auth('customer')->check() ? route('customer.dashboard') : route('customer.login')); ?>">Minha conta</a><a href="<?php echo e(route('store.contact')); ?>">Atendimento</a></nav></div>
        <div><h2>Contato</h2><div class="ct-footer-links">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($settings?->phone): ?><a href="tel:<?php echo e(preg_replace('/[^+0-9]/', '', $settings->phone)); ?>"><?php echo e($settings->phone); ?></a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($settings?->email): ?><a href="mailto:<?php echo e($settings->email); ?>"><?php echo e($settings->email); ?></a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($whatsappUrl): ?><a href="<?php echo e($whatsappUrl); ?>" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['instagram_url'=>'Instagram','facebook_url'=>'Facebook','youtube_url'=>'YouTube']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($settings?->{$field}): ?><a href="<?php echo e($settings->{$field}); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($label); ?> ↗</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </div></div>
    </div>
    <div class="store-container ct-footer-bottom"><span>© <?php echo e(date('Y')); ?> <?php echo e($storeName); ?>. Todos os direitos reservados.</span><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($settings?->cnpj): ?><span>CNPJ <?php echo e($settings->cnpj); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
</footer>
<?php /**PATH /var/www/html/resources/views/components/store/templates/creative/footer.blade.php ENDPATH**/ ?>