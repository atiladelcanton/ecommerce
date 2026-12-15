<?php $__env->startSection('title', 'Entrar'); ?>
<?php $__env->startSection('content'); ?>
<section class="auth-card card">
    <p class="eyebrow">Acesso reservado</p>
    <h1>Seu painel de influenciador</h1>
    <p class="muted">Entre para consultar seus cupons, vendas atribuídas e comissões.</p>
    <form method="POST" action="<?php echo e(route('influencers.login.post')); ?>" class="form-grid"><?php echo csrf_field(); ?>
        <label>E-mail<input type="email" name="email" value="<?php echo e(old('email')); ?>" required autocomplete="username"></label>
        <label>Senha<input type="password" name="password" required autocomplete="current-password"></label>
        <button type="submit" class="btn btn-primary">Entrar no painel →</button>
    </form>
    <p class="footnote">Seu acesso é fornecido pela administração da loja. Não use o login de cliente.</p>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('influencers.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/influencers/login.blade.php ENDPATH**/ ?>