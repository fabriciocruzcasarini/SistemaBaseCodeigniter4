<?php

declare(strict_types=1);

namespace Modules\Manutencao\Services;

use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use CodeIgniter\Pager\Pager;
use DomainException;
use Modules\Empresa\Entities\EnderecoEmpresa;
use Modules\Empresa\Models\EnderecoEmpresaModel;
use Modules\Manutencao\Entities\EstoqueMovimentacao;
use Modules\Manutencao\Entities\EstoqueSaldo;
use Modules\Manutencao\Entities\Peca;
use Modules\Manutencao\Models\EstoqueMovimentacaoModel;
use Modules\Manutencao\Models\EstoqueSaldoModel;
use Modules\Manutencao\Models\PecaModel;

/**
 * Serviço transacional de controle de saldos por unidade e Kardex imutável.
 */
class EstoqueService
{
    private EstoqueSaldoModel $saldoModel;
    private EstoqueMovimentacaoModel $movimentacaoModel;
    private PecaModel $pecaModel;
    private EnderecoEmpresaModel $enderecoModel;
    private TenantService $tenantService;
    private BaseConnection $db;

    public function __construct(
        ?EstoqueSaldoModel $saldoModel = null,
        ?EstoqueMovimentacaoModel $movimentacaoModel = null,
        ?PecaModel $pecaModel = null,
        ?EnderecoEmpresaModel $enderecoModel = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->saldoModel        = $saldoModel ?? new EstoqueSaldoModel();
        $this->movimentacaoModel = $movimentacaoModel ?? new EstoqueMovimentacaoModel();
        $this->pecaModel         = $pecaModel ?? new PecaModel();
        $this->enderecoModel     = $enderecoModel ?? new EnderecoEmpresaModel();
        $this->tenantService     = $tenantService ?? new TenantService();
        $this->db                = $db ?? db_connect();
    }

    /**
     * Lista a posição de estoque por unidade com filtro de alerta de estoque mínimo.
     *
     * @param array{
     *     q?: string|null,
     *     empresa_id?: int|null,
     *     unidade_id?: int|null,
     *     abaixo_minimo?: bool
     * } $filters
     *
     * @return array{saldos: list<EstoqueSaldo>, pager: Pager}
     */
    public function paginateSaldos(array $filters = [], int $perPage = 20): array
    {
        $builder = $this->saldoModel
            ->select(
                'manutencao_estoque_saldos.*, '
                . 'manutencao_pecas.codigo_sku, manutencao_pecas.nome AS peca_nome, manutencao_pecas.unidade_medida, manutencao_pecas.categoria, '
                . 'endereco_empresa.nome_unidade, empresas.nome_fantasia AS empresa_nome'
            )
            ->join('manutencao_pecas', 'manutencao_pecas.id = manutencao_estoque_saldos.peca_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_estoque_saldos.unidade_id', 'inner')
            ->join('empresas', 'empresas.id = manutencao_estoque_saldos.empresa_id', 'inner');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('manutencao_estoque_saldos.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif (! empty($filters['empresa_id']) && (int) $filters['empresa_id'] > 0) {
            $builder->where('manutencao_estoque_saldos.empresa_id', (int) $filters['empresa_id']);
        }

        if (! empty($filters['unidade_id']) && (int) $filters['unidade_id'] > 0) {
            $builder->where('manutencao_estoque_saldos.unidade_id', (int) $filters['unidade_id']);
        }

        if (! empty($filters['abaixo_minimo'])) {
            $builder->where('manutencao_estoque_saldos.estoque_minimo >', 0)
                ->where('manutencao_estoque_saldos.estoque_atual <= manutencao_estoque_saldos.estoque_minimo', null, false);
        }

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $builder->groupStart()
                ->like('manutencao_pecas.codigo_sku', $search)
                ->orLike('manutencao_pecas.nome', $search)
                ->orLike('manutencao_estoque_saldos.localizacao', $search)
                ->groupEnd();
        }

