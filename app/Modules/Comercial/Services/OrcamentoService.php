<?php

declare(strict_types=1);

namespace Modules\Comercial\Services;

use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use CodeIgniter\Pager\Pager;
use DomainException;
use Modules\Comercial\Entities\Cliente;
use Modules\Comercial\Entities\Contato;
use Modules\Comercial\Entities\Orcamento;
use Modules\Comercial\Entities\OrcamentoItem;
use Modules\Comercial\Entities\Produto;
use Modules\Comercial\Models\ClienteModel;
use Modules\Comercial\Models\ContatoModel;
use Modules\Comercial\Models\ContratoModel;
use Modules\Comercial\Models\OrcamentoItemModel;
use Modules\Comercial\Models\OrcamentoModel;
use Modules\Comercial\Models\ProdutoModel;
use Modules\Empresa\Entities\Empresa;
use Modules\Empresa\Entities\EnderecoEmpresa;
use Modules\Empresa\Models\EmpresaModel;
use Modules\Empresa\Models\EnderecoEmpresaModel;
use Modules\Empresa\Services\EmpresaService;

/**
 * Serviço de regras de negócio para gestão completa de Orçamentos Comerciais.
 */
class OrcamentoService
{
    private OrcamentoModel $orcamentoModel;
    private OrcamentoItemModel $itemModel;
    private ProdutoModel $produtoModel;
    private ClienteModel $clienteModel;
    private ContatoModel $contatoModel;
    private ContratoModel $contratoModel;
    private EmpresaModel $empresaModel;
    private EnderecoEmpresaModel $enderecoModel;
    private EmpresaService $empresaService;
    private TenantService $tenantService;
    private BaseConnection $db;

    public function __construct(
        ?OrcamentoModel $orcamentoModel = null,
        ?OrcamentoItemModel $itemModel = null,
        ?ProdutoModel $produtoModel = null,
        ?ClienteModel $clienteModel = null,
        ?ContatoModel $contatoModel = null,
        ?ContratoModel $contratoModel = null,
        ?EmpresaModel $empresaModel = null,
        ?EnderecoEmpresaModel $enderecoModel = null,
        ?EmpresaService $empresaService = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->orcamentoModel = $orcamentoModel ?? new OrcamentoModel();
        $this->itemModel      = $itemModel ?? new OrcamentoItemModel();
        $this->produtoModel   = $produtoModel ?? new ProdutoModel();
        $this->clienteModel   = $clienteModel ?? new ClienteModel();
        $this->contatoModel   = $contatoModel ?? new ContatoModel();
        $this->contratoModel  = $contratoModel ?? new ContratoModel();
        $this->empresaModel   = $empresaModel ?? new EmpresaModel();
        $this->enderecoModel  = $enderecoModel ?? new EnderecoEmpresaModel();
        $this->empresaService = $empresaService ?? new EmpresaService();
        $this->tenantService  = $tenantService ?? new TenantService();
        $this->db             = $db ?? db_connect();
    }

