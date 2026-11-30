<?php
/** @var array<string, int> $indicadores */
/** @var list<array<string, mixed>> $porSite */
/** @var list<array<string, mixed>> $falhas */
$cards = [
    'acessos_hoje'       => ['Acessos hoje', 'visitantes'],
    'acessos_7d'         => ['Acessos em 7 dias', 'atividade'],
    'falhas_hoje'        => ['Falhas de liberação hoje', 'alerta'],
    'helpdesk_pendentes' => ['Pendentes no helpdesk', 'relogio'],
    'sites_ativos'       => ['Sites ativos', 'sites'],
];
?>
<h1>Início</h1>
<div class="indicadores">
    <?php foreach ($cards as $k => [$rotulo, $ic]): ?>
        <div class="indicador<?= in_array($k, ['falhas_hoje', 'helpdesk_pendentes'], true) && $indicadores[$k] > 0 ? ' indicador-alerta' : '' ?>">
            <span class="indicador-icone"><?= icone($ic, 20) ?></span>
            <span class="valor"><?= e(number_format($indicadores[$k], 0, ',', '.')) ?></span>
            <span class="rotulo"><?= e($rotulo) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="colunas">
    <section class="painel">
        <h2 class="painel-cabecalho">Acessos por site, 7 dias</h2>
        <div class="tabela-interna">
            <table>
                <thead><tr><th>Site</th><th class="num">Acessos</th></tr></thead>
                <tbody>
                <?php foreach ($porSite as $s): ?>
                    <tr><td><?= e($s['nome']) ?></td><td class="num"><?= e(number_format((int) $s['acessos'], 0, ',', '.')) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$porSite): ?><tr><td colspan="2" class="vazio">Nenhum site ativo.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="painel">
        <h2 class="painel-cabecalho">Últimas falhas de liberação</h2>
        <div class="tabela-interna">
            <table>
                <thead><tr><th>Data</th><th>Site</th><th>Erro</th></tr></thead>
                <tbody>
                <?php foreach ($falhas as $f): ?>
                    <tr>
                        <td class="mono"><?= e(date('d/m H:i', strtotime((string) $f['created_at']))) ?></td>
                        <td><?= e($f['site']) ?></td>
                        <td class="quebra"><?= e($f['unifi_erro']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$falhas): ?><tr><td colspan="3" class="vazio">Nenhuma falha registrada.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
