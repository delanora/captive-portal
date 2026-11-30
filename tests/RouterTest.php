<?php

declare(strict_types=1);

use App\Http\Router;

/** @var T $t */

$t->test('rotas do portal', function (T $t) {
    $r = new Router();
    $r->get('/guest/s/{site}', ['X', 'show']);
    $r->post('/guest/s/{site}/conectar', ['X', 'connect']);

    $m = $r->match('GET', '/guest/s/uatlihy6/');
    $t->eq(Router::FOUND, $m['status']);
    $t->eq(['site' => 'uatlihy6'], $m['params']);

    $t->eq(Router::FOUND, $r->match('POST', '/guest/s/uatlihy6/conectar')['status']);
    $t->eq(Router::METHOD_NOT_ALLOWED, $r->match('GET', '/guest/s/uatlihy6/conectar')['status']);

    foreach (['/guest/s/../etc', '/guest/s/a%27b', '/guest/s/', '/guest/s/a/b/c', '/guest/s/a b'] as $p) {
        $t->eq(Router::NOT_FOUND, $r->match('GET', $p)['status'], $p);
    }
});