    /**
     * Lista orçamentos paginados respeitando isolamento multi-empresa e filtros.
     *
     * @param array{
     *     q?: string|null,
     *     empresa_id?: int|null,
     *     status?: string|null,
     *     tipo_cliente?: string|null,
     *     cliente_id?: int|null,
     *     data_inicio?: string|null,
     *     data_fim?: string|null
     * } $filters
     *
     * @return array{orcamentos: list<Orcamento>, pager: Pager}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $builder = $this->orcamentoModel
            ->select(
                'comercial_orcamentos.*, empresas.nome_fantasia AS empresa_nome, '
                . 'users.username AS vendedor_username, '
                . '(SELECT COUNT(*) FROM comercial_orcamento_itens i '
                . 'WHERE i.orcamento_id = comercial_orcamentos.id AND i.deleted_at IS NULL) AS total_itens'
            )
            ->join('empresas', 'empresas.id = comercial_orcamentos.empresa_id', 'inner')
            ->join('users', 'users.id = comercial_orcamentos.vendedor_id', 'left');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('comercial_orcamentos.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif (! empty($filters['empresa_id']) && (int) $filters['empresa_id'] > 0) {
            $builder->where('comercial_orcamentos.empresa_id', (int) $filters['empresa_id']);
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && array_key_exists($status, Orcamento::STATUS_LABELS)) {
            $builder->where('comercial_orcamentos.status', $status);
        }

        $tipoCliente = trim((string) ($filters['tipo_cliente'] ?? ''));
        if ($tipoCliente === 'cadastrado') {
            $builder->where('comercial_orcamentos.cliente_id IS NOT NULL', null, false);
        } elseif ($tipoCliente === 'avulso') {
            $builder->where('comercial_orcamentos.cliente_id IS NULL', null, false);
        }

        if (! empty($filters['cliente_id']) && (int) $filters['cliente_id'] > 0) {
            $builder->where('comercial_orcamentos.cliente_id', (int) $filters['cliente_id']);
        }

        $dataInicio = trim((string) ($filters['data_inicio'] ?? ''));
        if ($dataInicio !== '') {
            $builder->where('comercial_orcamentos.data_emissao >=', $dataInicio);
        }

        $dataFim = trim((string) ($filters['data_fim'] ?? ''));
        if ($dataFim !== '') {
            $builder->where('comercial_orcamentos.data_emissao <=', $dataFim);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $digits = preg_replace('/\D/', '', $search) ?? '';

            $builder->groupStart()
                ->like('comercial_orcamentos.numero_orcamento', $search)
                ->orLike('comercial_orcamentos.titulo', $search)
                ->orLike('comercial_orcamentos.cliente_nome', $search);

            if ($digits !== '') {
                $builder->orLike('comercial_orcamentos.cliente_documento', $digits);
            }

            $builder->groupEnd();
        }

        return [
            'orcamentos' => $builder
                ->orderBy('comercial_orcamentos.data_emissao', 'DESC')
                ->orderBy('comercial_orcamentos.id', 'DESC')
                ->paginate($perPage),
            'pager' => $this->orcamentoModel->pager,
        ];
    }

    /**
     * Calcula os indicadores (KPIs) exibidos no topo da listagem de orçamentos.
     *
     * @return array{
     *     em_aberto: int,
     *     aprovados_mes: int,
     *     valor_em_negociacao: float,
     *     vencidos: int
     * }
     */
    public function getKpis(?int $requestedEmpresaId = null): array
    {
        $scopedEmpresaId = $this->resolveScopedEmpresaId($requestedEmpresaId);
        $hoje            = Time::today()->toDateString();
        $inicioMes       = Time::today()->setDay(1)->toDateString();

        // 1. Orçamentos em aberto (rascunho, enviado, em_negociacao)
        $abertosBuilder = $this->db->table('comercial_orcamentos')
            ->select('COUNT(*) AS total, COALESCE(SUM(valor_total), 0) AS soma')
            ->where('deleted_at', null)
            ->whereIn('status', Orcamento::STATUS_ABERTOS);
        if ($scopedEmpresaId !== null) {
            $abertosBuilder->where('empresa_id', $scopedEmpresaId);
        }
        $abertosRow = $abertosBuilder->get()->getRowArray();

        // 2. Aprovados no mês corrente
        $aprovadosBuilder = $this->db->table('comercial_orcamentos')
            ->where('deleted_at', null)
            ->where('status', 'aprovado')
            ->where('data_emissao >=', $inicioMes);
        if ($scopedEmpresaId !== null) {
            $aprovadosBuilder->where('empresa_id', $scopedEmpresaId);
        }
        $aprovadosMes = (int) $aprovadosBuilder->countAllResults();

        // 3. Em aberto com validade vencida
        $vencidosBuilder = $this->db->table('comercial_orcamentos')
            ->where('deleted_at', null)
            ->whereIn('status', Orcamento::STATUS_ABERTOS)
            ->where('data_validade <', $hoje);
        if ($scopedEmpresaId !== null) {
            $vencidosBuilder->where('empresa_id', $scopedEmpresaId);
        }
        $vencidos = (int) $vencidosBuilder->countAllResults();

        return [
            'em_aberto'           => (int) ($abertosRow['total'] ?? 0),
            'aprovados_mes'       => $aprovadosMes,
            'valor_em_negociacao' => round((float) ($abertosRow['soma'] ?? 0.0), 2),
            'vencidos'            => $vencidos,
        ];
    }

    /**
     * Busca um orçamento por ID validando acesso multi-empresa.
     */
    public function findForCurrentUser(int $id): ?Orcamento
    {
        /** @var Orcamento|null $orcamento */
        $orcamento = $this->orcamentoModel
            ->select(
                'comercial_orcamentos.*, empresas.nome_fantasia AS empresa_nome, '
                . 'endereco_empresa.nome_unidade AS unidade_nome, '
                . 'users.username AS vendedor_username, '
                . 'cliente_contratos.numero_contrato AS contrato_gerado_numero'
            )
            ->join('empresas', 'empresas.id = comercial_orcamentos.empresa_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = comercial_orcamentos.unidade_id', 'left')
            ->join('users', 'users.id = comercial_orcamentos.vendedor_id', 'left')
            ->join('cliente_contratos', 'cliente_contratos.id = comercial_orcamentos.contrato_gerado_id', 'left')
            ->find($id);

        if ($orcamento === null) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($orcamento->empresa_id);

        return $orcamento;
    }

    /**
     * Carrega orçamento, itens ordenados e contexto institucional (empresa + unidade) para visualização/impressão.
     *
     * @return array{
     *     orcamento: Orcamento,
     *     itens: list<OrcamentoItem>,
     *     empresa: Empresa|null,
     *     unidade: EnderecoEmpresa|null
     * }|null
     */
    public function getDetalhesCompletos(int $id): ?array
    {
        $orcamento = $this->findForCurrentUser($id);

        if ($orcamento === null) {
            return null;
        }

        $itens               = $this->itemModel->findByOrcamento($orcamento->empresa_id, $id);
        [$empresa, $unidade] = $this->resolveContextoInstitucional($orcamento->empresa_id, $orcamento->unidade_id);

        return [
            'orcamento' => $orcamento,
            'itens'     => $itens,
            'empresa'   => $empresa,
            'unidade'   => $unidade,
        ];
    }

    /**
     * Lista os orçamentos vinculados a um cliente (usado na aba Orçamentos do Hub do Cliente).
     *
     * @return list<Orcamento>
     */
    public function listByCliente(int $clienteId): array
    {
        /** @var Cliente|null $cliente */
        $cliente = $this->clienteModel->find($clienteId);

        if ($cliente === null) {
            return [];
        }

        $this->tenantService->assertCanAccessEmpresa($cliente->empresa_id);

        return $this->orcamentoModel->findByCliente($cliente->empresa_id, $clienteId);
    }

