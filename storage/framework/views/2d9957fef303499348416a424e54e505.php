<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['post']));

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

foreach (array_filter((['post']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<article class="saba-blog-card">
    <a href="<?php echo e(route('store.blog.show', $post->slug)); ?>" class="saba-blog-card-link" aria-label="Ler: <?php echo e($post->title); ?>">
        <div class="saba-blog-card-cover">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($post->cover_image): ?>
                <img src="<?php echo e(Storage::disk('public')->url($post->cover_image)); ?>" alt="<?php echo e($post->cover_alt ?: $post->title); ?>" loading="lazy" width="800" height="500">
            <?php else: ?>
                <div class="saba-blog-no-cover" aria-hidden="true"><span>Blog</span></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <div class="saba-blog-card-text">
            <p class="saba-blog-card-meta">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($post->category): ?><span class="saba-blog-category"><?php echo e($post->category); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <time datetime="<?php echo e($post->published_at?->toDateString()); ?>"><?php echo e($post->published_at?->format('d/m/Y')); ?></time>
            </p>
            <h3><?php echo e($post->title); ?></h3>
            <p class="saba-blog-excerpt"><?php echo e($post->summary()); ?></p>
            <span class="saba-blog-read">Ler artigo <span aria-hidden="true">→</span></span>
        </div>
    </a>
</article>
<?php /**PATH /var/www/html/resources/views/components/store/blog-card.blade.php ENDPATH**/ ?>