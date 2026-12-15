<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['product']));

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

foreach (array_filter((['product']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<section id="avise-me" class="space-y-3" aria-labelledby="launch-interest-title">
    <h2 id="launch-interest-title" class="font-semibold">Avise-me no lançamento</h2>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('launch_interest_received')): ?>
        <dialog
            x-data
            x-init="$el.showModal()"
            aria-labelledby="launch-interest-confirmation-title"
            aria-describedby="launch-interest-confirmation-message"
            class="store-launch-confirmation"
        >
            <h2 id="launch-interest-confirmation-title">Solicitação recebida</h2>
            <p id="launch-interest-confirmation-message">
                O aviso não reserva unidades. Se quiser cancelar antes do envio, <a class="store-text-link" href="<?php echo e(route('store.contact')); ?>">entre em contato com a loja</a>.
            </p>
            <form method="dialog">
                <button type="submit" class="store-button" autofocus>Entendi</button>
            </form>
        </dialog>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <form method="post" action="<?php echo e(route('store.launch-interest', $product->slug)); ?>" class="space-y-3">
        <?php echo csrf_field(); ?>
        <label class="block">Nome (opcional)<input name="name" autocomplete="name" maxlength="255" value="<?php echo e(is_string(old('name')) ? old('name') : ''); ?>" class="store-input"></label>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <label class="block">E-mail<input name="email" type="email" autocomplete="email" maxlength="254" required value="<?php echo e(is_string(old('email')) ? old('email') : ''); ?>" class="store-input"></label>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <p>Usaremos estes dados apenas para enviar o aviso deste produto. Leia a <a class="underline" href="<?php echo e(route('store.privacy')); ?>" target="_blank" rel="noopener">política de privacidade</a>.</p>
        <label class="block"><input type="checkbox" name="interest" value="1" required> <?php echo e(\App\Domain\Catalog\Models\LaunchInterest::CONSENT_TEXT); ?></label>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['interest'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <button type="submit" class="store-button">Solicitar aviso</button>
    </form>
</section>
<?php /**PATH /var/www/html/resources/views/components/store/launch-interest.blade.php ENDPATH**/ ?>