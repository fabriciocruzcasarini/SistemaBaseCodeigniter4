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
use Modules\Manutencao\Entities\EstoqueMovimentacao;
use Modules\Manutencao\Services\EstoqueService;
use Modules\Manutencao\Services\MaquinaService;
use Modules\Manutencao\Services\PecaService;
use Psr\Log\LoggerInterface;

/**
 * Controller administrativo para saldos de estoque por unidade, entradas, saídas, ajustes, transferências e Kardex.
 */
class EstoqueController extends BaseController
{
    private EstoqueService $estoqueService;
    private PecaService $pecaService;
    private MaquinaService $maquinaService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->estoqueService = new EstoqueService();
        $this->pecaService    = new PecaService();
        $this->maquinaService = new MaquinaService();
        $this->empresaService = new EmpresaService();
        $this->tenantService  = new TenantService();
    }

    public function saldos(): string
    {
        $search        = $this->request->getGet('q');
        $empresaFilter = $this->request->getGet('empresa_id');
        $unidadeFilter = $this->request->getGet('unidade_id');
        $abaixoMinimo  = $this->request->getGet('abaixo_minimo') === '1';

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;
        $unidadeId = is_numeric($unidadeFilter) ? (int) $unidadeFilter : null;

        $result = $this->estoqueService->paginateSaldos([
            'q'             => is_string($search) ? $search : null,
            'empresa_id'    => $empresaId,
            'unidade_id'    => $unidadeId,
            'abaixo_minimo' => $abaixoMinimo,
        ]);

        return view('Modules\Manutencao\Views\estoque\saldos', [
            'title'         => 'Posição de Estoque por Unidade',
            'saldos'        => $result['saldos'],
            'pager'         => $result['pager'],
            'empresas'      => $this->empresaService->listForSelect(),
            'unidades'      => $this->maquinaService->listUnidadesForCurrentUser($empresaId),
            'search'        => is_string($search) ? $search : '',
            'empresaFilter' => $empresaId,
            'unidadeFilter' => $unidadeId,
            'abaixoMinimo'  => $abaixoMinimo,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function movimentacoes(): string
    {
        $empresaFilter = $this->request->getGet('empresa_id');
        $unidadeFilter = $this->request->getGet('unidade_id');
        $pecaFilter    = $this->request->getGet('peca_id');
        $tipoFilter    = $this->request->getGet('tipo');
        $dataInicio    = $this->request->getGet('data_inicio');
        $dataFim       = $this->request->getGet('data_fim');

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;
        $unidadeId = is_numeric($unidadeFilter) ? (int) $unidadeFilter : null;
        $pecaId    = is_numeric($pecaFilter) ? (int) $pecaFilter : null;

        $result = $this->estoqueService->paginateMovimentacoes([
            'empresa_id'  => $empresaId,
            'unidade_id'  => $unidadeId,
            'peca_id'     => $pecaId,
            'tipo'        => is_string($tipoFilter) ? $tipoFilter : null,
            'data_inicio' => is_string($dataInicio) ? $dataInicio : null,
            'data_fim'    => is_string($dataFim) ? $dataFim : null,
        ]);

        return view('Modules\Manutencao\Views\estoque\movimentacoes', [
            'title'         => 'Movimentações de Estoque (Kardex)',
            'movimentacoes' => $result['movimentacoes'],
            'pager'         => $result['pager'],
            'empresas'      => $this->empresaService->listForSelect(),
            'unidades'      => $this->maquinaService->listUnidadesForCurrentUser($empresaId),
            'pecas'         => $this->pecaService->listAtivasForSelect($empresaId),
            'tipoOptions'   => EstoqueMovimentacao::TIPO_LABELS,
            'empresaFilter' => $empresaId,
            'unidadeFilter' => $unidadeId,
            'pecaFilter'    => $pecaId,
            'tipoFilter'    => is_string($tipoFilter) ? $tipoFilter : '',
            'dataInicio'    => is_string($dataInicio) ? $dataInicio : '',
            'dataFim'       => is_string($dataFim) ? $dataFim : '',
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function entradaForm(): string
    {
        $selectedUnidadeId = $this->request->getGet('unidade_id');
        $selectedPecaId    = $this->request->getGet('peca_id');

        return view('Modules\Manutencao\Views\estoque\entrada', [
            'title'             => 'Entrada de Estoque',
            'unidades'          => $this->maquinaService->listUnidadesForCurrentUser(),
            'pecas'             => $this->pecaService->listAtivasForSelect(),
            'motivos'           => [
                'compra' => EstoqueMovimentacao::MOTIVO_LABELS['compra'],
                'outro'  => EstoqueMovimentacao::MOTIVO_LABELS['outro'],
            ],
            'selectedUnidadeId' => is_numeric($selectedUnidadeId) ? (int) $selectedUnidadeId : null,
            'selectedPecaId'    => is_numeric($selectedPecaId) ? (int) $selectedPecaId : null,
        ]);
    }

    public function registrarEntrada(): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        $rules = [
            'unidade_id'     => ['label' => 'Unidade', 'rules' => 'required|is_natural_no_zero'],
            'peca_id'        => ['label' => 'Peça', 'rules' => 'required|is_natural_no_zero'],
            'quantidade'     => ['label' => 'Quantidade', 'rules' => 'required'],
            'custo_unitario' => ['label' => 'Custo Unitário', 'rules' => 'permit_empty|max_length[20]'],
            'estoque_minimo' => ['label' => 'Estoque Mínimo', 'rules' => 'permit_empty|max_length[20]'],
            'localizacao'    => ['label' => 'Localização', 'rules' => 'permit_empty|max_length[120]'],
            'documento_ref'  => ['label' => 'Documento / NF', 'rules' => 'permit_empty|max_length[80]'],
            'observacao'     => ['label' => 'Observação', 'rules' => 'permit_empty|max_length[2000]'],
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $mov = $this->estoqueService->registrarEntrada($post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.estoque.saldos')) . '?unidade_id=' . $mov->unidade_id)
            ->with('success', 'Entrada registrada no estoque da unidade com sucesso.');
    }

    public function saidaForm(): string
    {
        $selectedUnidadeId = $this->request->getGet('unidade_id');
        $selectedPecaId    = $this->request->getGet('peca_id');

        return view('Modules\Manutencao\Views\estoque\saida', [
            'title'             => 'Saída Manual de Estoque',
            'unidades'          => $this->maquinaService->listUnidadesForCurrentUser(),
            'pecas'             => $this->pecaService->listAtivasForSelect(),
            'motivos'           => [
                'avaria_perda' => EstoqueMovimentacao::MOTIVO_LABELS['avaria_perda'],
                'outro'        => EstoqueMovimentacao::MOTIVO_LABELS['outro'],
            ],
            'selectedUnidadeId' => is_numeric($selectedUnidadeId) ? (int) $selectedUnidadeId : null,
            'selectedPecaId'    => is_numeric($selectedPecaId) ? (int) $selectedPecaId : null,
        ]);
    }

    public function registrarSaida(): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        $rules = [
            'unidade_id'    => ['label' => 'Unidade', 'rules' => 'required|is_natural_no_zero'],
            'peca_id'       => ['label' => 'Peça', 'rules' => 'required|is_natural_no_zero'],
            'quantidade'    => ['label' => 'Quantidade', 'rules' => 'required'],
            'documento_ref' => ['label' => 'Documento de Referência', 'rules' => 'permit_empty|max_length[80]'],
            'observacao'    => ['label' => 'Observação', 'rules' => 'permit_empty|max_length[2000]'],
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $mov = $this->estoqueService->registrarSaida($post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.estoque.saldos')) . '?unidade_id=' . $mov->unidade_id)
            ->with('success', 'Saída registrada no estoque da unidade com sucesso.');
    }

    public function ajusteForm(): string
    {
        $selectedUnidadeId = $this->request->getGet('unidade_id');
        $selectedPecaId    = $this->request->getGet('peca_id');

        return view('Modules\Manutencao\Views\estoque\ajuste', [
            'title'             => 'Ajuste de Inventário',
            'unidades'          => $this->maquinaService->listUnidadesForCurrentUser(),
            'pecas'             => $this->pecaService->listAtivasForSelect(),
            'selectedUnidadeId' => is_numeric($selectedUnidadeId) ? (int) $selectedUnidadeId : null,
            'selectedPecaId'    => is_numeric($selectedPecaId) ? (int) $selectedPecaId : null,
        ]);
    }

    public function registrarAjuste(): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        $rules = [
            'unidade_id' => ['label' => 'Unidade', 'rules' => 'required|is_natural_no_zero'],
            'peca_id'    => ['label' => 'Peça', 'rules' => 'required|is_natural_no_zero'],
            'tipo'       => ['label' => 'Tipo de Ajuste', 'rules' => 'required|in_list[ajuste_positivo,ajuste_negativo]'],
            'quantidade' => ['label' => 'Quantidade', 'rules' => 'required'],
            'observacao' => ['label' => 'Justificativa', 'rules' => 'required|min_length[3]|max_length[2000]'],
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $mov = $this->estoqueService->registrarAjuste($post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.estoque.saldos')) . '?unidade_id=' . $mov->unidade_id)
            ->with('success', 'Ajuste de inventário registrado com sucesso.');
    }

    public function transferirForm(): string
    {
        $selectedUnidadeId = $this->request->getGet('unidade_id');
        $selectedPecaId    = $this->request->getGet('peca_id');

        return view('Modules\Manutencao\Views\estoque\transferir', [
            'title'             => 'Transferência entre Unidades',
            'unidades'          => $this->maquinaService->listUnidadesForCurrentUser(),
            'pecas'             => $this->pecaService->listAtivasForSelect(),
            'selectedUnidadeId' => is_numeric($selectedUnidadeId) ? (int) $selectedUnidadeId : null,
            'selectedPecaId'    => is_numeric($selectedPecaId) ? (int) $selectedPecaId : null,
        ]);
    }

    public function transferir(): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        $rules = [
            'unidade_origem_id'  => ['label' => 'Unidade de Origem', 'rules' => 'required|is_natural_no_zero'],
            'unidade_destino_id' => ['label' => 'Unidade de Destino', 'rules' => 'required|is_natural_no_zero'],
            'peca_id'            => ['label' => 'Peça', 'rules' => 'required|is_natural_no_zero'],
            'quantidade'         => ['label' => 'Quantidade', 'rules' => 'required'],
            'documento_ref'      => ['label' => 'Documento / Guia', 'rules' => 'permit_empty|max_length[80]'],
            'observacao'         => ['label' => 'Observação', 'rules' => 'permit_empty|max_length[2000]'],
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->estoqueService->transferirEntreUnidades($post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.manutencao.estoque.movimentacoes')))
            ->with('success', 'Transferência entre unidades realizada com sucesso.');
    }

    public function atualizarParametros(int $saldoId): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        $rules = [
            'estoque_minimo' => ['label' => 'Estoque Mínimo', 'rules' => 'required|max_length[20]'],
            'localizacao'    => ['label' => 'Localização', 'rules' => 'permit_empty|max_length[120]'],
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->with('error', 'Verifique os parâmetros informados para o saldo.');
        }

        try {
            $this->estoqueService->atualizarParametrosSaldo($saldoId, $post);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Parâmetros do estoque na unidade atualizados.');
    }
}