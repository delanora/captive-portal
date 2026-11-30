<?php
use App\Portal\FieldCatalog;

/** @var array<string, mixed> $site */
/** @var array<string, string> $old */
/** @var array<string, string> $erros */
/** @var string $csrf */
$base = '/guest/s/' . rawurlencode((string) $site['unifi_site']);
?>
<?php if (!empty($site['texto_boas_vindas'])): ?>
    <p class="boas-vindas"><?= e($site['texto_boas_vindas']) ?></p>
<?php endif; ?>

<?php if ($erros !== []): ?>
    <p class="alerta" role="alert"><?= icone('alerta', 18) ?>Confira os campos destacados.</p>
<?php endif; ?>

<form method="post" action="<?= empty($previa) ? e($base) . '/conectar' : '#' ?>" novalidate>
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <?php foreach ($site['campos'] as $campo):
        $nome = $campo['campo'];
        $def = FieldCatalog::definition($nome);
        $erro = $erros[$nome] ?? null;
        $id = 'campo-' . $nome;
    ?>
        <div class="campo<?= $erro ? ' campo-erro' : '' ?>">
            <label for="<?= e($id) ?>">
                <?= e($def['label']) ?><?= $campo['obrigatorio'] ? '' : ' <span class="opcional">(opcional)</span>' ?>
            </label>
            <input
                id="<?= e($id) ?>"
                name="<?= e($nome) ?>"
                type="<?= e($def['type']) ?>"
                inputmode="<?= e($def['inputmode']) ?>"
                autocomplete="<?= e($def['autocomplete']) ?>"
                placeholder="<?= e($def['placeholder']) ?>"
                value="<?= e($old[$nome] ?? '') ?>"
                maxlength="120"
                <?= $def['mask'] ? 'data-mask="' . e($def['mask']) . '"' : '' ?>
                <?= $campo['obrigatorio'] ? 'required' : '' ?>
                <?= $erro ? 'aria-invalid="true" aria-describedby="' . e($id) . '-erro"' : '' ?>
            >
            <?php if ($erro): ?>
                <p class="erro" id="<?= e($id) ?>-erro"><?= e($erro) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="campo campo-termos<?= isset($erros['termos']) ? ' campo-erro' : '' ?>">
        <input type="checkbox" id="termos" name="termos" value="1" required>
        <label for="termos">Li e aceito os <a href="<?= e($base) ?>/termos">termos de uso</a></label>
        <?php if (isset($erros['termos'])): ?>
            <p class="erro"><?= e($erros['termos']) ?></p>
        <?php endif; ?>
    </div>

    <?php if (empty($previa)): ?>
        <button type="submit" class="botao">Conectar</button>
    <?php else: ?>
        <button type="button" class="botao" aria-disabled="true">Conectar</button>
    <?php endif; ?>
</form>
