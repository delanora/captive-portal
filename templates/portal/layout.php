<?php
/** @var string $content */
/** @var array<string, mixed>|null $site */
$tituloPagina = $site['titulo'] ?? 'Wi-Fi';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <?php if (!empty($redirect)): ?>
    <meta http-equiv="refresh" content="8;url=<?= e($redirect) ?>">
    <?php endif; ?>
    <title><?= e($tituloPagina) ?></title>
    <link rel="icon" type="image/png" href="/assets/favicon.png">
    <link rel="stylesheet" href="/assets/portal.css">
</head>
<body>
    <main class="card">
        <header class="cabecalho">
            <img class="logo" src="/assets/logo.png" alt="" width="96" height="96">
            <h1><?= e($tituloPagina) ?></h1>
        </header>
        <?= $content ?>
        <footer class="rodape">Wi-Fi por Embracore</footer>
    </main>
    <script src="/assets/portal.js" defer></script>
</body>
</html>
