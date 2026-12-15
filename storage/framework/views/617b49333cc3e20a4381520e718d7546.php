<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Cancelar aviso de lançamento</title></head>
<body>
<main>
    <h1>Cancelar aviso de lançamento</h1>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($cancelled): ?>
        <p>Solicitação cancelada.</p>
    <?php else: ?>
        <form method="post" action="<?php echo e(request()->fullUrl()); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit">Confirmar cancelamento</button>
        </form>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</main>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/store/cancel-launch-interest.blade.php ENDPATH**/ ?>