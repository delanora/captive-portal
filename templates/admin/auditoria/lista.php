<?php
/** @var array{itens: list<array<string, mixed>>, total: int} $resultado */
/** @var list<string> $acoes */
/** @var string $acao */
/** @var int $pagina */
/** @var int $porPagina */
/** @var string $qs */
?>
<h1>Auditoria</h1>
<form method="get" action="/admin/auditoria" class="filtros">
    <label>Ação
        <select name="acao">
            <option value="">Todas</option>
            <?php foreach ($acoes as $a): ?>
                <option value="<?= e($a) ?>"<?= $a === $acao ? ' selected' : '' ?>><?= e($a) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" class="botao">Filtrar</button>
</form>
<div class="tabela">
    <table>
        <thead><tr><th>Data</th><th>Quem</th><th>Ação</th><th>Alvo</th><th>Detalhes</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($resultado['itens'] as $l): ?>
            <tr>
                <td class="mono"><?= e(date('d/m/Y H:i:s', strtotime((string) $l['created_at']))) ?></td>
                <td><?= e($l['admin_nome'] ?? $l['email'] ?? '—') ?></td>
                <td class="mono"><?= e($l['acao']) ?></td>
                <td class="mono"><?= e($l['alvo'] ?? '') ?></td>
                <td class="detalhes"><?= e($l['detalhes'] ?? '') ?></td>
                <td class="mono"><?= e($l['ip'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$resultado['itens']): ?><tr><td colspan="6" class="vazio">Nenhum registro.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php $total = $resultado['total']; $base = '/admin/auditoria'; require __DIR__ . '/../_paginacao.php'; ?>
