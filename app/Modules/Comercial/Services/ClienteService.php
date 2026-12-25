<?php

declare(strict_types=1);

namespace Modules\Comercial\Services;

use Modules\Comercial\Entities\Cliente;
use Modules\Comercial\Models\ClienteModel;
use Modules\Empresa\Models\EmpresaModel;
use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\I18n\Time;
use CodeIgniter\Pager\Pager;
use DomainException;
use Throwable;

class ClienteService
{
    public const UPLOAD_RELATIVE_DIR = 'uploads/clientes';

    private ClienteModel $clienteModel;
    private EmpresaModel $empresaModel;
    private TenantService $tenantService;
    private BaseConnection $db;

    public function __construct(
        ?ClienteModel $clienteModel = null,
        ?EmpresaModel $empresaModel = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->clienteModel  = $clienteModel ?? new ClienteModel();
        $this->empresaModel  = $empresaModel ?? new EmpresaModel();
        $this->tenantService = $tenantService ?? new TenantService();
        $this->db            = $db ?? db_connect();
    }

    /**
     * Lista clientes paginados com filtros e isolamento multi-empresa.
     *
     * @param array{
     *     q?: string|null,
     *     status?: string|null,
     *     empresa_id?: int|null,
     *     lixeira?: bool
     * } $filters
     *
     * @return array{clientes: list<Cliente>, pager: Pager}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $somenteLixeira = ! empty($filters['lixeira']);

        $builder = $somenteLixeira
            ? $this->clienteModel->onlyDeleted()
            : $this->clienteModel;

        $builder
            ->select('clientes.*, empresas.nome_fantasia AS empresa_nome')
            ->join('empresas', 'empresas.id = clientes.empresa_id', 'inner');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('clientes.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif (! empty($filters['empresa_id']) && (int) $filters['empresa_id'] > 0) {
            $builder->where('clientes.empresa_id', (int) $filters['empresa_id']);
        }

        $status = trim((string) ($filters['status'] ?? ''));

        if ($status !== '' && array_key_exists($status, Cliente::STATUS_LABELS)) {
            $builder->where('clientes.status', $status);
        }

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $digits = preg_replace('/\D/', '', $search) ?? '';

            $builder->groupStart()
                ->like('clientes.razao_social', $search)
                ->orLike('clientes.nome_fantasia', $search)
                ->orLike('clientes.cidade', $search);

            if ($digits !== '') {
                $builder->orLike('clientes.cnpj', $digits);
            }

            $builder->groupEnd();
        }

        $orderColumn = $somenteLixeira ? 'clientes.deleted_at' : 'clientes.razao_social';
        $orderDir    = $somenteLixeira ? 'DESC' : 'ASC';

        $clientes = $builder
            ->orderBy($orderColumn, $orderDir)
            ->paginate($perPage);

        return [
            'clientes' => $clientes,
            'pager'    => $this->clienteModel->pager,
        ];
    }

    /**
     * Busca cliente por ID validando acesso do tenant.
     */
    public function findForCurrentUser(int $id, bool $withDeleted = false): ?Cliente
    {
        $builder = $withDeleted ? $this->clienteModel->withDeleted() : $this->clienteModel;

        /** @var Cliente|null $cliente */
        $cliente = $builder
            ->select('clientes.*, empresas.nome_fantasia AS empresa_nome')
            ->join('empresas', 'empresas.id = clientes.empresa_id', 'inner')
            ->find($id);

        if ($cliente === null) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($cliente->empresa_id);

        return $cliente;
    }

    /**
     * Verifica se existe um cliente na lixeira com o CNPJ informado na empresa do contexto.
     * Útil para oferecer atalho direto de reativação na interface.
     */
    public function findInTrashByCnpj(string $cnpj, ?int $requestedEmpresaId = null): ?Cliente
    {
        try {
            $empresaId = $this->tenantService->resolveEmpresaIdForWrite($requestedEmpresaId);
        } catch (DomainException) {
            return null;
        }

        $existing = $this->clienteModel->findByEmpresaAndCnpj($empresaId, $cnpj, true);

        if ($existing === null || ! $existing->isDeleted()) {
            return null;
        }

        return $existing;
    }

    /**
     * Cria um novo cliente PJ respeitando o isolamento multi-empresa e a unicidade do CNPJ.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data, ?UploadedFile $logoFile = null): Cliente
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

        $this->assertUniqueCnpj($empresaId, $payload['cnpj']);

        $uploadedLogoPath = $this->handleLogoUpload($logoFile);

        if ($uploadedLogoPath !== null) {
            $payload['logo'] = $uploadedLogoPath;
        }

        try {
            $this->db->transException(true)->transStart();

            $cliente = new Cliente($payload);
            $this->clienteModel->insert($cliente);
            $id = (int) $this->clienteModel->getInsertID();

            $this->db->transComplete();
        } catch (Throwable $e) {
            if ($uploadedLogoPath !== null) {
                $this->deletePublicFile($uploadedLogoPath);
            }

            throw $e;
        }

        /** @var Cliente $created */
        $created = $this->clienteModel->find($id);

