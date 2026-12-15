<?php
    $storefrontTemplate = \App\Support\Storefront\Template::active();
    $appearance = \App\Support\Storefront\Appearance::forTemplate($settings, $storefrontTemplate);
    $logoUrl = \App\Support\Storefront\Appearance::logoUrl($settings);
    $pageTitle = $title ? $title.' | '.$storeName : ($settings?->seo_title ?: $storeName);
    $pageDescription = $description ?: ($settings?->seo_description ?: 'Conheça o catálogo de produtos da '.$storeName.'.');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?></title>
    <meta name="description" content="<?php echo e($pageDescription); ?>">
    <link rel="canonical" href="<?php echo e($canonical ?: url()->current()); ?>">
    <meta property="og:title" content="<?php echo e($pageTitle); ?>">
    <meta property="og:description" content="<?php echo e($pageDescription); ?>">
    <meta property="og:url" content="<?php echo e($canonical ?: url()->current()); ?>">
    <meta property="og:type" content="<?php echo e($ogType); ?>">
    <meta property="og:locale" content="pt_BR">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($image || $logoUrl): ?>
        <meta property="og:image" content="<?php echo e($image ?: $logoUrl); ?>">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($logoUrl): ?>
        <link rel="icon" href="<?php echo e($logoUrl); ?>">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/blog.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('fonts/filament/filament/inter/index.css')); ?>">
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($storefrontTemplate === 2): ?>
        <link rel="stylesheet" href="<?php echo e(asset('css/storefront/templates/warehouse.css')); ?>">
    <?php elseif(in_array($storefrontTemplate, [3, 4, 5], true)): ?>
        <link rel="stylesheet" href="<?php echo e(asset('css/storefront/templates/creative.css')); ?>">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/storefront/appearance.css')); ?>">
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

    <?php echo $__env->yieldPushContent('head'); ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(\App\Support\Analytics\AnalyticsSettings::enabled() && \Illuminate\Support\Facades\Route::has('store.analytics.collect') && request()->routeIs(
        'home', 'store.products', 'store.product', 'store.cart', 'store.checkout', 'store.contact',
        'store.about', 'store.exchanges', 'store.privacy', 'store.blog.index', 'store.blog.show',
        'customer.login', 'customer.register'
    )): ?>
        <?php ($analyticsOptions = \App\Support\Analytics\AnalyticsSettings::options()); ?>
        <meta name="store-analytics" content="<?php echo e(route('store.analytics.collect', [], false)); ?>"
            data-csrf="<?php echo e(csrf_token()); ?>"
            data-flush-seconds="<?php echo e($analyticsOptions['flush_seconds']); ?>"
            data-batch-size="<?php echo e($analyticsOptions['batch_size']); ?>"
            data-heartbeat-seconds="<?php echo e($analyticsOptions['heartbeat_seconds']); ?>"
            data-monitor-engagement="<?php echo e($analyticsOptions['monitor_engagement'] ? '1' : '0'); ?>">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</head>
<body <?php echo e($attributes->class(['store-body', 'store-template-2' => $storefrontTemplate === 2, 'store-template-3' => $storefrontTemplate === 3, 'store-template-4' => $storefrontTemplate === 4, 'store-template-5' => $storefrontTemplate === 5])); ?> style="<?php echo e($appearance['css']); ?>">
    <a href="#conteudo" class="store-skip">Pular para o conteúdo</a>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($storefrontTemplate === 2): ?>
        <?php if (isset($component)) { $__componentOriginalb6a83c1e628863d83671394ff623f4e4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb6a83c1e628863d83671394ff623f4e4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.templates.warehouse.header','data' => ['categories' => $navigationCategories,'whatsappUrl' => $whatsappUrl,'storeName' => $storeName,'logoUrl' => $logoUrl,'blogEnabled' => (bool) ($settings?->blog_enabled)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.templates.warehouse.header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['categories' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($navigationCategories),'whatsapp-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($whatsappUrl),'store-name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($storeName),'logo-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($logoUrl),'blog-enabled' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute((bool) ($settings?->blog_enabled))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb6a83c1e628863d83671394ff623f4e4)): ?>
