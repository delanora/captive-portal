<?php
/** @var array<string, mixed> $admin */
/** @var ?string $erro */
/** @var string $csrf */
$novo = $admin['id'] === null;
?>
<h1><?= $novo ? 'Novo administrador' : 'Editar administrador' ?></h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
<form method="post" action="/admin/administradores<?= $novo ? '' : '/' . e($admin['id']) ?>" class="formulario">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <label for="nome">Nome</label>
    <input id="nome" name="nome" maxlength="150" value="<?= e($admin['nome']) ?>" required>

    <label for="email">E-mail</label>
    <?php if ($novo): ?>
        <input id="email" name="email" type="email" maxlength="190" value="<?= e($admin['email']) ?>" required>
        <p class="ajuda">Uma senha temporária será gerada e exibida uma única vez após salvar.</p>
        <input type="hidden" name="ativo" value="1">
    <?php else: ?>
        <input id="email" value="<?= e($admin['email']) ?>" disabled>
        <label class="checkbox"><input type="checkbox" name="ativo" value="1"<?= (int) $admin['ativo'] ? ' checked' : '' ?>> Ativo</label>
    <?php endif; ?>

    <div class="botoes">
        <button type="submit" class="botao">Salvar</button>
        <a href="/admin/administradores">Cancelar</a>
    </div>
</form>