        return $created;
    }

    /**
     * Atualiza um cliente ativo existente.
     *
     * @param array<string, mixed> $data
     */
    public function update(
        int $id,
        array $data,
        ?UploadedFile $logoFile = null,
        bool $removeLogo = false
    ): Cliente {
        $cliente = $this->findForCurrentUser($id);

        if ($cliente === null) {
            throw new DomainException('Cliente não encontrado ou está na lixeira (reative-o antes de editar).');
        }

        $payload = $this->preparePayload($data);

        $this->assertUniqueCnpj($cliente->empresa_id, $payload['cnpj'], $id);

        $oldLogoToDelete  = null;
        $uploadedLogoPath = null;

        if ($removeLogo && ! empty($cliente->logo)) {
            $oldLogoToDelete = (string) $cliente->logo;
            $payload['logo'] = null;
        }

        $uploadedLogoPath = $this->handleLogoUpload($logoFile);

        if ($uploadedLogoPath !== null) {
            if (! empty($cliente->logo)) {
                $oldLogoToDelete = (string) $cliente->logo;
            }
            $payload['logo'] = $uploadedLogoPath;
        }

        try {
            $this->db->transException(true)->transStart();

            $cliente->fill($payload);
            $this->clienteModel->save($cliente);

            $this->db->transComplete();
        } catch (Throwable $e) {
            if ($uploadedLogoPath !== null) {
                $this->deletePublicFile($uploadedLogoPath);
            }

            throw $e;
        }

        if ($oldLogoToDelete !== null) {
            $this->deletePublicFile($oldLogoToDelete);
        }

        /** @var Cliente $updated */
        $updated = $this->clienteModel->find($id);

        return $updated;
    }

    /**
     * Exclui (soft delete) um cliente, preservando a logo e histórico para eventual reativação.
     */
    public function delete(int $id): void
    {
        $cliente = $this->findForCurrentUser($id);

        if ($cliente === null) {
            throw new DomainException('Cliente não encontrado.');
        }

        $this->clienteModel->delete($id);
    }

    /**
     * Reativa um cliente que está na lixeira (soft delete).
     */
    public function restore(int $id): Cliente
    {
        $cliente = $this->findForCurrentUser($id, true);

        if ($cliente === null) {
            throw new DomainException('Cliente não encontrado.');
        }

        if (! $cliente->isDeleted()) {
            throw new DomainException('Este cliente já está ativo no sistema.');
        }

        $actorId = $this->tenantService->currentUser()?->id;

        $this->db->transException(true)->transStart();

        $this->db->table('clientes')
            ->where('id', $id)
            ->update([
                'deleted_at' => null,
                'deleted_by' => null,
                'updated_by' => $actorId,
                'updated_at' => Time::now()->toDateTimeString(),
            ]);

        $this->db->transComplete();

        /** @var Cliente $restored */
        $restored = $this->clienteModel->find($id);

        return $restored;
    }

    /**
     * Garante unicidade de CNPJ na empresa, orientando a reativação se estiver na lixeira.
     */
    private function assertUniqueCnpj(int $empresaId, string $cnpj, ?int $ignoreId = null): void
    {
        $existing = $this->clienteModel->findByEmpresaAndCnpj($empresaId, $cnpj, true);

        if ($existing === null || ($ignoreId !== null && $existing->id === $ignoreId)) {
            return;
        }

        if ($existing->isDeleted()) {
            throw new DomainException(
                sprintf(
                    'O CNPJ %s já pertence ao cliente "%s", que está excluído na lixeira. Reative o cadastro existente em vez de criar um novo.',
                    $existing->getCnpjFormatado(),
                    $existing->getNomeExibicao()
                )
            );
        }

        throw new DomainException(
            sprintf(
                'Já existe um cliente ativo cadastrado com o CNPJ %s nesta empresa (%s).',
                $existing->getCnpjFormatado(),
                $existing->getNomeExibicao()
            )
        );
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $status = (string) ($data['status'] ?? 'ativo');

        if (! array_key_exists($status, Cliente::STATUS_LABELS)) {
            $status = 'ativo';
        }

        return [
            'cnpj'                => preg_replace('/\D/', '', (string) ($data['cnpj'] ?? '')) ?? '',
            'razao_social'        => trim((string) ($data['razao_social'] ?? '')),
            'nome_fantasia'       => $this->nullIfEmpty($data['nome_fantasia'] ?? null),
            'inscricao_estadual'  => $this->nullIfEmpty($data['inscricao_estadual'] ?? null),
            'inscricao_municipal' => $this->nullIfEmpty($data['inscricao_municipal'] ?? null),
            'is_orgao_publico'    => ! empty($data['is_orgao_publico']) ? 1 : 0,
            'cep'                 => preg_replace('/\D/', '', (string) ($data['cep'] ?? '')) ?? '',
            'logradouro'          => trim((string) ($data['logradouro'] ?? '')),
            'numero'              => trim((string) ($data['numero'] ?? '')),
            'complemento'         => $this->nullIfEmpty($data['complemento'] ?? null),
            'bairro'              => trim((string) ($data['bairro'] ?? '')),
            'cidade'              => trim((string) ($data['cidade'] ?? '')),
            'uf'                  => strtoupper(trim((string) ($data['uf'] ?? ''))),
            'email_principal'     => $this->nullIfEmpty($data['email_principal'] ?? null),
            'telefone_principal'  => $this->nullIfEmpty($data['telefone_principal'] ?? null),
            'whatsapp'            => $this->nullIfEmpty($data['whatsapp'] ?? null),
            'site'                => $this->nullIfEmpty($data['site'] ?? null),
            'status'              => $status,
            'observacoes'         => $this->nullIfEmpty($data['observacoes'] ?? null),
        ];
    }

    private function handleLogoUpload(?UploadedFile $file): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->hasMoved()) {
            throw new DomainException('Falha no upload da logo do cliente.');
        }

        $targetDir = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::UPLOAD_RELATIVE_DIR;

        if (! is_dir($targetDir) && ! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            throw new DomainException('Não foi possível criar o diretório de uploads de clientes.');
        }

        $newName = 'logo_' . $file->getRandomName();
        $file->move($targetDir, $newName);

        return self::UPLOAD_RELATIVE_DIR . '/' . $newName;
    }

    private function deletePublicFile(string $relativePath): void
    {
        $fullPath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($relativePath, '/\\');

        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
