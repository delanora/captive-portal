<?php
/** @var string $content */
/** @var array<string, mixed>|null $usuario */
/** @var string $csrf */
/** @var list<array{tipo: string, msg: string}> $flash */
/** @var string $menu */
$itens = [
    'inicio'          => ['/admin', 'Início'],
    'visitantes'      => ['/admin/visitantes', 'Visitantes'],
    'sites'           => ['/admin/sites', 'Sites'],
    'clientes'        => ['/admin/clientes', 'Clientes'],
    'controladoras'   => ['/admin/controladoras', 'Controladoras'],
    'administradores' => ['/admin/administradores', 'Administradores'],
    'auditoria'       => ['/admin/auditoria', 'Auditoria'],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Painel | Portal cativo Embracore</title>
    <link rel="icon" type="image/png" href="/assets/favicon.png">
    <link rel="stylesheet" href="/assets/admin.css">
</head>
<body>
<?php if ($usuario): ?>
    <header class="topo">
        <a class="marca" href="/admin"><img src="/assets/logo.png" alt="" width="24" height="24">Portal cativo</a>
        <nav class="menu" aria-label="Menu principal">
            <?php foreach ($itens as $chave => [$href, $rotulo]): ?>
                <a href="<?= e($href) ?>"<?= $menu === $chave ? ' class="ativo" aria-current="page"' : '' ?>><?= e($rotulo) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="conta">
            <a href="/admin/conta/senha" title="Trocar senha"><?= e($usuario['nome']) ?></a>
            <form method="post" action="/admin/logout">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button type="submit" class="link">Sair</button>
            </form>
        </div>
    </header>
<?php endif; ?>
    <main class="conteudo<?= $usuario ? '' : ' conteudo-login' ?>">
        <?php foreach ($flash as $f): ?>
            <div class="aviso aviso-<?= e($f['tipo']) ?>" role="status"><?= e($f['msg']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>
</body>
</html>
