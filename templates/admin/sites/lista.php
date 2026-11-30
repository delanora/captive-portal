<?php
/** @var list<array<string, mixed>> $sites */
?>
<h1>Sites</h1>
<p class="ajuda">O cadastro e a edição de sites pela web chegam na próxima etapa. Por enquanto, use <code>bin/console.php site:add</code>.</p>
<table>
    <thead><tr><th>Nome</th><th>ID UniFi</th><th>Cliente</th><th>Controladora</th><th class="num">Duração</th><th>Último acesso</th><th>Situação</th></tr></thead>
    <tbody>
    <?php foreach ($sites as $s): ?>
        <tr>
            <td><?= e($s['nome']) ?></td>
            <td><code><?= e($s['unifi_site']) ?></code></td>
            <td><?= $s['cliente_nome'] !== null ? e($s['cliente_nome']) : '<span class="suave">sem cliente</span>' ?></td>
            <td><?= e($s['controladora_nome']) ?></td>
            <td class="num"><?= e($s['duracao_minutos']) ?> min</td>
            <td><?= $s['ultimo_acesso'] ? e(date('d/m/Y H:i', strtotime((string) $s['ultimo_acesso']))) : '<span class="suave">nunca</span>' ?></td>
            <td><?= (int) $s['ativo'] ? 'Ativo' : '<span class="suave">Inativo</span>' ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$sites): ?><tr><td colspan="7" class="vazio">Nenhum site cadastrado.</td></tr><?php endif; ?>
    </tbody>
</table>
