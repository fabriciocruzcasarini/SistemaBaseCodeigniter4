<?php

declare(strict_types=1);

namespace Modules\Comercial\Services;

use Modules\Comercial\Entities\Aditivo;
use Modules\Comercial\Entities\Contrato;
use Modules\Comercial\Entities\ContratoAnexo;
use Modules\Comercial\Models\AditivoModel;
use Modules\Comercial\Models\ContratoAnexoModel;
use Modules\Comercial\Models\ContratoModel;
use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use Throwable;

/**
 * Serviço de regras de negócio para gerenciamento de contratos de clientes,
 * consolidação de valores/vigência com aditivos e controle multi-empresa.
 */
class ContratoService
{
    private ContratoModel $contratoModel;
    private AditivoModel $aditivoModel;
    private ContratoAnexoModel $anexoModel;
    private ClienteService $clienteService;
    private ContratoAnexoService $anexoService;
    private TenantService $tenantService;
    private BaseConnection $db;

    /**
     * Construtor com injeção opcional de dependências.
     */
    public function __construct(
        ?ContratoModel $contratoModel = null,
        ?AditivoModel $aditivoModel = null,
        ?ContratoAnexoModel $anexoModel = null,
        ?ClienteService $clienteService = null,
        ?ContratoAnexoService $anexoService = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->contratoModel  = $contratoModel ?? new ContratoModel();
        $this->aditivoModel   = $aditivoModel ?? new AditivoModel();
        $this->anexoModel     = $anexoModel ?? new ContratoAnexoModel();
        $this->clienteService = $clienteService ?? new ClienteService();
        $this->anexoService   = $anexoService ?? new ContratoAnexoService();
        $this->tenantService  = $tenantService ?? new TenantService();
        $this->db             = $db ?? db_connect();
    }

    /**
     * Lista todos os contratos de um cliente com resumo consolidado de aditivos e contagem de anexos.
     *
     * @param int $clienteId ID do cliente.
     *
     * @return list<array{
     *     contrato: Contrato,
     *     total_aditivos: int,
     *     total_anexos: int,
     *     valor_mensal_aditivos: float,
     *     valor_global_aditivos: float,
     *     valor_mensal_atual: float|null,
     *     valor_global_atual: float|null,
     *     data_fim_atual: string|null
     * }>
     */
    public function listByCliente(int $clienteId): array
    {
        $cliente = $this->clienteService->findForCurrentUser($clienteId, true);

        if ($cliente === null) {
            return [];
        }

        $contratos = $this->contratoModel->findByCliente($cliente->empresa_id, $clienteId);

        if ($contratos === []) {
            return [];
        }

        $contratoIds    = array_map(static fn(Contrato $c): int => (int) $c->id, $contratos);
        $resumoAditivos = $this->aditivoModel->getResumoPorContratos($contratoIds);
        $contagemAnexos = $this->anexoModel->countPorContratos($contratoIds);

        $resultado = [];

        foreach ($contratos as $contrato) {
            $cId    = (int) $contrato->id;
            $adInfo = $resumoAditivos[$cId] ?? [
                'total_aditivos'      => 0,
                'soma_valor_mensal'   => 0.0,
                'soma_valor_global'   => 0.0,
                'maior_nova_data_fim' => null,
            ];

            $valorMensalAtual = $this->calcularValorConsolidado($contrato->valor_mensal, $adInfo['soma_valor_mensal']);
            $valorGlobalAtual = $this->calcularValorConsolidado($contrato->valor_global, $adInfo['soma_valor_global']);
            $dataFimAtual     = $this->resolverDataFimVigente($contrato->data_fim, $adInfo['maior_nova_data_fim']);

            $resultado[] = [
                'contrato'              => $contrato,
                'total_aditivos'        => $adInfo['total_aditivos'],
                'total_anexos'          => $contagemAnexos[$cId] ?? 0,
                'valor_mensal_aditivos' => $adInfo['soma_valor_mensal'],
                'valor_global_aditivos' => $adInfo['soma_valor_global'],
                'valor_mensal_atual'    => $valorMensalAtual,
                'valor_global_atual'    => $valorGlobalAtual,
                'data_fim_atual'        => $dataFimAtual,
            ];
        }

        return $resultado;
    }

