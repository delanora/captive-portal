<?php

declare(strict_types=1);

use App\Admin\AdminUserRepository;
use App\Admin\Network;
use App\Admin\VisitorQuery;
use App\Http\Response;

/** @var T $t */

$t->test('rede do painel (CIDR)', function (T $t) {
    $redes = ['172.16.31.0/24', '127.0.0.1/32'];
    $t->true(Network::allowed('172.16.31.211', $redes));
    $t->true(Network::allowed('127.0.0.1', $redes));
    $t->true(!Network::allowed('172.16.32.1', $redes));
    $t->true(!Network::allowed('45.4.112.14', $redes));
    $t->true(!Network::allowed('', $redes));
    $t->true(!Network::allowed('::1', $redes));
    $t->true(Network::inCidr('10.1.2.3', '10.0.0.0/8'));
    $t->true(Network::inCidr('10.1.2.3', '10.1.2.0/25'));
    $t->true(!Network::inCidr('10.1.2.200', '10.1.2.0/25'));
    $t->true(Network::inCidr('2804:1::5', '2804:1::/32'));
});

$t->test('política de senha do painel', function (T $t) {
    AdminUserRepository::assertSenha('cavalo correto bateria grampo', 'joao@embracore.com.br');
    foreach (['curta123', 'aaaaaaaaaaaaaa', 'joao-senha-forte-2026'] as $s) {
        try {
            AdminUserRepository::assertSenha($s, 'joao@embracore.com.br');
            $t->true(false, "deveria recusar '{$s}'");
        } catch (InvalidArgumentException) {
        }
    }
    $h = AdminUserRepository::hash('cavalo correto bateria grampo');
    $t->true(str_starts_with($h, '$argon2id$'), 'hash deve ser argon2id');
    $t->true(password_verify('cavalo correto bateria grampo', $h));
});

$t->test('CSV neutraliza fórmulas', function (T $t) {
    $t->eq("'=HYPERLINK(\"x\")", VisitorQuery::csvCell('=HYPERLINK("x")'));
    $t->eq("'+5511", VisitorQuery::csvCell('+5511'));
    $t->eq("'@SUM(A1)", VisitorQuery::csvCell('@SUM(A1)'));
    $t->eq('Maria', VisitorQuery::csvCell('Maria'));
    $t->eq('(47)99999-1234', VisitorQuery::csvCell('(47)99999-1234'));
});

$t->test('redirect só para caminho interno', function (T $t) {
    $loc = fn (string $p) => (fn () => $this->headers['Location'])->call(Response::redirect($p));
    $t->eq('/admin', $loc('/admin'));
    $t->eq('/', $loc('//evil.com'));
    $t->eq('/', $loc('https://evil.com'));
});
