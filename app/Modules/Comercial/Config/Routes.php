<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;
use Modules\Comercial\Controllers\AditivoController;
use Modules\Comercial\Controllers\ClienteController;
use Modules\Comercial\Controllers\ContatoController;
use Modules\Comercial\Controllers\ContratoController;
use Modules\Comercial\Controllers\OrcamentoController;
use Modules\Comercial\Controllers\ProdutoController;

/**
 * @var RouteCollection $routes
 */
$routes->group('admin', ['filter' => 'session'], static function (RouteCollection $routes): void {
    // Submódulo: Clientes, Contratos, Anexos, Aditivos e Contatos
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

        // Contratos, Anexos e Aditivos do Cliente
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

            // Anexos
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

            // Termos Aditivos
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

        // Contatos do Cliente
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

    // Submódulo: Produtos e Serviços Comerciais
    $routes->group('comercial/produtos', static function (RouteCollection $routes): void {
        $routes->get('', [ProdutoController::class, 'index'], [
            'as'     => 'admin.produtos.index',
            'filter' => 'permission:produtos.list',
        ]);
        $routes->get('new', [ProdutoController::class, 'new'], [
            'as'     => 'admin.produtos.new',
            'filter' => 'permission:produtos.create',
        ]);
        $routes->post('', [ProdutoController::class, 'create'], [
            'as'     => 'admin.produtos.create',
            'filter' => 'permission:produtos.create',
        ]);
        $routes->get('(:num)', [ProdutoController::class, 'show'], [
            'as'     => 'admin.produtos.show',
            'filter' => 'permission:produtos.view',
        ]);
        $routes->get('(:num)/edit', [ProdutoController::class, 'edit'], [
            'as'     => 'admin.produtos.edit',
            'filter' => 'permission:produtos.edit',
        ]);
        $routes->put('(:num)', [ProdutoController::class, 'update'], [
            'as'     => 'admin.produtos.update',
            'filter' => 'permission:produtos.edit',
        ]);
        $routes->delete('(:num)', [ProdutoController::class, 'delete'], [
            'as'     => 'admin.produtos.delete',
            'filter' => 'permission:produtos.delete',
        ]);
    });

    // Submódulo: Orçamentos Comerciais
    $routes->group('comercial/orcamentos', static function (RouteCollection $routes): void {
        $routes->get('', [OrcamentoController::class, 'index'], [
            'as'     => 'admin.orcamentos.index',
            'filter' => 'permission:orcamentos.list',
        ]);
        $routes->get('new', [OrcamentoController::class, 'new'], [
            'as'     => 'admin.orcamentos.new',
            'filter' => 'permission:orcamentos.create',
        ]);
        $routes->post('', [OrcamentoController::class, 'create'], [
            'as'     => 'admin.orcamentos.create',
            'filter' => 'permission:orcamentos.create',
        ]);

        // Endpoints JSON internos para o formulário dinâmico (autorização validada no Controller: create OR edit)
        $routes->get('api/clientes/(:num)/contatos', [OrcamentoController::class, 'contatosDoCliente'], [
            'as' => 'admin.orcamentos.api.contatos',
        ]);
        $routes->get('api/empresas/(:num)/recursos', [OrcamentoController::class, 'recursosEmpresa'], [
            'as' => 'admin.orcamentos.api.recursos',
        ]);

        $routes->get('(:num)', [OrcamentoController::class, 'show'], [
            'as'     => 'admin.orcamentos.show',
            'filter' => 'permission:orcamentos.view',
        ]);
        $routes->get('(:num)/print', [OrcamentoController::class, 'print'], [
            'as'     => 'admin.orcamentos.print',
            'filter' => 'permission:orcamentos.view',
        ]);
        $routes->get('(:num)/edit', [OrcamentoController::class, 'edit'], [
            'as'     => 'admin.orcamentos.edit',
            'filter' => 'permission:orcamentos.edit',
        ]);
        $routes->put('(:num)', [OrcamentoController::class, 'update'], [
            'as'     => 'admin.orcamentos.update',
            'filter' => 'permission:orcamentos.edit',
        ]);
        $routes->post('(:num)/status', [OrcamentoController::class, 'updateStatus'], [
            'as'     => 'admin.orcamentos.status',
            'filter' => 'permission:orcamentos.status',
        ]);
        $routes->post('(:num)/duplicar', [OrcamentoController::class, 'duplicar'], [
            'as'     => 'admin.orcamentos.duplicar',
            'filter' => 'permission:orcamentos.create',
        ]);
        $routes->delete('(:num)', [OrcamentoController::class, 'delete'], [
            'as'     => 'admin.orcamentos.delete',
            'filter' => 'permission:orcamentos.delete',
        ]);
    });
});