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
use Modules\Manutencao\Entities\Chamado;
use Modules\Manutencao\Services\ChamadoService;
use Modules\Manutencao\Services\EstoqueService;
use Modules\Manutencao\Services\MaquinaService;
use Psr\Log\LoggerInterface;

/**
 * Controller administrativo para gestão de Chamados / Ordens de Serviço de Manutenção.
 */
class ChamadoController extends BaseController
{
    private ChamadoService $chamadoService;
    private MaquinaService $maquinaService;
    private EstoqueService $estoqueService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->chamadoService = new ChamadoService();
        $this->maquinaService = new MaquinaService();
        $this->estoqueService = new EstoqueService();
        $this->empresaService = new EmpresaService();
        $this->tenantService  = new TenantService();
    }

    public function index(): string
    {
        $search           = $this->request->getGet('q');
        $empresaFilter    = $this->request->getGet('empresa_id');
        $unidadeFilter    = $this->request->getGet('unidade_id');
        $statusFilter     = $this->request->getGet('status');
        $prioridadeFilter = $this->request->getGet('prioridade');
        $tipoFilter       = $this->request->getGet('tipo');

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;
        $unidadeId = is_numeric($unidadeFilter) ? (int) $unidadeFilter : null;

        $result = $this->chamadoService->paginate([
            'q'          => is_string($search) ? $search : null,
            'empresa_id' => $empresaId,
            'unidade_id' => $unidadeId,
            'status'     => is_string($statusFilter) ? $statusFilter : null,
            'prioridade' => is_string($prioridadeFilter) ? $prioridadeFilter : null,
            'tipo'       => is_string($tipoFilter) ? $tipoFilter : null,
        ]);

        return view('Modules\Manutencao\Views\chamados\index', [
            'title'             => 'Chamados de Manutenção (OS)',
            'chamados'          => $result['chamados'],
            'pager'             => $result['pager'],
            'empresas'          => $this->empresaService->listForSelect(),
            'unidades'          => $this->maquinaService->listUnidadesForCurrentUser($empresaId),
            'statusOptions'     => Chamado::STATUS_LABELS,
            'prioridadeOptions' => Chamado::PRIORIDADE_LABELS,
            'tipoOptions'       => Chamado::TIPO_LABELS,
            'search'            => is_string($search) ? $search : '',
            'empresaFilter'     => $empresaId,
            'unidadeFilter'     => $unidadeId,
            'statusFilter'      => is_string($statusFilter) ? $statusFilter : '',
            'prioridadeFilter'  => is_string($prioridadeFilter) ? $prioridadeFilter : '',
            'tipoFilter'        => is_string($tipoFilter) ? $tipoFilter : '',
            'isGlobalAdmin'     => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function show(int $id): string|RedirectResponse
    {
        try {
            $detalhes = $this->chamadoService->getDetalhesCompletos($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.chamados.index')))
                ->with('error', $e->getMessage());
        }

        if ($detalhes === null) {
            return redirect()->to(site_url(route_to('admin.manutencao.chamados.index')))
                ->with('error', 'Chamado não encontrado.');
        }

        $chamado = $detalhes['chamado'];

        return view('Modules\Manutencao\Views\chamados\show', [
            'title'               => sprintf('%s — %s', $chamado->protocolo, $chamado->titulo),
            'chamado'             => $chamado,
            'historico'           => $detalhes['historico'],
            'movimentacoesPecas'  => $detalhes['movimentacoes_pecas'],
            'saldosUnidade'       => $this->estoqueService->listSaldosDisponiveisPorUnidade($chamado->empresa_id, $chamado->unidade_id),
            'tecnicos'            => $this->chamadoService->listTecnicosByEmpresa($chamado->empresa_id),
            'statusOptions'       => Chamado::STATUS_LABELS,
            'isGlobalAdmin'       => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function new(): string
    {
        $selectedMaquinaId = $this->request->getGet('maquina_id');
        $empresaId         = $this->tenantService->currentEmpresaId();

        return view('Modules\Manutencao\Views\chamados\create', [
            'title'             => 'Abrir Chamado de Manutenção',
            'maquinas'          => $this->maquinaService->listAtivasForSelect(),
            'tecnicos'          => $empresaId !== null ? $this->chamadoService->listTecnicosByEmpresa($empresaId) : [],
            'tipoOptions'       => Chamado::TIPO_LABELS,
            'prioridadeOptions' => Chamado::PRIORIDADE_LABELS,
            'selectedMaquinaId' => is_numeric($selectedMaquinaId) ? (int) $selectedMaquinaId : null,
        ]);
    }

    public function create(): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $chamado = $this->chamadoService->create($post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.chamados.show', $chamado->id)))
            ->with('success', sprintf('Chamado %s aberto com sucesso.', $chamado->protocolo));
    }

    public function edit(int $id): string|RedirectResponse
    {
        try {
            $chamado = $this->chamadoService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.chamados.index')))
                ->with('error', $e->getMessage());
        }

        if ($chamado === null) {
            return redirect()->to(site_url(route_to('admin.manutencao.chamados.index')))
                ->with('error', 'Chamado não encontrado.');
        }

        if ($chamado->isEncerrado()) {
            return redirect()->to(site_url(route_to('admin.manutencao.chamados.show', $id)))
                ->with('error', 'Chamados encerrados não podem ser editados.');
        }

        return view('Modules\Manutencao\Views\chamados\edit', [
            'title'             => sprintf('Editar Chamado %s', $chamado->protocolo),
            'chamado'           => $chamado,
            'tecnicos'          => $this->chamadoService->listTecnicosByEmpresa($chamado->empresa_id),
            'tipoOptions'       => Chamado::TIPO_LABELS,
            'prioridadeOptions' => Chamado::PRIORIDADE_LABELS,
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->chamadoService->update($id, $post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.chamados.show', $id)))
            ->with('success', 'Chamado atualizado com sucesso.');
    }

    public function status(int $id): RedirectResponse
    {
        $post       = (array) $this->request->getPost();
        $statusList = implode(',', array_keys(Chamado::STATUS_LABELS));

        $rules = [
            'status'           => ['label' => 'Status', 'rules' => "required|in_list[{$statusList}]"],
            'tecnico_id'       => ['label' => 'Técnico', 'rules' => 'permit_empty|is_natural_no_zero'],
            'diagnostico'      => ['label' => 'Diagnóstico', 'rules' => 'permit_empty|max_length[5000]'],
            'solucao_aplicada' => ['label' => 'Solução Aplicada', 'rules' => 'permit_empty|max_length[5000]'],
            'comentario'       => ['label' => 'Comentário', 'rules' => 'permit_empty|max_length[2000]'],
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->chamadoService->atualizarStatus($id, $post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.chamados.show', $id)))
            ->with('success', 'Status do chamado atualizado com sucesso.');
    }

    public function consumirPeca(int $chamadoId): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        $rules = [
            'peca_id'    => ['label' => 'Peça', 'rules' => 'required|is_natural_no_zero'],
            'quantidade' => ['label' => 'Quantidade', 'rules' => 'required'],
            'observacao' => ['label' => 'Observação', 'rules' => 'permit_empty|max_length[1000]'],
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->chamadoService->consumirPeca($chamadoId, $post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.chamados.show', $chamadoId)))
            ->with('success', 'Peça baixada do estoque da unidade e vinculada ao chamado.');
    }

    public function devolverPeca(int $chamadoId, int $movimentacaoId): RedirectResponse
    {
        $quantidade = $this->request->getPost('quantidade');
        $observacao = $this->request->getPost('observacao');

        try {
            $this->chamadoService->devolverPeca(
                $chamadoId,
                $movimentacaoId,
                $quantidade,
                is_string($observacao) ? $observacao : null
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.chamados.show', $chamadoId)))
            ->with('success', 'Peça devolvida ao estoque da unidade com sucesso.');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(bool $isCreate): array
    {
        $tipoList       = implode(',', array_keys(Chamado::TIPO_LABELS));
        $prioridadeList = implode(',', array_keys(Chamado::PRIORIDADE_LABELS));

        $rules = [
            'tipo' => [
                'label' => 'Tipo de Manutenção',
                'rules' => "required|in_list[{$tipoList}]",
            ],
            'prioridade' => [
                'label' => 'Prioridade',
                'rules' => "required|in_list[{$prioridadeList}]",
            ],
            'titulo' => [
                'label' => 'Título',
                'rules' => 'required|min_length[3]|max_length[180]',
            ],
            'descricao_problema' => [
                'label' => 'Descrição do Problema',
                'rules' => 'required|min_length[5]|max_length[5000]',
            ],
            'tecnico_id' => [
                'label' => 'Técnico Responsável',
                'rules' => 'permit_empty|is_natural_no_zero',
            ],
        ];

        if ($isCreate) {
            $rules['maquina_id'] = [
                'label' => 'Máquina',
                'rules' => 'required|is_natural_no_zero|is_not_unique[manutencao_maquinas.id]',
            ];
        }

        return $rules;
    }
}