<?php

declare(strict_types=1);

namespace Modules\Manutencao\Services;

use App\Services\Company\TenantService;
use CodeIgniter\Pager\Pager;
use DomainException;
use Modules\Empresa\Entities\EnderecoEmpresa;
use Modules\Empresa\Models\EmpresaModel;
use Modules\Empresa\Models\EnderecoEmpresaModel;
use Modules\Manutencao\Entities\Maquina;
use Modules\Manutencao\Models\ChamadoModel;
use Modules\Manutencao\Models\MaquinaModel;

/**
 * Serviço de regras de negócio para gerenciamento de máquinas e ativos industriais.
 */
class MaquinaService
{
    private MaquinaModel $maquinaModel;
    private ChamadoModel $chamadoModel;
    private EmpresaModel $empresaModel;
    private EnderecoEmpresaModel $enderecoModel;
    private TenantService $tenantService;

    public function __construct(
        ?MaquinaModel $maquinaModel = null,
        ?ChamadoModel $chamadoModel = null,
        ?EmpresaModel $empresaModel = null,
        ?EnderecoEmpresaModel $enderecoModel = null,
        ?TenantService $tenantService = null
    ) {
        $this->maquinaModel  = $maquinaModel ?? new MaquinaModel();
        $this->chamadoModel  = $chamadoModel ?? new ChamadoModel();
        $this->empresaModel  = $empresaModel ?? new EmpresaModel();
        $this->enderecoModel = $enderecoModel ?? new EnderecoEmpresaModel();
        $this->tenantService = $tenantService ?? new TenantService();
    }

    /**
     * Lista máquinas paginadas com filtros e isolamento multi-empresa.
     *
     * @param array{
     *     q?: string|null,
     *     empresa_id?: int|null,
     *     unidade_id?: int|null,
     *     status?: string|null,
     *     criticidade?: string|null
     * } $filters
     *
     * @return array{maquinas: list<Maquina>, pager: Pager}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $builder = $this->maquinaModel
            ->select('manutencao_maquinas.*, empresas.nome_fantasia AS empresa_nome, endereco_empresa.nome_unidade')
            ->join('empresas', 'empresas.id = manutencao_maquinas.empresa_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_maquinas.unidade_id', 'inner');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('manutencao_maquinas.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif (! empty($filters['empresa_id']) && (int) $filters['empresa_id'] > 0) {
            $builder->where('manutencao_maquinas.empresa_id', (int) $filters['empresa_id']);
        }

        if (! empty($filters['unidade_id']) && (int) $filters['unidade_id'] > 0) {
            $builder->where('manutencao_maquinas.unidade_id', (int) $filters['unidade_id']);
        }

        $status = trim((string) ($filters['status'] ?? ''));

        if ($status !== '' && array_key_exists($status, Maquina::STATUS_LABELS)) {
            $builder->where('manutencao_maquinas.status', $status);
        }

        $criticidade = trim((string) ($filters['criticidade'] ?? ''));

        if ($criticidade !== '' && array_key_exists($criticidade, Maquina::CRITICIDADE_LABELS)) {
            $builder->where('manutencao_maquinas.criticidade', $criticidade);
        }

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $builder->groupStart()
                ->like('manutencao_maquinas.codigo_patrimonio', $search)
                ->orLike('manutencao_maquinas.nome', $search)
                ->orLike('manutencao_maquinas.fabricante', $search)
                ->orLike('manutencao_maquinas.modelo', $search)
                ->orLike('manutencao_maquinas.setor_linha', $search)
                ->groupEnd();
        }

        return [
            'maquinas' => $builder
                ->orderBy('endereco_empresa.nome_unidade', 'ASC')
                ->orderBy('manutencao_maquinas.nome', 'ASC')
                ->paginate($perPage),
            'pager' => $this->maquinaModel->pager,
        ];
    }

    /**
     * Busca uma máquina por ID validando permissão de acesso do tenant.
     */
    public function findForCurrentUser(int $id): ?Maquina
    {
        /** @var Maquina|null $maquina */
        $maquina = $this->maquinaModel
            ->select('manutencao_maquinas.*, empresas.nome_fantasia AS empresa_nome, endereco_empresa.nome_unidade')
            ->join('empresas', 'empresas.id = manutencao_maquinas.empresa_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_maquinas.unidade_id', 'inner')
            ->find($id);

        if ($maquina === null) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($maquina->empresa_id);

        return $maquina;
    }

    /**
     * Retorna máquinas ativas acessíveis ao usuário atual para selects de abertura de chamados.
     *
     * @return list<Maquina>
     */
    public function listAtivasForSelect(?int $empresaId = null, ?int $unidadeId = null): array
    {
        $builder = $this->maquinaModel
            ->select('manutencao_maquinas.*, endereco_empresa.nome_unidade')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_maquinas.unidade_id', 'inner')
            ->where('manutencao_maquinas.status !=', 'inativa');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('manutencao_maquinas.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif ($empresaId !== null && $empresaId > 0) {
            $builder->where('manutencao_maquinas.empresa_id', $empresaId);
        }

        if ($unidadeId !== null && $unidadeId > 0) {
            $builder->where('manutencao_maquinas.unidade_id', $unidadeId);
        }

        return $builder
            ->orderBy('endereco_empresa.nome_unidade', 'ASC')
            ->orderBy('manutencao_maquinas.nome', 'ASC')
            ->findAll();
    }

    /**
     * Retorna as unidades ativas acessíveis ao usuário atual para selects e filtros.
     *
     * @return list<EnderecoEmpresa>
     */
    public function listUnidadesForCurrentUser(?int $empresaId = null): array
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            $userEmpresaId = $this->tenantService->currentEmpresaId();

