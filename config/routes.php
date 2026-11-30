<?php

declare(strict_types=1);

use App\Controllers\Admin\AdministradoresController;
use App\Controllers\Admin\AuditoriaController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\ClientesController;
use App\Controllers\Admin\ContaController;
use App\Controllers\Admin\ControladorasController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\SitesController;
use App\Controllers\Admin\VisitantesController;
use App\Controllers\HealthController;
use App\Controllers\PortalController;

/** @var App\Http\Router $router */

$router->get('/health', [HealthController::class, 'index']);

// Portal do visitante (caminho compatível com o redirecionamento da UniFi: /guest/s/<site>/)
$router->get('/guest/s/{site}', [PortalController::class, 'show']);
$router->post('/guest/s/{site}/conectar', [PortalController::class, 'connect']);
$router->get('/guest/s/{site}/termos', [PortalController::class, 'terms']);
$router->get('/guest/s/{site}/tema.css', [PortalController::class, 'tema']);
$router->get('/guest/s/{site}/logo', [PortalController::class, 'logo']);

// Painel administrativo (restrito à rede interna no nginx e na aplicação)
$router->get('/admin/login', [AuthController::class, 'form']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);

$router->get('/admin', [DashboardController::class, 'index']);

$router->get('/admin/clientes', [ClientesController::class, 'index']);
$router->get('/admin/clientes/novo', [ClientesController::class, 'novo']);
$router->post('/admin/clientes', [ClientesController::class, 'salvar']);
$router->get('/admin/clientes/{id}', [ClientesController::class, 'editar']);
$router->post('/admin/clientes/{id}', [ClientesController::class, 'salvar']);

$router->get('/admin/controladoras', [ControladorasController::class, 'index']);
$router->get('/admin/controladoras/nova', [ControladorasController::class, 'novo']);
$router->post('/admin/controladoras', [ControladorasController::class, 'salvar']);
$router->get('/admin/controladoras/{id}', [ControladorasController::class, 'editar']);
$router->post('/admin/controladoras/{id}', [ControladorasController::class, 'salvar']);
$router->post('/admin/controladoras/{id}/testar', [ControladorasController::class, 'testar']);

$router->get('/admin/sites', [SitesController::class, 'index']);
$router->get('/admin/sites/novo', [SitesController::class, 'novo']);
$router->get('/admin/sites/novo/configurar', [SitesController::class, 'configurar']);
$router->post('/admin/sites', [SitesController::class, 'criar']);
$router->get('/admin/sites/{id}', [SitesController::class, 'editar']);
$router->post('/admin/sites/{id}', [SitesController::class, 'salvar']);
$router->post('/admin/sites/{id}/ativo', [SitesController::class, 'ativo']);
$router->post('/admin/sites/{id}/logo', [SitesController::class, 'logo']);
$router->get('/admin/sites/{id}/previa', [SitesController::class, 'previa']);

$router->get('/admin/visitantes', [VisitantesController::class, 'index']);
$router->get('/admin/visitantes/exportar', [VisitantesController::class, 'exportar']);

$router->get('/admin/administradores', [AdministradoresController::class, 'index']);
$router->get('/admin/administradores/novo', [AdministradoresController::class, 'novo']);
$router->post('/admin/administradores', [AdministradoresController::class, 'salvar']);
$router->get('/admin/administradores/{id}', [AdministradoresController::class, 'editar']);
$router->post('/admin/administradores/{id}', [AdministradoresController::class, 'salvar']);
$router->post('/admin/administradores/{id}/redefinir-senha', [AdministradoresController::class, 'redefinirSenha']);
$router->post('/admin/administradores/{id}/desbloquear', [AdministradoresController::class, 'desbloquear']);

$router->get('/admin/auditoria', [AuditoriaController::class, 'index']);

$router->get('/admin/conta/senha', [ContaController::class, 'senhaForm']);
$router->post('/admin/conta/senha', [ContaController::class, 'senha']);
