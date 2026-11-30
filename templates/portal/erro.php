<?php
/** @var string $titulo */
/** @var string $mensagem */
/** @var array<string, mixed>|null $site */
?>
<div class="mensagem mensagem-falha" role="alert">
    <span class="mensagem-icone"><?= icone('alerta', 32) ?></span>
    <h2><?= e($titulo) ?></h2>
    <p><?= e($mensagem) ?></p>
    <?php if (!empty($voltar) && $site): ?>
        <p><a class="botao" href="/guest/s/<?= e(rawurlencode((string) $site['unifi_site'])) ?>/">Tentar novamente</a></p>
    <?php endif; ?>
</div>
