<?php

declare(strict_types=1);

use App\Portal\LogoStore;
use App\Portal\Theme;

/** @var T $t */

$t->test('cor do site: normalização', function (T $t) {
    $t->eq('#2C5A8C', Theme::cor('#2c5a8c'));
    $t->eq('#2C5A8C', Theme::cor('2C5A8C'));
    $t->eq('#AABBCC', Theme::cor('#abc'));
    $t->eq(null, Theme::cor('azul'));
    $t->eq(null, Theme::cor('#12345'));
    $t->eq(null, Theme::cor('#123456;}body{display:none'));
});

$t->test('cor do site: contraste mínimo com texto branco', function (T $t) {
    $t->true(Theme::contrasteComBranco('#2C5A8C') >= Theme::CONTRASTE_MIN, 'cor padrão deve passar');
    $t->true(Theme::contrasteComBranco('#13293D') >= Theme::CONTRASTE_MIN, 'azul-marinho deve passar');
    $t->true(Theme::contrasteComBranco('#00B41E') < Theme::CONTRASTE_MIN, 'verde claro deve ser recusado');
    $t->true(Theme::contrasteComBranco('#FFFF00') < Theme::CONTRASTE_MIN, 'amarelo deve ser recusado');
    $t->true(abs(Theme::contrasteComBranco('#000000') - 21.0) < 0.01, 'preto = 21:1');
});

$t->test('cor do site: CSS gerado só com hexadecimais', function (T $t) {
    $css = Theme::css('#2C5A8C');
    $t->true(str_contains($css, '--primaria:#2C5A8C'));
    $t->true(preg_match('/^:root\{--primaria:#[0-9A-F]{6};--primaria-hover:#[0-9A-F]{6};--primaria-pressionada:#[0-9A-F]{6}\}\n$/', $css) === 1, $css);
    $t->eq(Theme::css(Theme::PADRAO), Theme::css('invalida;}'));
});

$t->test('logo: nomes de arquivo aceitos e travessia de diretório', function (T $t) {
    $dir = sys_get_temp_dir() . '/logos-teste-' . bin2hex(random_bytes(4));
    mkdir($dir);
    file_put_contents("{$dir}/site-1-0123456789abcdef.png", 'x');
    $l = new LogoStore($dir);
    $t->eq("{$dir}/site-1-0123456789abcdef.png", $l->file('site-1-0123456789abcdef.png'));
    $t->eq(null, $l->file('../../etc/passwd'));
    $t->eq(null, $l->file('site-1-0123456789abcdef.png/../x'));
    $t->eq(null, $l->file(null));
    try {
        $l->store(1, ['error' => UPLOAD_ERR_OK, 'tmp_name' => '/etc/passwd', 'size' => 10]);
        $t->true(false, 'deveria recusar arquivo que não veio de upload');
    } catch (InvalidArgumentException) {
    }
    unlink("{$dir}/site-1-0123456789abcdef.png");
    rmdir($dir);
});
