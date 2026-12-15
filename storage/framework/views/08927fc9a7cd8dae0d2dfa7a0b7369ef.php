<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Etiqueta indisponível</title>
    <style>
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f4f4f5; color: #18181b; }
        main { max-width: 680px; margin: 64px auto; padding: 0 20px; }
        section { background: #fff; border: 1px solid #e4e4e7; border-radius: 14px; padding: 28px; }
        h1 { margin: 0 0 10px; font-size: 20px; }
        p { margin: 0; line-height: 1.55; color: #52525b; }
        a { display: inline-block; margin-top: 22px; color: #b91c1c; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <section>
        <h1>Etiqueta ainda não disponível</h1>
        <p><?php echo e($message); ?></p>
        <a href="<?php echo e($backUrl); ?>">Voltar ao pedido</a>
    </section>
</main>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/shipping/label-error.blade.php ENDPATH**/ ?>