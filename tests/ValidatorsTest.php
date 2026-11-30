<?php

declare(strict_types=1);

use App\Portal\FieldCatalog;
use App\Security\Crypto;
use App\Validation\Validators as V;

/** @var T $t */

// CPF
$t->test('cpf válido com e sem máscara', function (T $t) {
    $t->eq('529.982.247-25', V::cpf('52998224725'));
    $t->eq('529.982.247-25', V::cpf('529.982.247-25'));
    $t->eq('111.444.777-35', V::cpf(' 111.444.777-35 '));
});
$t->test('cpf inválido', function (T $t) {
    foreach (['000.000.000-00', '111.111.111-11', '529.982.247-24', '123', '', '5299822472a', '529.982.247-250'] as $c) {
        $t->eq(null, V::cpf($c), "cpf '{$c}'");
    }
});

// Telefone
$t->test('telefone válido', function (T $t) {
    $t->eq('(47)99999-1234', V::telefone('(47) 99999-1234'));
    $t->eq('(47)3333-1234', V::telefone('4733331234'));
    $t->eq('(47)99999-1234', V::telefone('+55 47 99999-1234'));
});
$t->test('telefone inválido', function (T $t) {
    foreach (['', '12345', '(00)00000-0000', '47 8888-12345', '(47)89999-1234', '11111111111'] as $f) {
        $t->eq(null, V::telefone($f), "telefone '{$f}'");
    }
});

// E-mail
$t->test('email', function (T $t) {
    $t->eq('fulano@exemplo.com', V::email(' Fulano@Exemplo.COM '));
    $t->eq(null, V::email('fulano@'));
    $t->eq(null, V::email("a@b.com\r\nBcc: x@y.com"));
    $t->eq(null, V::email(str_repeat('a', 95) . '@b.com'));
});

// Nome
$t->test('nome', function (T $t) {
    $t->eq('Maria da Silva', V::nome('  Maria   da Silva '));
    $t->eq("João D'Ávila-Souza", V::nome("João D'Ávila-Souza"));
    $t->eq(null, V::nome('<script>alert(1)</script>'));
    $t->eq(null, V::nome("x' OR '1'='1"));
    $t->eq(null, V::nome('A'));
    $t->eq(null, V::nome('12345'));
});

// MAC
$t->test('mac', function (T $t) {
    $t->eq('aa:bb:cc:dd:ee:ff', V::mac('AA-BB-CC-DD-EE-FF'));
    $t->eq('00:11:22:33:44:55', V::mac('00:11:22:33:44:55'));
    $t->eq(null, V::mac('00:11:22:33:44'));
    $t->eq(null, V::mac("00:11:22:33:44:55'"));
    $t->eq(null, V::mac(''));
});

// URL
$t->test('url de redirecionamento', function (T $t) {
    $t->eq('https://www.embracore.com.br/', V::url('https://www.embracore.com.br/'));
    $t->eq(null, V::url('javascript:alert(1)'));
    $t->eq(null, V::url('ftp://x.com'));
    $t->eq(null, V::url('//x.com'));
});

// Configuração de campos por site
$t->test('form_fields ignora campos desconhecidos e repetidos', function (T $t) {
    $cfg = FieldCatalog::parseSiteConfig('[{"campo":"email","obrigatorio":false},{"campo":"senha"},{"campo":"email"},{"campo":"nome"}]');
    $t->eq([['campo' => 'email', 'obrigatorio' => false], ['campo' => 'nome', 'obrigatorio' => true]], $cfg);
});
$t->test('form_fields inválido volta ao padrão', function (T $t) {
    $t->eq(FieldCatalog::DEFAULT, FieldCatalog::parseSiteConfig('não é json'));
    $t->eq(FieldCatalog::DEFAULT, FieldCatalog::parseSiteConfig('[]'));
});

// Criptografia
$t->test('crypto ida e volta e detecção de adulteração', function (T $t) {
    $c = new Crypto(random_bytes(32));
    $enc = $c->encrypt('senha-secreta');
    $t->true($enc !== $c->encrypt('senha-secreta'), 'nonce deve variar');
    $t->eq('senha-secreta', $c->decrypt($enc));

    $raw = base64_decode($enc);
    $raw[strlen($raw) - 1] = chr(ord($raw[strlen($raw) - 1]) ^ 1);
    try {
        $c->decrypt(base64_encode($raw));
        $t->true(false, 'deveria falhar com dado adulterado');
    } catch (RuntimeException) {
    }

    try {
        (new Crypto(random_bytes(32)))->decrypt($enc);
        $t->true(false, 'deveria falhar com outra chave');
    } catch (RuntimeException) {
    }
});
