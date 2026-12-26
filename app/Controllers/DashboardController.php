<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\Company\TenantService;
use App\Services\Dashboard\DashboardService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Empresa\Services\EmpresaService;
use Psr\Log\LoggerInterface;

/**
 * Controller da Dashboard executiva do painel administrativo.
 */
class DashboardController extends BaseController
{
    private DashboardService $dashboardService;
    private TenantService $tenantService;

    /**
     * Inicializa os serviços utilizados pelo controller.
     */
    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->dashboardService = new DashboardService();
        $this->tenantService    = new TenantService();
    }

    /**
     * Renderiza a Dashboard consolidada com KPIs e alertas filtrados pelo tenant e permissões Shield.
     */
    public function index(): string
    {
        $isGlobalAdmin = $this->tenantService->isGlobalAdmin();
        $empresaParam  = $this->request->getGet('empresa_id');
        $empresaFilter = ($isGlobalAdmin && is_numeric($empresaParam) && (int) $empresaParam > 0)
            ? (int) $empresaParam
            : null;
        $forceRefresh  = $this->request->getGet('refresh') === '1';

        $dashboard = $this->dashboardService->getDashboardData($empresaFilter, $forceRefresh);

        $empresas = [];
        if ($isGlobalAdmin && class_exists(EmpresaService::class)) {
            $empresas = (new EmpresaService())->listForSelect();
        }

        $user = auth()->user();

        $permissions = [
            'users'       => $user?->can('users.list') ?? false,
            'usersCreate' => $user?->can('users.create') ?? false,
            'empresas'    => ($user?->can('empresas.list') ?? false) || ($user?->can('company.view') ?? false) || $isGlobalAdmin,
            'clientes'    => $user?->can('clientes.list') ?? false,
            'clientesNew' => $user?->can('clientes.create') ?? false,
            'contratos'   => $user?->can('contratos.list') ?? false,
            'produtos'    => $user?->can('produtos.list') ?? false,
            'orcamentos'  => $user?->can('orcamentos.list') ?? false,
            'orcNew'      => $user?->can('orcamentos.create') ?? false,
            'chamados'    => $user?->can('chamados.list') ?? false,
            'chamadosNew' => $user?->can('chamados.create') ?? false,
            'maquinas'    => $user?->can('maquinas.list') ?? false,
            'estoque'     => $user?->can('estoque.list') ?? false,
        ];

        return view('admin/dashboard', [
            'title'         => 'Dashboard',
            'totalUsers'    => $dashboard['core']['total_users'],
            'dashboard'     => $dashboard,
            'empresas'      => $empresas,
            'empresaFilter' => $empresaFilter,
            'isGlobalAdmin' => $isGlobalAdmin,
            'permissions'   => $permissions,
            'currentUser'   => $user,
        ]);
    }
}