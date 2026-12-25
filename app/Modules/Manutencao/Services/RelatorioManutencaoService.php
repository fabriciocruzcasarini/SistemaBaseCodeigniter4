<?php

declare(strict_types=1);

namespace Modules\Manutencao\Services;

use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Modules\Empresa\Entities\Empresa;
use Modules\Empresa\Entities\EnderecoEmpresa;
use Modules\Empresa\Models\EnderecoEmpresaModel;
use Modules\Empresa\Services\EmpresaService;
use Modules\Manutencao\Entities\Chamado;
use Modules\Manutencao\Entities\EstoqueMovimentacao;
use Modules\Manutencao\Entities\EstoqueSaldo;
use Modules\Manutencao\Models\ChamadoModel;
use Modules\Manutencao\Models\EstoqueSaldoModel;
use Modules\Manutencao\Models\MaquinaModel;

/**
 * Serviço responsável pelos indicadores operacionais e relatórios imprimíveis do módulo de Manutenção.
 */
class RelatorioManutencaoService
{
    private ChamadoService $chamadoService;
    private ChamadoModel $chamadoModel;
    private MaquinaModel $maquinaModel;
    private EstoqueSaldoModel $saldoModel;
    private EmpresaService $empresaService;
    private EnderecoEmpresaModel $enderecoModel;
    private TenantService $tenantService;
    private BaseConnection $db;

    public function __construct(
        ?ChamadoService $chamadoService = null,
        ?ChamadoModel $chamadoModel = null,
        ?MaquinaModel $maquinaModel = null,
        ?EstoqueSaldoModel $saldoModel = null,
        ?EmpresaService $empresaService = null,
        ?EnderecoEmpresaModel $enderecoModel = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->chamadoService = $chamadoService ?? new ChamadoService();
        $this->chamadoModel   = $chamadoModel ?? new ChamadoModel();
        $this->maquinaModel   = $maquinaModel ?? new MaquinaModel();
        $this->saldoModel     = $saldoModel ?? new EstoqueSaldoModel();
        $this->empresaService = $empresaService ?? new EmpresaService();
        $this->enderecoModel  = $enderecoModel ?? new EnderecoEmpresaModel();
        $this->tenantService  = $tenantService ?? new TenantService();
        $this->db             = $db ?? db_connect();
    }

