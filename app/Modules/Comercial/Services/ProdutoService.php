<?php

declare(strict_types=1);

namespace Modules\Comercial\Services;

use App\Services\Company\TenantService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Pager\Pager;
use DomainException;
use Modules\Comercial\Entities\Produto;
use Modules\Comercial\Models\ProdutoModel;
use Modules\Empresa\Models\EmpresaModel;
use Throwable;

/**
 * Serviço de regras de negócio para gestão do catálogo comercial de produtos e serviços.
 */
class ProdutoService
{
    /**
     * Diretório público relativo (a partir de FCPATH) para armazenamento de imagens dos produtos.
     */
    public const UPLOAD_RELATIVE_DIR = 'uploads/comercial/produtos';

    private ProdutoModel $produtoModel;
    private EmpresaModel $empresaModel;
    private TenantService $tenantService;

    public function __construct(
        ?ProdutoModel $produtoModel = null,
        ?EmpresaModel $empresaModel = null,
        ?TenantService $tenantService = null
    ) {
        $this->produtoModel  = $produtoModel ?? new ProdutoModel();
        $this->empresaModel  = $empresaModel ?? new EmpresaModel();
        $this->tenantService = $tenantService ?? new TenantService();
    }

    /**
     * Lista produtos paginados respeitando o escopo multi-empresa e filtros de pesquisa.
     *
     * @param array{
     *     q?: string|null,
     *     empresa_id?: int|null,
     *     tipo?: string|null,
     *     categoria?: string|null,
     *     ativo?: string|null
     * } $filters
     *
     * @return array{produtos: list<Produto>, pager: Pager}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $builder = $this->produtoModel
            ->select('comercial_produtos.*, empresas.nome_fantasia AS empresa_nome')
            ->join('empresas', 'empresas.id = comercial_produtos.empresa_id', 'inner');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('comercial_produtos.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif (! empty($filters['empresa_id']) && (int) $filters['empresa_id'] > 0) {
            $builder->where('comercial_produtos.empresa_id', (int) $filters['empresa_id']);
        }

        $tipo = trim((string) ($filters['tipo'] ?? ''));

        if ($tipo !== '' && array_key_exists($tipo, Produto::TIPOS)) {
            $builder->where('comercial_produtos.tipo', $tipo);
        }

        $categoria = trim((string) ($filters['categoria'] ?? ''));

        if ($categoria !== '') {
            $builder->like('comercial_produtos.categoria', $categoria);
        }

        if (isset($filters['ativo']) && ($filters['ativo'] === '0' || $filters['ativo'] === '1')) {
            $builder->where('comercial_produtos.ativo', (int) $filters['ativo']);
        }

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $builder->groupStart()
                ->like('comercial_produtos.codigo', $search)
                ->orLike('comercial_produtos.nome', $search)
                ->orLike('comercial_produtos.categoria', $search)
                ->orLike('comercial_produtos.ncm', preg_replace('/\D/', '', $search) ?: $search)
                ->groupEnd();
        }

        return [
            'produtos' => $builder->orderBy('comercial_produtos.nome', 'ASC')->paginate($perPage),
            'pager'    => $this->produtoModel->pager,
        ];
    }

    /**
     * Busca um produto por ID validando permissão de acesso ao tenant.
     */
    public function findForCurrentUser(int $id): ?Produto
    {
        /** @var Produto|null $produto */
        $produto = $this->produtoModel
            ->select('comercial_produtos.*, empresas.nome_fantasia AS empresa_nome')
            ->join('empresas', 'empresas.id = comercial_produtos.empresa_id', 'inner')
            ->find($id);

        if ($produto === null) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($produto->empresa_id);

        return $produto;
    }

    /**
     * Lista produtos ativos para seleção em formulários (ex.: itens de orçamento).
     *
     * @return list<Produto>
     */
    public function listAtivosForSelect(?int $empresaId = null): array
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            $resolvedEmpresaId = $this->tenantService->currentEmpresaId();

