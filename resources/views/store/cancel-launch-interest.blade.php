<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Cancelar aviso de lançamento</title></head>
<body>
<main>
    <h1>Cancelar aviso de lançamento</h1>
    @if ($cancelled)
        <p>Solicitação cancelada.</p>
    @else
        <form method="post" action="{{ request()->fullUrl() }}">
            @csrf
            <button type="submit">Confirmar cancelamento</button>
        </form>
    @endif
</main>
</body>
</html>