    /**
     * Lista contatos ativos de um cliente validando o isolamento de tenant (endpoint AJAX do formulário).
     *
     * @return list<Contato>
     */
    public function listContatosDoCliente(int $clienteId): array
    {
        /** @var Cliente|null $cliente */
        $cliente = $this->clienteModel->find($clienteId);

        if ($cliente === null) {
            throw new DomainException('Cliente não encontrado.');
        }

        $this->tenantService->assertCanAccessEmpresa($cliente->empresa_id);

        return $this->contatoModel
            ->where('empresa_id', $cliente->empresa_id)
            ->where('cliente_id', $clienteId)
            ->where('ativo', 1)
            ->orderBy('is_principal', 'DESC')
            ->orderBy('nome', 'ASC')
            ->findAll();
    }

    /**
     * Gera o próximo número sequencial de orçamento no formato `ORC-YYYY-0001`.
     */
    public function gerarProximoNumero(int $empresaId, ?int $ano = null): string
    {
        $anoRef = $ano ?? (int) Time::now()->format('Y');
        $seq    = $this->orcamentoModel->getMaiorSequencialNoAno($empresaId, $anoRef) + 1;

        do {
            $candidato = sprintf('ORC-%04d-%04d', $anoRef, $seq);
            $seq++;
        } while ($this->orcamentoModel->existsNumeroNaEmpresa($empresaId, $candidato));

        return $candidato;
    }

    /**
     * Cria um novo orçamento com seus itens em transação atômica e recálculo integral no servidor.
     *
     * @param array<string, mixed>              $data
     * @param list<array<string, mixed>>        $rawItems
     */
    public function create(array $data, array $rawItems): Orcamento
    {
        $requestedEmpresaId = isset($data['empresa_id']) && $data['empresa_id'] !== ''
            ? (int) $data['empresa_id']
            : null;

        $empresaId = $this->tenantService->resolveEmpresaIdForWrite($requestedEmpresaId);

        if ($this->empresaModel->find($empresaId) === null) {
            throw new DomainException('A empresa selecionada não existe.');
        }

        $unidadeId    = $this->resolveUnidadeId($empresaId, $data['unidade_id'] ?? null);
        $destinatario = $this->resolveDestinatario($empresaId, $data);
        $itensCalc    = $this->processAndCalculateItems($empresaId, $rawItems);
        $totais       = $this->calculateHeaderTotals($itensCalc['subtotal'], $data);

        $dataEmissao  = $this->resolveDate($data['data_emissao'] ?? null, Time::today()->toDateString());
        $dataValidade = $this->resolveDate($data['data_validade'] ?? null, Time::today()->addDays(15)->toDateString());

        if ($dataValidade < $dataEmissao) {
            throw new DomainException('A data de validade não pode ser anterior à data de emissão.');
        }

        $status = (string) ($data['status'] ?? 'rascunho');
        if (! in_array($status, ['rascunho', 'enviado', 'em_negociacao'], true)) {
            $status = 'rascunho';
        }

        $anoEmissao      = (int) substr($dataEmissao, 0, 4);
        $numeroInformado = strtoupper(trim((string) ($data['numero_orcamento'] ?? '')));

        $this->db->transException(true)->transStart();

        $numero = $numeroInformado !== ''
            ? $numeroInformado
            : $this->gerarProximoNumero($empresaId, $anoEmissao > 2000 ? $anoEmissao : null);

        if ($this->orcamentoModel->existsNumeroNaEmpresa($empresaId, $numero)) {
            throw new DomainException(
                sprintf('Já existe um orçamento cadastrado com o número "%s" nesta empresa.', $numero)
            );
        }

        $payload = [
            'empresa_id'           => $empresaId,
            'unidade_id'           => $unidadeId,
            'cliente_id'           => $destinatario['cliente_id'],
            'contato_id'           => $destinatario['contato_id'],
            'vendedor_id'          => $this->tenantService->currentUser()?->id,
            'numero_orcamento'     => $numero,
            'revisao'              => 1,
            'titulo'               => trim((string) ($data['titulo'] ?? '')),
            'data_emissao'         => $dataEmissao,
            'data_validade'        => $dataValidade,
            'cliente_nome'         => $destinatario['cliente_nome'],
            'cliente_documento'    => $destinatario['cliente_documento'],
            'cliente_email'        => $destinatario['cliente_email'],
            'cliente_telefone'     => $destinatario['cliente_telefone'],
            'contato_nome'         => $destinatario['contato_nome'],
            'subtotal_itens'       => $totais['subtotal_itens'],
            'desconto_tipo'        => $totais['desconto_tipo'],
            'desconto_valor'       => $totais['desconto_valor'],
            'acrescimo_frete'      => $totais['acrescimo_frete'],
            'valor_total'          => $totais['valor_total'],
            'condicao_pagamento'   => $this->nullIfEmpty($data['condicao_pagamento'] ?? null),
            'prazo_entrega'        => $this->nullIfEmpty($data['prazo_entrega'] ?? null),
            'observacoes_cliente'  => $this->nullIfEmpty($data['observacoes_cliente'] ?? null),
            'observacoes_internas' => $this->nullIfEmpty($data['observacoes_internas'] ?? null),
            'status'               => $status,
        ];

        $orcamento = new Orcamento($payload);
        $this->orcamentoModel->insert($orcamento);
        $orcamentoId = (int) $this->orcamentoModel->getInsertID();

        foreach ($itensCalc['itens'] as $itemPayload) {
            $itemPayload['orcamento_id'] = $orcamentoId;
            $this->itemModel->insert(new OrcamentoItem($itemPayload));
        }

        $this->db->transComplete();

        /** @var Orcamento $created */
        $created = $this->findForCurrentUser($orcamentoId);

        return $created;
    }

