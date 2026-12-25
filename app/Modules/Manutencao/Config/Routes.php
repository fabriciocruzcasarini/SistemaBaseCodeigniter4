<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;
use Modules\Manutencao\Controllers\ChamadoController;
use Modules\Manutencao\Controllers\EstoqueController;
use Modules\Manutencao\Controllers\MaquinaController;
use Modules\Manutencao\Controllers\PecaController;
use Modules\Manutencao\Controllers\RelatorioController;

/**
 * @var RouteCollection $routes
 */
$routes->group('admin', ['filter' => 'session'], static function (RouteCollection $routes): void {
    $routes->group('manutencao', static function (RouteCollection $routes): void {

	// Painel de Indicadores (KPIs)
        $routes->get('painel', [RelatorioController::class, 'painel'], [
            'filter' => 'permission:chamados.list',
            'as'     => 'admin.manutencao.painel',
        ]);

        // Impressão da Ordem de Serviço (dentro ou ao lado do grupo chamados)
        $routes->get('chamados/(:num)/imprimir', [RelatorioController::class, 'imprimirChamado'], [
            'filter' => 'permission:chamados.view',
            'as'     => 'admin.manutencao.chamados.imprimir',
        ]);

        // Relatório Imprimível de Estoque / Estoque Mínimo por Unidade
        $routes->get('estoque/relatorio', [RelatorioController::class, 'imprimirEstoque'], [
            'filter' => 'permission:estoque.list',
            'as'     => 'admin.manutencao.estoque.relatorio',
        ]);

        // Máquinas / Ativos Industriais
        $routes->group('maquinas', static function (RouteCollection $routes): void {
            $routes->get('', [MaquinaController::class, 'index'], [
                'filter' => 'permission:maquinas.list',
                'as'     => 'admin.manutencao.maquinas.index',
            ]);
            $routes->get('new', [MaquinaController::class, 'new'], [
                'filter' => 'permission:maquinas.create',
                'as'     => 'admin.manutencao.maquinas.new',
            ]);
            $routes->post('', [MaquinaController::class, 'create'], [
                'filter' => 'permission:maquinas.create',
                'as'     => 'admin.manutencao.maquinas.create',
            ]);
            $routes->get('(:num)', [MaquinaController::class, 'show'], [
                'filter' => 'permission:maquinas.view',
                'as'     => 'admin.manutencao.maquinas.show',
            ]);
            $routes->get('(:num)/edit', [MaquinaController::class, 'edit'], [
                'filter' => 'permission:maquinas.edit',
                'as'     => 'admin.manutencao.maquinas.edit',
            ]);
            $routes->put('(:num)', [MaquinaController::class, 'update'], [
                'filter' => 'permission:maquinas.edit',
                'as'     => 'admin.manutencao.maquinas.update',
            ]);
            $routes->delete('(:num)', [MaquinaController::class, 'delete'], [
                'filter' => 'permission:maquinas.delete',
                'as'     => 'admin.manutencao.maquinas.delete',
            ]);
        });

        // Chamados / Ordens de Serviço
        $routes->group('chamados', static function (RouteCollection $routes): void {
            $routes->get('', [ChamadoController::class, 'index'], [
                'filter' => 'permission:chamados.list',
                'as'     => 'admin.manutencao.chamados.index',
            ]);
            $routes->get('new', [ChamadoController::class, 'new'], [
                'filter' => 'permission:chamados.create',
                'as'     => 'admin.manutencao.chamados.new',
            ]);
            $routes->post('', [ChamadoController::class, 'create'], [
                'filter' => 'permission:chamados.create',
                'as'     => 'admin.manutencao.chamados.create',
            ]);
            $routes->get('(:num)', [ChamadoController::class, 'show'], [
                'filter' => 'permission:chamados.view',
                'as'     => 'admin.manutencao.chamados.show',
            ]);
            $routes->get('(:num)/edit', [ChamadoController::class, 'edit'], [
                'filter' => 'permission:chamados.edit',
                'as'     => 'admin.manutencao.chamados.edit',
            ]);
            $routes->put('(:num)', [ChamadoController::class, 'update'], [
                'filter' => 'permission:chamados.edit',
                'as'     => 'admin.manutencao.chamados.update',
            ]);
            $routes->post('(:num)/status', [ChamadoController::class, 'status'], [
                'filter' => 'permission:chamados.execute',
                'as'     => 'admin.manutencao.chamados.status',
            ]);
            $routes->post('(:num)/pecas/consumir', [ChamadoController::class, 'consumirPeca'], [
                'filter' => 'permission:chamados.execute',
                'as'     => 'admin.manutencao.chamados.consumir_peca',
            ]);
            $routes->post('(:num)/pecas/(:num)/devolver', [ChamadoController::class, 'devolverPeca'], [
                'filter' => 'permission:chamados.execute',
                'as'     => 'admin.manutencao.chamados.devolver_peca',
            ]);
        });

        // Catálogo Corporativo de Peças
        $routes->group('pecas', static function (RouteCollection $routes): void {
            $routes->get('', [PecaController::class, 'index'], [
                'filter' => 'permission:pecas.list',
                'as'     => 'admin.manutencao.pecas.index',
            ]);
            $routes->get('new', [PecaController::class, 'new'], [
                'filter' => 'permission:pecas.create',
                'as'     => 'admin.manutencao.pecas.new',
            ]);
            $routes->post('', [PecaController::class, 'create'], [
                'filter' => 'permission:pecas.create',
                'as'     => 'admin.manutencao.pecas.create',
            ]);
            $routes->get('(:num)', [PecaController::class, 'show'], [
                'filter' => 'permission:pecas.view',
                'as'     => 'admin.manutencao.pecas.show',
            ]);
            $routes->get('(:num)/edit', [PecaController::class, 'edit'], [
                'filter' => 'permission:pecas.edit',
                'as'     => 'admin.manutencao.pecas.edit',
            ]);
            $routes->put('(:num)', [PecaController::class, 'update'], [
                'filter' => 'permission:pecas.edit',
                'as'     => 'admin.manutencao.pecas.update',
            ]);
            $routes->delete('(:num)', [PecaController::class, 'delete'], [
                'filter' => 'permission:pecas.delete',
                'as'     => 'admin.manutencao.pecas.delete',
            ]);
        });

        // Estoque por Unidade & Kardex
        $routes->group('estoque', static function (RouteCollection $routes): void {
            $routes->get('', [EstoqueController::class, 'saldos'], [
                'filter' => 'permission:estoque.list',
                'as'     => 'admin.manutencao.estoque.saldos',
            ]);
            $routes->get('movimentacoes', [EstoqueController::class, 'movimentacoes'], [
                'filter' => 'permission:estoque.list',
                'as'     => 'admin.manutencao.estoque.movimentacoes',
            ]);
            $routes->get('entrada', [EstoqueController::class, 'entradaForm'], [
                'filter' => 'permission:estoque.entrada',
                'as'     => 'admin.manutencao.estoque.entrada_form',
            ]);
            $routes->post('entrada', [EstoqueController::class, 'registrarEntrada'], [
                'filter' => 'permission:estoque.entrada',
                'as'     => 'admin.manutencao.estoque.entrada',
            ]);
            $routes->get('saida', [EstoqueController::class, 'saidaForm'], [
                'filter' => 'permission:estoque.saida',
                'as'     => 'admin.manutencao.estoque.saida_form',
            ]);
            $routes->post('saida', [EstoqueController::class, 'registrarSaida'], [
                'filter' => 'permission:estoque.saida',
                'as'     => 'admin.manutencao.estoque.saida',
            ]);
            $routes->get('ajuste', [EstoqueController::class, 'ajusteForm'], [
                'filter' => 'permission:estoque.ajuste',
                'as'     => 'admin.manutencao.estoque.ajuste_form',
            ]);
            $routes->post('ajuste', [EstoqueController::class, 'registrarAjuste'], [
                'filter' => 'permission:estoque.ajuste',
                'as'     => 'admin.manutencao.estoque.ajuste',
            ]);
            $routes->get('transferir', [EstoqueController::class, 'transferirForm'], [
                'filter' => 'permission:estoque.transferir',
                'as'     => 'admin.manutencao.estoque.transferir_form',
            ]);
            $routes->post('transferir', [EstoqueController::class, 'transferir'], [
                'filter' => 'permission:estoque.transferir',
                'as'     => 'admin.manutencao.estoque.transferir',
            ]);
            $routes->put('saldos/(:num)/parametros', [EstoqueController::class, 'atualizarParametros'], [
                'filter' => 'permission:estoque.ajuste',
                'as'     => 'admin.manutencao.estoque.parametros',
            ]);
        });
    });
});
