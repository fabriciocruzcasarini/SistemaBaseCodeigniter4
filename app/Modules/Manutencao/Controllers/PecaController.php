<?php

declare(strict_types=1);

namespace Modules\Manutencao\Controllers;

use App\Controllers\BaseController;
use App\Services\Company\TenantService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\Empresa\Services\EmpresaService;
use Modules\Manutencao\Entities\Peca;
use Modules\Manutencao\Services\PecaService;
use Psr\Log\LoggerInterface;

/**
 * Controller administrativo para o catálogo corporativo de peças de manutenção.
 */
class PecaController extends BaseController
{
    private PecaService $pecaService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->pecaService    = new PecaService();
        $this->empresaService = new EmpresaService();
        $this->tenantService  = new TenantService();
    }

    public function index(): string
    {
        $search          = $this->request->getGet('q');
        $empresaFilter   = $this->request->getGet('empresa_id');
        $categoriaFilter = $this->request->getGet('categoria');
        $ativoFilter     = $this->request->getGet('ativo');

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;

        $result = $this->pecaService->paginate([
            'q'          => is_string($search) ? $search : null,
            'empresa_id' => $empresaId,
            'categoria'  => is_string($categoriaFilter) ? $categoriaFilter : null,
            'ativo'      => is_string($ativoFilter) ? $ativoFilter : null,
        ]);

        return view('Modules\Manutencao\Views\pecas\index', [
            'title'           => 'Catálogo de Peças',
            'pecas'           => $result['pecas'],
            'pager'           => $result['pager'],
            'empresas'        => $this->empresaService->listForSelect(),
            'search'          => is_string($search) ? $search : '',
            'empresaFilter'   => $empresaId,
            'categoriaFilter' => is_string($categoriaFilter) ? $categoriaFilter : '',
            'ativoFilter'     => is_string($ativoFilter) ? $ativoFilter : '',
            'isGlobalAdmin'   => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function show(int $id): string|RedirectResponse
    {
        try {
            $peca = $this->pecaService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.pecas.index')))
                ->with('error', $e->getMessage());
        }

        if ($peca === null) {
            return redirect()->to(site_url(route_to('admin.manutencao.pecas.index')))
                ->with('error', 'Peça não encontrada.');
        }

        return view('Modules\Manutencao\Views\pecas\show', [
            'title'         => $peca->getIdentificacaoCompleta(),
            'peca'          => $peca,
            'saldos'        => $this->pecaService->listSaldosPorUnidade($id),
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function new(): string
    {
        $selectedEmpresaId = $this->request->getGet('empresa_id');

        return view('Modules\Manutencao\Views\pecas\create', [
            'title'             => 'Nova Peça',
            'empresas'          => $this->empresaService->listForSelect(),
            'unidadesMedida'    => Peca::UNIDADES_MEDIDA,
            'selectedEmpresaId' => is_numeric($selectedEmpresaId)
                ? (int) $selectedEmpresaId
                : $this->tenantService->currentEmpresaId(),
            'isGlobalAdmin'     => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function create(): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $peca = $this->pecaService->create($post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.pecas.show', $peca->id)))
            ->with('success', 'Peça cadastrada no catálogo com sucesso.');
    }

    public function edit(int $id): string|RedirectResponse
    {
        try {
            $peca = $this->pecaService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.pecas.index')))
                ->with('error', $e->getMessage());
        }

        if ($peca === null) {
            return redirect()->to(site_url(route_to('admin.manutencao.pecas.index')))
                ->with('error', 'Peça não encontrada.');
        }

        return view('Modules\Manutencao\Views\pecas\edit', [
            'title'          => 'Editar Peça',
            'peca'           => $peca,
            'empresas'       => $this->empresaService->listForSelect(),
            'unidadesMedida' => Peca::UNIDADES_MEDIDA,
            'isGlobalAdmin'  => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->pecaService->update($id, $post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.pecas.show', $id)))
            ->with('success', 'Peça atualizada com sucesso.');
    }

    public function delete(int $id): RedirectResponse
    {
        try {
            $this->pecaService->delete($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.pecas.index')))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.pecas.index')))
            ->with('success', 'Peça excluída com sucesso.');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(bool $isCreate): array
    {
        $umList = implode(',', array_keys(Peca::UNIDADES_MEDIDA));

        $rules = [
            'codigo_sku' => [
                'label' => 'Código SKU',
                'rules' => 'required|min_length[2]|max_length[60]',
            ],
            'nome' => [
                'label' => 'Nome da Peça',
                'rules' => 'required|min_length[2]|max_length[180]',
            ],
            'categoria' => [
                'label' => 'Categoria',
                'rules' => 'permit_empty|max_length[100]',
            ],
            'unidade_medida' => [
                'label' => 'Unidade de Medida',
                'rules' => "required|in_list[{$umList}]",
            ],
            'descricao' => [
                'label' => 'Descrição',
                'rules' => 'permit_empty|max_length[5000]',
            ],
        ];

        if ($isCreate && $this->tenantService->isGlobalAdmin()) {
            $rules['empresa_id'] = [
                'label' => 'Empresa',
                'rules' => 'required|is_natural_no_zero|is_not_unique[empresas.id]',
            ];
        }

        return $rules;
    }
}