    /**
     * Atualiza um orçamento editável e substitui seus itens atomicamente dentro de transação.
     *
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $rawItems
     */
    public function update(int $id, array $data, array $rawItems): Orcamento
    {
        $orcamento = $this->findForCurrentUser($id);

        if ($orcamento === null) {
            throw new DomainException('Orçamento não encontrado.');
        }

        if ($orcamento->isBloqueado()) {
            throw new DomainException(
                sprintf(
                    'Orçamentos com status "%s" não podem ser editados. Utilize "Nova Revisão / Duplicar".',
                    $orcamento->getStatusLabel()
                )
            );
        }

        $empresaId = $orcamento->empresa_id;

        // Permite manter produtos já presentes no orçamento mesmo se inativados posteriormente
        $itensAtuais       = $this->itemModel->findByOrcamento($empresaId, $id);
        $existingProdIds   = array_values(array_unique(array_map(
            static fn (OrcamentoItem $item): int => $item->produto_id,
            $itensAtuais
        )));

        $unidadeId    = $this->resolveUnidadeId($empresaId, $data['unidade_id'] ?? null);
        $destinatario = $this->resolveDestinatario($empresaId, $data);
        $itensCalc    = $this->processAndCalculateItems($empresaId, $rawItems, $existingProdIds);
        $totais       = $this->calculateHeaderTotals($itensCalc['subtotal'], $data);

        $dataEmissao  = $this->resolveDate($data['data_emissao'] ?? null, (string) $orcamento->data_emissao);
        $dataValidade = $this->resolveDate($data['data_validade'] ?? null, (string) $orcamento->data_validade);

        if ($dataValidade < $dataEmissao) {
            throw new DomainException('A data de validade não pode ser anterior à data de emissão.');
        }

        $numero = strtoupper(trim((string) ($data['numero_orcamento'] ?? $orcamento->numero_orcamento)));
        if ($numero === '') {
            $numero = (string) $orcamento->numero_orcamento;
        }

        if ($this->orcamentoModel->existsNumeroNaEmpresa($empresaId, $numero, $id)) {
            throw new DomainException(
                sprintf('Já existe outro orçamento cadastrado com o número "%s" nesta empresa.', $numero)
            );
        }

        $payload = [
            'unidade_id'           => $unidadeId,
            'cliente_id'           => $destinatario['cliente_id'],
            'contato_id'           => $destinatario['contato_id'],
            'numero_orcamento'     => $numero,
            'titulo'               => trim((string) ($data['titulo'] ?? '')),
            'data_emissao'         => $dataEmissao,
            'data_validade'        => $dataValidade,
            'cliente_nome'         => $destinatario['cliente_nome'],
            'cliente_documento'    => $destinatario['cliente_documento'],
            'cliente_email'        => $destinatario['cliente_email'],
            'cliente_telefone'     => $destinatario['cliente_telefone'],
            'contato_nome'         => $destinatario['contato_nome'],
            'subtotal_itens'       => $totais['subtotal_itens'],
            'desconto_tipo'        => $totais['desconto_tipo'],
            'desconto_valor'       => $totais['desconto_valor'],
            'acrescimo_frete'      => $totais['acrescimo_frete'],
            'valor_total'          => $totais['valor_total'],
            'condicao_pagamento'   => $this->nullIfEmpty($data['condicao_pagamento'] ?? null),
            'prazo_entrega'        => $this->nullIfEmpty($data['prazo_entrega'] ?? null),
            'observacoes_cliente'  => $this->nullIfEmpty($data['observacoes_cliente'] ?? null),
            'observacoes_internas' => $this->nullIfEmpty($data['observacoes_internas'] ?? null),
        ];

        $this->db->transException(true)->transStart();

        $orcamento->fill($payload);
        $this->orcamentoModel->save($orcamento);

        $this->itemModel->purgeByOrcamento($empresaId, $id);

        foreach ($itensCalc['itens'] as $itemPayload) {
            $itemPayload['orcamento_id'] = $id;
            $this->itemModel->insert(new OrcamentoItem($itemPayload));
        }

        $this->db->transComplete();

        /** @var Orcamento $updated */
        $updated = $this->findForCurrentUser($id);

        return $updated;
    }

