<?php
/** @var string $content */
/** @var array<string, mixed>|null $site */
$tituloPagina = $site['titulo'] ?? 'Wi-Fi';
$base = $site ? '/guest/s/' . rawurlencode((string) $site['unifi_site']) : null;
// Versão nos endereços de tema e logo para o navegador buscar de novo quando mudarem
$logo = $base && !empty($site['logo_arquivo']) ? $base . '/logo?v=' . substr(md5((string) $site['logo_arquivo']), 0, 8) : '/assets/logo.png';
$tema = $base && !empty($site['cor_primaria']) ? $base . '/tema.css?v=' . substr(md5((string) $site['cor_primaria']), 0, 8) : null;
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#FFFFFF">
    <?php if (!empty($redirect)): ?>
    <meta http-equiv="refresh" content="8;url=<?= e($redirect) ?>">
    <?php endif; ?>
    <title><?= e($tituloPagina) ?></title>
    <link rel="icon" type="image/png" href="/assets/favicon.png">
    <link rel="stylesheet" href="/assets/portal.css">
    <?php if ($tema): ?><link rel="stylesheet" href="<?= e($tema) ?>"><?php endif; ?>
</head>
<body>
    <main class="card">
        <?php if (!empty($previa)): ?><p class="previa"><span>Prévia</span></p><?php endif; ?>
        <header class="cabecalho">
            <img class="logo" src="<?= e($logo) ?>" alt="" width="80" height="80">
            <h1><?= e($tituloPagina) ?></h1>
        </header>
        <?= $content ?>
        <footer class="rodape"><?= icone('sites', 14) ?>Wi-Fi por Embracore</footer>
    </main>
    <script src="/assets/portal.js" defer></script>
</body>
</html>