    /**
     * Busca um contrato por ID validando acesso multi-empresa e vínculo opcional com o cliente.
     *
     * @param int      $contratoId ID do contrato.
     * @param int|null $clienteId  ID do cliente esperado (opcional).
     */
    public function findForCurrentUser(int $contratoId, ?int $clienteId = null): ?Contrato
    {
        /** @var Contrato|null $contrato */
        $contrato = $this->contratoModel->find($contratoId);

        if ($contrato === null) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($contrato->empresa_id);

        if ($clienteId !== null && $contrato->cliente_id !== $clienteId) {
            return null;
        }

        return $contrato;
    }

    /**
     * Retorna os detalhes completos de um contrato: entidade, aditivos, anexos agrupados e KPIs consolidados.
     *
     * @param int $contratoId ID do contrato.
     * @param int $clienteId  ID do cliente proprietário.
     *
     * @return array{
     *     contrato: Contrato,
     *     aditivos: list<Aditivo>,
     *     anexos_contrato: list<ContratoAnexo>,
     *     anexos_por_aditivo: array<int, list<ContratoAnexo>>,
     *     resumo: array{
     *         valor_mensal_original: float|null,
     *         valor_mensal_aditivos: float,
     *         valor_mensal_atual: float|null,
     *         valor_global_original: float|null,
     *         valor_global_aditivos: float,
     *         valor_global_atual: float|null,
     *         data_fim_original: string|null,
     *         data_fim_atual: string|null,
     *         total_aditivos: int,
     *         total_anexos: int
     *     }
     * }|null
     */
    public function getDetalhesCompletos(int $contratoId, int $clienteId): ?array
    {
        $contrato = $this->findForCurrentUser($contratoId, $clienteId);

        if ($contrato === null) {
            return null;
        }

        $aditivos = $this->aditivoModel->findByContrato($contratoId);
        $anexos   = $this->anexoModel->findByContrato($contratoId);

        $anexosContrato   = [];
        $anexosPorAditivo = [];

        foreach ($anexos as $anexo) {
            if ($anexo->aditivo_id === null) {
                $anexosContrato[] = $anexo;
            } else {
                $anexosPorAditivo[$anexo->aditivo_id][] = $anexo;
            }
        }

        $somaMensal      = 0.0;
        $somaGlobal      = 0.0;
        $maiorNovaDataFim = null;

        foreach ($aditivos as $aditivo) {
            if ($aditivo->valor_mensal !== null) {
                $somaMensal += $aditivo->valor_mensal;
            }

            if ($aditivo->valor_global !== null) {
                $somaGlobal += $aditivo->valor_global;
            }

            if (! empty($aditivo->nova_data_fim)) {
                if ($maiorNovaDataFim === null || $aditivo->nova_data_fim > $maiorNovaDataFim) {
                    $maiorNovaDataFim = (string) $aditivo->nova_data_fim;
                }
            }
        }

        return [
            'contrato'           => $contrato,
            'aditivos'           => $aditivos,
            'anexos_contrato'    => $anexosContrato,
            'anexos_por_aditivo' => $anexosPorAditivo,
            'resumo'             => [
                'valor_mensal_original' => $contrato->valor_mensal,
                'valor_mensal_aditivos' => $somaMensal,
                'valor_mensal_atual'    => $this->calcularValorConsolidado($contrato->valor_mensal, $somaMensal),
                'valor_global_original' => $contrato->valor_global,
                'valor_global_aditivos' => $somaGlobal,
                'valor_global_atual'    => $this->calcularValorConsolidado($contrato->valor_global, $somaGlobal),
                'data_fim_original'     => $contrato->data_fim,
                'data_fim_atual'        => $this->resolverDataFimVigente($contrato->data_fim, $maiorNovaDataFim),
                'total_aditivos'        => count($aditivos),
                'total_anexos'          => count($anexos),
            ],
        ];
    }