    /**
     * Altera o status do ciclo de vida do orçamento validando integridade de contratos gerados.
     */
    public function alterarStatus(int $id, string $novoStatus): Orcamento
    {
        $orcamento = $this->findForCurrentUser($id);

        if ($orcamento === null) {
            throw new DomainException('Orçamento não encontrado.');
        }

        if (! array_key_exists($novoStatus, Orcamento::STATUS_LABELS)) {
            throw new DomainException('Status de orçamento inválido.');
        }

        if ($orcamento->contrato_gerado_id !== null && $novoStatus !== 'aprovado') {
            throw new DomainException(
                'Este orçamento já originou um contrato e deve permanecer com status "Aprovado".'
            );
        }

        $orcamento->status = $novoStatus;
        $this->orcamentoModel->save($orcamento);

        /** @var Orcamento $updated */
        $updated = $this->findForCurrentUser($id);

        return $updated;
    }

    /**
     * Duplica um orçamento (como nova revisão ou novo orçamento em rascunho),
     * permitindo opcionalmente atualizar os preços unitários com base no catálogo atual.
     */
    public function duplicar(int $id, bool $atualizarPrecos = false, bool $comoRevisao = true): Orcamento
    {
        $origem = $this->findForCurrentUser($id);

        if ($origem === null) {
            throw new DomainException('Orçamento de origem não encontrado.');
        }

        $empresaId   = $origem->empresa_id;
        $itensOrigem = $this->itemModel->findByOrcamento($empresaId, $id);

        if ($itensOrigem === []) {
            throw new DomainException('Não é possível duplicar um orçamento sem itens.');
        }

        $hoje          = Time::today()->toDateString();
        $novaValidade  = Time::today()->addDays(15)->toDateString();
        $revisao       = $comoRevisao ? ((int) $origem->revisao + 1) : 1;
        $rawItensClone = [];

        foreach ($itensOrigem as $item) {
            $valorUnitario = (float) $item->valor_unitario;

            if ($atualizarPrecos) {
                /** @var Produto|null $prodAtual */
                $prodAtual = $this->produtoModel
                    ->where('empresa_id', $empresaId)
                    ->find($item->produto_id);

                if ($prodAtual !== null) {
                    $valorUnitario = (float) $prodAtual->preco_venda;
                }
            }

            $rawItensClone[] = [
                'produto_id'             => $item->produto_id,
                'descricao_complementar' => $item->descricao_complementar,
                'quantidade'             => $item->quantidade,
                'valor_unitario'         => $valorUnitario,
                'desconto_tipo'          => $item->desconto_tipo,
                'desconto_valor'         => $item->desconto_valor,
            ];
        }

        $existingProdIds = array_values(array_unique(array_map(
            static fn (OrcamentoItem $i): int => $i->produto_id,
            $itensOrigem
        )));

        $itensCalc = $this->processAndCalculateItems($empresaId, $rawItensClone, $existingProdIds);
        $totais    = $this->calculateHeaderTotals($itensCalc['subtotal'], [
            'desconto_tipo'   => $origem->desconto_tipo,
            'desconto_valor'  => $origem->desconto_valor,
            'acrescimo_frete' => $origem->acrescimo_frete,
        ]);

        $this->db->transException(true)->transStart();

        $novoNumero = $this->gerarProximoNumero($empresaId);

        $novo = new Orcamento([
            'empresa_id'           => $empresaId,
            'unidade_id'           => $origem->unidade_id,
            'cliente_id'           => $origem->cliente_id,
            'contato_id'           => $origem->contato_id,
            'vendedor_id'          => $this->tenantService->currentUser()?->id ?? $origem->vendedor_id,
            'numero_orcamento'     => $novoNumero,
            'revisao'              => $revisao,
            'titulo'               => $origem->titulo,
            'data_emissao'         => $hoje,
            'data_validade'        => $novaValidade,
            'cliente_nome'         => $origem->cliente_nome,
            'cliente_documento'    => $origem->cliente_documento,
            'cliente_email'        => $origem->cliente_email,
            'cliente_telefone'     => $origem->cliente_telefone,
            'contato_nome'         => $origem->contato_nome,
            'subtotal_itens'       => $totais['subtotal_itens'],
            'desconto_tipo'        => $totais['desconto_tipo'],
            'desconto_valor'       => $totais['desconto_valor'],
            'acrescimo_frete'      => $totais['acrescimo_frete'],
            'valor_total'          => $totais['valor_total'],
            'condicao_pagamento'   => $origem->condicao_pagamento,
            'prazo_entrega'        => $origem->prazo_entrega,
            'observacoes_cliente'  => $origem->observacoes_cliente,
            'observacoes_internas' => $origem->observacoes_internas,
            'status'               => 'rascunho',
        ]);

        $this->orcamentoModel->insert($novo);
        $novoId = (int) $this->orcamentoModel->getInsertID();

        foreach ($itensCalc['itens'] as $itemPayload) {
            $itemPayload['orcamento_id'] = $novoId;
            $this->itemModel->insert(new OrcamentoItem($itemPayload));
        }

        $this->db->transComplete();

        /** @var Orcamento $created */
        $created = $this->findForCurrentUser($novoId);

        return $created;
    }

