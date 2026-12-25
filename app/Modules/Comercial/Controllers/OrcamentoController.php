<?php

declare(strict_types=1);

namespace Modules\Comercial\Controllers;

use App\Controllers\BaseController;
use App\Services\Company\TenantService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use DomainException;
use Modules\Comercial\Entities\Cliente;
use Modules\Comercial\Entities\Contato;
use Modules\Comercial\Entities\Orcamento;
use Modules\Comercial\Entities\OrcamentoItem;
use Modules\Comercial\Entities\Produto;
use Modules\Comercial\Models\ClienteModel;
use Modules\Comercial\Models\ProdutoModel;
use Modules\Comercial\Services\OrcamentoService;
use Modules\Comercial\Services\ProdutoService;
use Modules\Empresa\Entities\EnderecoEmpresa;
use Modules\Empresa\Models\EnderecoEmpresaModel;
use Modules\Empresa\Services\EmpresaService;
use Psr\Log\LoggerInterface;

/**
 * Controller responsável pelo CRUD, ciclo de vida, duplicação, impressão e endpoints AJAX de Orçamentos.
 */
class OrcamentoController extends BaseController
{
    private OrcamentoService $orcamentoService;
    private ProdutoService $produtoService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;
    private ClienteModel $clienteModel;
    private ProdutoModel $produtoModel;
    private EnderecoEmpresaModel $enderecoModel;

