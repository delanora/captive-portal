<?php

declare(strict_types=1);

use App\Controllers\HealthController;
use App\Controllers\PortalController;

/** @var App\Http\Router $router */

$router->get('/health', [HealthController::class, 'index']);

// Portal do visitante (caminho compatível com o redirecionamento da UniFi: /guest/s/<site>/)
$router->get('/guest/s/{site}', [PortalController::class, 'show']);
$router->post('/guest/s/{site}/conectar', [PortalController::class, 'connect']);
$router->get('/guest/s/{site}/termos', [PortalController::class, 'terms']);