    /**
     * Vincula um orçamento de cliente não cadastrado a um cliente recém-cadastrado (mesmo tenant).
     */
    public function vincularCliente(int $orcamentoId, int $clienteId): Orcamento
    {
        $orcamento = $this->findForCurrentUser($orcamentoId);

        if ($orcamento === null) {
            throw new DomainException('Orçamento não encontrado.');
        }

        /** @var Cliente|null $cliente */
        $cliente = $this->clienteModel
            ->where('empresa_id', $orcamento->empresa_id)
            ->find($clienteId);

        if ($cliente === null) {
            throw new DomainException('Cliente não encontrado nesta empresa.');
        }

        $orcamento->fill([
            'cliente_id'        => $cliente->id,
            'cliente_nome'      => $cliente->getNomeExibicao(),
            'cliente_documento' => $cliente->cnpj,
            'cliente_email'     => $cliente->email_principal ?? $orcamento->cliente_email,
            'cliente_telefone'  => $cliente->telefone_principal ?? $cliente->whatsapp ?? $orcamento->cliente_telefone,
        ]);

        $this->orcamentoModel->save($orcamento);

        /** @var Orcamento $updated */
        $updated = $this->findForCurrentUser($orcamentoId);

        return $updated;
    }

    /**
     * Registra o contrato gerado a partir de um orçamento aprovado.
     */
    public function vincularContratoGerado(int $orcamentoId, int $contratoId): Orcamento
    {
        $orcamento = $this->findForCurrentUser($orcamentoId);

        if ($orcamento === null) {
            throw new DomainException('Orçamento não encontrado.');
        }

        $contrato = $this->contratoModel
            ->where('empresa_id', $orcamento->empresa_id)
            ->find($contratoId);

        if ($contrato === null) {
            throw new DomainException('Contrato não encontrado nesta empresa.');
        }

        $orcamento->contrato_gerado_id = $contratoId;
        $this->orcamentoModel->save($orcamento);

        /** @var Orcamento $updated */
        $updated = $this->findForCurrentUser($orcamentoId);

        return $updated;
    }

    /**
     * Exclui logicamente (soft delete) um orçamento, impedindo remoção se já gerou contrato.
     */
    public function delete(int $id): void
    {
        $orcamento = $this->findForCurrentUser($id);

        if ($orcamento === null) {
            throw new DomainException('Orçamento não encontrado.');
        }

        if ($orcamento->contrato_gerado_id !== null) {
            throw new DomainException(
                'Não é possível excluir um orçamento que já originou um contrato vinculado.'
            );
        }

        $this->orcamentoModel->delete($id);
    }

    /**
     * Converte strings numéricas brasileiras ('1.250,50') ou decimais ('1250.50') para float.
     */
    public static function parseNumber(mixed $value, int $scale = 2): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return round((float) $value, $scale);
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        $clean = preg_replace('/[^\d,.\-]/', '', $raw) ?? '';

        if ($clean === '') {
            return null;
        }

        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        if (! is_numeric($clean)) {
            return null;
        }