<?php $attributes = $__attributesOriginalb6a83c1e628863d83671394ff623f4e4; ?>
<?php unset($__attributesOriginalb6a83c1e628863d83671394ff623f4e4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb6a83c1e628863d83671394ff623f4e4)): ?>
<?php $component = $__componentOriginalb6a83c1e628863d83671394ff623f4e4; ?>
<?php unset($__componentOriginalb6a83c1e628863d83671394ff623f4e4); ?>
<?php endif; ?>
    <?php elseif(in_array($storefrontTemplate, [3, 4, 5], true)): ?>
        <?php if (isset($component)) { $__componentOriginalccf2dc66c1189799db63c210cdb00ae1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalccf2dc66c1189799db63c210cdb00ae1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.templates.creative.header','data' => ['template' => $storefrontTemplate,'categories' => $navigationCategories,'whatsappUrl' => $whatsappUrl,'storeName' => $storeName,'logoUrl' => $logoUrl,'blogEnabled' => (bool) ($settings?->blog_enabled)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.templates.creative.header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['template' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($storefrontTemplate),'categories' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($navigationCategories),'whatsapp-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($whatsappUrl),'store-name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($storeName),'logo-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($logoUrl),'blog-enabled' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute((bool) ($settings?->blog_enabled))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalccf2dc66c1189799db63c210cdb00ae1)): ?>
<?php $attributes = $__attributesOriginalccf2dc66c1189799db63c210cdb00ae1; ?>
<?php unset($__attributesOriginalccf2dc66c1189799db63c210cdb00ae1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalccf2dc66c1189799db63c210cdb00ae1)): ?>
<?php $component = $__componentOriginalccf2dc66c1189799db63c210cdb00ae1; ?>
<?php unset($__componentOriginalccf2dc66c1189799db63c210cdb00ae1); ?>
<?php endif; ?>
    <?php else: ?>
        <?php if (isset($component)) { $__componentOriginalefa10d7f09dd66caefc246aaded599a7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalefa10d7f09dd66caefc246aaded599a7 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.header','data' => ['categories' => $navigationCategories,'whatsappUrl' => $whatsappUrl,'storeName' => $storeName,'logoUrl' => $logoUrl,'blogEnabled' => (bool) ($settings?->blog_enabled)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['categories' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($navigationCategories),'whatsapp-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($whatsappUrl),'store-name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($storeName),'logo-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($logoUrl),'blog-enabled' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute((bool) ($settings?->blog_enabled))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalefa10d7f09dd66caefc246aaded599a7)): ?>
<?php $attributes = $__attributesOriginalefa10d7f09dd66caefc246aaded599a7; ?>
<?php unset($__attributesOriginalefa10d7f09dd66caefc246aaded599a7); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalefa10d7f09dd66caefc246aaded599a7)): ?>
<?php $component = $__componentOriginalefa10d7f09dd66caefc246aaded599a7; ?>
<?php unset($__componentOriginalefa10d7f09dd66caefc246aaded599a7); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <main id="conteudo"><?php echo e($slot); ?></main>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($storefrontTemplate === 2): ?>
        <?php if (isset($component)) { $__componentOriginalbe46e90a7753686252ae7a25f621b87f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbe46e90a7753686252ae7a25f621b87f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.templates.warehouse.footer','data' => ['settings' => $settings,'storeName' => $storeName,'whatsappUrl' => $whatsappUrl,'logoUrl' => $logoUrl]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.templates.warehouse.footer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['settings' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($settings),'store-name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($storeName),'whatsapp-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($whatsappUrl),'logo-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($logoUrl)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbe46e90a7753686252ae7a25f621b87f)): ?>