        return [
            'saldos' => $builder
                ->orderBy('endereco_empresa.nome_unidade', 'ASC')
                ->orderBy('manutencao_pecas.nome', 'ASC')
                ->paginate($perPage),
            'pager' => $this->saldoModel->pager,
        ];
    }

    /**
     * Lista o extrato (Kardex) de movimentações por unidade com filtros.
     *
     * @param array{
     *     empresa_id?: int|null,
     *     unidade_id?: int|null,
     *     peca_id?: int|null,
     *     chamado_id?: int|null,
     *     tipo?: string|null,
     *     data_inicio?: string|null,
     *     data_fim?: string|null
     * } $filters
     *
     * @return array{movimentacoes: list<EstoqueMovimentacao>, pager: Pager}
     */
    public function paginateMovimentacoes(array $filters = [], int $perPage = 25): array
    {
        $builder = $this->movimentacaoModel
            ->select(
                'manutencao_estoque_movimentacoes.*, '
                . 'manutencao_pecas.codigo_sku, manutencao_pecas.nome AS peca_nome, manutencao_pecas.unidade_medida, '
                . 'u_orig.nome_unidade, u_dest.nome_unidade AS unidade_destino_nome, '
                . 'manutencao_chamados.protocolo AS chamado_protocolo, '
                . 'users.username AS autor_username'
            )
            ->join('manutencao_pecas', 'manutencao_pecas.id = manutencao_estoque_movimentacoes.peca_id', 'inner')
            ->join('endereco_empresa u_orig', 'u_orig.id = manutencao_estoque_movimentacoes.unidade_id', 'inner')
            ->join('endereco_empresa u_dest', 'u_dest.id = manutencao_estoque_movimentacoes.unidade_destino_id', 'left')
            ->join('manutencao_chamados', 'manutencao_chamados.id = manutencao_estoque_movimentacoes.chamado_id', 'left')
            ->join('users', 'users.id = manutencao_estoque_movimentacoes.created_by', 'left');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('manutencao_estoque_movimentacoes.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif (! empty($filters['empresa_id']) && (int) $filters['empresa_id'] > 0) {
            $builder->where('manutencao_estoque_movimentacoes.empresa_id', (int) $filters['empresa_id']);
        }

        if (! empty($filters['unidade_id']) && (int) $filters['unidade_id'] > 0) {
            $builder->where('manutencao_estoque_movimentacoes.unidade_id', (int) $filters['unidade_id']);
        }

        if (! empty($filters['peca_id']) && (int) $filters['peca_id'] > 0) {
            $builder->where('manutencao_estoque_movimentacoes.peca_id', (int) $filters['peca_id']);
        }

        if (! empty($filters['chamado_id']) && (int) $filters['chamado_id'] > 0) {
            $builder->where('manutencao_estoque_movimentacoes.chamado_id', (int) $filters['chamado_id']);
        }

        $tipo = trim((string) ($filters['tipo'] ?? ''));

        if ($tipo !== '' && array_key_exists($tipo, EstoqueMovimentacao::TIPO_LABELS)) {
            $builder->where('manutencao_estoque_movimentacoes.tipo', $tipo);
        }

        $dataInicio = trim((string) ($filters['data_inicio'] ?? ''));
        if ($dataInicio !== '') {
            $builder->where('manutencao_estoque_movimentacoes.created_at >=', $dataInicio . ' 00:00:00');
        }

        $dataFim = trim((string) ($filters['data_fim'] ?? ''));
        if ($dataFim !== '') {
            $builder->where('manutencao_estoque_movimentacoes.created_at <=', $dataFim . ' 23:59:59');
        }

        return [
            'movimentacoes' => $builder
                ->orderBy('manutencao_estoque_movimentacoes.created_at', 'DESC')
                ->orderBy('manutencao_estoque_movimentacoes.id', 'DESC')
                ->paginate($perPage),
            'pager' => $this->movimentacaoModel->pager,
        ];
    }

    /**
     * Lista peças com saldo disponível (> 0) em uma unidade específica (para consumo em OS).
     *
     * @return list<EstoqueSaldo>
     */
    public function listSaldosDisponiveisPorUnidade(int $empresaId, int $unidadeId): array
    {
        $this->tenantService->assertCanAccessEmpresa($empresaId);

        return $this->saldoModel
            ->select('manutencao_estoque_saldos.*, manutencao_pecas.codigo_sku, manutencao_pecas.nome AS peca_nome, manutencao_pecas.unidade_medida')
            ->join('manutencao_pecas', 'manutencao_pecas.id = manutencao_estoque_saldos.peca_id', 'inner')
            ->where('manutencao_estoque_saldos.empresa_id', $empresaId)
            ->where('manutencao_estoque_saldos.unidade_id', $unidadeId)
            ->where('manutencao_estoque_saldos.estoque_atual >', 0)
            ->where('manutencao_pecas.ativo', 1)
            ->orderBy('manutencao_pecas.nome', 'ASC')
            ->findAll();
    }

    /**
     * Atualiza apenas parâmetros logísticos do saldo na unidade (estoque mínimo e localização física).
     *
     * @param array<string, mixed> $data
     */
    public function atualizarParametrosSaldo(int $saldoId, array $data): EstoqueSaldo
    {
        /** @var EstoqueSaldo|null $saldo */
        $saldo = $this->saldoModel->find($saldoId);

        if ($saldo === null) {
            throw new DomainException('Registro de saldo não encontrado.');
        }

        $this->tenantService->assertCanAccessEmpresa($saldo->empresa_id);

        $estoqueMinimo = $this->parseDecimal($data['estoque_minimo'] ?? 0);

        if ($estoqueMinimo < 0) {
            throw new DomainException('O estoque mínimo não pode ser negativo.');
        }

        $saldo->estoque_minimo = $estoqueMinimo;
        $saldo->localizacao    = $this->nullIfEmpty($data['localizacao'] ?? null);

        $this->saldoModel->save($saldo);

        /** @var EstoqueSaldo $updated */
        $updated = $this->saldoModel->find($saldoId);

        return $updated;
    }

    /**
     * Registra uma entrada de peça em uma unidade específica (criando o saldo da unidade na 1ª entrada).
     *
     * @param array<string, mixed> $data
     */
    public function registrarEntrada(array $data): EstoqueMovimentacao
    {
        [$empresaId, $unidadeId, $peca] = $this->resolveAndValidateContext($data);

        $quantidade = $this->parsePositiveQuantity($data['quantidade'] ?? null);
        $custo      = $this->parseOptionalMoney($data['custo_unitario'] ?? null);
        $motivo     = $this->resolveMotivo((string) ($data['motivo'] ?? 'compra'), 'compra');
        $chamadoId  = ! empty($data['chamado_id']) ? (int) $data['chamado_id'] : null;

        $this->db->transException(true)->transStart();

        $saldoRow       = $this->lockOrCreateSaldoRow($empresaId, $unidadeId, (int) $peca->id);
        $saldoAnterior  = round((float) $saldoRow['estoque_atual'], 3);
        $saldoPosterior = round($saldoAnterior + $quantidade, 3);

        $updateSaldo = [
            'estoque_atual' => $saldoPosterior,
            'updated_by'    => $this->tenantService->currentUser()?->id,
            'updated_at'    => Time::now()->toDateTimeString(),
        ];

        if ($custo !== null) {
            $updateSaldo['ultimo_custo'] = $custo;
        }

        if (isset($data['localizacao']) && trim((string) $data['localizacao']) !== '') {
            $updateSaldo['localizacao'] = trim((string) $data['localizacao']);
        }

        if (isset($data['estoque_minimo']) && $data['estoque_minimo'] !== '') {
            $minimo = $this->parseDecimal($data['estoque_minimo']);
            if ($minimo >= 0) {
                $updateSaldo['estoque_minimo'] = $minimo;
            }
        }

        $this->db->table('manutencao_estoque_saldos')
            ->where('id', (int) $saldoRow['id'])
            ->update($updateSaldo);

        $mov = new EstoqueMovimentacao([
            'empresa_id'      => $empresaId,
            'unidade_id'      => $unidadeId,
            'peca_id'         => (int) $peca->id,
            'chamado_id'      => $chamadoId,
            'tipo'            => 'entrada',
            'motivo'          => $motivo,
            'quantidade'      => $quantidade,
            'saldo_anterior'  => $saldoAnterior,
            'saldo_posterior' => $saldoPosterior,
            'custo_unitario'  => $custo ?? ($saldoRow['ultimo_custo'] !== null ? (float) $saldoRow['ultimo_custo'] : null),
            'documento_ref'   => $this->nullIfEmpty($data['documento_ref'] ?? null),
            'observacao'      => $this->nullIfEmpty($data['observacao'] ?? null),
        ]);

        $this->movimentacaoModel->insert($mov);
        $movId = (int) $this->movimentacaoModel->getInsertID();

        $this->db->transComplete();

        /** @var EstoqueMovimentacao $created */
        $created = $this->movimentacaoModel->find($movId);

        return $created;
    }

    /**
     * Registra uma saída de peça da unidade informada, bloqueando saldo negativo.
     *
     * @param array<string, mixed> $data
     */
    public function registrarSaida(array $data): EstoqueMovimentacao
    {
        [$empresaId, $unidadeId, $peca] = $this->resolveAndValidateContext($data);

        $quantidade = $this->parsePositiveQuantity($data['quantidade'] ?? null);
        $motivo     = $this->resolveMotivo((string) ($data['motivo'] ?? 'outro'), 'outro');
        $chamadoId  = ! empty($data['chamado_id']) ? (int) $data['chamado_id'] : null;

        $this->db->transException(true)->transStart();

        $saldoRow = $this->lockSaldoRow($empresaId, $unidadeId, (int) $peca->id);

        if ($saldoRow === null) {
            throw new DomainException(
                sprintf('A peça "%s" não possui saldo cadastrado na unidade selecionada.', $peca->getIdentificacaoCompleta())
            );
        }

        $saldoAnterior = round((float) $saldoRow['estoque_atual'], 3);

        if ($saldoAnterior < $quantidade) {
            throw new DomainException(
                sprintf(
                    'Saldo insuficiente na unidade para "%s". Disponível: %s %s; Solicitado: %s %s.',
                    $peca->getIdentificacaoCompleta(),
                    EstoqueSaldo::formatarQuantidade($saldoAnterior),
                    strtoupper((string) $peca->unidade_medida),
                    EstoqueSaldo::formatarQuantidade($quantidade),
                    strtoupper((string) $peca->unidade_medida)
                )
            );
        }

        $saldoPosterior = round($saldoAnterior - $quantidade, 3);

        $this->db->table('manutencao_estoque_saldos')
            ->where('id', (int) $saldoRow['id'])
            ->update([
                'estoque_atual' => $saldoPosterior,
                'updated_by'    => $this->tenantService->currentUser()?->id,
                'updated_at'    => Time::now()->toDateTimeString(),
            ]);

        $custo = $this->parseOptionalMoney($data['custo_unitario'] ?? null)
            ?? ($saldoRow['ultimo_custo'] !== null ? (float) $saldoRow['ultimo_custo'] : null);

        $mov = new EstoqueMovimentacao([
            'empresa_id'      => $empresaId,
            'unidade_id'      => $unidadeId,
            'peca_id'         => (int) $peca->id,
            'chamado_id'      => $chamadoId,
            'tipo'            => 'saida',
            'motivo'          => $motivo,
            'quantidade'      => $quantidade,
            'saldo_anterior'  => $saldoAnterior,
            'saldo_posterior' => $saldoPosterior,
            'custo_unitario'  => $custo,
            'documento_ref'   => $this->nullIfEmpty($data['documento_ref'] ?? null),
            'observacao'      => $this->nullIfEmpty($data['observacao'] ?? null),
        ]);

        $this->movimentacaoModel->insert($mov);
        $movId = (int) $this->movimentacaoModel->getInsertID();

        $this->db->transComplete();

        /** @var EstoqueMovimentacao $created */
        $created = $this->movimentacaoModel->find($movId);

        return $created;
    }

    /**
     * Registra um ajuste manual de inventário (positivo ou negativo) na unidade.
     *
     * @param array<string, mixed> $data
     */
    public function registrarAjuste(array $data): EstoqueMovimentacao
    {
        [$empresaId, $unidadeId, $peca] = $this->resolveAndValidateContext($data);

        $tipo = (string) ($data['tipo'] ?? '');

        if (! in_array($tipo, ['ajuste_positivo', 'ajuste_negativo'], true)) {
            throw new DomainException('Tipo de ajuste inválido. Informe ajuste positivo ou negativo.');
        }

        $quantidade = $this->parsePositiveQuantity($data['quantidade'] ?? null);
        $motivo     = $this->resolveMotivo((string) ($data['motivo'] ?? 'inventario'), 'inventario');

        $this->db->transException(true)->transStart();

        $saldoRow = $tipo === 'ajuste_positivo'
            ? $this->lockOrCreateSaldoRow($empresaId, $unidadeId, (int) $peca->id)
            : $this->lockSaldoRow($empresaId, $unidadeId, (int) $peca->id);

        if ($saldoRow === null) {
            throw new DomainException('Não existe saldo desta peça na unidade para realizar ajuste negativo.');
        }

        $saldoAnterior  = round((float) $saldoRow['estoque_atual'], 3);
        $saldoPosterior = $tipo === 'ajuste_positivo'
            ? round($saldoAnterior + $quantidade, 3)
            : round($saldoAnterior - $quantidade, 3);

        if ($saldoPosterior < 0) {
            throw new DomainException(
                sprintf(
                    'O ajuste negativo deixaria o saldo negativo. Saldo atual na unidade: %s.',
                    EstoqueSaldo::formatarQuantidade($saldoAnterior)
                )
            );
        }

        $this->db->table('manutencao_estoque_saldos')
            ->where('id', (int) $saldoRow['id'])
            ->update([
                'estoque_atual' => $saldoPosterior,
                'updated_by'    => $this->tenantService->currentUser()?->id,
                'updated_at'    => Time::now()->toDateTimeString(),
            ]);

        $mov = new EstoqueMovimentacao([
            'empresa_id'      => $empresaId,
            'unidade_id'      => $unidadeId,
            'peca_id'         => (int) $peca->id,
            'tipo'            => $tipo,
            'motivo'          => $motivo,
            'quantidade'      => $quantidade,
            'saldo_anterior'  => $saldoAnterior,
            'saldo_posterior' => $saldoPosterior,
            'custo_unitario'  => $saldoRow['ultimo_custo'] !== null ? (float) $saldoRow['ultimo_custo'] : null,
            'documento_ref'   => $this->nullIfEmpty($data['documento_ref'] ?? null),
            'observacao'      => $this->nullIfEmpty($data['observacao'] ?? null),
        ]);

        $this->movimentacaoModel->insert($mov);
        $movId = (int) $this->movimentacaoModel->getInsertID();

        $this->db->transComplete();

        /** @var EstoqueMovimentacao $created */
        $created = $this->movimentacaoModel->find($movId);

        return $created;
    }

    /**
     * Transfere saldo de uma peça entre duas unidades da mesma empresa em uma única transação atômica.
     *
     * @param array<string, mixed> $data
     *
     * @return array{saida: EstoqueMovimentacao, entrada: EstoqueMovimentacao}
     */
    public function transferirEntreUnidades(array $data): array
    {
        [$empresaId, $unidadeOrigemId, $peca] = $this->resolveAndValidateContext([
            'empresa_id' => $data['empresa_id'] ?? null,
            'unidade_id' => $data['unidade_origem_id'] ?? null,
            'peca_id'    => $data['peca_id'] ?? null,
        ]);

        $unidadeDestinoId = (int) ($data['unidade_destino_id'] ?? 0);

        if ($unidadeDestinoId <= 0) {
            throw new DomainException('Selecione a unidade de destino.');
        }

        if ($unidadeDestinoId === $unidadeOrigemId) {
            throw new DomainException('A unidade de destino deve ser diferente da unidade de origem.');
        }

        $this->assertUnidadeBelongsToEmpresa($unidadeDestinoId, $empresaId);

        $quantidade = $this->parsePositiveQuantity($data['quantidade'] ?? null);
        $now        = Time::now()->toDateTimeString();
        $actorId    = $this->tenantService->currentUser()?->id;

        $this->db->transException(true)->transStart();

        // Garante existência da linha de destino antes do lock ordenado (evita deadlock entre transações simultâneas)
        $this->ensureSaldoRowExists($empresaId, $unidadeDestinoId, (int) $peca->id);

        $idsOrdenados = [$unidadeOrigemId, $unidadeDestinoId];
        sort($idsOrdenados, SORT_NUMERIC);

        $locked = [];
        foreach ($idsOrdenados as $uId) {
            $locked[$uId] = $this->lockSaldoRow($empresaId, $uId, (int) $peca->id);
        }

        $saldoOrigemRow  = $locked[$unidadeOrigemId] ?? null;
        $saldoDestinoRow = $locked[$unidadeDestinoId] ?? null;

        if ($saldoOrigemRow === null) {
            throw new DomainException('A peça não possui saldo na unidade de origem.');
        }

        $saldoOrigemAnterior = round((float) $saldoOrigemRow['estoque_atual'], 3);

        if ($saldoOrigemAnterior < $quantidade) {
            throw new DomainException(
                sprintf(
                    'Saldo insuficiente na unidade de origem. Disponível: %s; Solicitado: %s.',
                    EstoqueSaldo::formatarQuantidade($saldoOrigemAnterior),
                    EstoqueSaldo::formatarQuantidade($quantidade)
                )
            );
        }

        $saldoOrigemPosterior  = round($saldoOrigemAnterior - $quantidade, 3);
        $saldoDestinoAnterior  = round((float) ($saldoDestinoRow['estoque_atual'] ?? 0), 3);
        $saldoDestinoPosterior = round($saldoDestinoAnterior + $quantidade, 3);
        $custoUnitario         = $saldoOrigemRow['ultimo_custo'] !== null ? (float) $saldoOrigemRow['ultimo_custo'] : null;

        $this->db->table('manutencao_estoque_saldos')
            ->where('id', (int) $saldoOrigemRow['id'])
            ->update([
                'estoque_atual' => $saldoOrigemPosterior,
                'updated_by'    => $actorId,
                'updated_at'    => $now,
            ]);

        $updateDestino = [
            'estoque_atual' => $saldoDestinoPosterior,
            'updated_by'    => $actorId,
            'updated_at'    => $now,
        ];

        if ($custoUnitario !== null && ($saldoDestinoRow['ultimo_custo'] ?? null) === null) {
            $updateDestino['ultimo_custo'] = $custoUnitario;
        }

        $this->db->table('manutencao_estoque_saldos')
            ->where('id', (int) $saldoDestinoRow['id'])
            ->update($updateDestino);

        $docRef = $this->nullIfEmpty($data['documento_ref'] ?? null);
        $obs    = $this->nullIfEmpty($data['observacao'] ?? null);

        $movSaida = new EstoqueMovimentacao([
            'empresa_id'         => $empresaId,
            'unidade_id'         => $unidadeOrigemId,
            'unidade_destino_id' => $unidadeDestinoId,
            'peca_id'            => (int) $peca->id,
            'tipo'               => 'transferencia_saida',
            'motivo'             => 'transferencia',
            'quantidade'         => $quantidade,
            'saldo_anterior'     => $saldoOrigemAnterior,
            'saldo_posterior'    => $saldoOrigemPosterior,
            'custo_unitario'     => $custoUnitario,
            'documento_ref'      => $docRef,
            'observacao'         => $obs,
        ]);

        $this->movimentacaoModel->insert($movSaida);
        $saidaId = (int) $this->movimentacaoModel->getInsertID();

        $movEntrada = new EstoqueMovimentacao([
            'empresa_id'         => $empresaId,
            'unidade_id'         => $unidadeDestinoId,
            'unidade_destino_id' => $unidadeOrigemId,
            'peca_id'            => (int) $peca->id,
            'tipo'               => 'transferencia_entrada',
            'motivo'             => 'transferencia',
            'quantidade'         => $quantidade,
            'saldo_anterior'     => $saldoDestinoAnterior,
            'saldo_posterior'    => $saldoDestinoPosterior,
            'custo_unitario'     => $custoUnitario,
            'documento_ref'      => $docRef,
            'observacao'         => $obs,
        ]);

        $this->movimentacaoModel->insert($movEntrada);
        $entradaId = (int) $this->movimentacaoModel->getInsertID();

        $this->db->transComplete();

        /** @var EstoqueMovimentacao $saida */
        $saida = $this->movimentacaoModel->find($saidaId);
        /** @var EstoqueMovimentacao $entrada */
        $entrada = $this->movimentacaoModel->find($entradaId);

        return [
            'saida'   => $saida,
            'entrada' => $entrada,
        ];
    }

    /**
     * Valida e resolve o trio (empresa_id, unidade_id, Peca) garantindo isolamento multi-empresa.
     *
     * @param array<string, mixed> $data
     *
     * @return array{0: int, 1: int, 2: Peca}
     */
    private function resolveAndValidateContext(array $data): array
    {
        $pecaId = (int) ($data['peca_id'] ?? 0);

        if ($pecaId <= 0) {
            throw new DomainException('Selecione uma peça válida.');
        }

        /** @var Peca|null $peca */
        $peca = $this->pecaModel->find($pecaId);

        if ($peca === null) {
            throw new DomainException('Peça não encontrada no catálogo.');
        }

        $this->tenantService->assertCanAccessEmpresa($peca->empresa_id);

        if (! $peca->ativo) {
            throw new DomainException('Não é possível movimentar estoque de uma peça inativa.');
        }

        $unidadeId = (int) ($data['unidade_id'] ?? 0);
        $this->assertUnidadeBelongsToEmpresa($unidadeId, $peca->empresa_id);

        return [$peca->empresa_id, $unidadeId, $peca];
    }

    /**
     * Garante que a unidade existe e pertence à empresa informada.
     */
    private function assertUnidadeBelongsToEmpresa(int $unidadeId, int $empresaId): void
    {
        if ($unidadeId <= 0) {
            throw new DomainException('Selecione uma unidade válida.');
        }

        /** @var EnderecoEmpresa|null $unidade */
        $unidade = $this->enderecoModel->find($unidadeId);

        if ($unidade === null || $unidade->empresa_id !== $empresaId) {
            throw new DomainException('A unidade informada não pertence à empresa da peça.');
        }
    }

    /**
     * Aplica lock pessimista (FOR UPDATE) na linha de saldo da unidade.
     *
     * @return array<string, mixed>|null
     */
    private function lockSaldoRow(int $empresaId, int $unidadeId, int $pecaId): ?array
    {
        $sql = 'SELECT * FROM manutencao_estoque_saldos '
            . 'WHERE empresa_id = ? AND unidade_id = ? AND peca_id = ? AND deleted_at IS NULL '
            . 'FOR UPDATE';

        $row = $this->db->query($sql, [$empresaId, $unidadeId, $pecaId])->getRowArray();

        return is_array($row) ? $row : null;
    }

    /**
     * Garante a existência da linha de saldo na unidade e retorna-a travada com FOR UPDATE.
     *
     * @return array<string, mixed>
     */
    private function lockOrCreateSaldoRow(int $empresaId, int $unidadeId, int $pecaId): array
    {
        $this->ensureSaldoRowExists($empresaId, $unidadeId, $pecaId);

        $row = $this->lockSaldoRow($empresaId, $unidadeId, $pecaId);

        if ($row === null) {
            throw new DomainException('Não foi possível inicializar o saldo da peça na unidade selecionada.');
        }

        return $row;
    }

    /**
     * Cria a linha inicial de saldo (com estoque 0) caso ainda não exista para (empresa, unidade, peça).
     */
    private function ensureSaldoRowExists(int $empresaId, int $unidadeId, int $pecaId): void
    {
        $existing = $this->db->query(
            'SELECT id, deleted_at FROM manutencao_estoque_saldos WHERE empresa_id = ? AND unidade_id = ? AND peca_id = ?',
            [$empresaId, $unidadeId, $pecaId]
        )->getRowArray();

        $now     = Time::now()->toDateTimeString();
        $actorId = $this->tenantService->currentUser()?->id;

        if (is_array($existing)) {
            if ($existing['deleted_at'] !== null) {
                $this->db->table('manutencao_estoque_saldos')
                    ->where('id', (int) $existing['id'])
                    ->update([
                        'deleted_at' => null,
                        'deleted_by' => null,
                        'updated_by' => $actorId,
                        'updated_at' => $now,
                    ]);
            }

            return;
        }

        $this->db->table('manutencao_estoque_saldos')->insert([
            'empresa_id'     => $empresaId,
            'unidade_id'     => $unidadeId,
            'peca_id'        => $pecaId,
            'estoque_atual'  => 0.000,
            'estoque_minimo' => 0.000,
            'created_by'     => $actorId,
            'updated_by'     => $actorId,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
    }

    private function parsePositiveQuantity(mixed $value): float
    {
        $parsed = round($this->parseDecimal($value), 3);

        if ($parsed <= 0.0) {
            throw new DomainException('A quantidade informada deve ser maior que zero.');
        }

        return $parsed;
    }

    private function parseOptionalMoney(mixed $value): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $parsed = round($this->parseDecimal($value), 2);

        if ($parsed < 0.0) {
            throw new DomainException('O custo unitário não pode ser negativo.');
        }

        return $parsed;
    }

    private function parseDecimal(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $raw = trim((string) ($value ?? '0'));

        if ($raw === '') {
            return 0.0;
        }

        // Suporta formato brasileiro (1.234,56) e padrão internacional (1234.56)
        if (str_contains($raw, ',')) {
            $raw = str_replace('.', '', $raw);
            $raw = str_replace(',', '.', $raw);
        }

        return is_numeric($raw) ? (float) $raw : 0.0;
    }

    private function resolveMotivo(string $motivo, string $fallback): string
    {
        return array_key_exists($motivo, EstoqueMovimentacao::MOTIVO_LABELS) ? $motivo : $fallback;
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
