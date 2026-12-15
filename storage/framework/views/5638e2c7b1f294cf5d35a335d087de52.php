<?php $__env->startSection('title', 'Meu perfil'); ?>
<?php $__env->startSection('content'); ?>
<div class="intro"><p class="eyebrow">Minha conta</p><h1>Meu perfil</h1><p class="muted">Atualize suas redes sociais, chave Pix e senha. Dados de comissão e nome são definidos pela loja.</p></div>
<section class="card profile-card"><p><strong><?php echo e($influencer->name); ?></strong> · <?php echo e($influencer->email); ?></p><form class="form-grid" method="POST" action="<?php echo e(route('influencers.profile.update')); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
<label>Instagram<input name="instagram" value="<?php echo e(old('instagram', $influencer->instagram)); ?>" placeholder="@seudominio"></label>
<label>TikTok<input name="tiktok" value="<?php echo e(old('tiktok', $influencer->tiktok)); ?>" placeholder="@seudominio"></label>
<label>Chave Pix (opcional)<input type="text" name="pix_key" autocomplete="off" placeholder="Deixe em branco para manter a atual"></label>
<label>Nova senha<input type="password" name="password" autocomplete="new-password" placeholder="Deixe em branco para manter"></label>
<label>Confirme a nova senha<input type="password" name="password_confirmation" autocomplete="new-password"></label>
<button class="btn btn-primary">Salvar alterações</button></form></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('influencers.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/influencers/profile.blade.php ENDPATH**/ ?>