<?php

declare(strict_types=1);

namespace Modules\Comercial\Services;

use Modules\Comercial\Entities\Contrato;
use Modules\Comercial\Entities\ContratoAnexo;
use Modules\Comercial\Models\ContratoAnexoModel;
use App\Services\Company\TenantService;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use Throwable;

/**
 * Serviço responsável pelo upload, validação, download seguro e exclusão
 * de múltiplos anexos vinculados a contratos e termos aditivos.
 */
class ContratoAnexoService
{
    /**
     * Diretório base relativo dentro de WRITEPATH para armazenamento privado.
     */
    public const UPLOAD_BASE_DIR = 'uploads/clientes';

    /**
     * Tamanho máximo permitido por arquivo (10 MB em bytes).
     */
    public const MAX_FILE_SIZE_BYTES = 10485760;

    /**
     * Tipos MIME aceitos para documentos de contratos e aditivos.
     *
     * @var list<string>
     */
    public const ALLOWED_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'image/png',
        'image/jpeg',
    ];

    private ContratoAnexoModel $anexoModel;
    private TenantService $tenantService;

    /**
     * Construtor com injeção opcional das dependências para facilitar testes.
     */
    public function __construct(
        ?ContratoAnexoModel $anexoModel = null,
        ?TenantService $tenantService = null
    ) {
        $this->anexoModel    = $anexoModel ?? new ContratoAnexoModel();
        $this->tenantService = $tenantService ?? new TenantService();
    }

    /**
     * Realiza o upload e registro no banco de um ou múltiplos arquivos simultaneamente.
     *
     * @param Contrato                 $contrato  Contrato proprietário dos anexos.
     * @param list<UploadedFile|mixed> $files     Lista de arquivos enviados na requisição.
     * @param int|null                 $aditivoId ID do aditivo (null quando vinculado direto ao contrato).
     * @param string|null              $titulo    Título opcional aplicado ao anexo (útil em envio individual).
     *
     * @return list<ContratoAnexo> Lista de anexos persistidos.
     *
     * @throws DomainException Caso algum arquivo seja inválido ou exceda os limites permitidos.
     * @throws Throwable       Em caso de falha de persistência (remove arquivos físicos já movidos).
     */
    public function uploadMultiple(
        Contrato $contrato,
        array $files,
        ?int $aditivoId = null,
        ?string $titulo = null
    ): array {
        $this->tenantService->assertCanAccessEmpresa($contrato->empresa_id);

        $validFiles = $this->filterAndValidateFiles($files);

        if ($validFiles === []) {
            return [];
        }

        $relativeDir = sprintf(
            '%s/%d/contratos/%d',
            self::UPLOAD_BASE_DIR,
            $contrato->empresa_id,
            (int) $contrato->id
        );

        $targetDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);

        if (! is_dir($targetDir) && ! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            throw new DomainException('Não foi possível criar o diretório privado para os anexos do contrato.');
        }

        $movedPaths = [];
        $saved      = [];
        $tituloTrim = trim((string) ($titulo ?? ''));

        try {
            foreach ($validFiles as $file) {
                $originalName = $file->getClientName();
                $mimeType     = $file->getMimeType();
                $fileSize     = (int) $file->getSize();
                $randomName   = $file->getRandomName();

                $file->move($targetDir, $randomName);

                $relativePath = $relativeDir . '/' . $randomName;
                $movedPaths[] = $relativePath;

                $anexo = new ContratoAnexo([
                    'empresa_id'            => $contrato->empresa_id,
                    'contrato_id'           => (int) $contrato->id,
                    'aditivo_id'            => $aditivoId,
                    'titulo'                => $tituloTrim !== '' ? $tituloTrim : null,
                    'arquivo_path'          => $relativePath,
                    'arquivo_nome_original' => $originalName,
                    'arquivo_mime'          => $mimeType,
                    'arquivo_tamanho'       => $fileSize,
                ]);

                $this->anexoModel->insert($anexo);
                $id = (int) $this->anexoModel->getInsertID();

                /** @var ContratoAnexo $created */
                $created = $this->anexoModel->find($id);
                $saved[] = $created;
            }
        } catch (Throwable $e) {
            // Reverte os arquivos físicos já gravados neste lote caso ocorra erro no banco
            $this->cleanupFiles($movedPaths);

            throw $e;
        }

        return $saved;
    }

    /**
     * Busca um anexo validando vínculo com o contrato e acesso do tenant atual.
     *
     * @param int $anexoId    ID do anexo.
     * @param int $contratoId ID do contrato esperado.
     */
    public function findForCurrentUser(int $anexoId, int $contratoId): ?ContratoAnexo
    {
        /** @var ContratoAnexo|null $anexo */
        $anexo = $this->anexoModel->find($anexoId);

        if ($anexo === null || $anexo->contrato_id !== $contratoId) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($anexo->empresa_id);

        return $anexo;
    }

    /**
     * Resolve e valida a existência do caminho físico absoluto do anexo em WRITEPATH.
     *
     * @param ContratoAnexo $anexo Entidade do anexo.
     *
     * @throws DomainException Caso o arquivo não exista no disco.
     */
    public function getAbsolutePath(ContratoAnexo $anexo): string
    {
        $relative = ltrim((string) $anexo->arquivo_path, '/\\');
        $fullPath = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

        if (! is_file($fullPath)) {
            throw new DomainException('O arquivo solicitado não foi encontrado no servidor.');
        }

        return $fullPath;
    }

    /**
     * Exclui logicamente (soft delete) um anexo, preservando o arquivo físico para auditoria.
     *
     * @param int $anexoId    ID do anexo.
     * @param int $contratoId ID do contrato proprietário.
     *
     * @throws DomainException Caso o anexo não seja encontrado ou não pertença ao tenant.
     */
    public function delete(int $anexoId, int $contratoId): void
    {
        $anexo = $this->findForCurrentUser($anexoId, $contratoId);

        if ($anexo === null) {
            throw new DomainException('Anexo não encontrado.');
        }

        $this->anexoModel->delete($anexoId);
    }

    /**
     * Remove fisicamente uma lista de arquivos relativos a WRITEPATH (uso em rollback).
     *
     * @param list<string> $relativePaths Caminhos relativos a remover.
     */
    public function cleanupFiles(array $relativePaths): void
    {
        foreach ($relativePaths as $relativePath) {
            $fullPath = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($relativePath, '/\\');

            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    /**
     * Filtra entradas vazias e valida integridade, tipo MIME e tamanho de cada arquivo enviado.
     *
     * @param list<UploadedFile|mixed> $files Lista bruta de arquivos da requisição.
     *
     * @return list<UploadedFile> Lista de arquivos válidos prontos para movimentação.
     *
     * @throws DomainException Caso algum arquivo falhe na validação.
     */
    private function filterAndValidateFiles(array $files): array
    {
        $valid = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if (! $file->isValid() || $file->hasMoved()) {
                throw new DomainException(
                    sprintf('Falha no upload do arquivo "%s": %s', $file->getClientName(), $file->getErrorString())
                );
            }

            if ((int) $file->getSize() > self::MAX_FILE_SIZE_BYTES) {
                throw new DomainException(
                    sprintf('O arquivo "%s" excede o limite máximo permitido de 10 MB.', $file->getClientName())
                );
            }

            $mime = $file->getMimeType();

            if (! in_array($mime, self::ALLOWED_MIMES, true)) {
                throw new DomainException(
                    sprintf('Tipo de arquivo não permitido para "%s" (%s). Envie PDF, DOC, DOCX, XLS, XLSX, PNG ou JPG.', $file->getClientName(), $mime)
                );
            }

            $valid[] = $file;
        }

        return $valid;
    }
}