    /**
     * Consolida os indicadores e listas prioritárias para o Painel de Manutenção.
     *
     * @return array{
     *     kpis: array{
     *         chamados_abertos: int,
     *         chamados_urgentes: int,
     *         maquinas_indisponiveis: int,
     *         itens_abaixo_minimo: int,
     *         concluidos_30d: int,
     *         tempo_medio_horas: float|null
     *     },
     *     chamados_criticos: list<Chamado>,
     *     alertas_estoque: list<EstoqueSaldo>
     * }
     */
    public function getIndicadoresDashboard(?int $empresaId = null, ?int $unidadeId = null): array
    {
        $scopedEmpresaId = $this->resolveScopedEmpresaId($empresaId);
        $limite30Dias    = Time::now()->subDays(30)->toDateTimeString();

        // 1. Chamados em aberto
        $abertosBuilder = $this->db->table('manutencao_chamados')
            ->where('deleted_at', null)
            ->whereNotIn('status', Chamado::STATUS_ENCERRADOS);
        $this->applyTenantFilters($abertosBuilder, 'manutencao_chamados', $scopedEmpresaId, $unidadeId);
        $chamadosAbertos = (int) $abertosBuilder->countAllResults();

        // 2. Chamados urgentes ou com máquina parada em aberto
        $urgentesBuilder = $this->db->table('manutencao_chamados')
            ->where('deleted_at', null)
            ->whereNotIn('status', Chamado::STATUS_ENCERRADOS)
            ->groupStart()
                ->where('prioridade', 'urgente')
                ->orWhere('maquina_parada', 1)
            ->groupEnd();
        $this->applyTenantFilters($urgentesBuilder, 'manutencao_chamados', $scopedEmpresaId, $unidadeId);
        $chamadosUrgentes = (int) $urgentesBuilder->countAllResults();

        // 3. Máquinas paradas ou em manutenção
        $maquinasBuilder = $this->db->table('manutencao_maquinas')
            ->where('deleted_at', null)
            ->whereIn('status', ['parada', 'em_manutencao']);
        $this->applyTenantFilters($maquinasBuilder, 'manutencao_maquinas', $scopedEmpresaId, $unidadeId);
        $maquinasIndisponiveis = (int) $maquinasBuilder->countAllResults();

        // 4. Itens abaixo ou no estoque mínimo por unidade
        $minimoBuilder = $this->db->table('manutencao_estoque_saldos')
            ->where('deleted_at', null)
            ->where('estoque_minimo >', 0)
            ->where('estoque_atual <= estoque_minimo', null, false);
        $this->applyTenantFilters($minimoBuilder, 'manutencao_estoque_saldos', $scopedEmpresaId, $unidadeId);
        $itensAbaixoMinimo = (int) $minimoBuilder->countAllResults();

        // 5. Chamados concluídos nos últimos 30 dias e tempo médio (em horas)
        $concluidosBuilder = $this->db->table('manutencao_chamados')
            ->select('COUNT(*) AS total, AVG(TIMESTAMPDIFF(MINUTE, aberto_em, concluido_em)) AS media_minutos')
            ->where('deleted_at', null)
            ->where('status', 'concluido')
            ->where('concluido_em >=', $limite30Dias);
        $this->applyTenantFilters($concluidosBuilder, 'manutencao_chamados', $scopedEmpresaId, $unidadeId);
        $concluidosRow = $concluidosBuilder->get()->getRowArray();

        $concluidos30d   = (int) ($concluidosRow['total'] ?? 0);
        $mediaMinutos    = $concluidosRow['media_minutos'] ?? null;
        $tempoMedioHoras = is_numeric($mediaMinutos) ? round(((float) $mediaMinutos) / 60, 1) : null;

        // 6. Top 8 chamados em aberto ordenados por criticidade (máquina parada + prioridade + mais antigos)
        $criticosBuilder = $this->chamadoModel
            ->select(
                'manutencao_chamados.*, manutencao_maquinas.codigo_patrimonio, manutencao_maquinas.nome AS maquina_nome, '
                . 'endereco_empresa.nome_unidade, users.username AS tecnico_username'
            )
            ->join('manutencao_maquinas', 'manutencao_maquinas.id = manutencao_chamados.maquina_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_chamados.unidade_id', 'inner')
            ->join('users', 'users.id = manutencao_chamados.tecnico_id', 'left')
            ->whereNotIn('manutencao_chamados.status', Chamado::STATUS_ENCERRADOS);

        if ($scopedEmpresaId !== null) {
            $criticosBuilder->where('manutencao_chamados.empresa_id', $scopedEmpresaId);
        }

        if ($unidadeId !== null && $unidadeId > 0) {
            $criticosBuilder->where('manutencao_chamados.unidade_id', $unidadeId);
        }

        $chamadosCriticos = $criticosBuilder
            ->orderBy('manutencao_chamados.maquina_parada', 'DESC')
            ->orderBy("FIELD(manutencao_chamados.prioridade, 'urgente', 'alta', 'media', 'baixa')", '', false)
            ->orderBy('manutencao_chamados.aberto_em', 'ASC')
            ->findAll(8);

        // 7. Top 10 alertas de estoque mínimo por unidade
        $alertasBuilder = $this->saldoModel
            ->select(
                'manutencao_estoque_saldos.*, manutencao_pecas.codigo_sku, manutencao_pecas.nome AS peca_nome, '
                . 'manutencao_pecas.unidade_medida, endereco_empresa.nome_unidade'
            )
            ->join('manutencao_pecas', 'manutencao_pecas.id = manutencao_estoque_saldos.peca_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_estoque_saldos.unidade_id', 'inner')
            ->where('manutencao_estoque_saldos.estoque_minimo >', 0)
            ->where('manutencao_estoque_saldos.estoque_atual <= manutencao_estoque_saldos.estoque_minimo', null, false);

        if ($scopedEmpresaId !== null) {
            $alertasBuilder->where('manutencao_estoque_saldos.empresa_id', $scopedEmpresaId);
        }

        if ($unidadeId !== null && $unidadeId > 0) {
            $alertasBuilder->where('manutencao_estoque_saldos.unidade_id', $unidadeId);
        }

        $alertasEstoque = $alertasBuilder
            ->orderBy('(manutencao_estoque_saldos.estoque_minimo - manutencao_estoque_saldos.estoque_atual)', 'DESC', false)
            ->findAll(10);

        return [
            'kpis' => [
                'chamados_abertos'       => $chamadosAbertos,
                'chamados_urgentes'      => $chamadosUrgentes,
                'maquinas_indisponiveis' => $maquinasIndisponiveis,
                'itens_abaixo_minimo'    => $itensAbaixoMinimo,
                'concluidos_30d'         => $concluidos30d,
                'tempo_medio_horas'      => $tempoMedioHoras,
            ],
            'chamados_criticos' => $chamadosCriticos,
            'alertas_estoque'   => $alertasEstoque,
        ];
    }

