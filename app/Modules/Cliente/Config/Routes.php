<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;
use Modules\Cliente\Controllers\AditivoController;
use Modules\Cliente\Controllers\ClienteController;
use Modules\Cliente\Controllers\ContatoController;
use Modules\Cliente\Controllers\ContratoController;

/**
 * @var RouteCollection $routes
 */
// Módulo: Clientes
$routes->group('clientes', static function (RouteCollection $routes): void {
    $routes->get('', [ClienteController::class, 'index'], [
        'as'     => 'admin.clientes.index',
        'filter' => 'permission:clientes.list',
    ]);
    $routes->get('new', [ClienteController::class, 'new'], [
        'as'     => 'admin.clientes.new',
        'filter' => 'permission:clientes.create',
    ]);
    $routes->post('', [ClienteController::class, 'create'], [
        'as'     => 'admin.clientes.create',
        'filter' => 'permission:clientes.create',
    ]);
    $routes->get('(:num)', [ClienteController::class, 'show'], [
        'as'     => 'admin.clientes.show',
        'filter' => 'permission:clientes.view',
    ]);
    $routes->get('(:num)/edit', [ClienteController::class, 'edit'], [
        'as'     => 'admin.clientes.edit',
        'filter' => 'permission:clientes.edit',
    ]);
    $routes->put('(:num)', [ClienteController::class, 'update'], [
        'as'     => 'admin.clientes.update',
        'filter' => 'permission:clientes.edit',
    ]);
    $routes->delete('(:num)', [ClienteController::class, 'delete'], [
        'as'     => 'admin.clientes.delete',
        'filter' => 'permission:clientes.delete',
    ]);
    $routes->post('(:num)/restore', [ClienteController::class, 'restore'], [
        'as'     => 'admin.clientes.restore',
        'filter' => 'permission:clientes.restore',
    ]);
// Submódulo: Contratos, Anexos e Aditivos do Cliente
    $routes->group('(:num)/contratos', static function (RouteCollection $routes): void {
        $routes->get('new', [ContratoController::class, 'new'], [
            'as'     => 'admin.clientes.contratos.new',
            'filter' => 'permission:contratos.create',
        ]);
        $routes->post('', [ContratoController::class, 'create'], [
            'as'     => 'admin.clientes.contratos.create',
            'filter' => 'permission:contratos.create',
        ]);
        $routes->get('(:num)', [ContratoController::class, 'show'], [
            'as'     => 'admin.clientes.contratos.show',
            'filter' => 'permission:contratos.view',
        ]);
        $routes->get('(:num)/edit', [ContratoController::class, 'edit'], [
            'as'     => 'admin.clientes.contratos.edit',
            'filter' => 'permission:contratos.edit',
        ]);
        $routes->put('(:num)', [ContratoController::class, 'update'], [
            'as'     => 'admin.clientes.contratos.update',
            'filter' => 'permission:contratos.edit',
        ]);
        $routes->delete('(:num)', [ContratoController::class, 'delete'], [
            'as'     => 'admin.clientes.contratos.delete',
            'filter' => 'permission:contratos.delete',
        ]);

        // Anexos (upload adicional múltiplo/individual, visualização/download seguro e exclusão)
        $routes->post('(:num)/anexos', [ContratoController::class, 'uploadAnexos'], [
            'as'     => 'admin.clientes.contratos.anexos.upload',
            'filter' => 'permission:contratos.edit',
        ]);
        $routes->get('(:num)/anexos/(:num)/download', [ContratoController::class, 'downloadAnexo'], [
            'as'     => 'admin.clientes.contratos.anexos.download',
            'filter' => 'permission:contratos.view',
        ]);
        $routes->delete('(:num)/anexos/(:num)', [ContratoController::class, 'deleteAnexo'], [
            'as'     => 'admin.clientes.contratos.anexos.delete',
            'filter' => 'permission:contratos.delete',
        ]);
// Termos Aditivos do Contrato
        $routes->group('(:num)/aditivos', static function (RouteCollection $routes): void {
            $routes->get('new', [AditivoController::class, 'new'], [
                'as'     => 'admin.clientes.contratos.aditivos.new',
                'filter' => 'permission:contratos.create',
            ]);
            $routes->post('', [AditivoController::class, 'create'], [
                'as'     => 'admin.clientes.contratos.aditivos.create',
                'filter' => 'permission:contratos.create',
            ]);
            $routes->get('(:num)/edit', [AditivoController::class, 'edit'], [
                'as'     => 'admin.clientes.contratos.aditivos.edit',
                'filter' => 'permission:contratos.edit',
            ]);
            $routes->put('(:num)', [AditivoController::class, 'update'], [
                'as'     => 'admin.clientes.contratos.aditivos.update',
                'filter' => 'permission:contratos.edit',
            ]);
            $routes->delete('(:num)', [AditivoController::class, 'delete'], [
                'as'     => 'admin.clientes.contratos.aditivos.delete',
                'filter' => 'permission:contratos.delete',
            ]);
        });
    });
// Submódulo: Contatos do Cliente
    $routes->group('(:num)/contatos', static function (RouteCollection $routes): void {
        $routes->get('new', [ContatoController::class, 'new'], [
            'as'     => 'admin.clientes.contatos.new',
            'filter' => 'permission:contatos.create',
        ]);
        $routes->post('', [ContatoController::class, 'create'], [
            'as'     => 'admin.clientes.contatos.create',
            'filter' => 'permission:contatos.create',
        ]);
        $routes->get('(:num)/edit', [ContatoController::class, 'edit'], [
            'as'     => 'admin.clientes.contatos.edit',
            'filter' => 'permission:contatos.edit',
        ]);
        $routes->put('(:num)', [ContatoController::class, 'update'], [
            'as'     => 'admin.clientes.contatos.update',
            'filter' => 'permission:contatos.edit',
        ]);
        $routes->post('(:num)/principal', [ContatoController::class, 'setPrincipal'], [
            'as'     => 'admin.clientes.contatos.principal',
            'filter' => 'permission:contatos.edit',
        ]);
        $routes->delete('(:num)', [ContatoController::class, 'delete'], [
            'as'     => 'admin.clientes.contatos.delete',
            'filter' => 'permission:contatos.delete',
        ]);
    });
});




