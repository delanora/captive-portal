<?php
/** @var list<array<string, mixed>> $clientes */
?>
<div class="titulo-acoes">
    <h1>Clientes</h1>
    <a class="botao" href="/admin/clientes/novo"><?= icone('mais', 16) ?>Novo cliente</a>
</div>
<div class="tabela">
    <table>
        <thead><tr><th>Nome</th><th>Código no helpdesk</th><th class="num">Sites</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($clientes as $c): ?>
            <tr>
                <td><?= e($c['nome']) ?></td>
                <td><?= $c['helpdesk_client_id'] !== null ? '<span class="mono">' . e($c['helpdesk_client_id']) . '</span>' : '<span class="suave">—</span>' ?></td>
                <td class="num"><?= e($c['sites']) ?></td>
                <td><?= (int) $c['ativo'] ? '<span class="pill pill-ok">Ativo</span>' : '<span class="pill">Inativo</span>' ?></td>
                <td class="acoes"><a href="/admin/clientes/<?= e($c['id']) ?>">Editar</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$clientes): ?><tr><td colspan="5" class="vazio">Nenhum cliente cadastrado.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