    /**
     * Carrega todos os dados necessários para a impressão formal de uma Ordem de Serviço (Chamado).
     *
     * @return array{
     *     chamado: Chamado,
     *     historico: list<\Modules\Manutencao\Entities\ChamadoHistorico>,
     *     movimentacoes_pecas: list<EstoqueMovimentacao>,
     *     custo_total_pecas: float,
     *     empresa: Empresa|null,
     *     unidade: EnderecoEmpresa|null
     * }|null
     */
    public function getDadosImpressaoChamado(int $chamadoId): ?array
    {
        $detalhes = $this->chamadoService->getDetalhesCompletos($chamadoId);

        if ($detalhes === null) {
            return null;
        }

        $chamado = $detalhes['chamado'];
        $movs    = $detalhes['movimentacoes_pecas'];

        $custoTotal = 0.0;

        foreach ($movs as $mov) {
            if ($mov->custo_unitario === null) {
                continue;
            }

            $valor = ((float) $mov->quantidade) * ((float) $mov->custo_unitario);

            if ($mov->tipo === 'saida') {
                $custoTotal += $valor;
            } elseif ($mov->tipo === 'entrada' && $mov->motivo === 'devolucao_chamado') {
                $custoTotal -= $valor;
            }
        }

        [$empresa, $unidade] = $this->resolveContextoInstitucional($chamado->empresa_id, $chamado->unidade_id);

        return [
            'chamado'             => $chamado,
            'historico'           => $detalhes['historico'],
            'movimentacoes_pecas' => $movs,
            'custo_total_pecas'   => max(0.0, round($custoTotal, 2)),
            'empresa'             => $empresa,
            'unidade'             => $unidade,
        ];
    }

