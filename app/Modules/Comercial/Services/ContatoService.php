<?php

declare(strict_types=1);

namespace Modules\Comercial\Services;

use Modules\Comercial\Entities\Contato;
use Modules\Comercial\Models\ContatoModel;
use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use Throwable;

/**
 * Serviço de regras de negócio para gerenciamento de contatos de clientes,
 * controle de contato principal único, upload seguro de avatar e isolamento multi-empresa.
 */
class ContatoService
{
    /**
     * Diretório relativo dentro de FCPATH para armazenamento dos avatares de contatos.
     */
    public const UPLOAD_RELATIVE_DIR = 'uploads/clientes/contatos';

    private ContatoModel $contatoModel;
    private ClienteService $clienteService;
    private TenantService $tenantService;
    private BaseConnection $db;

    /**
     * Construtor com injeção opcional de dependências para facilitar testes.
     */
    public function __construct(
        ?ContatoModel $contatoModel = null,
        ?ClienteService $clienteService = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->contatoModel   = $contatoModel ?? new ContatoModel();
        $this->clienteService = $clienteService ?? new ClienteService();
        $this->tenantService  = $tenantService ?? new TenantService();
        $this->db             = $db ?? db_connect();
    }

    /**
     * Lista todos os contatos de um cliente respeitando o isolamento multi-empresa.
     *
     * @param int  $clienteId     ID do cliente.
     * @param bool $somenteAtivos Quando true, retorna apenas contatos ativos.
     *
     * @return list<Contato>
     */
    public function listByCliente(int $clienteId, bool $somenteAtivos = false): array
    {
        $cliente = $this->clienteService->findForCurrentUser($clienteId, true);

        if ($cliente === null) {
            return [];
        }

        return $this->contatoModel->findByCliente($cliente->empresa_id, $clienteId, $somenteAtivos);
    }

    /**
     * Busca um contato por ID validando acesso do tenant e vínculo com o cliente.
     *
     * @param int $contatoId ID do contato.
     * @param int $clienteId ID do cliente proprietário.
     */
    public function findForCurrentUser(int $contatoId, int $clienteId): ?Contato
    {
        /** @var Contato|null $contato */
        $contato = $this->contatoModel->find($contatoId);

        if ($contato === null || $contato->cliente_id !== $clienteId) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($contato->empresa_id);

        return $contato;
    }

    /**
     * Cadastra um novo contato para o cliente com upload opcional de avatar.
     * Se for o primeiro contato do cliente, define-o automaticamente como principal.
     *
     * @param int                  $clienteId  ID do cliente.
     * @param array<string, mixed> $data       Dados validados do formulário.
     * @param UploadedFile|null    $avatarFile Arquivo de imagem enviado para o avatar.
     *
     * @throws DomainException Caso o cliente não exista ou esteja na lixeira.
     * @throws Throwable       Em caso de falha na persistência (remove o avatar gravado).
     */
    public function create(int $clienteId, array $data, ?UploadedFile $avatarFile = null): Contato
    {
        $cliente = $this->clienteService->findForCurrentUser($clienteId);

        if ($cliente === null) {
            throw new DomainException('Cliente não encontrado ou está na lixeira.');
        }

        $payload               = $this->preparePayload($data);
        $payload['empresa_id'] = $cliente->empresa_id;
        $payload['cliente_id'] = $clienteId;

        // Se for o primeiro contato do cliente, marca automaticamente como principal
        $hasExisting = $this->contatoModel
            ->where('empresa_id', $cliente->empresa_id)
            ->where('cliente_id', $clienteId)
            ->countAllResults() > 0;

        if (! $hasExisting) {
            $payload['is_principal'] = 1;
        }

        $uploadedAvatarPath = $this->handleAvatarUpload($avatarFile);

        if ($uploadedAvatarPath !== null) {
            $payload['avatar'] = $uploadedAvatarPath;
        }

        try {
            $this->db->transException(true)->transStart();

            if ($payload['is_principal'] === 1) {
                $this->clearPrincipalFlag($clienteId);
            }

            $contato = new Contato($payload);
            $this->contatoModel->insert($contato);
            $id = (int) $this->contatoModel->getInsertID();

            $this->db->transComplete();
        } catch (Throwable $e) {
            if ($uploadedAvatarPath !== null) {
                $this->deletePublicFile($uploadedAvatarPath);
            }

            throw $e;
        }

        /** @var Contato $created */
        $created = $this->contatoModel->find($id);

        return $created;
    }

    /**
     * Atualiza os dados de um contato existente, gerenciando substituição ou remoção de avatar.
     *
     * @param int                  $contatoId    ID do contato.
     * @param int                  $clienteId    ID do cliente proprietário.
     * @param array<string, mixed> $data         Dados validados do formulário.
     * @param UploadedFile|null    $avatarFile   Novo arquivo de avatar enviado (opcional).
     * @param bool                 $removeAvatar Quando true, remove o avatar atual do contato.
     *
     * @throws DomainException Caso o contato não seja encontrado.
     * @throws Throwable       Em caso de falha na persistência.
     */
    public function update(
        int $contatoId,
        int $clienteId,
        array $data,
        ?UploadedFile $avatarFile = null,
        bool $removeAvatar = false
    ): Contato {
        $contato = $this->findForCurrentUser($contatoId, $clienteId);

        if ($contato === null) {
            throw new DomainException('Contato não encontrado.');
        }

        $payload            = $this->preparePayload($data);
        $oldAvatarToDelete  = null;
        $uploadedAvatarPath = null;

        if ($removeAvatar && ! empty($contato->avatar)) {
            $oldAvatarToDelete = (string) $contato->avatar;
            $payload['avatar'] = null;
        }

        $uploadedAvatarPath = $this->handleAvatarUpload($avatarFile);

        if ($uploadedAvatarPath !== null) {
            if (! empty($contato->avatar)) {
                $oldAvatarToDelete = (string) $contato->avatar;
            }
            $payload['avatar'] = $uploadedAvatarPath;
        }

        try {
            $this->db->transException(true)->transStart();

            if ($payload['is_principal'] === 1) {
                $this->clearPrincipalFlag($clienteId, $contatoId);
            }

            $contato->fill($payload);
            $this->contatoModel->save($contato);

            $this->db->transComplete();
        } catch (Throwable $e) {
            if ($uploadedAvatarPath !== null) {
                $this->deletePublicFile($uploadedAvatarPath);
            }

            throw $e;
        }

        if ($oldAvatarToDelete !== null) {
            $this->deletePublicFile($oldAvatarToDelete);
        }

        /** @var Contato $updated */
        $updated = $this->contatoModel->find($contatoId);

        return $updated;
    }

