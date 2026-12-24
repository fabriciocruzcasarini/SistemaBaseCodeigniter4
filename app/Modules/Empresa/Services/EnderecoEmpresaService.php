<?php

declare(strict_types=1);

namespace Modules\Empresa\Services;

use Modules\Empresa\Entities\EnderecoEmpresa;
use Modules\Empresa\Models\EmpresaModel;
use Modules\Empresa\Models\EnderecoEmpresaModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Pager\Pager;
use DomainException;
use App\Services\Company\TenantService;

class EnderecoEmpresaService
{
    private EnderecoEmpresaModel $enderecoModel;
    private EmpresaModel $empresaModel;
    private TenantService $tenantService;
    private EmpresaService $empresaService;
    private BaseConnection $db;

    public function __construct(
        ?EnderecoEmpresaModel $enderecoModel = null,
        ?EmpresaModel $empresaModel = null,
        ?TenantService $tenantService = null,
        ?EmpresaService $empresaService = null,
        ?BaseConnection $db = null
    ) {
        $this->enderecoModel  = $enderecoModel ?? new EnderecoEmpresaModel();
        $this->empresaModel   = $empresaModel ?? new EmpresaModel();
        $this->tenantService  = $tenantService ?? new TenantService();
        $this->empresaService = $empresaService ?? new EmpresaService();
        $this->db             = $db ?? db_connect();
    }

    /**
     * Lista unidades paginadas com isolamento por empresa.
     *
     * @return array{unidades: list<EnderecoEmpresa>, pager: Pager}
     */
    public function paginate(?int $empresaId = null, ?string $search = null, int $perPage = 15): array
    {
        $builder = $this->enderecoModel
            ->select('endereco_empresa.*, empresas.nome_fantasia AS empresa_nome')
            ->join('empresas', 'empresas.id = endereco_empresa.empresa_id', 'inner');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('endereco_empresa.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif ($empresaId !== null && $empresaId > 0) {
            $builder->where('endereco_empresa.empresa_id', $empresaId);
        }

        $search = trim((string) $search);

        if ($search !== '') {
            $builder->groupStart()
                ->like('endereco_empresa.nome_unidade', $search)
                ->orLike('endereco_empresa.cidade', $search)
                ->orLike('endereco_empresa.logradouro', $search)
                ->orLike('empresas.nome_fantasia', $search)
                ->groupEnd();
        }

        $unidades = $builder
            ->orderBy('endereco_empresa.empresa_id', 'ASC')
            ->orderBy('endereco_empresa.is_principal', 'DESC')
            ->orderBy('endereco_empresa.nome_unidade', 'ASC')
            ->paginate($perPage);

        return [
            'unidades' => $unidades,
            'pager'    => $this->enderecoModel->pager,
        ];
    }

    /**
     * Busca unidade por ID validando permissão do tenant.
     */
    public function findForCurrentUser(int $id): ?EnderecoEmpresa
    {
        /** @var EnderecoEmpresa|null $unidade */
        $unidade = $this->enderecoModel->find($id);

        if ($unidade === null) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($unidade->empresa_id);

        return $unidade;
    }

    /**
     * Cria uma nova unidade/endereço. Se for a primeira da empresa, marca como principal automaticamente.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): EnderecoEmpresa
    {
        $requestedEmpresaId = isset($data['empresa_id']) && $data['empresa_id'] !== ''
            ? (int) $data['empresa_id']
            : null;

        $empresaId = $this->tenantService->resolveEmpresaIdForWrite($requestedEmpresaId);
        $empresa   = $this->empresaModel->find($empresaId);

        if ($empresa === null) {
            throw new DomainException('Empresa informada não existe.');
        }

        $payload               = $this->preparePayload($data);
        $payload['empresa_id'] = $empresaId;

        $hasExisting = $this->enderecoModel->where('empresa_id', $empresaId)->countAllResults() > 0;

        if (! $hasExisting) {
            $payload['is_principal'] = 1;
        }

        $this->db->transException(true)->transStart();

        if ($payload['is_principal'] === 1) {
            $this->clearPrincipalFlag($empresaId);
        }

        $unidade = new EnderecoEmpresa($payload);
        $this->enderecoModel->insert($unidade);
        $id = (int) $this->enderecoModel->getInsertID();

        $this->db->transComplete();

        $this->empresaService->invalidateCache($empresaId, (string) $empresa->slug);

        /** @var EnderecoEmpresa $created */
        $created = $this->enderecoModel->find($id);

