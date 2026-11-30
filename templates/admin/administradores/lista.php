<?php
/** @var list<array<string, mixed>> $admins */
/** @var string $csrf */
/** @var list<array{tipo: string, msg: string}> $flash */
?>
<div class="titulo-acoes">
    <h1>Administradores</h1>
    <a class="botao" href="/admin/administradores/novo">Novo administrador</a>
</div>
<table>
    <thead><tr><th>Nome</th><th>E-mail</th><th>Último acesso</th><th>Situação</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($admins as $a):
        $bloqueado = !empty($a['bloqueado_ate']) && strtotime((string) $a['bloqueado_ate']) > time(); ?>
        <tr>
            <td><?= e($a['nome']) ?></td>
            <td><?= e($a['email']) ?></td>
            <td><?= $a['ultimo_login_em'] ? e(date('d/m/Y H:i', strtotime((string) $a['ultimo_login_em']))) : '<span class="suave">nunca</span>' ?></td>
            <td>
                <?= (int) $a['ativo'] ? 'Ativo' : '<span class="suave">Inativo</span>' ?>
                <?= $bloqueado ? ' · <span class="erro-texto">Bloqueado</span>' : '' ?>
                <?= (int) $a['trocar_senha'] ? ' · <span class="suave">troca de senha pendente</span>' : '' ?>
            </td>
            <td class="acoes">
                <a href="/admin/administradores/<?= e($a['id']) ?>">Editar</a>
                <form method="post" action="/admin/administradores/<?= e($a['id']) ?>/redefinir-senha">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <button type="submit" class="link">Redefinir senha</button>
                </form>
                <?php if ($bloqueado): ?>
                    <form method="post" action="/admin/administradores/<?= e($a['id']) ?>/desbloquear">
                        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                        <button type="submit" class="link">Desbloquear</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="ajuda">A senha temporária é exibida uma única vez. Envie-a ao administrador por um canal seguro; a troca é obrigatória no primeiro acesso.</p>
