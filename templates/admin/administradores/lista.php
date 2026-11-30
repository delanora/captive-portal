<?php
/** @var list<array<string, mixed>> $admins */
/** @var string $csrf */
?>
<div class="titulo-acoes">
    <h1>Administradores</h1>
    <a class="botao" href="/admin/administradores/novo"><?= icone('mais', 16) ?>Novo administrador</a>
</div>
<div class="tabela">
    <table>
        <thead><tr><th>Nome</th><th>E-mail</th><th>Último acesso</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($admins as $a):
            $bloqueado = !empty($a['bloqueado_ate']) && strtotime((string) $a['bloqueado_ate']) > time(); ?>
            <tr>
                <td><?= e($a['nome']) ?></td>
                <td><?= e($a['email']) ?></td>
                <td class="mono"><?= $a['ultimo_login_em'] ? e(date('d/m/Y H:i', strtotime((string) $a['ultimo_login_em']))) : '<span class="suave">—</span>' ?></td>
                <td>
                    <?= (int) $a['ativo'] ? '<span class="pill pill-ok">Ativo</span>' : '<span class="pill">Inativo</span>' ?>
                    <?= $bloqueado ? '<span class="pill pill-erro">Bloqueado</span>' : '' ?>
                    <?= (int) $a['trocar_senha'] ? '<span class="pill pill-aviso">Troca de senha pendente</span>' : '' ?>
                </td>
                <td class="acoes">
                    <?php if ($bloqueado): ?>
                        <form method="post" action="/admin/administradores/<?= e($a['id']) ?>/desbloquear">
                            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                            <button type="submit" class="botao-confirmar">Desbloquear</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="/admin/administradores/<?= e($a['id']) ?>/redefinir-senha">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <button type="submit" class="botao-perigo">Redefinir senha</button>
                    </form>
                    <a href="/admin/administradores/<?= e($a['id']) ?>">Editar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
