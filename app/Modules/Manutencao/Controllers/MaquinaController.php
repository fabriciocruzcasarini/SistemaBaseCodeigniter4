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
use Modules\Manutencao\Entities\Maquina;
use Modules\Manutencao\Models\ChamadoModel;
use Modules\Manutencao\Services\MaquinaService;
use Psr\Log\LoggerInterface;

/**
 * Controller administrativo para gestão de máquinas e ativos industriais.
 */
class MaquinaController extends BaseController
{
    private MaquinaService $maquinaService;
    private ChamadoModel $chamadoModel;
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->maquinaService = new MaquinaService();
        $this->chamadoModel   = new ChamadoModel();
        $this->empresaService = new EmpresaService();
        $this->tenantService  = new TenantService();
    }

    public function index(): string
    {
        $search            = $this->request->getGet('q');
        $empresaFilter     = $this->request->getGet('empresa_id');
        $unidadeFilter     = $this->request->getGet('unidade_id');
        $statusFilter      = $this->request->getGet('status');
        $criticidadeFilter = $this->request->getGet('criticidade');

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;
        $unidadeId = is_numeric($unidadeFilter) ? (int) $unidadeFilter : null;

        $result = $this->maquinaService->paginate([
            'q'           => is_string($search) ? $search : null,
            'empresa_id'  => $empresaId,
            'unidade_id'  => $unidadeId,
            'status'      => is_string($statusFilter) ? $statusFilter : null,
            'criticidade' => is_string($criticidadeFilter) ? $criticidadeFilter : null,
        ]);

        return view('Modules\Manutencao\Views\maquinas\index', [
            'title'              => 'Máquinas e Ativos',
            'maquinas'           => $result['maquinas'],
            'pager'              => $result['pager'],
            'empresas'           => $this->empresaService->listForSelect(),
            'unidades'           => $this->maquinaService->listUnidadesForCurrentUser($empresaId),
            'statusOptions'      => Maquina::STATUS_LABELS,
            'criticidadeOptions' => Maquina::CRITICIDADE_LABELS,
            'search'             => is_string($search) ? $search : '',
            'empresaFilter'      => $empresaId,
            'unidadeFilter'      => $unidadeId,
            'statusFilter'       => is_string($statusFilter) ? $statusFilter : '',
            'criticidadeFilter'  => is_string($criticidadeFilter) ? $criticidadeFilter : '',
            'isGlobalAdmin'      => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function show(int $id): string|RedirectResponse
    {
        try {
            $maquina = $this->maquinaService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.maquinas.index')))
                ->with('error', $e->getMessage());
        }

        if ($maquina === null) {
            return redirect()->to(site_url(route_to('admin.manutencao.maquinas.index')))
                ->with('error', 'Máquina não encontrada.');
        }

        $chamados = auth()->user()?->can('chamados.list')
            ? $this->chamadoModel->findByMaquina($maquina->empresa_id, $id)
            : [];

        return view('Modules\Manutencao\Views\maquinas\show', [
            'title'         => $maquina->getIdentificacaoCompleta(),
            'maquina'       => $maquina,
            'chamados'      => $chamados,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function new(): string
    {
        $selectedEmpresaId = $this->request->getGet('empresa_id');
        $empresaId         = is_numeric($selectedEmpresaId)
            ? (int) $selectedEmpresaId
            : $this->tenantService->currentEmpresaId();

        return view('Modules\Manutencao\Views\maquinas\create', [
            'title'              => 'Nova Máquina',
            'empresas'           => $this->empresaService->listForSelect(),
            'unidades'           => $this->maquinaService->listUnidadesForCurrentUser($empresaId),
            'statusOptions'      => Maquina::STATUS_LABELS,
            'criticidadeOptions' => Maquina::CRITICIDADE_LABELS,
            'selectedEmpresaId'  => $empresaId,
            'isGlobalAdmin'      => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function create(): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $maquina = $this->maquinaService->create($post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.maquinas.show', $maquina->id)))
            ->with('success', 'Máquina cadastrada com sucesso.');
    }

    public function edit(int $id): string|RedirectResponse
    {
        try {
            $maquina = $this->maquinaService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.maquinas.index')))
                ->with('error', $e->getMessage());
        }

        if ($maquina === null) {
            return redirect()->to(site_url(route_to('admin.manutencao.maquinas.index')))
                ->with('error', 'Máquina não encontrada.');
        }

        return view('Modules\Manutencao\Views\maquinas\edit', [
            'title'              => 'Editar Máquina',
            'maquina'            => $maquina,
            'empresas'           => $this->empresaService->listForSelect(),
            'unidades'           => $this->maquinaService->listUnidadesForCurrentUser($maquina->empresa_id),
            'statusOptions'      => Maquina::STATUS_LABELS,
            'criticidadeOptions' => Maquina::CRITICIDADE_LABELS,
            'isGlobalAdmin'      => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->maquinaService->update($id, $post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.maquinas.show', $id)))
            ->with('success', 'Máquina atualizada com sucesso.');
    }

    public function delete(int $id): RedirectResponse
    {
        try {
            $this->maquinaService->delete($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.maquinas.index')))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.maquinas.index')))
            ->with('success', 'Máquina excluída com sucesso.');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(bool $isCreate): array
    {
        $statusList      = implode(',', array_keys(Maquina::STATUS_LABELS));
        $criticidadeList = implode(',', array_keys(Maquina::CRITICIDADE_LABELS));

        $rules = [
            'unidade_id' => [
                'label' => 'Unidade',
                'rules' => 'required|is_natural_no_zero|is_not_unique[endereco_empresa.id]',
            ],
            'codigo_patrimonio' => [
                'label' => 'Código Patrimonial',
                'rules' => 'required|min_length[2]|max_length[60]',
            ],
            'nome' => [
                'label' => 'Nome da Máquina',
                'rules' => 'required|min_length[2]|max_length[180]',
            ],
            'fabricante' => [
                'label' => 'Fabricante',
                'rules' => 'permit_empty|max_length[120]',
            ],
            'modelo' => [
                'label' => 'Modelo',
                'rules' => 'permit_empty|max_length[120]',
            ],
            'numero_serie' => [
                'label' => 'Número de Série',
                'rules' => 'permit_empty|max_length[100]',
            ],
            'setor_linha' => [
                'label' => 'Setor / Linha',
                'rules' => 'permit_empty|max_length[120]',
            ],
            'criticidade' => [
                'label' => 'Criticidade',
                'rules' => "required|in_list[{$criticidadeList}]",
            ],
            'status' => [
                'label' => 'Status',
                'rules' => "required|in_list[{$statusList}]",
            ],
            'data_aquisicao' => [
                'label' => 'Data de Aquisição',
                'rules' => 'permit_empty|valid_date[Y-m-d]',
            ],
            'observacoes' => [
                'label' => 'Observações',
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