<?php

declare(strict_types=1);

use App\Controllers\HealthController;

/** @var App\Http\Router $router */

$router->get('/health', [HealthController::class, 'index']);
