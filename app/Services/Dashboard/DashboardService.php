<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Modules\Manutencao\Services\RelatorioManutencaoService;

/**
 * Serviço responsável por consolidar KPIs executivos e listas acionáveis da Dashboard
 * respeitando o isolamento multi-empresa (TenantService) e módulos plug-and-play instalados.
 */
class DashboardService
{
    private const CACHE_TTL = 60;

    private TenantService $tenantService;
    private BaseConnection $db;

    /**
     * Construtor com injeção opcional de dependências.
     */
    public function __construct(
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->tenantService =$tenantService ?? new TenantService();
        $this->db            =$db ?? db_connect();
    }

    /**
     * Retorna o painel consolidado de KPIs e alertas prioritários para o usuário atual.
     *
     * @param int|null $requestedEmpresaId Filtro de empresa (aplicado apenas para Global Admin).
     * @param bool     $forceRefresh       Quando true, ignora e renova o cache.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(?int $requestedEmpresaId = null, bool$forceRefresh = false): array
    {
        $scopedEmpresaId =$this->resolveScopedEmpresaId($requestedEmpresaId);$cacheKey        = 'admin_dashboard_v1_' . ($scopedEmpresaId === null ? 'global' : 'emp_' . $scopedEmpresaId);

        if ($forceRefresh) {
            cache()->delete($cacheKey);
        }

        return cache()->remember($cacheKey, self::CACHE_TTL, function () use ($scopedEmpresaId): array {
            return [
                'scoped_empresa_id' => $scopedEmpresaId,
                'gerado_em'         => Time::now()->toLocalizedString('dd/MM/yyyy HH:mm'),
                'core'              => $this->getCoreKpis($scopedEmpresaId),
                'comercial'         => $this->getComercialKpis($scopedEmpresaId),
                'manutencao'        => $this->getManutencaoKpis($scopedEmpresaId),
            ];
        });
    }

    /**
     * Resolve o empresa_id efetivo garantindo isolamento anti-IDOR.
     */
    private function resolveScopedEmpresaId(?int $requestedEmpresaId): ?int
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            return $this->tenantService->currentEmpresaId() ?? 0;
        }

        return ($requestedEmpresaId !== null && $requestedEmpresaId > 0) ?$requestedEmpresaId : null;
    }

    /**
     * Consolida KPIs do núcleo: Usuários, Empresas e Unidades/Filiais.
     *
     * @return array{
     *     total_users: int,
     *     active_users: int,
     *     total_empresas: int,
     *     total_unidades: int
     * }
     */
    private function getCoreKpis(?int $empresaId): array
    {
        $totalUsers    = 0;
        $activeUsers   = 0;
        $totalEmpresas = 0;
        $totalUnidades = 0;

        if ($this->db->tableExists('users')) {
            $hasEmpresaCol =$this->db->fieldExists('empresa_id', 'users');
            $hasDeletedAt  =$this->db->fieldExists('deleted_at', 'users');

            $usersBuilder =$this->db->table('users')
                ->select('COUNT(*) AS total, SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) AS ativos');

            if ($hasDeletedAt) {$usersBuilder->where('deleted_at', null);
            }

            if ($empresaId !== null &&$hasEmpresaCol) {
                $usersBuilder->where('empresa_id',$empresaId);
            }

            $row         =$usersBuilder->get()->getRowArray();
            $totalUsers  = (int) ($row['total'] ?? 0);
            $activeUsers = (int) ($row['ativos'] ?? 0);
        }

        if ($this->db->tableExists('empresas')) {
            $empBuilder =$this->db->table('empresas');

            if ($this->db->fieldExists('deleted_at', 'empresas')) {$empBuilder->where('deleted_at', null);
            }

            if ($empresaId !== null) {
                $empBuilder->where('id',$empresaId);
            }

            $totalEmpresas = (int)$empBuilder->countAllResults();
        }

        if ($this->db->tableExists('endereco_empresa')) {
            $uniBuilder =$this->db->table('endereco_empresa');

            if ($this->db->fieldExists('deleted_at', 'endereco_empresa')) {$uniBuilder->where('deleted_at', null);
            }

            if ($this->db->fieldExists('ativo', 'endereco_empresa')) {$uniBuilder->where('ativo', 1);
            }

            if ($empresaId !== null) {
                $uniBuilder->where('empresa_id',$empresaId);
            }

            $totalUnidades = (int)$uniBuilder->countAllResults();
        }

        return [
            'total_users'    => $totalUsers,
            'active_users'   => $activeUsers,
            'total_empresas' => $totalEmpresas,
            'total_unidades' => $totalUnidades,
        ];
    }

    /**
     * Consolida KPIs do módulo Comercial: Clientes, Contratos/Aditivos, Produtos e Orçamentos.
     *
     * @return array<string, mixed>
     */
    private function getComercialKpis(?int $empresaId): array
    {
        $hasClientes   =$this->db->tableExists('clientes');
        $hasContratos  =$this->db->tableExists('cliente_contratos');
        $hasProdutos   =$this->db->tableExists('comercial_produtos');
        $hasOrcamentos =$this->db->tableExists('comercial_orcamentos');

        $result = [
            'disponivel' => in_array(true, [$hasClientes, $hasContratos, $hasProdutos, $hasOrcamentos], true),
            'has_clientes'          => $hasClientes,
            'has_contratos'         => $hasContratos,
            'has_produtos'          => $hasProdutos,
            'has_orcamentos'        => $hasOrcamentos,
            'clientes_ativos'       => 0,
            'clientes_total'        => 0,
            'produtos_ativos'       => 0,
            'servicos_ativos'       => 0,
            'contratos_ativos'      => 0,
            'mrr_contratos'         => 0.0,
            'valor_global_ativo'    => 0.0,
            'contratos_vencendo'    => [],
            'orcamentos'            => [
                'em_aberto'          => 0,
                'valor_negociacao'   => 0.0,
                'aprovados_mes'      => 0,
                'valor_aprovado_mes' => 0.0,
                'vencidos'           => 0,
                'taxa_conversao_30d' => null,
                'por_status'         => [],
                'recentes_abertos'   => [],
            ],
        ];

        if ($hasClientes) {
            $cliBuilder =$this->db->table('clientes')
                ->select("COUNT(*) AS total, SUM(CASE WHEN status = 'ativo' THEN 1 ELSE 0 END) AS ativos")
                ->where('deleted_at', null);

            if ($empresaId !== null) {
                $cliBuilder->where('empresa_id',$empresaId);
            }

            $row                      =$cliBuilder->get()->getRowArray();
            $result['clientes_total'] = (int) ($row['total'] ?? 0);
            $result['clientes_ativos'] = (int) ($row['ativos'] ?? 0);
        }

        if ($hasProdutos) {
            $prodBuilder =$this->db->table('comercial_produtos')
                ->select(
                    "SUM(CASE WHEN tipo = 'produto' THEN 1 ELSE 0 END) AS produtos, "
                    . "SUM(CASE WHEN tipo = 'servico' THEN 1 ELSE 0 END) AS servicos"
                )
                ->where('deleted_at', null)
                ->where('ativo', 1);

            if ($empresaId !== null) {
                $prodBuilder->where('empresa_id',$empresaId);
            }

            $row                       =$prodBuilder->get()->getRowArray();
            $result['produtos_ativos'] = (int) ($row['produtos'] ?? 0);
            $result['servicos_ativos'] = (int) ($row['servicos'] ?? 0);
        }

        if ($hasContratos) {$contratosData                = $this->getContratosConsolidados($empresaId);
            $result['contratos_ativos']   =$contratosData['ativos'];
            $result['mrr_contratos']      =$contratosData['mrr'];
            $result['valor_global_ativo'] =$contratosData['valor_global'];
            $result['contratos_vencendo'] =$contratosData['vencendo'];
        }

        if ($hasOrcamentos) {$result['orcamentos'] = $this->getOrcamentosResumo($empresaId);
        }

        return $result;
    }

    /**
     * Calcula contratos ativos consolidados com aditivos (MRR, valor global e alertas de vencimento).
     *
     * @return array{
     *     ativos: int,
     *     mrr: float,
     *     valor_global: float,
     *     vencendo: list<array<string, mixed>>
     * }
     */
    private function getContratosConsolidados(?int $empresaId): array
    {
        $hasAditivos =$this->db->tableExists('cliente_contrato_aditivos');
        $params      = [];$tenantSql   = '';

        if ($empresaId !== null) {$tenantSql = ' AND c.empresa_id = ?';
            $params[]  =$empresaId;
        }

        $aditivosJoin =$hasAditivos
            ? "LEFT JOIN (
                    SELECT
                        contrato_id,
                        COALESCE(SUM(valor_mensal), 0) AS soma_mensal,
                        COALESCE(SUM(valor_global), 0) AS soma_global,
                        MAX(nova_data_fim) AS maior_nova_data_fim
                    FROM cliente_contrato_aditivos
                    WHERE deleted_at IS NULL
                    GROUP BY contrato_id
               ) ad ON ad.contrato_id = c.id"
            : '';

        $somaMensalExpr =$hasAditivos
            ? 'COALESCE(c.valor_mensal, 0) + COALESCE(ad.soma_mensal, 0)'
            : 'COALESCE(c.valor_mensal, 0)';

        $somaGlobalExpr =$hasAditivos
            ? 'COALESCE(c.valor_global, 0) + COALESCE(ad.soma_global, 0)'
            : 'COALESCE(c.valor_global, 0)';

        $summarySql = "
            SELECT
                COUNT(*) AS total_ativos,
                COALESCE(SUM({$somaMensalExpr}), 0) AS mrr_total,
                COALESCE(SUM({$somaGlobalExpr}), 0) AS global_total
            FROM cliente_contratos c
            {$aditivosJoin}
            WHERE c.deleted_at IS NULL
              AND c.status = 'ativo'
              {$tenantSql}
        ";

        $summaryRow =$this->db->query($summarySql,$params)->getRowArray();

        $dataFimVigenteExpr =$hasAditivos
            ? 'CASE
                   WHEN ad.maior_nova_data_fim IS NULL THEN c.data_fim
                   WHEN c.data_fim IS NULL THEN ad.maior_nova_data_fim
                   WHEN ad.maior_nova_data_fim > c.data_fim THEN ad.maior_nova_data_fim
                   ELSE c.data_fim
               END'
            : 'c.data_fim';

        $hoje      = Time::today()->toDateString();$limite30d = Time::today()->addDays(30)->toDateString();

        $alertParams = [$hoje];
        if ($empresaId !== null) {
            $alertParams[] =$empresaId;
        }
        $alertParams[] =$limite30d;

        $alertsSql = "
            SELECT
                c.id,
                c.cliente_id,
                c.numero_contrato,
                c.titulo,
                cl.razao_social,
                cl.nome_fantasia,
                ({$dataFimVigenteExpr}) AS data_fim_vigente,
                DATEDIFF(({$dataFimVigenteExpr}), ?) AS dias_restantes,
                ({$somaMensalExpr}) AS valor_mensal_atual
            FROM cliente_contratos c
            INNER JOIN clientes cl ON cl.id = c.cliente_id AND cl.deleted_at IS NULL
            {$aditivosJoin}
            WHERE c.deleted_at IS NULL
              AND c.status = 'ativo'
              {$tenantSql}
            HAVING data_fim_vigente IS NOT NULL
               AND data_fim_vigente <= ?
            ORDER BY data_fim_vigente ASC
            LIMIT 6
        ";

        $vencendoRows =$this->db->query($alertsSql,$alertParams)->getResultArray();

        return [
            'ativos'       => (int) ($summaryRow['total_ativos'] ?? 0), 'mrr'          => round((float) ($summaryRow['mrr_total'] ?? 0), 2),
            'valor_global' => round((float) ($summaryRow['global_total'] ?? 0), 2), 'vencendo'     =>$vencendoRows,
        ];
    }

    /**
     * Consolida indicadores e funil de orçamentos comerciais com detecção segura de coluna total.
     *
     * @return array<string, mixed>
     */
    private function getOrcamentosResumo(?int $empresaId): array
    {
        $fields   = $this->db->getFieldNames('comercial_orcamentos');$totalCol = null;

        foreach (['valor_total', 'total_geral', 'valor_liquido', 'total'] as $candidate) {
            if (in_array($candidate,$fields, true)) {
                $totalCol =$candidate;
                break;
            }
        }

        $valorExpr   = $totalCol !== null ? "COALESCE({$totalCol}, 0)" : '0';
        $hoje        = Time::today()->toDateString();$inicioMes   = Time::today()->setDay(1)->toDateString();
        $limite30d   = Time::today()->subDays(30)->toDateString();$abertosList = ['rascunho', 'enviado', 'em_negociacao'];

        $statusBuilder =$this->db->table('comercial_orcamentos')
            ->select("status, COUNT(*) AS quantidade, SUM({$valorExpr}) AS valor_total")
            ->where('deleted_at', null)
            ->groupBy('status');

        if ($empresaId !== null) {
            $statusBuilder->where('empresa_id',$empresaId);
        }

        $statusRows =$statusBuilder->get()->getResultArray();

        $porStatus       = [];$emAberto        = 0;
        $valorNegociacao = 0.0;

        foreach ($statusRows as$row) {
            $st  = (string) ($row['status'] ?? 'outro');
            $qty = (int) ($row['quantidade'] ?? 0);
            $val = round((float) ($row['valor_total'] ?? 0), 2);

            $porStatus[$st] = [
                'quantidade' => $qty,
                'valor'      => $val,
            ];

            if (in_array($st,$abertosList, true)) {
                $emAberto        +=$qty;
                $valorNegociacao +=$val;
            }
        }

        $aprovadosBuilder =$this->db->table('comercial_orcamentos')
            ->select("COUNT(*) AS quantidade, SUM({$valorExpr}) AS valor_total")
            ->where('deleted_at', null)
            ->where('status', 'aprovado')
            ->where('data_emissao >=', $inicioMes);

        if ($empresaId !== null) {
            $aprovadosBuilder->where('empresa_id',$empresaId);
        }

        $aprovadosRow =$aprovadosBuilder->get()->getRowArray();

        $vencidosBuilder =$this->db->table('comercial_orcamentos')
            ->where('deleted_at', null)
            ->whereIn('status', $abertosList)
            ->where('data_validade <', $hoje);

        if ($empresaId !== null) {
            $vencidosBuilder->where('empresa_id',$empresaId);
        }

        $vencidos = (int)$vencidosBuilder->countAllResults();

        $convBuilder =$this->db->table('comercial_orcamentos')
            ->select(
                "SUM(CASE WHEN status = 'aprovado' THEN 1 ELSE 0 END) AS aprovados, "
                . "SUM(CASE WHEN status IN ('aprovado', 'rejeitado', 'cancelado') THEN 1 ELSE 0 END) AS decididos"
            )
            ->where('deleted_at', null)
            ->where('data_emissao >=', $limite30d);

        if ($empresaId !== null) {
            $convBuilder->where('empresa_id',$empresaId);
        }

        $convRow   =$convBuilder->get()->getRowArray();
        $decididos = (int) ($convRow['decididos'] ?? 0);
        $taxaConv  =$decididos > 0 ? round((((int) ($convRow['aprovados'] ?? 0)) /$decididos) * 100, 1) : null;

        $recentesBuilder =$this->db->table('comercial_orcamentos')
            ->select("id, numero_orcamento, titulo, cliente_nome, status, data_validade, {$valorExpr} AS valor_total")
            ->where('deleted_at', null)
            ->whereIn('status', $abertosList);

        if ($empresaId !== null) {
            $recentesBuilder->where('empresa_id',$empresaId);
        }

        $recentesAbertos =$recentesBuilder
            ->orderBy('data_validade', 'ASC')
            ->orderBy('id', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        return [
            'em_aberto'          => $emAberto,
            'valor_negociacao'   => round($valorNegociacao, 2),
            'aprovados_mes'      => (int) ($aprovadosRow['quantidade'] ?? 0), 'valor_aprovado_mes' => round((float) ($aprovadosRow['valor_total'] ?? 0), 2),
            'vencidos'           => $vencidos, 'taxa_conversao_30d' =>$taxaConv,
            'por_status'         => $porStatus,
            'recentes_abertos'   => $recentesAbertos,
        ];
    }

    /**
     * Reutiliza RelatorioManutencaoService quando o módulo de Manutenção está instalado
     * e complementa com a distribuição de disponibilidade do parque de máquinas.
     *
     * @return array<string, mixed>
     */
    private function getManutencaoKpis(?int $empresaId): array
    {
        $moduleInstalled = class_exists(RelatorioManutencaoService::class)
            && $this->db->tableExists('manutencao_chamados')
            && $this->db->tableExists('manutencao_maquinas');

        if (! $moduleInstalled) {
            return ['disponivel' => false];
        }

        $relatorioService = new RelatorioManutencaoService();$indicadores      = $relatorioService->getIndicadoresDashboard($empresaId);

        $maqBuilder =$this->db->table('manutencao_maquinas')
            ->select('status, COUNT(*) AS total')
            ->where('deleted_at', null)
            ->groupBy('status');

        if ($empresaId !== null) {
            $maqBuilder->where('empresa_id',$empresaId);
        }

        $maqRows = $maqBuilder->get()->getResultArray();$maquinas = [
            'total'            => 0,
            'operacional'      => 0,
            'em_manutencao'    => 0,
            'parada'           => 0,
            'inativa'          => 0,
            'disponibilidade'  => 100.0,
        ];

        foreach ($maqRows as$row) {
            $st    = (string) ($row['status'] ?? '');
            $total = (int) ($row['total'] ?? 0);

            if (array_key_exists($st, $maquinas)) {$maquinas[$st] =$total;
            }

            if ($st !== 'inativa') {
                $maquinas['total'] +=$total;
            }
        }

        if ($maquinas['total'] > 0) {$maquinas['disponibilidade'] = round(($maquinas['operacional'] /$maquinas['total']) * 100, 1);
        }

        return [
            'disponivel'        => true,
            'kpis'              => $indicadores['kpis'],
            'chamados_criticos' => array_slice($indicadores['chamados_criticos'], 0, 6),
            'alertas_estoque'   => array_slice($indicadores['alertas_estoque'], 0, 6), 'maquinas'          =>$maquinas,
        ];
    }
}