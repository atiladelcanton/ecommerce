<?php if (isset($component)) { $__componentOriginalbe28baaac5279f8581803b8157bf8af7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbe28baaac5279f8581803b8157bf8af7 = $attributes; } ?>
<?php $component = App\View\Components\Store\Layout::resolve(['title' => $address ? 'Editar endereço' : 'Novo endereço'] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\Store\Layout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div class="store-container store-account-page">
        <div class="store-account-heading"><div><p class="store-eyebrow">Área do cliente</p><h1 class="store-title mt-2"><?php echo e($address ? 'Editar endereço' : 'Novo endereço'); ?></h1></div><a class="store-button-secondary" href="<?php echo e(route('customer.addresses')); ?>">Voltar</a></div>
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
        <form method="POST" action="<?php echo e($address ? route('customer.addresses.update', $address) : route('customer.addresses.store')); ?>" class="store-account-card mt-6" x-data="{ loading: false, message: '', async lookup() { const cep = String(this.$refs.cep.value).replace(/\D/g,''); if (cep.length !== 8) return; this.loading = true; this.message = ''; try { const r = await fetch('<?php echo e(url('/minha-conta/consulta-cep')); ?>/' + cep, {headers:{'Accept':'application/json'}}); const d = await r.json(); if (!r.ok) { this.message = d.message || 'CEP não encontrado.'; return; } for (const key of ['street','neighborhood','city','state']) if (d[key]) this.$refs[key].value = d[key]; if (d.complement && !this.$refs.complement.value) this.$refs.complement.value = d.complement; } catch(e) { this.message = 'Não foi possível consultar o CEP agora.'; } finally { this.loading = false; } } }">
            <?php echo csrf_field(); ?> <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($address): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <fieldset><legend class="text-lg font-semibold">Informações do endereço</legend>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label class="store-label" for="label">Identificação</label><input class="store-input" id="label" name="label" value="<?php echo e(old('label', $address?->label)); ?>" placeholder="Casa, Empresa, Outro"></div>
                    <div><label class="store-label" for="postal_code">CEP</label><input x-ref="cep" @blur="lookup" data-saba-mask="postalCode" class="store-input" id="postal_code" name="postal_code" inputmode="numeric" maxlength="9" value="<?php echo e(\App\Support\BrazilianData::postalCode(old('postal_code', $address?->postal_code))); ?>" required><p class="mt-1 text-xs text-store-muted" x-show="loading">Buscando endereço...</p><p class="mt-1 text-xs text-store-red" x-text="message"></p><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['postal_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-store-red"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
                    <div class="sm:col-span-2"><label class="store-label" for="street">Rua</label><input x-ref="street" class="store-input" id="street" name="street" value="<?php echo e(old('street', $address?->street)); ?>" required></div>
                    <div><label class="store-label" for="number">Número</label><input class="store-input" id="number" name="number" value="<?php echo e(old('number', $address?->number)); ?>" required></div>
                    <div><label class="store-label" for="complement">Complemento</label><input x-ref="complement" class="store-input" id="complement" name="complement" value="<?php echo e(old('complement', $address?->complement)); ?>"></div>
                    <div><label class="store-label" for="neighborhood">Bairro</label><input x-ref="neighborhood" class="store-input" id="neighborhood" name="neighborhood" value="<?php echo e(old('neighborhood', $address?->neighborhood)); ?>" required></div>
                    <div><label class="store-label" for="city">Cidade</label><input x-ref="city" class="store-input" id="city" name="city" value="<?php echo e(old('city', $address?->city)); ?>" required></div>
                    <div><label class="store-label" for="state">Estado</label><select x-ref="state" class="store-input" id="state" name="state" required><option value="">Selecione</option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $states; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $state): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><option value="<?php echo e($state); ?>" <?php if(old('state', $address?->state) === $state): echo 'selected'; endif; ?>><?php echo e($state); ?></option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></select></div>
                    <label class="flex items-center gap-2 self-end pb-3 text-sm"><input type="checkbox" name="is_default" value="1" <?php if(old('is_default', $address?->is_default ?? false)): echo 'checked'; endif; ?> class="accent-store-red"> Usar como endereço principal</label>
                </div>
            </fieldset>
            <div class="mt-6 flex gap-3"><button class="store-button" type="submit">Salvar endereço</button><a class="store-button-secondary" href="<?php echo e(route('customer.addresses')); ?>">Cancelar</a></div>
        </form>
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
<?php /**PATH /var/www/html/resources/views/store/customer/addresses/form.blade.php ENDPATH**/ ?>