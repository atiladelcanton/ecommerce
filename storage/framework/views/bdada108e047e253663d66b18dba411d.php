<?php
    use App\Support\Consent\CookieConsent;

    $consentSettings = CookieConsent::settings();
    $preferences = CookieConsent::current();
    $title = trim((string) ($consentSettings?->cookie_notice_title ?? '')) ?: CookieConsent::defaultTitle();
    $message = trim((string) ($consentSettings?->cookie_notice_message ?? '')) ?: CookieConsent::defaultMessage();
    $categoriesInfo = trim((string) ($consentSettings?->cookie_notice_categories ?? '')) ?: CookieConsent::defaultCategoriesInfo();
    $categories = CookieConsent::enabledCategories();
    $optionalCategories = CookieConsent::optionalCategories();
    $hasOptional = $optionalCategories !== [];
    $accepted = $preferences['accepted'] ?? [];
    $decidedAt = isset($preferences['decided_at'])
        ? \Carbon\CarbonImmutable::parse($preferences['decided_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i')
        : null;
?>

<section
    class="store-cookie-consent"
    data-cookie-consent
    data-cookie-version="<?php echo e(CookieConsent::version()); ?>"
    data-cookie-accepted="<?php echo e(json_encode($accepted)); ?>"
    <?php if(array_key_exists('analytics', $optionalCategories)): ?> data-cookie-analytics-option <?php endif; ?>
    aria-labelledby="cookie-consent-title"
    <?php if($preferences): ?> hidden <?php endif; ?>
>
    <div class="store-cookie-consent-card">
        <div class="store-cookie-consent-copy">
            <p class="store-eyebrow">Privacidade</p>
            <h2 id="cookie-consent-title" tabindex="-1" data-cookie-consent-heading><?php echo e($title); ?></h2>
            <p class="store-cookie-consent-message"><?php echo nl2br(e($message)); ?></p>
            <p class="store-cookie-consent-links">
                <a class="store-text-link" href="<?php echo e(route('store.privacy')); ?>" target="_blank" rel="noopener noreferrer">Política de privacidade</a>
            </p>
            <details class="store-cookie-consent-details">
                <summary>O que usamos nesta loja</summary>
                <ul>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <li><strong><?php echo e($category['label']); ?>:</strong> <?php echo e($category['description']); ?></li>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </ul>
                <p><?php echo nl2br(e($categoriesInfo)); ?></p>
            </details>
            <p class="store-cookie-consent-status" data-cookie-consent-status role="status" aria-live="polite">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($decidedAt): ?>
                    Ciência registrada em <?php echo e($decidedAt); ?>.
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </p>
        </div>

        <form method="POST" action="<?php echo e(route('store.cookie-consent')); ?>" class="store-cookie-consent-actions" data-cookie-consent-form>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="version" value="<?php echo e(CookieConsent::version()); ?>">

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hasOptional): ?>
                <div class="store-cookie-consent-options" data-cookie-consent-options hidden>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $optionalCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <label class="store-cookie-consent-option">
                            <input type="checkbox" name="categories[]" value="<?php echo e($key); ?>" <?php if(in_array($key, $accepted, true)): echo 'checked'; endif; ?>>
                            <span><strong><?php echo e($category['label']); ?></strong><small><?php echo e($category['description']); ?></small></span>
                        </label>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </div>
                <div class="store-cookie-consent-buttons">
                    <button type="submit" name="action" value="accept_optional" class="store-button">Aceitar todos</button>
                    <button type="submit" name="action" value="reject_optional" class="store-button">Rejeitar opcionais</button>
                    <button type="button" class="store-text-link" data-cookie-consent-customize>Personalizar preferências</button>
                    <button type="submit" name="action" value="save_preferences" class="store-button" data-cookie-consent-save hidden>Salvar preferências</button>
                </div>
            <?php else: ?>
                <div class="store-cookie-consent-buttons">
                    <button type="submit" name="action" value="acknowledge" class="store-button">Entendi</button>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </form>
    </div>
</section>
<?php /**PATH /var/www/html/resources/views/components/store/cookie-consent.blade.php ENDPATH**/ ?>