    /**
     * Inicializa os serviços e models do controller.
     */
    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->orcamentoService = new OrcamentoService();
        $this->produtoService   = new ProdutoService();
        $this->empresaService   = new EmpresaService();
        $this->tenantService    = new TenantService();
        $this->clienteModel     = new ClienteModel();
        $this->produtoModel     = new ProdutoModel();
        $this->enderecoModel    = new EnderecoEmpresaModel();
    }

    /**
     * Lista os orçamentos comerciais com KPIs no topo, filtros e paginação.
     */
    public function index(): string
    {
        $search        = $this->request->getGet('q');
        $status        = $this->request->getGet('status');
        $tipoCliente   = $this->request->getGet('tipo_cliente');
        $dataInicio    = $this->request->getGet('data_inicio');
        $dataFim       = $this->request->getGet('data_fim');
        $empresaFilter = $this->request->getGet('empresa_id');

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;

        $result = $this->orcamentoService->paginate([
            'q'            => is_string($search) ? $search : null,
            'status'       => is_string($status) ? $status : null,
            'tipo_cliente' => is_string($tipoCliente) ? $tipoCliente : null,
            'data_inicio'  => is_string($dataInicio) ? $dataInicio : null,
            'data_fim'     => is_string($dataFim) ? $dataFim : null,
            'empresa_id'   => $empresaId,
        ]);

        $kpis = $this->orcamentoService->getKpis($empresaId);

        return view('Modules\Comercial\Views\orcamentos\index', [
            'title'             => 'Orçamentos Comerciais',
            'orcamentos'        => $result['orcamentos'],
            'pager'             => $result['pager'],
            'kpis'              => $kpis,
            'empresas'          => $this->empresaService->listForSelect(),
            'statusOptions'     => Orcamento::STATUS_LABELS,
            'search'            => is_string($search) ? $search : '',
            'statusFilter'      => is_string($status) ? $status : '',
            'tipoClienteFilter' => is_string($tipoCliente) ? $tipoCliente : '',
            'dataInicioFilter'  => is_string($dataInicio) ? $dataInicio : '',
            'dataFimFilter'     => is_string($dataFim) ? $dataFim : '',
            'empresaFilter'     => $empresaId,
            'isGlobalAdmin'     => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Exibe os detalhes completos de um orçamento (destinatário, itens, resumo e ações).
     */
    public function show(int $id): string|RedirectResponse
    {
        try {
            $detalhes = $this->orcamentoService->getDetalhesCompletos($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.orcamentos.index')))
                ->with('error', $e->getMessage());
        }

        if ($detalhes === null) {
            return redirect()->to(site_url(route_to('admin.orcamentos.index')))
                ->with('error', 'Orçamento não encontrado.');
        }

        return view('Modules\Comercial\Views\orcamentos\show', [
            'title'         => 'Orçamento ' . $detalhes['orcamento']->numero_orcamento,
            'orcamento'     => $detalhes['orcamento'],
            'itens'         => $detalhes['itens'],
            'empresa'       => $detalhes['empresa'],
            'unidade'       => $detalhes['unidade'],
            'statusOptions' => Orcamento::STATUS_LABELS,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Renderiza a tela dedicada de proposta comercial otimizada para impressão / PDF.
     */
    public function print(int $id): string|RedirectResponse
    {
        try {
            $detalhes = $this->orcamentoService->getDetalhesCompletos($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.orcamentos.index')))
                ->with('error', $e->getMessage());
        }

        if ($detalhes === null) {
            return redirect()->to(site_url(route_to('admin.orcamentos.index')))
                ->with('error', 'Orçamento não encontrado.');
        }

        return view('Modules\Comercial\Views\orcamentos\print', [
            'title'     => 'Proposta ' . $detalhes['orcamento']->numero_orcamento,
            'orcamento' => $detalhes['orcamento'],
            'itens'     => $detalhes['itens'],
            'empresa'   => $detalhes['empresa'],
            'unidade'   => $detalhes['unidade'],
        ]);
    }

    /**
     * Exibe o formulário de criação de novo orçamento (suporta pré-seleção de ?cliente_id=).
     */
    public function new(): string
    {
        $empresas             = $this->empresaService->listForSelect();
        $requestedEmpresaId   = $this->request->getGet('empresa_id');
        $requestedClienteId   = $this->request->getGet('cliente_id');
        $preselectedCliente   = null;
        $preselectedContatos  = [];
        $resolvedEmpresaId    = null;

        if (is_numeric($requestedClienteId) && (int) $requestedClienteId > 0) {
            /** @var Cliente|null $cliente */
            $cliente = $this->clienteModel->find((int) $requestedClienteId);

            if ($cliente !== null) {
                try {
                    $this->tenantService->assertCanAccessEmpresa($cliente->empresa_id);
                    $preselectedCliente  = $cliente;
                    $resolvedEmpresaId   = $cliente->empresa_id;
                    $preselectedContatos = $this->orcamentoService->listContatosDoCliente((int) $cliente->id);
                } catch (DomainException) {
                    $preselectedCliente = null;
                }
            }
        }

        if ($resolvedEmpresaId === null) {
            if ($this->tenantService->isGlobalAdmin()) {
                if (is_numeric($requestedEmpresaId) && (int) $requestedEmpresaId > 0) {
                    $resolvedEmpresaId = (int) $requestedEmpresaId;
                } elseif (is_numeric(old('empresa_id'))) {
                    $resolvedEmpresaId = (int) old('empresa_id');
                } elseif (! empty($empresas)) {
                    $resolvedEmpresaId = (int) $empresas[0]->id;
                }
            } else {
                $resolvedEmpresaId = $this->tenantService->currentEmpresaId();
            }
        }

        $oldClienteId = old('cliente_id');
        if ($preselectedContatos === [] && is_numeric($oldClienteId) && (int) $oldClienteId > 0) {
            try {
                $preselectedContatos = $this->orcamentoService->listContatosDoCliente((int) $oldClienteId);
            } catch (DomainException) {
                $preselectedContatos = [];
            }
        }

        $recursos = $resolvedEmpresaId !== null && $resolvedEmpresaId > 0
            ? $this->loadCompanyFormResources($resolvedEmpresaId)
            : $this->emptyFormResources();

        return view('Modules\Comercial\Views\orcamentos\create', [
            'title'               => 'Novo Orçamento',
            'empresas'            => $empresas,
            'selectedEmpresaId'   => $resolvedEmpresaId,
            'unidades'            => $recursos['unidades'],
            'clientes'            => $recursos['clientes'],
            'produtos'            => $recursos['produtos'],
            'contatos'            => $preselectedContatos,
            'preselectedCliente'  => $preselectedCliente,
            'numeroSugerido'      => $recursos['numero_sugerido'],
            'dataEmissaoDefault'  => Time::today()->toDateString(),
            'dataValidadeDefault' => Time::today()->addDays(15)->toDateString(),
            'descontoTipos'       => Orcamento::DESCONTO_TIPOS,
            'formDataJson'        => $this->buildFormDataPayload($recursos['clientes'], $recursos['produtos']),
            'isGlobalAdmin'       => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Valida e cria um novo orçamento comercial com seus itens.
     */
    public function create(): RedirectResponse
    {
        $post     = $this->sanitizedPost();
        $rawItems = $this->extractItemsFromPost();

        if (! $this->validateData($post, $this->validationRules(true, $post))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($rawItems === []) {
            return redirect()->back()->withInput()
                ->with('error', 'Adicione pelo menos um produto ou serviço ao orçamento.');
        }

        try {
            $orcamento = $this->orcamentoService->create($post, $rawItems);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.orcamentos.show', $orcamento->id)))
            ->with('success', sprintf('Orçamento %s criado com sucesso.', $orcamento->numero_orcamento));
    }

    /**
     * Exibe o formulário de edição de um orçamento aberto/editável.
     */
    public function edit(int $id): string|RedirectResponse
    {
        try {
            $detalhes = $this->orcamentoService->getDetalhesCompletos($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.orcamentos.index')))
                ->with('error', $e->getMessage());
        }

        if ($detalhes === null) {
            return redirect()->to(site_url(route_to('admin.orcamentos.index')))
                ->with('error', 'Orçamento não encontrado.');
        }

        /** @var Orcamento $orcamento */
        $orcamento = $detalhes['orcamento'];

        if ($orcamento->isBloqueado()) {
            return redirect()->to(site_url(route_to('admin.orcamentos.show', $id)))
                ->with(
                    'error',
                    sprintf(
                        'Orçamentos com status "%s" não podem ser editados. Utilize "Nova Revisão / Duplicar".',
                        $orcamento->getStatusLabel()
                    )
                );
        }

        /** @var list<OrcamentoItem> $itens */
        $itens           = $detalhes['itens'];
        $existingProdIds = array_values(array_unique(array_map(
            static fn (OrcamentoItem $item): int => $item->produto_id,
            $itens
        )));

        $recursos = $this->loadCompanyFormResources(
            $orcamento->empresa_id,
            $orcamento->cliente_id,
            $existingProdIds
        );

        $contatos = [];
        $clienteIdParaContatos = is_numeric(old('cliente_id'))
            ? (int) old('cliente_id')
            : ($orcamento->cliente_id ?? 0);

        if ($clienteIdParaContatos > 0) {
            try {
                $contatos = $this->orcamentoService->listContatosDoCliente($clienteIdParaContatos);
            } catch (DomainException) {
                $contatos = [];
            }
        }

        return view('Modules\Comercial\Views\orcamentos\edit', [
            'title'               => 'Editar Orçamento ' . $orcamento->numero_orcamento,
            'orcamento'           => $orcamento,
            'itens'               => $itens,
            'empresas'            => $this->empresaService->listForSelect(),
            'selectedEmpresaId'   => $orcamento->empresa_id,
            'unidades'            => $recursos['unidades'],
            'clientes'            => $recursos['clientes'],
            'produtos'            => $recursos['produtos'],
            'contatos'            => $contatos,
            'preselectedCliente'  => null,
            'numeroSugerido'      => $orcamento->numero_orcamento,
            'dataEmissaoDefault'  => (string) $orcamento->data_emissao,
            'dataValidadeDefault' => (string) $orcamento->data_validade,
            'descontoTipos'       => Orcamento::DESCONTO_TIPOS,
            'formDataJson'        => $this->buildFormDataPayload($recursos['clientes'], $recursos['produtos']),
            'isGlobalAdmin'       => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Valida e atualiza um orçamento editável e seus itens.
     */
    public function update(int $id): RedirectResponse
    {
        $post     = $this->sanitizedPost();
        $rawItems = $this->extractItemsFromPost();

        if (! $this->validateData($post, $this->validationRules(false, $post))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($rawItems === []) {
            return redirect()->back()->withInput()
                ->with('error', 'Adicione pelo menos um produto ou serviço ao orçamento.');
        }

        try {
            $orcamento = $this->orcamentoService->update($id, $post, $rawItems);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.orcamentos.show', $orcamento->id)))
            ->with('success', sprintf('Orçamento %s atualizado com sucesso.', $orcamento->numero_orcamento));
    }

    /**
     * Altera o status do ciclo de vida do orçamento.
     */
    public function updateStatus(int $id): RedirectResponse
    {
        $novoStatus = trim((string) $this->request->getPost('status'));

        try {
            $orcamento = $this->orcamentoService->alterarStatus($id, $novoStatus);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.orcamentos.show', $id)))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.orcamentos.show', $id)))
            ->with('success', sprintf('Status alterado para "%s".', $orcamento->getStatusLabel()));
    }

    /**
     * Duplica um orçamento (nova revisão ou novo rascunho), redirecionando para edição.
     */
    public function duplicar(int $id): RedirectResponse
    {
        $atualizarPrecos = (bool) $this->request->getPost('atualizar_precos');
        $comoRevisao     = $this->request->getPost('como_revisao') !== '0';

        try {
            $novo = $this->orcamentoService->duplicar($id, $atualizarPrecos, $comoRevisao);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.orcamentos.show', $id)))
                ->with('error', $e->getMessage());
        }

        $redirectRoute = auth()->user()?->can('orcamentos.edit')
            ? route_to('admin.orcamentos.edit', $novo->id)
            : route_to('admin.orcamentos.show', $novo->id);

        return redirect()->to(site_url($redirectRoute))
            ->with(
                'success',
                sprintf('Orçamento %s (Rev. %d) criado em rascunho.', $novo->numero_orcamento, $novo->revisao)
            );
    }

    /**
     * Exclui logicamente (soft delete) um orçamento.
     */
    public function delete(int $id): RedirectResponse
    {
        try {
            $this->orcamentoService->delete($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.orcamentos.index')))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.orcamentos.index')))
            ->with('success', 'Orçamento excluído com sucesso.');
    }

    /**
     * Endpoint JSON interno: retorna dados de contato do cliente e sua lista de contatos ativos.
     */
    public function contatosDoCliente(int $clienteId): ResponseInterface
    {
        if (! $this->canAccessFormEndpoints()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso não autorizado.']);
        }

        try {
            /** @var Cliente|null $cliente */
            $cliente = $this->clienteModel->find($clienteId);

            if ($cliente === null) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Cliente não encontrado.']);
            }

            $this->tenantService->assertCanAccessEmpresa($cliente->empresa_id);
            $contatos = $this->orcamentoService->listContatosDoCliente($clienteId);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(403)->setJSON(['error' => $e->getMessage()]);
        }

        return $this->response->setJSON([
            'cliente' => [
                'id'        => (int) $cliente->id,
                'nome'      => $cliente->getNomeExibicao(),
                'documento' => $cliente->getCnpjFormatado(),
                'email'     => $cliente->email_principal ?? '',
                'telefone'  => $cliente->telefone_principal ?? $cliente->whatsapp ?? '',
            ],
            'contatos' => array_map(static fn (Contato $c): array => [
                'id'           => (int) $c->id,
                'nome'         => (string) $c->nome,
                'cargo'        => (string) ($c->cargo ?? ''),
                'email'        => (string) ($c->email ?? ''),
                'telefone'     => (string) ($c->celular ?? $c->telefone ?? $c->whatsapp ?? ''),
                'is_principal' => (bool) $c->is_principal,
            ], $contatos),
        ]);
    }

    /**
     * Endpoint JSON interno: recarrega unidades, clientes, produtos e número sugerido ao trocar empresa (superadmin).
     */
    public function recursosEmpresa(int $empresaId): ResponseInterface
    {
        if (! $this->canAccessFormEndpoints()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso não autorizado.']);
        }

        try {
            $this->tenantService->assertCanAccessEmpresa($empresaId);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(403)->setJSON(['error' => $e->getMessage()]);
        }

        $recursos = $this->loadCompanyFormResources($empresaId);
        $payload  = $this->buildFormDataPayload($recursos['clientes'], $recursos['produtos']);

        return $this->response->setJSON([
            'numero_sugerido' => $recursos['numero_sugerido'],
            'unidades'        => array_map(static fn (EnderecoEmpresa $u): array => [
                'id'           => (int) $u->id,
                'nome_unidade' => (string) $u->nome_unidade,
                'tipo_label'   => $u->getTipoLabel(),
                'is_principal' => (bool) $u->is_principal,
            ], $recursos['unidades']),
            'clientes' => $payload['clientes'],
            'produtos' => $payload['produtos'],
        ]);
    }

    /**
     * Verifica se o usuário tem permissão para consultar os endpoints auxiliares do formulário.
     */
    private function canAccessFormEndpoints(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->can('orcamentos.create') || $user->can('orcamentos.edit'));
    }

    /**
     * Carrega unidades, clientes, produtos e próximo número pertencentes a uma empresa.
     *
     * @param list<int> $includeProductIds IDs de produtos a manter mesmo se inativos (edição).
     *
     * @return array{
     *     unidades: list<EnderecoEmpresa>,
     *     clientes: list<Cliente>,
     *     produtos: list<Produto>,
     *     numero_sugerido: string
     * }
     */
    private function loadCompanyFormResources(
        int $empresaId,
        ?int $includeClienteId = null,
        array $includeProductIds = []
    ): array {
        /** @var list<EnderecoEmpresa> $unidades */
        $unidades = $this->enderecoModel
            ->where('empresa_id', $empresaId)
            ->where('ativo', 1)
            ->orderBy('is_principal', 'DESC')
            ->orderBy('nome_unidade', 'ASC')
            ->findAll();

        $clienteBuilder = $this->clienteModel->where('empresa_id', $empresaId);
        if ($includeClienteId !== null && $includeClienteId > 0) {
            $clienteBuilder->groupStart()
                ->where('status', 'ativo')
                ->orWhere('id', $includeClienteId)
                ->groupEnd();
        } else {
            $clienteBuilder->where('status', 'ativo');
        }

        /** @var list<Cliente> $clientes */
        $clientes = $clienteBuilder->orderBy('razao_social', 'ASC')->findAll();

        if ($includeProductIds !== []) {
            /** @var list<Produto> $produtos */
            $produtos = $this->produtoModel
                ->where('empresa_id', $empresaId)
                ->groupStart()
                ->where('ativo', 1)
                ->orWhereIn('id', $includeProductIds)
                ->groupEnd()
                ->orderBy('nome', 'ASC')
                ->findAll();
        } else {
            $produtos = $this->produtoService->listAtivosForSelect($empresaId);
        }

        return [
            'unidades'        => $unidades,
            'clientes'        => $clientes,
            'produtos'        => $produtos,
            'numero_sugerido' => $this->orcamentoService->gerarProximoNumero($empresaId),
        ];
    }

    /**
     * Retorna estrutura vazia quando nenhuma empresa está selecionada.
     *
     * @return array{unidades: list<EnderecoEmpresa>, clientes: list<Cliente>, produtos: list<Produto>, numero_sugerido: string}
     */
    private function emptyFormResources(): array
    {
        return [
            'unidades'        => [],
            'clientes'        => [],
            'produtos'        => [],
            'numero_sugerido' => '',
        ];
    }

    /**
     * Serializa clientes e produtos em formato enxuto para consumo pelo Vanilla JS do formulário.
     *
     * @param list<Cliente> $clientes
     * @param list<Produto> $produtos
     *
     * @return array{clientes: list<array<string, mixed>>, produtos: list<array<string, mixed>>}
     */
    private function buildFormDataPayload(array $clientes, array $produtos): array
    {
        return [
            'clientes' => array_map(static fn (Cliente $c): array => [
                'id'        => (int) $c->id,
                'nome'      => $c->getNomeExibicao(),
                'documento' => $c->getCnpjFormatado(),
                'email'     => (string) ($c->email_principal ?? ''),
                'telefone'  => (string) ($c->telefone_principal ?? $c->whatsapp ?? ''),
            ], $clientes),
            'produtos' => array_map(static fn (Produto $p): array => [
                'id'             => (int) $p->id,
                'codigo'         => (string) $p->codigo,
                'nome'           => (string) $p->nome,
                'tipo'           => (string) $p->tipo,
                'unidade_medida' => (string) $p->unidade_medida,
                'preco_venda'    => (float) $p->preco_venda,
                'descricao'      => (string) ($p->descricao ?? ''),
                'ativo'          => (bool) $p->ativo,
            ], $produtos),
        ];
    }

    /**
     * Higieniza campos numéricos e documento antes da validação.
     *
     * @return array<string, mixed>
     */
    private function sanitizedPost(): array
    {
        $post = (array) $this->request->getPost();

        if (isset($post['numero_orcamento']) && is_string($post['numero_orcamento'])) {
            $post['numero_orcamento'] = strtoupper(trim($post['numero_orcamento']));
        }

        if (isset($post['cliente_documento']) && is_string($post['cliente_documento'])) {
            $post['cliente_documento'] = preg_replace('/\D/', '', $post['cliente_documento']) ?? '';
        }

        foreach (['desconto_valor', 'acrescimo_frete'] as $field) {
            if (isset($post[$field]) && is_string($post[$field])) {
                $parsed       = OrcamentoService::parseNumber($post[$field], 2);
                $post[$field] = $parsed !== null ? number_format($parsed, 2, '.', '') : '0.00';
            }
        }

        return $post;
    }

    /**
     * Extrai e normaliza o array de itens enviado pelo formulário dinâmico.
     *
     * @return list<array<string, mixed>>
     */
    private function extractItemsFromPost(): array
    {
        $raw = $this->request->getPost('itens');

        if (! is_array($raw)) {
            return [];
        }

        $itens = [];

        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }

            $produtoId = is_numeric($row['produto_id'] ?? null) ? (int) $row['produto_id'] : 0;

            if ($produtoId <= 0) {
                continue;
            }

            $itens[] = [
                'produto_id'             => $produtoId,
                'descricao_complementar' => is_string($row['descricao_complementar'] ?? null)
                    ? $row['descricao_complementar']
                    : null,
                'quantidade'             => $row['quantidade'] ?? 1,
                'valor_unitario'         => $row['valor_unitario'] ?? null,
                'desconto_tipo'          => is_string($row['desconto_tipo'] ?? null) ? $row['desconto_tipo'] : 'valor',
                'desconto_valor'         => $row['desconto_valor'] ?? 0,
            ];
        }

        return $itens;
    }

    /**
     * Regras de validação dos campos da capa do orçamento.
     *
     * @param array<string, mixed> $post
     *
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(bool $isCreate, array $post): array
    {
        $tipoCliente   = (string) ($post['tipo_cliente'] ?? 'cadastrado');
        $descontoTipos = implode(',', array_keys(Orcamento::DESCONTO_TIPOS));

        $rules = [
            'tipo_cliente' => [
                'label' => 'Tipo de Cliente',
                'rules' => 'required|in_list[cadastrado,avulso]',
            ],
            'numero_orcamento' => [
                'label' => 'Número do Orçamento',
                'rules' => 'permit_empty|max_length[30]',
            ],
            'titulo' => [
                'label' => 'Título / Assunto',
                'rules' => 'required|min_length[3]|max_length[180]',
            ],
            'data_emissao' => [
                'label' => 'Data de Emissão',
                'rules' => 'required|valid_date[Y-m-d]',
            ],
            'data_validade' => [
                'label' => 'Data de Validade',
                'rules' => 'required|valid_date[Y-m-d]',
            ],
            'unidade_id' => [
                'label' => 'Unidade / Filial Emissora',
                'rules' => 'permit_empty|is_natural_no_zero',
            ],
            'cliente_email' => [
                'label' => 'E-mail do Destinatário',
                'rules' => 'permit_empty|valid_email|max_length[150]',
            ],
            'cliente_telefone' => [
                'label' => 'Telefone do Destinatário',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'contato_nome' => [
                'label' => 'Nome do Contato',
                'rules' => 'permit_empty|max_length[150]',
            ],
            'desconto_tipo' => [
                'label' => 'Tipo de Desconto',
                'rules' => "required|in_list[{$descontoTipos}]",
            ],
            'desconto_valor' => [
                'label' => 'Desconto Global',
                'rules' => 'permit_empty|decimal|greater_than_equal_to[0]',
            ],
            'acrescimo_frete' => [
                'label' => 'Acréscimo / Frete',
                'rules' => 'permit_empty|decimal|greater_than_equal_to[0]',
            ],
            'condicao_pagamento' => [
                'label' => 'Condição de Pagamento',
                'rules' => 'permit_empty|max_length[180]',
            ],
            'prazo_entrega' => [
                'label' => 'Prazo de Entrega',
                'rules' => 'permit_empty|max_length[120]',
            ],
            'observacoes_cliente' => [
                'label' => 'Observações para o Cliente',
                'rules' => 'permit_empty|max_length[5000]',
            ],
            'observacoes_internas' => [
                'label' => 'Observações Internas',
                'rules' => 'permit_empty|max_length[5000]',
            ],
        ];

        if ($tipoCliente === 'cadastrado') {
            $rules['cliente_id'] = [
                'label' => 'Cliente Cadastrado',
                'rules' => 'required|is_natural_no_zero',
            ];
            $rules['contato_id'] = [
                'label' => 'Contato do Cliente',
                'rules' => 'permit_empty|is_natural_no_zero',
            ];
        } else {
            $rules['cliente_nome'] = [
                'label' => 'Nome / Razão Social do Cliente',
                'rules' => 'required|min_length[2]|max_length[180]',
            ];
            $rules['cliente_documento'] = [
                'label' => 'CPF / CNPJ',
                'rules' => 'permit_empty|valid_cpf_or_cnpj',
            ];
        }

        if ($isCreate && $this->tenantService->isGlobalAdmin()) {
            $rules['empresa_id'] = [
                'label' => 'Empresa',
                'rules' => 'required|is_natural_no_zero|is_not_unique[empresas.id]',
            ];
        }

        return $rules;
    }
}