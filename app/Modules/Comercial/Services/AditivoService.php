<?php

declare(strict_types=1);

namespace Modules\Comercial\Services;

use Modules\Comercial\Entities\Aditivo;
use Modules\Comercial\Entities\ContratoAnexo;
use Modules\Comercial\Models\AditivoModel;
use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use Throwable;

/**
 * Serviço de regras de negócio para termos aditivos de contratos de clientes.
 */
class AditivoService
{
    private AditivoModel $aditivoModel;
    private ContratoService $contratoService;
    private ContratoAnexoService $anexoService;
    private TenantService $tenantService;
    private BaseConnection $db;

    /**
     * Construtor com injeção opcional de dependências.
     */
    public function __construct(
        ?AditivoModel $aditivoModel = null,
        ?ContratoService $contratoService = null,
        ?ContratoAnexoService $anexoService = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->aditivoModel    = $aditivoModel ?? new AditivoModel();
        $this->contratoService = $contratoService ?? new ContratoService();
        $this->anexoService    = $anexoService ?? new ContratoAnexoService();
        $this->tenantService   = $tenantService ?? new TenantService();
        $this->db              = $db ?? db_connect();
    }

    /**
     * Busca um aditivo validando o vínculo com contrato, cliente e acesso multi-empresa.
     *
     * @param int $aditivoId  ID do aditivo.
     * @param int $contratoId ID do contrato proprietário.
     * @param int $clienteId  ID do cliente proprietário.
     */
    public function findForCurrentUser(int $aditivoId, int $contratoId, int $clienteId): ?Aditivo
    {
        $contrato = $this->contratoService->findForCurrentUser($contratoId, $clienteId);

        if ($contrato === null) {
            return null;
        }

        /** @var Aditivo|null $aditivo */
        $aditivo = $this->aditivoModel->find($aditivoId);

        if ($aditivo === null || $aditivo->contrato_id !== $contratoId) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($aditivo->empresa_id);

        return $aditivo;
    }

    /**
     * Cria um novo termo aditivo para o contrato e realiza o upload de seus anexos.
     *
     * @param int                      $clienteId  ID do cliente.
     * @param int                      $contratoId ID do contrato.
     * @param array<string, mixed>     $data       Dados validados do formulário.
     * @param list<UploadedFile|mixed> $anexoFiles Arquivos anexados ao aditivo.
     *
     * @throws DomainException Em caso de violação de regra de negócio.
     * @throws Throwable       Em caso de falha de persistência.
     */
    public function create(int $clienteId, int $contratoId, array $data, array $anexoFiles = []): Aditivo
    {
        $contrato = $this->contratoService->findForCurrentUser($contratoId, $clienteId);

        if ($contrato === null) {
            throw new DomainException('Contrato não encontrado.');
        }

        $payload                = $this->preparePayload($data);
        $payload['empresa_id']  = $contrato->empresa_id;
        $payload['contrato_id'] = $contratoId;

        if ($this->aditivoModel->existsNumeroNoContrato($contratoId, $payload['numero_aditivo'])) {
            throw new DomainException(
                sprintf('Já existe um aditivo com o número "%s" neste contrato.', $payload['numero_aditivo'])
            );
        }

        $anexosSalvos = [];

        try {
            $this->db->transException(true)->transStart();

            $aditivo = new Aditivo($payload);
            $this->aditivoModel->insert($aditivo);
            $id = (int) $this->aditivoModel->getInsertID();

            if ($anexoFiles !== []) {
                $anexosSalvos = $this->anexoService->uploadMultiple($contrato, $anexoFiles, $id);
            }

            $this->db->transComplete();
        } catch (Throwable $e) {
            if ($anexosSalvos !== []) {
                $paths = array_map(static fn(ContratoAnexo $a): string => (string) $a->arquivo_path, $anexosSalvos);
                $this->anexoService->cleanupFiles($paths);
            }

            throw $e;
        }

        /** @var Aditivo $created */
        $created = $this->aditivoModel->find($id);

        return $created;
    }

