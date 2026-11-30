<?php
use App\Portal\FieldCatalog;
use App\Portal\Theme;

/** @var array<string, mixed> $site */
/** @var array<string, string> $erros */
/** @var list<array{id: int, nome: string}> $clientes */
/** @var list<string> $catalogo */
/** @var ?array{ok: bool, itens: list<array{rotulo: string, ok: bool, valor: string}>, erro: ?string} $diagnostico */
/** @var string $portalIp */
/** @var string $csrf */
$s = $site;
$novo = empty($s['id']);
$erro = fn (string $k) => isset($erros[$k]) ? '<p class="erro-campo">' . e($erros[$k]) . '</p>' : '';
$inv = fn (string $k) => isset($erros[$k]) ? ' aria-invalid="true"' : '';
$usados = [];
foreach ($s['campos'] as $c) {
    $usados[$c['campo']] = $c['obrigatorio'];
}
$cor = (string) ($s['cor_primaria'] ?? '');
?>
<div class="titulo-acoes">
    <h1><?= $novo ? 'Configurar novo site' : e($s['nome']) ?></h1>
    <?php if (!$novo): ?>
        <?= (int) $s['ativo'] ? '<span class="pill pill-ok">Ativo</span>' : '<span class="pill pill-aviso">Inativo</span>' ?>
    <?php endif; ?>
</div>

<?php if ($erros !== []): ?>
    <div class="aviso aviso-erro" role="alert"><?= e($erros['geral'] ?? 'Confira os campos destacados.') ?></div>
<?php endif; ?>

<div class="layout-edicao<?= $novo ? ' layout-unico' : '' ?>">
<form method="post" action="<?= $novo ? '/admin/sites' : '/admin/sites/' . e($s['id']) ?>" class="formulario formulario-largo" novalidate>
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
    <?php if ($novo): ?>
        <input type="hidden" name="controller_id" value="<?= e($s['controller_id']) ?>">
        <input type="hidden" name="unifi_site" value="<?= e($s['unifi_site']) ?>">
    <?php endif; ?>

    <h2 class="secao">Identificação</h2>
    <div class="grade-2">
        <div>
            <label for="nome">Nome no painel</label>
            <input id="nome" name="nome" maxlength="150" value="<?= e($s['nome']) ?>" required<?= $inv('nome') ?>>
            <?= $erro('nome') ?>
        </div>
        <div>
            <label for="client_id">Cliente <span class="suave">(opcional)</span></label>
            <select id="client_id" name="client_id"<?= $inv('client_id') ?>>
                <option value="">Sem cliente</option>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= e($c['id']) ?>"<?= (int) ($s['client_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $erro('client_id') ?>
        </div>
    </div>
    <p class="ajuda">Site na controladora: <span class="mono"><?= e($s['unifi_site']) ?></span></p>

    <h2 class="secao">Portal</h2>
    <label for="titulo">Título</label>
    <input id="titulo" name="titulo" maxlength="150" value="<?= e($s['titulo']) ?>" required<?= $inv('titulo') ?>>
    <?= $erro('titulo') ?>

    <label for="boas_vindas">Texto de boas-vindas <span class="suave">(opcional)</span></label>
    <input id="boas_vindas" name="texto_boas_vindas" maxlength="500" value="<?= e($s['texto_boas_vindas'] ?? '') ?>"<?= $inv('texto_boas_vindas') ?>>
    <?= $erro('texto_boas_vindas') ?>

    <label for="cor">Cor do botão <span class="suave">(opcional)</span></label>
    <div class="linha linha-cor">
        <input id="cor" name="cor_primaria" class="mono" maxlength="7" value="<?= e($cor) ?>" placeholder="<?= e(Theme::PADRAO) ?>" data-cor-texto<?= $inv('cor_primaria') ?>>
        <input type="color" value="<?= e($cor !== '' ? $cor : Theme::PADRAO) ?>" aria-label="Escolher cor" data-cor-seletor>
    </div>
    <?= $erro('cor_primaria') ?>

    <h2 class="secao">Formulário do visitante</h2>
    <div class="tabela tabela-campos">
        <table>
            <thead><tr><th>Campo</th><th>Usar</th><th>Obrigatório</th></tr></thead>
            <tbody>
            <?php foreach ($catalogo as $campo): $def = FieldCatalog::definition($campo); ?>
                <tr>
                    <td><?= e($def['label']) ?></td>
                    <td><input type="checkbox" name="campos[<?= e($campo) ?>][usar]" value="1" aria-label="Usar <?= e($def['label']) ?>"<?= array_key_exists($campo, $usados) ? ' checked' : '' ?>></td>
                    <td><input type="checkbox" name="campos[<?= e($campo) ?>][obrigatorio]" value="1" aria-label="<?= e($def['label']) ?> obrigatório"<?= !empty($usados[$campo]) ? ' checked' : '' ?>></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $erro('campos') ?>
    <p class="ajuda">O helpdesk identifica o visitante pelo CPF; sem CPF, pelo telefone; sem telefone, pelo e-mail.</p>

    <h2 class="secao">Acesso</h2>
    <div class="grade-2">
        <div>
            <label for="duracao">Duração da liberação (minutos)</label>
            <input id="duracao" name="duracao_minutos" inputmode="numeric" value="<?= e($s['duracao_minutos']) ?>" required<?= $inv('duracao_minutos') ?>>
            <?= $erro('duracao_minutos') ?>
        </div>
        <div>
            <label for="redirect">Página após conectar <span class="suave">(opcional)</span></label>
            <input id="redirect" name="redirect_url" maxlength="500" value="<?= e($s['redirect_url'] ?? '') ?>" placeholder="https://"<?= $inv('redirect_url') ?>>
            <?= $erro('redirect_url') ?>
        </div>
    </div>
    <div class="grade-3">
        <div>
            <label for="down">Download (kbps) <span class="suave">(opcional)</span></label>
            <input id="down" name="limite_down_kbps" inputmode="numeric" value="<?= e($s['limite_down_kbps'] ?? '') ?>"<?= $inv('limite_down_kbps') ?>>
            <?= $erro('limite_down_kbps') ?>
        </div>
        <div>
            <label for="up">Upload (kbps) <span class="suave">(opcional)</span></label>
            <input id="up" name="limite_up_kbps" inputmode="numeric" value="<?= e($s['limite_up_kbps'] ?? '') ?>"<?= $inv('limite_up_kbps') ?>>
            <?= $erro('limite_up_kbps') ?>
        </div>
        <div>
            <label for="mb">Volume (MB) <span class="suave">(opcional)</span></label>
            <input id="mb" name="limite_mb" inputmode="numeric" value="<?= e($s['limite_mb'] ?? '') ?>"<?= $inv('limite_mb') ?>>
            <?= $erro('limite_mb') ?>
        </div>
    </div>

    <h2 class="secao">Termos de uso <span class="suave">versão <?= e($s['termos_versao'] ?? 1) ?></span></h2>
    <textarea id="termos" name="termos_texto" rows="14" aria-label="Termos de uso"<?= $inv('termos_texto') ?>><?= e($s['termos_texto']) ?></textarea>
    <?= $erro('termos_texto') ?>
    <?php if (!$novo): ?><p class="ajuda">Alterar o texto cria uma nova versão.</p><?php endif; ?>

    <div class="botoes">
        <button type="submit" class="botao"><?= $novo ? 'Criar site' : 'Salvar' ?></button>
        <a class="botao-fantasma" href="/admin/sites">Cancelar</a>
    </div>