            return $resolvedEmpresaId !== null
                ? $this->produtoModel->findAtivosByEmpresa($resolvedEmpresaId)
                : [];
        }

        if ($empresaId !== null && $empresaId > 0) {
            return $this->produtoModel->findAtivosByEmpresa($empresaId);
        }

        return $this->produtoModel
            ->where('ativo', 1)
            ->orderBy('nome', 'ASC')
            ->findAll();
    }

    /**
     * Retorna categorias distintas acessíveis ao usuário atual para autocomplete e filtros.
     *
     * @return list<string>
     */
    public function listCategoriasForCurrentUser(?int $empresaId = null): array
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            return $this->produtoModel->listCategorias($this->tenantService->currentEmpresaId() ?? 0);
        }

        return $this->produtoModel->listCategorias($empresaId);
    }

    /**
     * Cadastra um novo produto ou serviço no catálogo comercial da empresa.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data, ?UploadedFile $imagemFile = null): Produto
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

        if ($this->produtoModel->existsCodigoNaEmpresa($empresaId, $payload['codigo'])) {
            throw new DomainException(
                sprintf('Já existe um produto/serviço cadastrado com o código "%s" nesta empresa.', $payload['codigo'])
            );
        }

        $uploadedPath = $this->handleImageUpload($imagemFile);

        if ($uploadedPath !== null) {
            $payload['imagem'] = $uploadedPath;
        }

        try {
            $produto = new Produto($payload);
            $this->produtoModel->insert($produto);
            $id = (int) $this->produtoModel->getInsertID();
        } catch (Throwable $e) {
            if ($uploadedPath !== null) {
                $this->deletePublicFile($uploadedPath);
            }

            throw $e;
        }

        /** @var Produto $created */
        $created = $this->findForCurrentUser($id);

        return $created;
    }

    /**
     * Atualiza um produto ou serviço existente, gerenciando substituição ou remoção de imagem.
     *
     * @param array<string, mixed> $data
     */
    public function update(
        int $id,
        array $data,
        ?UploadedFile $imagemFile = null,
        bool $removeImagem = false
    ): Produto {
        $produto = $this->findForCurrentUser($id);

        if ($produto === null) {
            throw new DomainException('Produto não encontrado.');
        }

        $payload = $this->preparePayload($data);

        if ($this->produtoModel->existsCodigoNaEmpresa($produto->empresa_id, $payload['codigo'], $id)) {
            throw new DomainException(
                sprintf('Já existe outro produto/serviço com o código "%s" nesta empresa.', $payload['codigo'])
            );
        }

        $oldImageToDelete = null;
        $uploadedPath     = $this->handleImageUpload($imagemFile);

        if ($uploadedPath !== null) {
            if (! empty($produto->imagem)) {
                $oldImageToDelete = (string) $produto->imagem;
            }
            $payload['imagem'] = $uploadedPath;
        } elseif ($removeImagem && ! empty($produto->imagem)) {
            $oldImageToDelete  = (string) $produto->imagem;
            $payload['imagem'] = null;
        }

        try {
            $produto->fill($payload);
            $this->produtoModel->save($produto);
        } catch (Throwable $e) {
            if ($uploadedPath !== null) {
                $this->deletePublicFile($uploadedPath);
            }

            throw $e;
        }

        if ($oldImageToDelete !== null) {
            $this->deletePublicFile($oldImageToDelete);
        }

        /** @var Produto $updated */
        $updated = $this->findForCurrentUser($id);

        return $updated;
    }

    /**
     * Exclui logicamente (soft delete) um produto preservando a integridade de orçamentos antigos.
     */
    public function delete(int $id): void
    {
        $produto = $this->findForCurrentUser($id);

        if ($produto === null) {
            throw new DomainException('Produto não encontrado.');
        }

        $this->produtoModel->delete($id);
    }

    /**
     * Normaliza e higieniza o payload vindo do Controller antes de persistir.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $tipo = (string) ($data['tipo'] ?? 'produto');
        if (! array_key_exists($tipo, Produto::TIPOS)) {
            $tipo = 'produto';
        }

        $unidadeMedida = (string) ($data['unidade_medida'] ?? 'un');
        if (! array_key_exists($unidadeMedida, Produto::UNIDADES_MEDIDA)) {
            $unidadeMedida = 'un';
        }

        $precoVenda = $this->parseDecimal($data['preco_venda'] ?? null);
        $precoCusto = $this->parseDecimal($data['preco_custo'] ?? null);

        if ($precoVenda === null || $precoVenda < 0.0) {
            throw new DomainException('Informe um preço de venda válido (maior ou igual a zero).');
        }

        if ($precoCusto !== null && $precoCusto < 0.0) {
            throw new DomainException('O preço de custo não pode ser negativo.');
        }

        $ncmRaw = $this->nullIfEmpty($data['ncm'] ?? null);
        $ncm    = $ncmRaw !== null ? (preg_replace('/\D/', '', $ncmRaw) ?: null) : null;

        return [
            'codigo'         => strtoupper(trim((string) ($data['codigo'] ?? ''))),
            'nome'           => trim((string) ($data['nome'] ?? '')),
            'tipo'           => $tipo,
            'categoria'      => $this->nullIfEmpty($data['categoria'] ?? null),
            'descricao'      => $this->nullIfEmpty($data['descricao'] ?? null),
            'unidade_medida' => $unidadeMedida,
            'preco_custo'    => $precoCusto,
            'preco_venda'    => $precoVenda,
            'ncm'            => $tipo === 'produto' ? $ncm : null,
            'codigo_servico' => $tipo === 'servico' ? $this->nullIfEmpty($data['codigo_servico'] ?? null) : null,
            'ativo'          => isset($data['ativo']) ? (int) (bool) $data['ativo'] : 1,
        ];
    }

    /**
     * Converte valores monetários em formato BR ('1.250,50') ou padrão ('1250.50') para float.
     */
    private function parseDecimal(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        // Remove prefixo monetário e espaços
        $clean = preg_replace('/[^\d,.\-]/', '', $raw) ?? '';

        if ($clean === '') {
            return null;
        }

        // Se contiver vírgula, assume padrão brasileiro (ponto como milhar e vírgula como decimal)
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
     * Salva a imagem enviada em `public/uploads/comercial/produtos/` com nome aleatório seguro.
     */
    private function handleImageUpload(?UploadedFile $file): ?string
    {
        if (! $file instanceof UploadedFile || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->hasMoved()) {
            throw new DomainException('Falha no upload da imagem do produto.');
        }

        $targetDir = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::UPLOAD_RELATIVE_DIR;

        if (! is_dir($targetDir) && ! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            throw new DomainException('Não foi possível criar o diretório de uploads de produtos.');
        }

        $newName = 'prod_' . $file->getRandomName();
        $file->move($targetDir, $newName);

        return self::UPLOAD_RELATIVE_DIR . '/' . $newName;
    }

    /**
     * Remove um arquivo público pertencente exclusivamente ao diretório de uploads de produtos.
     */
    private function deletePublicFile(string $relativePath): void
    {
        $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');

        if (! str_starts_with($normalized, self::UPLOAD_RELATIVE_DIR . '/')) {
            return;
        }

        $fullPath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $normalized;

        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * Retorna null quando o texto estiver vazio após trim.
     */
    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}