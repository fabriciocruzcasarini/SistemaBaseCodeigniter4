<?php

declare(strict_types=1);

namespace Modules\Manutencao\Services;

use App\Services\Company\TenantService;
use CodeIgniter\Pager\Pager;
use DomainException;
use Modules\Empresa\Models\EmpresaModel;
use Modules\Manutencao\Entities\EstoqueSaldo;
use Modules\Manutencao\Entities\Peca;
use Modules\Manutencao\Models\EstoqueSaldoModel;
use Modules\Manutencao\Models\PecaModel;

/**
 * Serviço de regras de negócio para o catálogo corporativo de peças de manutenção.
 */
class PecaService
{
    private PecaModel $pecaModel;
    private EstoqueSaldoModel $saldoModel;
    private EmpresaModel $empresaModel;
    private TenantService $tenantService;

    public function __construct(
        ?PecaModel $pecaModel = null,
        ?EstoqueSaldoModel $saldoModel = null,
        ?EmpresaModel $empresaModel = null,
        ?TenantService $tenantService = null
    ) {
        $this->pecaModel     = $pecaModel ?? new PecaModel();
        $this->saldoModel    = $saldoModel ?? new EstoqueSaldoModel();
        $this->empresaModel  = $empresaModel ?? new EmpresaModel();
        $this->tenantService = $tenantService ?? new TenantService();
    }

    /**
     * Lista peças do catálogo com total consolidado em todas as unidades da empresa.
     *
     * @param array{
     *     q?: string|null,
     *     empresa_id?: int|null,
     *     categoria?: string|null,
     *     ativo?: string|null
     * } $filters
     *
     * @return array{pecas: list<Peca>, pager: Pager}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $builder = $this->pecaModel
            ->select(
                'manutencao_pecas.*, empresas.nome_fantasia AS empresa_nome, '
                . 'COALESCE((SELECT SUM(s.estoque_atual) FROM manutencao_estoque_saldos s '
                . 'WHERE s.peca_id = manutencao_pecas.id AND s.deleted_at IS NULL), 0) AS estoque_total'
            )
            ->join('empresas', 'empresas.id = manutencao_pecas.empresa_id', 'inner');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('manutencao_pecas.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif (! empty($filters['empresa_id']) && (int) $filters['empresa_id'] > 0) {
            $builder->where('manutencao_pecas.empresa_id', (int) $filters['empresa_id']);
        }

        $categoria = trim((string) ($filters['categoria'] ?? ''));

        if ($categoria !== '') {
            $builder->like('manutencao_pecas.categoria', $categoria);
        }

        if (isset($filters['ativo']) && ($filters['ativo'] === '0' || $filters['ativo'] === '1')) {
            $builder->where('manutencao_pecas.ativo', (int) $filters['ativo']);
        }

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $builder->groupStart()
                ->like('manutencao_pecas.codigo_sku', $search)
                ->orLike('manutencao_pecas.nome', $search)
                ->orLike('manutencao_pecas.categoria', $search)
                ->groupEnd();
        }

        return [
            'pecas' => $builder->orderBy('manutencao_pecas.nome', 'ASC')->paginate($perPage),
            'pager' => $this->pecaModel->pager,
        ];
    }

    /**
     * Busca uma peça por ID validando acesso do tenant.
     */
    public function findForCurrentUser(int $id): ?Peca
    {
        /** @var Peca|null $peca */
        $peca = $this->pecaModel
            ->select('manutencao_pecas.*, empresas.nome_fantasia AS empresa_nome')
            ->join('empresas', 'empresas.id = manutencao_pecas.empresa_id', 'inner')
            ->find($id);

        if ($peca === null) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($peca->empresa_id);

        return $peca;
    }

    /**
     * Retorna a distribuição de saldos de uma peça por unidade da empresa.
     *
     * @return list<EstoqueSaldo>
     */
    public function listSaldosPorUnidade(int $pecaId): array
    {
        $peca = $this->findForCurrentUser($pecaId);

        if ($peca === null) {
            return [];
        }

        return $this->saldoModel->findSaldosByPeca($peca->empresa_id, $pecaId);
    }