    /**
     * Atualiza um termo aditivo existente e anexa eventuais novos arquivos enviados.
     *
     * @param int                      $clienteId  ID do cliente.
     * @param int                      $contratoId ID do contrato.
     * @param int                      $aditivoId  ID do aditivo.
     * @param array<string, mixed>     $data       Dados validados do formulário.
     * @param list<UploadedFile|mixed> $anexoFiles Novos arquivos anexados ao aditivo.
     *
     * @throws DomainException Em caso de violação de regra de negócio.
     * @throws Throwable       Em caso de falha de persistência.
     */
    public function update(
        int $clienteId,
        int $contratoId,
        int $aditivoId,
        array $data,
        array $anexoFiles = []
    ): Aditivo {
        $contrato = $this->contratoService->findForCurrentUser($contratoId, $clienteId);

        if ($contrato === null) {
            throw new DomainException('Contrato não encontrado.');
        }

        $aditivo = $this->findForCurrentUser($aditivoId, $contratoId, $clienteId);

        if ($aditivo === null) {
            throw new DomainException('Aditivo não encontrado.');
        }

        $payload = $this->preparePayload($data);

        if ($this->aditivoModel->existsNumeroNoContrato($contratoId, $payload['numero_aditivo'], $aditivoId)) {
            throw new DomainException(
                sprintf('Já existe outro aditivo com o número "%s" neste contrato.', $payload['numero_aditivo'])
            );
        }

        $anexosSalvos = [];

        try {
            $this->db->transException(true)->transStart();

            $aditivo->fill($payload);
            $this->aditivoModel->save($aditivo);

            if ($anexoFiles !== []) {
                $anexosSalvos = $this->anexoService->uploadMultiple($contrato, $anexoFiles, $aditivoId);
            }

            $this->db->transComplete();
        } catch (Throwable $e) {
            if ($anexosSalvos !== []) {
                $paths = array_map(static fn(ContratoAnexo $a): string => (string) $a->arquivo_path, $anexosSalvos);
                $this->anexoService->cleanupFiles($paths);
            }

            throw $e;
        }

        /** @var Aditivo $updated */
        $updated = $this->aditivoModel->find($aditivoId);

        return $updated;
    }

    /**
     * Exclui logicamente (soft delete) um termo aditivo.
     * Os valores consolidados do contrato são recalculados automaticamente na próxima leitura.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     * @param int $aditivoId  ID do aditivo.
     *
     * @throws DomainException Caso o aditivo não seja encontrado.
     */
    public function delete(int $clienteId, int $contratoId, int $aditivoId): void
    {
        $aditivo = $this->findForCurrentUser($aditivoId, $contratoId, $clienteId);

        if ($aditivo === null) {
            throw new DomainException('Aditivo não encontrado.');
        }

        $this->aditivoModel->delete($aditivoId);
    }

    /**
     * Higieniza e normaliza os dados de escrita do termo aditivo.
     *
     * @param array<string, mixed> $data Dados brutos da requisição.
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $tipo = (string) ($data['tipo'] ?? 'valor');

        if (! array_key_exists($tipo, Aditivo::TIPOS)) {
            $tipo = 'outro';
        }

        return [
            'numero_aditivo'  => trim((string) ($data['numero_aditivo'] ?? '')),
            'tipo'            => $tipo,
            'descricao'       => trim((string) ($data['descricao'] ?? '')),
            'data_assinatura' => $this->nullIfEmpty($data['data_assinatura'] ?? null),
            'nova_data_fim'   => $this->nullIfEmpty($data['nova_data_fim'] ?? null),
            'valor_mensal'    => ContratoService::parseMoney($data['valor_mensal'] ?? null),
            'valor_global'    => ContratoService::parseMoney($data['valor_global'] ?? null),
        ];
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
