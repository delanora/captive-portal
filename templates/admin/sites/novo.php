<?php
/** @var list<array<string, mixed>> $controladoras */
/** @var ?int $ctrlId */
/** @var ?list<array{name: string, desc: string, cadastrado: bool}> $sitesUnifi */
/** @var string $busca */
/** @var ?string $erro */
$filtrados = $sitesUnifi;
if ($sitesUnifi !== null && $busca !== '') {
    $b = mb_strtolower($busca);
    $filtrados = array_values(array_filter($sitesUnifi, fn ($s) =>
        str_contains(mb_strtolower($s['desc']), $b) || str_contains(mb_strtolower($s['name']), $b)));
}
?>
<h1>Novo site</h1>

<?php if (!$controladoras): ?>
    <div class="aviso aviso-aviso">Cadastre uma controladora antes. <a href="/admin/controladoras/nova">Nova controladora</a></div>
<?php else: ?>
    <form method="get" action="/admin/sites/novo" class="filtros">
        <label>Controladora
            <select name="controladora">
                <?php foreach ($controladoras as $c): ?>
                    <option value="<?= e($c['id']) ?>"<?= $ctrlId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Busca <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Nome ou ID do site"></label>
        <button type="submit" class="botao">Buscar sites</button>
    </form>

    <?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>

    <?php if ($filtrados !== null): ?>
        <div class="tabela">
            <table>
                <thead><tr><th>Site na controladora</th><th>ID UniFi</th><th>Situação</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($filtrados as $s): ?>
                    <tr>
                        <td><?= e($s['desc']) ?></td>
                        <td class="mono"><?= e($s['name']) ?></td>
                        <td><?= $s['cadastrado'] ? '<span class="pill pill-info">Já cadastrado</span>' : '<span class="suave">—</span>' ?></td>
                        <td class="acoes">
                            <?php if (!$s['cadastrado']): ?>
                                <a class="botao-secundario" href="/admin/sites/novo/configurar?<?= e(http_build_query(['controladora' => $ctrlId, 'site' => $s['name'], 'nome' => $s['desc']])) ?>">Configurar</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$filtrados): ?><tr><td colspan="4" class="vazio">Nenhum site encontrado.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="paginacao"><?= e(count($filtrados)) ?> de <?= e(count($sitesUnifi)) ?> site(s) na controladora</p>
    <?php endif; ?>
<?php endif; ?>