    /**
     * Define um contato específico como principal do cliente em um único clique.
     *
     * @param int $contatoId ID do contato.
     * @param int $clienteId ID do cliente proprietário.
     *
     * @throws DomainException Caso o contato não seja encontrado ou esteja inativo.
     */
    public function setPrincipal(int $contatoId, int $clienteId): Contato
    {
        $contato = $this->findForCurrentUser($contatoId, $clienteId);

        if ($contato === null) {
            throw new DomainException('Contato não encontrado.');
        }

        if (! $contato->ativo) {
            throw new DomainException('Não é possível definir um contato inativo como principal.');
        }

        $this->db->transException(true)->transStart();

        $this->clearPrincipalFlag($clienteId, $contatoId);

        $contato->is_principal = true;
        $this->contatoModel->save($contato);

        $this->db->transComplete();

        /** @var Contato $updated */
        $updated = $this->contatoModel->find($contatoId);

        return $updated;
    }

    /**
     * Exclui logicamente (soft delete) um contato, preservando o avatar para histórico/auditoria.
     *
     * @param int $contatoId ID do contato.
     * @param int $clienteId ID do cliente proprietário.
     *
     * @throws DomainException Caso o contato não seja encontrado.
     */
    public function delete(int $contatoId, int $clienteId): void
    {
        $contato = $this->findForCurrentUser($contatoId, $clienteId);

        if ($contato === null) {
            throw new DomainException('Contato não encontrado.');
        }

        $this->contatoModel->delete($contatoId);
    }

    /**
     * Remove a marcação de principal dos demais contatos ativos do mesmo cliente.
     *
     * @param int      $clienteId ID do cliente.
     * @param int|null $exceptId  ID do contato a manter intacto (opcional).
     */
    private function clearPrincipalFlag(int $clienteId, ?int $exceptId = null): void
    {
        $builder = $this->db->table('cliente_contatos')
            ->set('is_principal', 0)
            ->where('cliente_id', $clienteId)
            ->where('is_principal', 1);

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        $builder->update();
    }

    /**
     * Higieniza e normaliza o payload de escrita de contato.
     *
     * @param array<string, mixed> $data Dados brutos da requisição.
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $tipo = (string) ($data['tipo'] ?? 'comercial');

        if (! array_key_exists($tipo, Contato::TIPOS)) {
            $tipo = 'outro';
        }

        return [
            'nome'                => trim((string) ($data['nome'] ?? '')),
            'cargo'               => $this->nullIfEmpty($data['cargo'] ?? null),
            'departamento'        => $this->nullIfEmpty($data['departamento'] ?? null),
            'tipo'                => $tipo,
            'email'               => $this->nullIfEmpty($data['email'] ?? null),
            'telefone'            => $this->nullIfEmpty($data['telefone'] ?? null),
            'celular'             => $this->nullIfEmpty($data['celular'] ?? null),
            'whatsapp'            => $this->nullIfEmpty($data['whatsapp'] ?? null),
            'ramal'               => $this->nullIfEmpty($data['ramal'] ?? null),
            'is_principal'        => ! empty($data['is_principal']) ? 1 : 0,
            'recebe_notificacoes' => isset($data['recebe_notificacoes']) ? (int) (bool) $data['recebe_notificacoes'] : 1,
            'ativo'               => isset($data['ativo']) ? (int) (bool) $data['ativo'] : 1,
            'observacoes'         => $this->nullIfEmpty($data['observacoes'] ?? null),
        ];
    }

    /**
     * Move o arquivo de avatar para o diretório público de uploads com nome aleatório.
     *
     * @param UploadedFile|null $file Arquivo enviado na requisição.
     *
     * @return string|null Caminho relativo a FCPATH ou null se nenhum arquivo foi enviado.
     *
     * @throws DomainException Em caso de erro no upload ou criação do diretório.
     */
    private function handleAvatarUpload(?UploadedFile $file): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->hasMoved()) {
            throw new DomainException('Falha no upload do avatar do contato.');
        }

        $targetDir = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::UPLOAD_RELATIVE_DIR);

        if (! is_dir($targetDir) && ! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            throw new DomainException('Não foi possível criar o diretório de uploads de contatos.');
        }

        $newName = 'avatar_' . $file->getRandomName();
        $file->move($targetDir, $newName);

        return self::UPLOAD_RELATIVE_DIR . '/' . $newName;
    }

    /**
     * Remove fisicamente um arquivo salvo em FCPATH.
     *
     * @param string $relativePath Caminho relativo dentro de public/.
     */
    private function deletePublicFile(string $relativePath): void
    {
        $fullPath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($relativePath, '/\\');

        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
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
