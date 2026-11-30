<?php
/** @var array<string, mixed> $site */
?>
<article class="termos">
    <h2>Termos de uso</h2>
    <div class="termos-texto"><?= nl2br(e($site['termos_texto'])) ?></div>
    <p class="versao">Versão <?= e($site['termos_versao']) ?></p>
    <p><a class="botao" href="/guest/s/<?= e(rawurlencode((string) $site['unifi_site'])) ?>/">Voltar</a></p>
</article>