        return round((float) $clean, $scale);
    }

    /**
     * Valida e resolve a unidade emissora (sede/filial) pertencente à mesma empresa.
     */
    private function resolveUnidadeId(int $empresaId, mixed $rawUnidadeId): ?int
    {
        $unidadeId = is_numeric($rawUnidadeId) ? (int) $rawUnidadeId : 0;

        if ($unidadeId <= 0) {
            $principal = $this->enderecoModel->findPrincipalByEmpresa($empresaId);

            return $principal?->id;
        }

        $unidade = $this->enderecoModel
            ->where('id', $unidadeId)
            ->where('empresa_id', $empresaId)
            ->first();

        if ($unidade === null) {
            throw new DomainException('A unidade/filial selecionada não pertence à empresa informada.');
        }

        return $unidadeId;
    }

    /**
     * Resolve o snapshot do destinatário (cliente cadastrado ou prospecto não cadastrado).
     *
     * @param array<string, mixed> $data
     *
     * @return array{
     *     cliente_id: int|null,
     *     contato_id: int|null,
     *     cliente_nome: string,
     *     cliente_documento: string|null,
     *     cliente_email: string|null,
     *     cliente_telefone: string|null,
     *     contato_nome: string|null
     * }
     */
    private function resolveDestinatario(int $empresaId, array $data): array
    {
        $tipoDestinatario = (string) ($data['tipo_cliente'] ?? '');
        $clienteId        = is_numeric($data['cliente_id'] ?? null) ? (int) $data['cliente_id'] : 0;

        // Modo Cliente Cadastrado
        if ($tipoDestinatario === 'cadastrado' || ($tipoDestinatario === '' && $clienteId > 0)) {
            if ($clienteId <= 0) {
                throw new DomainException('Selecione um cliente cadastrado.');
            }

            /** @var Cliente|null $cliente */
            $cliente = $this->clienteModel
                ->where('empresa_id', $empresaId)
                ->find($clienteId);

            if ($cliente === null) {
                throw new DomainException('O cliente selecionado não existe ou não pertence a esta empresa.');
            }

            $contatoId   = is_numeric($data['contato_id'] ?? null) ? (int) $data['contato_id'] : 0;
            $contatoNome = $this->nullIfEmpty($data['contato_nome'] ?? null);
            $email       = $this->nullIfEmpty($data['cliente_email'] ?? null) ?? $cliente->email_principal;
            $telefone    = $this->nullIfEmpty($data['cliente_telefone'] ?? null)
                ?? $cliente->telefone_principal
                ?? $cliente->whatsapp;

            if ($contatoId > 0) {
                /** @var Contato|null $contato */
                $contato = $this->contatoModel
                    ->where('empresa_id', $empresaId)
                    ->where('cliente_id', $clienteId)
                    ->find($contatoId);

                if ($contato === null) {
                    throw new DomainException('O contato selecionado não pertence ao cliente informado.');
                }

                $contatoNome = $contato->nome;
                $email       = $this->nullIfEmpty($data['cliente_email'] ?? null) ?? $contato->email ?? $email;
                $telefone    = $this->nullIfEmpty($data['cliente_telefone'] ?? null)
                    ?? $contato->celular
                    ?? $contato->telefone
                    ?? $contato->whatsapp
                    ?? $telefone;
            } else {
                $contatoId = null;
            }

            return [
                'cliente_id'        => $clienteId,
                'contato_id'        => $contatoId,
                'cliente_nome'      => $cliente->getNomeExibicao(),
                'cliente_documento' => $cliente->cnpj ?: null,
                'cliente_email'     => $email,
                'cliente_telefone'  => $telefone,
                'contato_nome'      => $contatoNome,
            ];
        }

        // Modo Cliente Não Cadastrado (avulso PF ou PJ)
        $clienteNome = trim((string) ($data['cliente_nome'] ?? ''));

        if ($clienteNome === '') {
            throw new DomainException('Informe o nome ou razão social do cliente não cadastrado.');
        }

        $docRaw = $this->nullIfEmpty($data['cliente_documento'] ?? null);
        $doc    = $docRaw !== null ? (preg_replace('/\D/', '', $docRaw) ?: null) : null;

        return [
            'cliente_id'        => null,
            'contato_id'        => null,
            'cliente_nome'      => $clienteNome,
            'cliente_documento' => $doc,
            'cliente_email'     => $this->nullIfEmpty($data['cliente_email'] ?? null),
            'cliente_telefone'  => $this->nullIfEmpty($data['cliente_telefone'] ?? null),
            'contato_nome'      => $this->nullIfEmpty($data['contato_nome'] ?? null),
        ];
    }

    /**
     * Valida os itens contra o catálogo da empresa, monta os snapshots e recalcula subtotais.
     *
     * @param list<array<string, mixed>> $rawItems
     * @param list<int>                  $allowedInactiveProductIds Produtos já presentes na edição
     *
     * @return array{itens: list<array<string, mixed>>, subtotal: float}
     */
    private function processAndCalculateItems(
        int $empresaId,
        array $rawItems,
        array $allowedInactiveProductIds = []
    ): array {
        if ($rawItems === []) {
            throw new DomainException('Adicione pelo menos um produto ou serviço ao orçamento.');
        }

        // Coleta todos os produto_id únicos em uma única consulta (evita N+1)
        $produtoIds = [];
        foreach ($rawItems as $row) {
            $pid = is_numeric($row['produto_id'] ?? null) ? (int) $row['produto_id'] : 0;
            if ($pid > 0) {
                $produtoIds[] = $pid;
            }
        }
        $produtoIds = array_values(array_unique($produtoIds));

        if ($produtoIds === []) {
            throw new DomainException('Selecione produtos válidos cadastrados no catálogo.');
        }

        /** @var list<Produto> $produtos */
        $produtos = $this->produtoModel
            ->where('empresa_id', $empresaId)
            ->whereIn('id', $produtoIds)
            ->findAll();

        $produtosMap = [];
        foreach ($produtos as $produto) {
            $produtosMap[(int) $produto->id] = $produto;
        }

        $itensProcessados = [];
        $subtotalGeral    = 0.0;
        $ordem            = 1;

        foreach ($rawItems as $row) {
            $produtoId = is_numeric($row['produto_id'] ?? null) ? (int) $row['produto_id'] : 0;

            if ($produtoId <= 0 || ! isset($produtosMap[$produtoId])) {
                throw new DomainException(
                    sprintf('O item #%d referencia um produto inválido ou de outra empresa.', $ordem)
                );
            }

            $produto = $produtosMap[$produtoId];

            if (! $produto->ativo && ! in_array($produtoId, $allowedInactiveProductIds, true)) {
                throw new DomainException(
                    sprintf('O produto "%s" está inativo no catálogo e não pode ser adicionado.', $produto->nome)
                );
            }

            $quantidade = self::parseNumber($row['quantidade'] ?? null, 3);
            if ($quantidade === null || $quantidade <= 0.0) {
                throw new DomainException(
                    sprintf('Informe uma quantidade maior que zero para o item "%s".', $produto->nome)
                );
            }

            $valorUnitario = self::parseNumber($row['valor_unitario'] ?? null, 2);
            if ($valorUnitario === null) {
                $valorUnitario = (float) $produto->preco_venda;
            }

            if ($valorUnitario < 0.0) {
                throw new DomainException(
                    sprintf('O valor unitário do item "%s" não pode ser negativo.', $produto->nome)
                );
            }

            $descontoTipo = (string) ($row['desconto_tipo'] ?? 'valor');
            if (! array_key_exists($descontoTipo, Orcamento::DESCONTO_TIPOS)) {
                $descontoTipo = 'valor';
            }

            $descontoValor = self::parseNumber($row['desconto_valor'] ?? 0, 2) ?? 0.0;
            if ($descontoValor < 0.0) {
                throw new DomainException(
                    sprintf('O desconto do item "%s" não pode ser negativo.', $produto->nome)
                );
            }

            if ($descontoTipo === 'percentual' && $descontoValor > 100.0) {
                throw new DomainException(
                    sprintf('O desconto percentual do item "%s" não pode ultrapassar 100%%.', $produto->nome)
                );
            }

            $bruto = round($quantidade * $valorUnitario, 2);

            if ($descontoTipo === 'valor' && $descontoValor > $bruto) {
                throw new DomainException(
                    sprintf('O desconto em reais do item "%s" não pode exceder o subtotal do item.', $produto->nome)
                );
            }

            $descontoEfetivo = $descontoTipo === 'percentual'
                ? round($bruto * ($descontoValor / 100), 2)
                : round($descontoValor, 2);

            $totalItem     = max(0.0, round($bruto - $descontoEfetivo, 2));
            $subtotalGeral = round($subtotalGeral + $totalItem, 2);

            $itensProcessados[] = [
                'empresa_id'             => $empresaId,
                'produto_id'             => $produtoId,
                'codigo_produto'         => (string) $produto->codigo,
                'nome_produto'           => (string) $produto->nome,
                'descricao_complementar' => $this->nullIfEmpty($row['descricao_complementar'] ?? $produto->descricao),
                'unidade_medida'         => (string) $produto->unidade_medida,
                'quantidade'             => $quantidade,
                'valor_unitario'         => $valorUnitario,
                'desconto_tipo'          => $descontoTipo,
                'desconto_valor'         => $descontoValor,
                'valor_total_item'       => $totalItem,
                'ordem'                  => $ordem,
            ];

            $ordem++;
        }

        return [
            'itens'    => $itensProcessados,
            'subtotal' => $subtotalGeral,
        ];
    }

    /**
     * Recalcula desconto global, acréscimo/frete e valor total do orçamento no servidor.
     *
     * @param array<string, mixed> $data
     *
     * @return array{
     *     subtotal_itens: float,
     *     desconto_tipo: string,
     *     desconto_valor: float,
     *     acrescimo_frete: float,
     *     valor_total: float
     * }
     */
    private function calculateHeaderTotals(float $subtotalItens, array $data): array
    {
        $descontoTipo = (string) ($data['desconto_tipo'] ?? 'valor');
        if (! array_key_exists($descontoTipo, Orcamento::DESCONTO_TIPOS)) {
            $descontoTipo = 'valor';
        }

        $descontoValor  = self::parseNumber($data['desconto_valor'] ?? 0, 2) ?? 0.0;
        $acrescimoFrete = self::parseNumber($data['acrescimo_frete'] ?? 0, 2) ?? 0.0;

        if ($descontoValor < 0.0) {
            throw new DomainException('O desconto global não pode ser negativo.');
        }

        if ($acrescimoFrete < 0.0) {
            throw new DomainException('O valor de acréscimo/frete não pode ser negativo.');
        }

        if ($descontoTipo === 'percentual' && $descontoValor > 100.0) {
            throw new DomainException('O desconto global percentual não pode ultrapassar 100%.');
        }

        if ($descontoTipo === 'valor' && $descontoValor > $subtotalItens) {
            throw new DomainException('O desconto global não pode ser maior que o subtotal dos itens.');
        }

        $descontoEfetivo = $descontoTipo === 'percentual'
            ? round($subtotalItens * ($descontoValor / 100), 2)
            : round($descontoValor, 2);

        $valorTotal = max(0.0, round(($subtotalItens - $descontoEfetivo) + $acrescimoFrete, 2));

        return [
            'subtotal_itens'  => round($subtotalItens, 2),
            'desconto_tipo'   => $descontoTipo,
            'desconto_valor'  => round($descontoValor, 2),
            'acrescimo_frete' => round($acrescimoFrete, 2),
            'valor_total'     => $valorTotal,
        ];
    }

    /**
     * Resolve o empresa_id efetivo respeitando o escopo do TenantService.
     */
    private function resolveScopedEmpresaId(?int $requestedEmpresaId): ?int
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            return $this->tenantService->currentEmpresaId() ?? 0;
        }

        return ($requestedEmpresaId !== null && $requestedEmpresaId > 0) ? $requestedEmpresaId : null;
    }

    /**
     * Resolve empresa e unidade emissora para cabeçalho da visualização e impressão da proposta.
     *
     * @return array{0: Empresa|null, 1: EnderecoEmpresa|null}
     */
    private function resolveContextoInstitucional(int $empresaId, ?int $unidadeId): array
    {
        $profile = $this->empresaService->getCachedProfile($empresaId);
        $empresa = $profile['empresa'] ?? null;
        $unidade = $profile['unidade_principal'] ?? null;

        if ($unidadeId !== null && $unidadeId > 0) {
            /** @var EnderecoEmpresa|null $selecionada */
            $selecionada = $this->enderecoModel
                ->where('id', $unidadeId)
                ->where('empresa_id', $empresaId)
                ->first();

            if ($selecionada !== null) {
                $unidade = $selecionada;
            }
        }

        return [$empresa, $unidade];
    }

    /**
     * Valida e normaliza uma data no formato YYYY-MM-DD.
     */
    private function resolveDate(mixed $value, string $fallback): string
    {
        $raw = trim((string) ($value ?? ''));

        if ($raw === '') {
            return $fallback;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) !== 1) {
            throw new DomainException('Data inválida. Utilize o formato AAAA-MM-DD.');
        }

        return $raw;
    }

    /**
     * Converte strings vazias ou compostas apenas por espaços em null.
     */
    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}