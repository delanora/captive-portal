<?php
/** @var list<array<string, mixed>> $sites */
?>
<div class="titulo-acoes">
    <h1>Sites</h1>
    <a class="botao" href="/admin/sites/novo"><?= icone('mais', 16) ?>Novo site</a>
</div>
<div class="tabela">
    <table>
        <thead><tr><th>Nome</th><th>ID UniFi</th><th>Cliente</th><th>Controladora</th><th class="num">Duração</th><th>Último acesso</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($sites as $s): ?>
            <tr>
                <td><?= e($s['nome']) ?></td>
                <td class="mono"><?= e($s['unifi_site']) ?></td>
                <td><?= $s['cliente_nome'] !== null ? e($s['cliente_nome']) : '<span class="suave">—</span>' ?></td>
                <td><?= e($s['controladora_nome']) ?></td>
                <td class="num"><?= e($s['duracao_minutos']) ?> min</td>
                <td class="mono"><?= $s['ultimo_acesso'] ? e(date('d/m/Y H:i', strtotime((string) $s['ultimo_acesso']))) : '<span class="suave">—</span>' ?></td>
                <td><?= (int) $s['ativo'] ? '<span class="pill pill-ok">Ativo</span>' : '<span class="pill">Inativo</span>' ?></td>
                <td class="acoes"><a href="/admin/sites/<?= e($s['id']) ?>">Editar</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$sites): ?><tr><td colspan="8" class="vazio">Nenhum site cadastrado.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
