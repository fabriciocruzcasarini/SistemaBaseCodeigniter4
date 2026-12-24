<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;
use Modules\Empresa\Controllers\Admin\EmpresaController;
use Modules\Empresa\Controllers\Admin\EnderecoEmpresaController;

/**
 * @var RouteCollection $routes
 */
$routes->group('admin', ['filter' => 'session'], static function (RouteCollection $routes): void {
    // Módulo: Empresas
    $routes->group('empresas', static function (RouteCollection $routes): void {
        $routes->get('', [EmpresaController::class, 'index'], [
            'as'     => 'admin.empresas.index',
            'filter' => 'permission:companies.list',
        ]);
        $routes->get('new', [EmpresaController::class, 'new'], [
            'as'     => 'admin.empresas.new',
            'filter' => 'permission:companies.create',
        ]);
        $routes->post('', [EmpresaController::class, 'create'], [
            'as'     => 'admin.empresas.create',
            'filter' => 'permission:companies.create',
        ]);
        $routes->get('(:num)/edit', [EmpresaController::class, 'edit'], [
            'as'     => 'admin.empresas.edit',
            'filter' => 'permission:companies.edit',
        ]);
        $routes->put('(:num)', [EmpresaController::class, 'update'], [
            'as'     => 'admin.empresas.update',
            'filter' => 'permission:companies.edit',
        ]);
        $routes->delete('(:num)', [EmpresaController::class, 'delete'], [
            'as'     => 'admin.empresas.delete',
            'filter' => 'permission:companies.delete',
        ]);
    });

    // Módulo: Endereços / Filiais da Empresa
    $routes->group('enderecos-empresa', static function (RouteCollection $routes): void {
        $routes->get('', [EnderecoEmpresaController::class, 'index'], [
            'as'     => 'admin.enderecos.index',
            'filter' => 'permission:branches.list',
        ]);
        $routes->get('new', [EnderecoEmpresaController::class, 'new'], [
            'as'     => 'admin.enderecos.new',
            'filter' => 'permission:branches.create',
        ]);
        $routes->post('', [EnderecoEmpresaController::class, 'create'], [
            'as'     => 'admin.enderecos.create',
            'filter' => 'permission:branches.create',
        ]);
        $routes->get('(:num)/edit', [EnderecoEmpresaController::class, 'edit'], [
            'as'     => 'admin.enderecos.edit',
            'filter' => 'permission:branches.edit',
        ]);
        $routes->put('(:num)', [EnderecoEmpresaController::class, 'update'], [
            'as'     => 'admin.enderecos.update',
            'filter' => 'permission:branches.edit',
        ]);
        $routes->delete('(:num)', [EnderecoEmpresaController::class, 'delete'], [
            'as'     => 'admin.enderecos.delete',
            'filter' => 'permission:branches.delete',
        ]);
    });
});