</form>

<?php if (!$novo): ?>
<aside class="lateral">
    <section class="painel">
        <h2 class="painel-cabecalho">Situação</h2>
        <div class="painel-corpo">
            <form method="post" action="/admin/sites/<?= e($s['id']) ?>/ativo">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <?php if ((int) $s['ativo']): ?>
                    <input type="hidden" name="ativo" value="0">
                    <button type="submit" class="botao-perigo bloco">Desativar portal</button>
                <?php else: ?>
                    <input type="hidden" name="ativo" value="1">
                    <button type="submit" class="botao-confirmar bloco">Ativar portal</button>
                <?php endif; ?>
            </form>
            <a class="botao-secundario bloco" href="/admin/sites/<?= e($s['id']) ?>/previa" target="_blank" rel="noopener">Abrir prévia</a>
        </div>
    </section>

    <section class="painel">
        <h2 class="painel-cabecalho">Controladora</h2>
        <div class="painel-corpo">
            <?php if ($diagnostico === null || $diagnostico['erro']): ?>
                <p class="erro-campo"><?= e($diagnostico['erro'] ?? 'Sem diagnóstico.') ?></p>
            <?php else: ?>
                <dl class="diagnostico">
                    <?php foreach ($diagnostico['itens'] as $i): ?>
                        <dt><?= e($i['rotulo']) ?></dt>
                        <dd><span class="pill <?= $i['ok'] ? 'pill-ok' : 'pill-erro' ?>"><?= e($i['valor']) ?></span></dd>
                    <?php endforeach; ?>
                </dl>
                <?php if (!$diagnostico['ok']): ?>
                    <p class="ajuda">Na controladora, configure o portal de visitantes do site como portal externo no endereço <span class="mono"><?= e($portalIp) ?></span>.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="painel">
        <h2 class="painel-cabecalho">Logo</h2>
        <div class="painel-corpo">
            <img class="logo-previa" src="/guest/s/<?= e(rawurlencode((string) $s['unifi_site'])) ?>/logo?v=<?= e(substr(md5((string) ($s['logo_arquivo'] ?? '')), 0, 8)) ?>" alt="Logo atual" width="96" height="96">
            <form method="post" action="/admin/sites/<?= e($s['id']) ?>/logo" enctype="multipart/form-data">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="MAX_FILE_SIZE" value="1048576">
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" aria-label="Arquivo do logo" required>
                <p class="ajuda">PNG, JPG ou WebP, até 1 MB.</p>
                <button type="submit" class="botao-secundario">Enviar logo</button>
            </form>
            <?php if (!empty($s['logo_arquivo'])): ?>
                <form method="post" action="/admin/sites/<?= e($s['id']) ?>/logo">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="remover" value="1">
                    <button type="submit" class="botao-fantasma">Voltar ao logo padrão</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</aside>
<?php endif; ?>
</div>
<script src="/assets/admin.js" defer></script>