    /**
     * Carrega todos os saldos de estoque (sem paginação) e totalizadores para relatório imprimível.
     *
     * @param array{
     *     empresa_id?: int|null,
     *     unidade_id?: int|null,
     *     abaixo_minimo?: bool,
     *     q?: string|null
     * } $filters
     *
     * @return array{
     *     saldos: list<EstoqueSaldo>,
     *     resumo: array{
     *         total_itens: int,
     *         total_abaixo_minimo: int,
     *         valor_total_estimado: float
     *     },
     *     empresa: Empresa|null,
     *     unidade: EnderecoEmpresa|null
     * }
     */
    public function getDadosRelatorioEstoque(array $filters = []): array
    {
        $scopedEmpresaId = $this->resolveScopedEmpresaId($filters['empresa_id'] ?? null);
        $unidadeId       = ! empty($filters['unidade_id']) && (int) $filters['unidade_id'] > 0
            ? (int) $filters['unidade_id']
            : null;
        $abaixoMinimo    = ! empty($filters['abaixo_minimo']);
        $search          = trim((string) ($filters['q'] ?? ''));

        $builder = $this->saldoModel
            ->select(
                'manutencao_estoque_saldos.*, '
                . 'manutencao_pecas.codigo_sku, manutencao_pecas.nome AS peca_nome, '
                . 'manutencao_pecas.unidade_medida, manutencao_pecas.categoria, '
                . 'endereco_empresa.nome_unidade'
            )
            ->join('manutencao_pecas', 'manutencao_pecas.id = manutencao_estoque_saldos.peca_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_estoque_saldos.unidade_id', 'inner');

        if ($scopedEmpresaId !== null) {
            $builder->where('manutencao_estoque_saldos.empresa_id', $scopedEmpresaId);
        }

        if ($unidadeId !== null) {
            $builder->where('manutencao_estoque_saldos.unidade_id', $unidadeId);
        }

        if ($abaixoMinimo) {
            $builder->where('manutencao_estoque_saldos.estoque_minimo >', 0)
                ->where('manutencao_estoque_saldos.estoque_atual <= manutencao_estoque_saldos.estoque_minimo', null, false);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('manutencao_pecas.codigo_sku', $search)
                ->orLike('manutencao_pecas.nome', $search)
                ->orLike('manutencao_estoque_saldos.localizacao', $search)
                ->groupEnd();
        }

        /** @var list<EstoqueSaldo> $saldos */
        $saldos = $builder
            ->orderBy('endereco_empresa.nome_unidade', 'ASC')
            ->orderBy('manutencao_pecas.nome', 'ASC')
            ->findAll();

        $totalAbaixoMinimo  = 0;
        $valorTotalEstimado = 0.0;

        foreach ($saldos as $saldo) {
            if ($saldo->isAbaixoDoMinimo()) {
                $totalAbaixoMinimo++;
            }

            if ($saldo->ultimo_custo !== null) {
                $valorTotalEstimado += ((float) $saldo->estoque_atual) * ((float) $saldo->ultimo_custo);
            }
        }

        $headerEmpresaId = $scopedEmpresaId;
        if ($headerEmpresaId === null && isset($saldos[0])) {
            $headerEmpresaId = $saldos[0]->empresa_id;
        }

        [$empresa, $unidade] = $this->resolveContextoInstitucional($headerEmpresaId, $unidadeId);

        return [
            'saldos' => $saldos,
            'resumo' => [
                'total_itens'          => count($saldos),
                'total_abaixo_minimo'  => $totalAbaixoMinimo,
                'valor_total_estimado' => round($valorTotalEstimado, 2),
            ],
            'empresa' => $empresa,
            'unidade' => $unidade,
        ];
    }

    /**
     * Resolve o empresa_id efetivo respeitando o isolamento do TenantService.
     */
    private function resolveScopedEmpresaId(?int $requestedEmpresaId): ?int
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            return $this->tenantService->currentEmpresaId() ?? 0;
        }

        return ($requestedEmpresaId !== null && $requestedEmpresaId > 0) ? $requestedEmpresaId : null;
    }

    /**
     * Aplica filtros de empresa e unidade em Query Builders diretos.
     */
    private function applyTenantFilters(
        \CodeIgniter\Database\BaseBuilder $builder,
        string $table,
        ?int $empresaId,
        ?int $unidadeId
    ): void {
        if ($empresaId !== null) {
            $builder->where("{$table}.empresa_id", $empresaId);
        }

        if ($unidadeId !== null && $unidadeId > 0) {
            $builder->where("{$table}.unidade_id", $unidadeId);
        }
    }

    /**
     * Resolve Empresa e Unidade para o cabeçalho institucional dos relatórios impressos.
     *
     * @return array{0: Empresa|null, 1: EnderecoEmpresa|null}
     */
    private function resolveContextoInstitucional(?int $empresaId, ?int $unidadeId): array
    {
        if ($empresaId === null || $empresaId <= 0) {
            $landing = $this->empresaService->getCachedForLanding();

            return [$landing['empresa'] ?? null, $landing['unidade_principal'] ?? null];
        }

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
}