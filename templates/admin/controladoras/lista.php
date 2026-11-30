<?php
/** @var list<array<string, mixed>> $controladoras */
/** @var string $csrf */
?>
<div class="titulo-acoes">
    <h1>Controladoras</h1>
    <a class="botao" href="/admin/controladoras/nova">Nova controladora</a>
</div>
<table>
    <thead><tr><th>Nome</th><th>Endereço</th><th>Usuário</th><th>Certificado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($controladoras as $c): ?>
        <tr>
            <td><?= e($c['nome']) ?></td>
            <td><code><?= e($c['url']) ?></code></td>
            <td><?= e($c['username']) ?></td>
            <td><?= $c['tls_pin'] ? 'Fixado (pin)' : 'Validado por CA' ?></td>
            <td class="acoes">
                <form method="post" action="/admin/controladoras/<?= e($c['id']) ?>/testar">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <button type="submit" class="link">Testar conexão</button>
                </form>
                <a href="/admin/controladoras/<?= e($c['id']) ?>">Editar</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$controladoras): ?><tr><td colspan="5" class="vazio">Nenhuma controladora cadastrada.</td></tr><?php endif; ?>
    </tbody>
</table>