    /**
     * Cria um novo contrato para o cliente e realiza o upload dos anexos enviados.
     *
     * @param int                      $clienteId  ID do cliente.
     * @param array<string, mixed>     $data       Dados validados do formulário.
     * @param list<UploadedFile|mixed> $anexoFiles Arquivos anexados na criação.
     *
     * @throws DomainException Em caso de violação de regra de negócio.
     * @throws Throwable       Em caso de falha de persistência.
     */
    public function create(int $clienteId, array $data, array $anexoFiles = []): Contrato
    {
        $cliente = $this->clienteService->findForCurrentUser($clienteId);

        if ($cliente === null) {
            throw new DomainException('Cliente não encontrado ou está na lixeira.');
        }

        $payload               = $this->preparePayload($data);
        $payload['empresa_id'] = $cliente->empresa_id;
        $payload['cliente_id'] = $clienteId;

        if ($this->contratoModel->existsNumeroNaEmpresa($cliente->empresa_id, $payload['numero_contrato'])) {
            throw new DomainException(
                sprintf('Já existe um contrato cadastrado com o número "%s" nesta empresa.', $payload['numero_contrato'])
            );
        }

        $this->validarDatas($payload['data_inicio'], $payload['data_fim']);

        $anexosSalvos = [];

        try {
            $this->db->transException(true)->transStart();

            $contrato = new Contrato($payload);
            $this->contratoModel->insert($contrato);
            $id = (int) $this->contratoModel->getInsertID();

            /** @var Contrato $created */
            $created = $this->contratoModel->find($id);

            if ($anexoFiles !== []) {
                $anexosSalvos = $this->anexoService->uploadMultiple($created, $anexoFiles);
            }

            $this->db->transComplete();
        } catch (Throwable $e) {
            // Limpa arquivos físicos caso a transação tenha sido revertida após o upload
            if ($anexosSalvos !== []) {
                $paths = array_map(static fn(ContratoAnexo $a): string => (string) $a->arquivo_path, $anexosSalvos);
                $this->anexoService->cleanupFiles($paths);
            }

            throw $e;
        }

        return $created;
    }

    /**
     * Atualiza os dados de um contrato existente e anexa eventuais novos arquivos enviados.
     *
     * @param int                      $contratoId ID do contrato.
     * @param int                      $clienteId  ID do cliente proprietário.
     * @param array<string, mixed>     $data       Dados validados do formulário.
     * @param list<UploadedFile|mixed> $anexoFiles Novos arquivos enviados na edição.
     *
     * @throws DomainException Em caso de violação de regra de negócio.
     * @throws Throwable       Em caso de falha de persistência.
     */
    public function update(int $contratoId, int $clienteId, array $data, array $anexoFiles = []): Contrato
    {
        $contrato = $this->findForCurrentUser($contratoId, $clienteId);

        if ($contrato === null) {
            throw new DomainException('Contrato não encontrado.');
        }

        $payload = $this->preparePayload($data);

        if ($this->contratoModel->existsNumeroNaEmpresa($contrato->empresa_id, $payload['numero_contrato'], $contratoId)) {
            throw new DomainException(
                sprintf('Já existe outro contrato cadastrado com o número "%s" nesta empresa.', $payload['numero_contrato'])
            );
        }

        $this->validarDatas($payload['data_inicio'], $payload['data_fim']);

        $anexosSalvos = [];

        try {
            $this->db->transException(true)->transStart();

            $contrato->fill($payload);
            $this->contratoModel->save($contrato);

            if ($anexoFiles !== []) {
                $anexosSalvos = $this->anexoService->uploadMultiple($contrato, $anexoFiles);
            }

            $this->db->transComplete();
        } catch (Throwable $e) {
            if ($anexosSalvos !== []) {
                $paths = array_map(static fn(ContratoAnexo $a): string => (string) $a->arquivo_path, $anexosSalvos);
                $this->anexoService->cleanupFiles($paths);
            }

            throw $e;
        }

        /** @var Contrato $updated */
        $updated = $this->contratoModel->find($contratoId);

        return $updated;
    }

