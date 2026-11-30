<?php
/** @var string $csrf */
/** @var string $email */
?>
<section class="caixa-login">
    <img class="logo" src="/assets/logo.png" alt="" width="40" height="40">
    <h1>Painel do portal cativo</h1>
    <?php if (!empty($erro)): ?>
        <div class="aviso aviso-erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>
    <form method="post" action="/admin/login">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" required autofocus>
        <label for="senha">Senha</label>
        <input id="senha" name="senha" type="password" autocomplete="current-password" required>
        <button type="submit" class="botao">Entrar</button>
    </form>
</section>