            return $userEmpresaId !== null
                ? $this->enderecoModel->findByEmpresa($userEmpresaId, true)
                : [];
        }

        if ($empresaId !== null && $empresaId > 0) {
            return $this->enderecoModel->findByEmpresa($empresaId, true);
        }

        return $this->enderecoModel
            ->select('endereco_empresa.*, empresas.nome_fantasia AS empresa_nome')
            ->join('empresas', 'empresas.id = endereco_empresa.empresa_id', 'inner')
            ->where('endereco_empresa.ativo', 1)
            ->orderBy('empresas.nome_fantasia', 'ASC')
            ->orderBy('endereco_empresa.nome_unidade', 'ASC')
            ->findAll();
    }

    /**
     * Cadastra uma nova máquina validando vínculo da unidade e unicidade do patrimônio.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Maquina
    {
        $requestedEmpresaId = isset($data['empresa_id']) && $data['empresa_id'] !== ''
            ? (int) $data['empresa_id']
            : null;

        $empresaId = $this->tenantService->resolveEmpresaIdForWrite($requestedEmpresaId);

        if ($this->empresaModel->find($empresaId) === null) {
            throw new DomainException('A empresa selecionada não existe.');
        }

        $unidadeId = (int) ($data['unidade_id'] ?? 0);
        $this->assertUnidadeBelongsToEmpresa($unidadeId, $empresaId);

        $payload               = $this->preparePayload($data);
        $payload['empresa_id'] = $empresaId;
        $payload['unidade_id'] = $unidadeId;

        if ($this->maquinaModel->existsCodigoNaEmpresa($empresaId, $payload['codigo_patrimonio'])) {
            throw new DomainException(
                sprintf('Já existe uma máquina cadastrada com o patrimônio "%s" nesta empresa.', $payload['codigo_patrimonio'])
            );
        }

        $maquina = new Maquina($payload);
        $this->maquinaModel->insert($maquina);
        $id = (int) $this->maquinaModel->getInsertID();

        /** @var Maquina $created */
        $created = $this->findForCurrentUser($id);

        return $created;
    }

    /**
     * Atualiza uma máquina existente.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): Maquina
    {
        $maquina = $this->findForCurrentUser($id);

        if ($maquina === null) {
            throw new DomainException('Máquina não encontrada.');
        }

        $unidadeId = (int) ($data['unidade_id'] ?? $maquina->unidade_id);
        $this->assertUnidadeBelongsToEmpresa($unidadeId, $maquina->empresa_id);

        $payload               = $this->preparePayload($data);
        $payload['unidade_id'] = $unidadeId;

        if ($this->maquinaModel->existsCodigoNaEmpresa($maquina->empresa_id, $payload['codigo_patrimonio'], $id)) {
            throw new DomainException(
                sprintf('Já existe outra máquina com o patrimônio "%s" nesta empresa.', $payload['codigo_patrimonio'])
            );
        }

        $maquina->fill($payload);
        $this->maquinaModel->save($maquina);

        /** @var Maquina $updated */
        $updated = $this->findForCurrentUser($id);

        return $updated;
    }

    /**
     * Exclui logicamente (soft delete) uma máquina sem chamados em aberto.
     */
    public function delete(int $id): void
    {
        $maquina = $this->findForCurrentUser($id);

        if ($maquina === null) {
            throw new DomainException('Máquina não encontrada.');
        }

        $chamadosAbertos = $this->chamadoModel->countEmAbertoByMaquina($maquina->empresa_id, $id);

        if ($chamadosAbertos > 0) {
            throw new DomainException(
                sprintf('Não é possível excluir esta máquina pois existem %d chamado(s) em aberto vinculados a ela.', $chamadosAbertos)
            );
        }

        $this->maquinaModel->delete($id);
    }

    /**
     * Garante que a unidade selecionada existe e pertence à empresa informada.
     */
    private function assertUnidadeBelongsToEmpresa(int $unidadeId, int $empresaId): void
    {
        if ($unidadeId <= 0) {
            throw new DomainException('Selecione uma unidade válida.');
        }

        /** @var EnderecoEmpresa|null $unidade */
        $unidade = $this->enderecoModel->find($unidadeId);

        if ($unidade === null || $unidade->empresa_id !== $empresaId) {
            throw new DomainException('A unidade informada não pertence à empresa selecionada.');
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $criticidade = (string) ($data['criticidade'] ?? 'media');
        if (! array_key_exists($criticidade, Maquina::CRITICIDADE_LABELS)) {
            $criticidade = 'media';
        }

        $status = (string) ($data['status'] ?? 'operacional');
        if (! array_key_exists($status, Maquina::STATUS_LABELS)) {
            $status = 'operacional';
        }

        return [
            'codigo_patrimonio' => strtoupper(trim((string) ($data['codigo_patrimonio'] ?? ''))),
            'nome'              => trim((string) ($data['nome'] ?? '')),
            'fabricante'        => $this->nullIfEmpty($data['fabricante'] ?? null),
            'modelo'            => $this->nullIfEmpty($data['modelo'] ?? null),
            'numero_serie'      => $this->nullIfEmpty($data['numero_serie'] ?? null),
            'setor_linha'       => $this->nullIfEmpty($data['setor_linha'] ?? null),
            'criticidade'       => $criticidade,
            'status'            => $status,
            'data_aquisicao'    => $this->nullIfEmpty($data['data_aquisicao'] ?? null),
            'observacoes'       => $this->nullIfEmpty($data['observacoes'] ?? null),
        ];
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}