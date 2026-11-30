<?php
/** @var array<string, mixed> $cliente */
/** @var ?string $erro */
/** @var string $csrf */
$novo = $cliente['id'] === null;
?>
<h1><?= $novo ? 'Novo cliente' : 'Editar cliente' ?></h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
<form method="post" action="/admin/clientes<?= $novo ? '' : '/' . e($cliente['id']) ?>" class="formulario">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <label for="nome">Nome</label>
    <input id="nome" name="nome" maxlength="150" value="<?= e($cliente['nome']) ?>" required>

    <label for="helpdesk">Código do cliente no helpdesk</label>
    <input id="helpdesk" name="helpdesk_client_id" inputmode="numeric" value="<?= e($cliente['helpdesk_client_id'] ?? '') ?>">
    <p class="ajuda">Os visitantes dos sites deste cliente são gravados no helpdesk com este código. Deixe em branco para não exportar.</p>

    <?php if (!$novo): ?>
        <label class="checkbox"><input type="checkbox" name="ativo" value="1"<?= (int) $cliente['ativo'] ? ' checked' : '' ?>> Cliente ativo</label>
        <p class="ajuda">Desativar o cliente tira do ar o portal de todos os sites dele.</p>
    <?php else: ?>
        <input type="hidden" name="ativo" value="1">
    <?php endif; ?>

    <div class="botoes">
        <button type="submit" class="botao">Salvar</button>
        <a href="/admin/clientes">Cancelar</a>
    </div>
</form>
