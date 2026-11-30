<?php
/** @var array{itens: list<array<string, mixed>>, total: int} $resultado */
/** @var array<string, mixed> $filtros */
/** @var string $qs */
/** @var int $pagina */
/** @var int $porPagina */
/** @var list<array<string, mixed>> $clientes */
/** @var list<array<string, mixed>> $sites */
$hd = [
    'enviado'       => '<span class="pill pill-ok">Enviado</span>',
    'duplicado'     => '<span class="pill pill-info">Já existia</span>',
    'pendente'      => '<span class="pill pill-aviso">Pendente</span>',
    'erro'          => '<span class="pill pill-erro">Erro</span>',
    'nao_aplicavel' => '<span class="suave">—</span>',
];
?>
<div class="titulo-acoes">
    <h1>Visitantes</h1>
    <a class="botao-secundario" href="/admin/visitantes/exportar<?= $qs !== '' ? '?' . e($qs) : '' ?>"><?= icone('download', 16) ?>Exportar CSV</a>
</div>

<form method="get" action="/admin/visitantes" class="filtros">
    <label>Cliente
        <select name="cliente">
            <option value="">Todos</option>
            <?php foreach ($clientes as $c): ?>
                <option value="<?= e($c['id']) ?>"<?= $filtros['cliente'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Site
        <select name="site">
            <option value="">Todos</option>
            <?php foreach ($sites as $s): ?>
                <option value="<?= e($s['id']) ?>"<?= $filtros['site'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>De <input type="date" name="de" value="<?= e($filtros['de'] ?? '') ?>"></label>
    <label>Até <input type="date" name="ate" value="<?= e($filtros['ate'] ?? '') ?>"></label>
    <label>Liberação
        <select name="status">
            <option value="">Todas</option>
            <option value="liberado"<?= $filtros['status'] === 'liberado' ? ' selected' : '' ?>>Liberados</option>
            <option value="falha"<?= $filtros['status'] === 'falha' ? ' selected' : '' ?>>Com falha</option>
        </select>
    </label>
    <label>Busca <input type="search" name="busca" value="<?= e($filtros['busca']) ?>" placeholder="Nome, CPF, telefone, e-mail ou MAC"></label>
    <button type="submit" class="botao">Filtrar</button>
    <a class="botao-fantasma" href="/admin/visitantes">Limpar</a>
</form>

<div class="tabela">
    <table>
        <thead><tr><th>Data</th><th>Site</th><th>Nome</th><th>CPF</th><th>Telefone</th><th>E-mail</th><th>MAC</th><th>Liberação</th><th>Helpdesk</th></tr></thead>
        <tbody>
        <?php foreach ($resultado['itens'] as $v): $d = $v['dados']; ?>
            <tr>
                <td class="mono"><?= e(date('d/m/Y H:i', strtotime((string) $v['created_at']))) ?></td>
                <td><?= e($v['site_nome']) ?></td>
                <td><?= e($d['nome'] ?? '') ?></td>
                <td class="mono"><?= e($d['cpf'] ?? '') ?></td>
                <td class="mono"><?= e($d['telefone'] ?? '') ?></td>
                <td><?= e($d['email'] ?? '') ?></td>
                <td class="mono"><?= e($v['mac']) ?></td>
                <td><?= (int) $v['unifi_ok'] ? '<span class="pill pill-ok">Liberado</span>' : '<span class="pill pill-erro" title="' . e($v['unifi_erro'] ?? '') . '">Falhou</span>' ?></td>
                <td><?= $hd[$v['helpdesk_status']] ?? e($v['helpdesk_status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$resultado['itens']): ?><tr><td colspan="9" class="vazio">Nenhum acesso encontrado para estes filtros.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php $total = $resultado['total']; $base = '/admin/visitantes'; require __DIR__ . '/../_paginacao.php'; ?>