    /**
     * Lista peças ativas para selects de entrada/movimentação de estoque.
     *
     * @return list<Peca>
     */
    public function listAtivasForSelect(?int $empresaId = null): array
    {
        $builder = $this->pecaModel->where('ativo', 1);

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif ($empresaId !== null && $empresaId > 0) {
            $builder->where('empresa_id', $empresaId);
        }

        return $builder->orderBy('nome', 'ASC')->findAll();
    }

    /**
     * Cadastra uma nova peça no catálogo corporativo da empresa.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Peca
    {
        $requestedEmpresaId = isset($data['empresa_id']) && $data['empresa_id'] !== ''
            ? (int) $data['empresa_id']
            : null;

        $empresaId = $this->tenantService->resolveEmpresaIdForWrite($requestedEmpresaId);

        if ($this->empresaModel->find($empresaId) === null) {
            throw new DomainException('A empresa selecionada não existe.');
        }

        $payload               = $this->preparePayload($data);
        $payload['empresa_id'] = $empresaId;

        if ($this->pecaModel->existsSkuNaEmpresa($empresaId, $payload['codigo_sku'])) {
            throw new DomainException(
                sprintf('Já existe uma peça cadastrada com o SKU "%s" nesta empresa.', $payload['codigo_sku'])
            );
        }

        $peca = new Peca($payload);
        $this->pecaModel->insert($peca);
        $id = (int) $this->pecaModel->getInsertID();

        /** @var Peca $created */
        $created = $this->findForCurrentUser($id);

        return $created;
    }

    /**
     * Atualiza uma peça existente no catálogo.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): Peca
    {
        $peca = $this->findForCurrentUser($id);

        if ($peca === null) {
            throw new DomainException('Peça não encontrada.');
        }

        $payload = $this->preparePayload($data);

        if ($this->pecaModel->existsSkuNaEmpresa($peca->empresa_id, $payload['codigo_sku'], $id)) {
            throw new DomainException(
                sprintf('Já existe outra peça com o SKU "%s" nesta empresa.', $payload['codigo_sku'])
            );
        }

        $peca->fill($payload);
        $this->pecaModel->save($peca);

        /** @var Peca $updated */
        $updated = $this->findForCurrentUser($id);

        return $updated;
    }

    /**
     * Exclui logicamente (soft delete) uma peça apenas se não houver saldo positivo em nenhuma unidade.
     */
    public function delete(int $id): void
    {
        $peca = $this->findForCurrentUser($id);

        if ($peca === null) {
            throw new DomainException('Peça não encontrada.');
        }

        $saldosPositivos = $this->saldoModel
            ->where('empresa_id', $peca->empresa_id)
            ->where('peca_id', $id)
            ->where('estoque_atual >', 0)
            ->countAllResults();

        if ($saldosPositivos > 0) {
            throw new DomainException(
                'Não é possível excluir esta peça enquanto houver saldo disponível em estoque em alguma unidade.'
            );
        }

        $this->pecaModel->delete($id);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $unidadeMedida = (string) ($data['unidade_medida'] ?? 'un');
        if (! array_key_exists($unidadeMedida, Peca::UNIDADES_MEDIDA)) {
            $unidadeMedida = 'un';
        }

        return [
            'codigo_sku'     => strtoupper(trim((string) ($data['codigo_sku'] ?? ''))),
            'nome'           => trim((string) ($data['nome'] ?? '')),
            'descricao'      => $this->nullIfEmpty($data['descricao'] ?? null),
            'categoria'      => $this->nullIfEmpty($data['categoria'] ?? null),
            'unidade_medida' => $unidadeMedida,
            'ativo'          => isset($data['ativo']) ? (int) (bool) $data['ativo'] : 1,
        ];
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}