        return $created;
    }

    /**
     * Atualiza uma unidade existente respeitando o isolamento multi-empresa.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): EnderecoEmpresa
    {
        $unidade = $this->findForCurrentUser($id);

        if ($unidade === null) {
            throw new DomainException('Endereço/Unidade não encontrado.');
        }

        $empresaId = $unidade->empresa_id;
        $empresa   = $this->empresaModel->find($empresaId);
        $payload   = $this->preparePayload($data);

        $this->db->transException(true)->transStart();

        if ($payload['is_principal'] === 1) {
            $this->clearPrincipalFlag($empresaId, $id);
        }

        $unidade->fill($payload);
        $this->enderecoModel->save($unidade);

        $this->db->transComplete();

        $this->empresaService->invalidateCache($empresaId, $empresa?->slug);

        /** @var EnderecoEmpresa $updated */
        $updated = $this->enderecoModel->find($id);

        return $updated;
    }

    /**
     * Exclui (soft delete) uma unidade e invalida o cache da empresa.
     */
    public function delete(int $id): void
    {
        $unidade = $this->findForCurrentUser($id);

        if ($unidade === null) {
            throw new DomainException('Endereço/Unidade não encontrado.');
        }

        $empresaId = $unidade->empresa_id;
        $empresa   = $this->empresaModel->find($empresaId);

        $this->enderecoModel->delete($id);
        $this->empresaService->invalidateCache($empresaId, $empresa?->slug);
    }

    private function clearPrincipalFlag(int $empresaId, ?int $exceptId = null): void
    {
        $builder = $this->db->table('endereco_empresa')
            ->set('is_principal', 0)
            ->where('empresa_id', $empresaId)
            ->where('is_principal', 1);

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        $builder->update();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $tipo = (string) ($data['tipo'] ?? 'sede');

        if (! array_key_exists($tipo, EnderecoEmpresa::TIPOS)) {
            $tipo = 'sede';
        }

        return [
            'nome_unidade'          => trim((string) ($data['nome_unidade'] ?? '')),
            'tipo'                  => $tipo,
            'cnpj'                  => $this->nullIfEmpty(preg_replace('/\D/', '', (string) ($data['cnpj'] ?? ''))),
            'inscricao_estadual'    => $this->nullIfEmpty($data['inscricao_estadual'] ?? null),
            'cep'                   => preg_replace('/\D/', '', (string) ($data['cep'] ?? '')) ?? '',
            'logradouro'            => trim((string) ($data['logradouro'] ?? '')),
            'numero'                => trim((string) ($data['numero'] ?? '')),
            'complemento'           => $this->nullIfEmpty($data['complemento'] ?? null),
            'bairro'                => trim((string) ($data['bairro'] ?? '')),
            'cidade'                => trim((string) ($data['cidade'] ?? '')),
            'uf'                    => strtoupper(trim((string) ($data['uf'] ?? ''))),
            'telefone'              => $this->nullIfEmpty($data['telefone'] ?? null),
            'whatsapp'              => $this->nullIfEmpty($data['whatsapp'] ?? null),
            'email'                 => $this->nullIfEmpty($data['email'] ?? null),
            'horario_funcionamento' => $this->nullIfEmpty($data['horario_funcionamento'] ?? null),
            'mapa_url'              => $this->nullIfEmpty($data['mapa_url'] ?? null),
            'is_principal'          => ! empty($data['is_principal']) ? 1 : 0,
            'ativo'                 => isset($data['ativo']) ? (int) (bool) $data['ativo'] : 1,
        ];
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
