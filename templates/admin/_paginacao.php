<?php
/** @var int $total */
/** @var int $pagina */
/** @var int $porPagina */
/** @var string $base */
/** @var string $qs */
$paginas = max(1, (int) ceil($total / $porPagina));
$link = fn (int $p) => $base . '?' . ltrim(($qs !== '' ? $qs . '&' : '') . 'pagina=' . $p, '&');
?>
<nav class="paginacao" aria-label="Paginação">
    <span><?= e(number_format($total, 0, ',', '.')) ?> registro(s) · página <?= e($pagina) ?> de <?= e($paginas) ?></span>
    <?php if ($pagina > 1): ?><a href="<?= e($link($pagina - 1)) ?>">‹ Anterior</a><?php endif; ?>
    <?php if ($pagina < $paginas): ?><a href="<?= e($link($pagina + 1)) ?>">Próxima ›</a><?php endif; ?>
</nav>
