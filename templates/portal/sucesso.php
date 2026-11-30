<?php
/** @var ?string $redirect */
?>
<div class="mensagem sucesso">
    <h2>Conexão liberada</h2>
    <p>Obrigado pela visita! Em alguns segundos sua internet estará disponível.</p>
    <?php if (!empty($redirect)): ?>
        <p><a class="botao" href="<?= e($redirect) ?>">Continuar</a></p>
    <?php else: ?>
        <p>Você já pode fechar esta janela.</p>
    <?php endif; ?>
</div>
