<?php

declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Controllers\LandingController;
use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->setAutoRoute(false);

// Rotas de autenticação do CodeIgniter Shield
service('auth')->routes($routes);

// Landing Page Pública do Sistema
$routes->get('/', [LandingController::class, 'index'], ['as' => 'landing.home']);
$routes->post('contato', [LandingController::class, 'contact'], ['as' => 'landing.contact']);
$routes->post('entrar', [LandingController::class, 'login'], ['as' => 'landing.login']);

// Painel Administrativo
$routes->group('admin', ['filter' => 'session'], static function (RouteCollection $routes): void {
    $routes->get('', [DashboardController::class, 'index'], ['as' => 'admin.home']);
    $routes->get('dashboard', [DashboardController::class, 'index'], ['as' => 'admin.dashboard']);
});