<?php $attributes = $__attributesOriginalbe46e90a7753686252ae7a25f621b87f; ?>
<?php unset($__attributesOriginalbe46e90a7753686252ae7a25f621b87f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbe46e90a7753686252ae7a25f621b87f)): ?>
<?php $component = $__componentOriginalbe46e90a7753686252ae7a25f621b87f; ?>
<?php unset($__componentOriginalbe46e90a7753686252ae7a25f621b87f); ?>
<?php endif; ?>
    <?php elseif(in_array($storefrontTemplate, [3, 4, 5], true)): ?>
        <?php if (isset($component)) { $__componentOriginal98f93d0e1b564d46702e0c15bc12e317 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal98f93d0e1b564d46702e0c15bc12e317 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.templates.creative.footer','data' => ['template' => $storefrontTemplate,'settings' => $settings,'storeName' => $storeName,'whatsappUrl' => $whatsappUrl,'logoUrl' => $logoUrl]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.templates.creative.footer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['template' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($storefrontTemplate),'settings' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($settings),'store-name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($storeName),'whatsapp-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($whatsappUrl),'logo-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($logoUrl)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal98f93d0e1b564d46702e0c15bc12e317)): ?>
<?php $attributes = $__attributesOriginal98f93d0e1b564d46702e0c15bc12e317; ?>
<?php unset($__attributesOriginal98f93d0e1b564d46702e0c15bc12e317); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal98f93d0e1b564d46702e0c15bc12e317)): ?>
<?php $component = $__componentOriginal98f93d0e1b564d46702e0c15bc12e317; ?>
<?php unset($__componentOriginal98f93d0e1b564d46702e0c15bc12e317); ?>
<?php endif; ?>
    <?php else: ?>
        <?php if (isset($component)) { $__componentOriginal8df39643ebb659fe6bccbbfaf5f96b2f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8df39643ebb659fe6bccbbfaf5f96b2f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.footer','data' => ['settings' => $settings,'storeName' => $storeName,'whatsappUrl' => $whatsappUrl,'logoUrl' => $logoUrl]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.footer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['settings' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($settings),'store-name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($storeName),'whatsapp-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($whatsappUrl),'logo-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($logoUrl)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8df39643ebb659fe6bccbbfaf5f96b2f)): ?>
<?php $attributes = $__attributesOriginal8df39643ebb659fe6bccbbfaf5f96b2f; ?>
<?php unset($__attributesOriginal8df39643ebb659fe6bccbbfaf5f96b2f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8df39643ebb659fe6bccbbfaf5f96b2f)): ?>
<?php $component = $__componentOriginal8df39643ebb659fe6bccbbfaf5f96b2f; ?>
<?php unset($__componentOriginal8df39643ebb659fe6bccbbfaf5f96b2f); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if (isset($component)) { $__componentOriginalfa3209ab49acb03ce7e1d5b6274765e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfa3209ab49acb03ce7e1d5b6274765e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.cookie-consent','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.cookie-consent'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfa3209ab49acb03ce7e1d5b6274765e8)): ?>
<?php $attributes = $__attributesOriginalfa3209ab49acb03ce7e1d5b6274765e8; ?>
<?php unset($__attributesOriginalfa3209ab49acb03ce7e1d5b6274765e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfa3209ab49acb03ce7e1d5b6274765e8)): ?>
<?php $component = $__componentOriginalfa3209ab49acb03ce7e1d5b6274765e8; ?>
<?php unset($__componentOriginalfa3209ab49acb03ce7e1d5b6274765e8); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginale409b88a97c132e5bd7d0d8969386418 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale409b88a97c132e5bd7d0d8969386418 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.toast-container','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.toast-container'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale409b88a97c132e5bd7d0d8969386418)): ?>
<?php $attributes = $__attributesOriginale409b88a97c132e5bd7d0d8969386418; ?>
<?php unset($__attributesOriginale409b88a97c132e5bd7d0d8969386418); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale409b88a97c132e5bd7d0d8969386418)): ?>
<?php $component = $__componentOriginale409b88a97c132e5bd7d0d8969386418; ?>
<?php unset($__componentOriginale409b88a97c132e5bd7d0d8969386418); ?>
<?php endif; ?>
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scriptConfig(); ?>

</body>
</html>
<?php /**PATH /var/www/html/resources/views/components/store/layout.blade.php ENDPATH**/ ?>