    /**
     * Exclui logicamente (soft delete) um contrato validando o vínculo com o cliente e tenant.
     *
     * @param int $contratoId ID do contrato.
     * @param int $clienteId  ID do cliente proprietário.
     *
     * @throws DomainException Caso o contrato não seja encontrado.
     */
    public function delete(int $contratoId, int $clienteId): void
    {
        $contrato = $this->findForCurrentUser($contratoId, $clienteId);

        if ($contrato === null) {
            throw new DomainException('Contrato não encontrado.');
        }

        $this->contratoModel->delete($contratoId);
    }

    /**
     * Converte strings monetárias brasileiras (ex.: "1.250,50" ou "-300,00") ou decimais para float.
     */
    public static function parseMoney(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        // Remove prefixo "R$" e espaços
        $clean = preg_replace('/[R$\s]/', '', $raw) ?? '';

        // Se contém vírgula, assume formato brasileiro (ponto = milhar, vírgula = decimal)
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        if (! is_numeric($clean)) {
            return null;
        }

        return round((float) $clean, 2);
    }

    /**
     * Calcula o valor consolidado somando o valor original aos aditivos.
     */
    private function calcularValorConsolidado(?float $valorOriginal, float $somaAditivos): ?float
    {
        if ($valorOriginal === null && $somaAditivos === 0.0) {
            return null;
        }

        return round(($valorOriginal ?? 0.0) + $somaAditivos, 2);
    }

    /**
     * Resolve a data final vigente considerando a maior prorrogação registrada em aditivos.
     */
    private function resolverDataFimVigente(?string $dataFimOriginal, ?string $maiorNovaDataFim): ?string
    {
        if ($maiorNovaDataFim === null) {
            return $dataFimOriginal;
        }

        if ($dataFimOriginal === null || $maiorNovaDataFim > $dataFimOriginal) {
            return $maiorNovaDataFim;
        }

        return $dataFimOriginal;
    }

    /**
     * Garante consistência cronológica entre data de início e data final do contrato.
     *
     * @throws DomainException Caso a data final seja anterior à data de início.
     */
    private function validarDatas(string $dataInicio, ?string $dataFim): void
    {
        if ($dataFim !== null && $dataFim < $dataInicio) {
            throw new DomainException('A data de término do contrato não pode ser anterior à data de início.');
        }
    }

    /**
     * Higieniza e normaliza o payload de escrita de contrato.
     *
     * @param array<string, mixed> $data Dados brutos da requisição.
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $status = (string) ($data['status'] ?? 'ativo');

        if (! array_key_exists($status, Contrato::STATUS_LABELS)) {
            $status = 'ativo';
        }

        return [
            'numero_contrato'      => trim((string) ($data['numero_contrato'] ?? '')),
            'titulo'               => trim((string) ($data['titulo'] ?? '')),
            'objeto'               => $this->nullIfEmpty($data['objeto'] ?? null),
            'data_assinatura'      => $this->nullIfEmpty($data['data_assinatura'] ?? null),
            'data_inicio'          => trim((string) ($data['data_inicio'] ?? '')),
            'data_fim'             => $this->nullIfEmpty($data['data_fim'] ?? null),
            'valor_mensal'         => self::parseMoney($data['valor_mensal'] ?? null),
            'valor_global'         => self::parseMoney($data['valor_global'] ?? null),
            'renovacao_automatica' => ! empty($data['renovacao_automatica']) ? 1 : 0,
            'status'               => $status,
            'observacoes'          => $this->nullIfEmpty($data['observacoes'] ?? null),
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
