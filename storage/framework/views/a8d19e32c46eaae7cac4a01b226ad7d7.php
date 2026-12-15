<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?php echo $__env->yieldContent('title', 'Painel de influenciadores'); ?> · <?php echo e(config('app.name')); ?></title>
    <link rel="stylesheet" href="<?php echo e(asset('css/influencers.css')); ?>">
</head>
<body>
    <header class="topbar">
        <div class="wrap top-inner">
            <a class="brand" href="<?php echo e(route('influencers.dashboard')); ?>"><span class="brandmark">✦</span><span><strong>Influencers</strong><small>Seu espaço de resultados</small></span></a>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard('influencer')->check()): ?>
                <span class="account"><?php echo e(auth('influencer')->user()->name); ?></span>
                <form method="POST" action="<?php echo e(route('influencers.logout')); ?>"><?php echo csrf_field(); ?><button class="btn btn-light">Sair</button></form>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard('influencer')->check()): ?>
            <nav class="wrap tabs" aria-label="Navegação do portal">
                <a class="<?php echo e(request()->routeIs('influencers.dashboard') ? 'selected' : ''); ?>" href="<?php echo e(route('influencers.dashboard')); ?>">Visão geral</a>
                <a class="<?php echo e(request()->routeIs('influencers.orders') ? 'selected' : ''); ?>" href="<?php echo e(route('influencers.orders')); ?>">Pedidos</a>
                <a class="<?php echo e(request()->routeIs('influencers.commissions') ? 'selected' : ''); ?>" href="<?php echo e(route('influencers.commissions')); ?>">Comissões</a>
                <a class="<?php echo e(request()->routeIs('influencers.payments') ? 'selected' : ''); ?>" href="<?php echo e(route('influencers.payments')); ?>">Pagamentos</a>
                <a class="<?php echo e(request()->routeIs('influencers.profile') ? 'selected' : ''); ?>" href="<?php echo e(route('influencers.profile')); ?>">Meu perfil</a>
            </nav>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </header>
    <main class="wrap content">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('success')): ?> <div class="notice" role="status"><?php echo e(session('success')); ?></div> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?> <div class="notice error" role="alert"><?php echo e($errors->first()); ?></div> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
    <footer class="wrap footer">Os resultados são informativos. Comissões são devidas conforme aprovação e condições acordadas com a loja.</footer>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/influencers/layout.blade.php ENDPATH**/ ?>