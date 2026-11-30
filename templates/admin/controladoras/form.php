<?php
/** @var array<string, mixed> $controladora */
/** @var ?string $erro */
/** @var ?array<string, string> $certificado */
/** @var string $csrf */
$c = $controladora;
$novo = $c['id'] === null;
?>
<h1><?= $novo ? 'Nova controladora' : 'Editar controladora' ?></h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
<?php if ($certificado): ?>
    <div class="aviso aviso-aviso">
        Certificado apresentado: <strong><?= e($certificado['cn']) ?></strong>, emitido por <?= e($certificado['emissor']) ?>,
        válido até <?= e($certificado['valido_ate']) ?>. Confira se é mesmo a sua controladora antes de salvar.
    </div>
<?php endif; ?>
<form method="post" action="/admin/controladoras<?= $novo ? '' : '/' . e($c['id']) ?>" class="formulario" autocomplete="off">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <label for="nome">Nome</label>
    <input id="nome" name="nome" maxlength="100" value="<?= e($c['nome']) ?>" required>

    <label for="url">Endereço</label>
    <input id="url" name="url" maxlength="255" value="<?= e($c['url']) ?>" placeholder="https://45.4.112.19:11443" required>

    <label for="username">Usuário</label>
    <input id="username" name="username" maxlength="100" value="<?= e($c['username']) ?>" required>

    <label for="password">Senha</label>
    <input id="password" name="password" type="password" autocomplete="new-password"<?= $novo ? ' required' : '' ?>>
    <?php if (!$novo): ?><p class="ajuda">Deixe em branco para manter a senha atual. A senha é guardada cifrada.</p><?php endif; ?>

    <label for="tls_pin">Pin do certificado</label>
    <div class="linha">
        <input id="tls_pin" name="tls_pin" maxlength="100" value="<?= e($c['tls_pin'] ?? '') ?>" placeholder="sha256//...">
        <button type="submit" name="acao" value="buscar_pin" class="botao-secundario" formnovalidate>Buscar certificado</button>
    </div>
    <p class="ajuda">Para controladoras com certificado autoassinado. Em branco, exige certificado válido de autoridade certificadora.</p>

    <div class="botoes">
        <button type="submit" name="acao" value="salvar" class="botao">Salvar</button>
        <a href="/admin/controladoras">Cancelar</a>
    </div>
</form>
