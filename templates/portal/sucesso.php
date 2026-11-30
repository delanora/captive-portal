<?php
/** @var ?string $redirect */
?>
<div class="mensagem mensagem-sucesso">
    <span class="mensagem-icone"><?= icone('ok', 32) ?></span>
    <h2>Tudo pronto!</h2>
    <p>Sua conexão foi liberada. Em alguns segundos a internet estará disponível.</p>
    <p>Obrigado pela visita!</p>
    <?php if (!empty($redirect)): ?>
        <p><a class="botao" href="<?= e($redirect) ?>">Continuar</a></p>
    <?php else: ?>
        <p>Você já pode fechar esta janela.</p>
    <?php endif; ?>
</div>
