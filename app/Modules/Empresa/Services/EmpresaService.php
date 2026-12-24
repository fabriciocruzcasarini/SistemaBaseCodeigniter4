<?php

declare(strict_types=1);

namespace Modules\Empresa\Services;

use Modules\Empresa\Entities\Empresa;
use Modules\Empresa\Models\EmpresaModel;
use Modules\Empresa\Models\EnderecoEmpresaModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Pager\Pager;
use DomainException;
use App\Services\Company\TenantService;

class EmpresaService
{
    public const CACHE_TTL              = 3600;
    public const CACHE_LANDING_KEY      = 'company_landing_principal';
    public const UPLOAD_RELATIVE_DIR    = 'uploads/empresas';

    private EmpresaModel $empresaModel;
    private EnderecoEmpresaModel $enderecoModel;
    private TenantService $tenantService;
    private BaseConnection $db;

    public function __construct(
        ?EmpresaModel $empresaModel = null,
        ?EnderecoEmpresaModel $enderecoModel = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->empresaModel  = $empresaModel ?? new EmpresaModel();
        $this->enderecoModel = $enderecoModel ?? new EnderecoEmpresaModel();
        $this->tenantService = $tenantService ?? new TenantService();
        $this->db            = $db ?? db_connect();
    }

    /**
     * Lista empresas paginadas respeitando o escopo do usuário logado.
     *
     * @return array{empresas: list<Empresa>, pager: Pager}
     */
    public function paginate(?string $search = null, int $perPage = 15): array
    {
        $builder = $this->empresaModel;

        if (! $this->tenantService->isGlobalAdmin()) {
            $empresaId = $this->tenantService->currentEmpresaId();
            $builder->where('id', $empresaId ?? 0);
        }

        $search = trim((string) $search);

        if ($search !== '') {
            $digits = preg_replace('/\D/', '', $search) ?? '';

            $builder->groupStart()
                ->like('razao_social', $search)
                ->orLike('nome_fantasia', $search);

            if ($digits !== '') {
                $builder->orLike('cnpj', $digits);
            }

            $builder->groupEnd();
        }

        return [
            'empresas' => $builder->orderBy('nome_fantasia', 'ASC')->paginate($perPage),
            'pager'    => $this->empresaModel->pager,
        ];
    }

    /**
     * Busca empresa por ID validando acesso do tenant.
     */
    public function findForCurrentUser(int $id): ?Empresa
    {
        $this->tenantService->assertCanAccessEmpresa($id);

        /** @var Empresa|null $empresa */
        $empresa = $this->empresaModel->find($id);

        return $empresa;
    }

    /**
     * Retorna empresas acessíveis para popular selects (ex.: cadastro de usuários/unidades).
     *
     * @return list<Empresa>
     */
    public function listForSelect(): array
    {
        if ($this->tenantService->isGlobalAdmin()) {
            return $this->empresaModel->findAtivas();
        }

        $empresaId = $this->tenantService->currentEmpresaId();

        if ($empresaId === null) {
            return [];
        }

        /** @var Empresa|null $empresa */
        $empresa = $this->empresaModel->find($empresaId);

        return $empresa !== null ? [$empresa] : [];
    }

    /**
     * Cria uma nova empresa (com upload seguro de mídias e controle de Landing principal).
     *
     * @param array<string, mixed>              $data
     * @param array<string, UploadedFile|null>  $files
     */
    public function create(array $data, array $files = []): Empresa
    {
        $payload         = $this->preparePayload($data);
        $payload['slug'] = $this->generateUniqueSlug((string) ($payload['slug'] ?: $payload['nome_fantasia']));

        $uploadedPaths = $this->handleMediaUploads($files);
        $payload       = [...$payload, ...$uploadedPaths];

        $this->db->transException(true)->transStart();

        if (! empty($payload['is_landing_principal'])) {
            $this->clearLandingPrincipalFlag();
        }

        $empresa = new Empresa($payload);
        $this->empresaModel->insert($empresa);

        $id = (int) $this->empresaModel->getInsertID();

        $this->db->transComplete();

        $this->invalidateCache($id, $payload['slug']);

        /** @var Empresa $created */
        $created = $this->empresaModel->find($id);

        return $created;
    }

    /**
     * Atualiza uma empresa existente, removendo mídias antigas quando substituídas ou excluídas.
     *
     * @param array<string, mixed>              $data
     * @param array<string, UploadedFile|null>  $files
     * @param list<string>                      $removeMedia Campos a remover ('logo_clara', 'logo_escura', 'favicon')
     */
    public function update(int $id, array $data, array $files = [], array $removeMedia = []): Empresa
    {
        $empresa = $this->findForCurrentUser($id);

        if ($empresa === null) {
            throw new DomainException('Empresa não encontrada.');
        }

        $oldSlug         = (string) $empresa->slug;
        $payload         = $this->preparePayload($data);
        $desiredSlug     = (string) ($payload['slug'] ?: $payload['nome_fantasia']);
        $payload['slug'] = $this->generateUniqueSlug($desiredSlug, $id);

        $filesToDeleteAfterCommit = [];

        foreach (['logo_clara', 'logo_escura', 'favicon'] as $field) {
            if (in_array($field, $removeMedia, true) && ! empty($empresa->{$field})) {
                $filesToDeleteAfterCommit[] = (string) $empresa->{$field};
                $payload[$field]            = null;
            }
        }

        $uploadedPaths = $this->handleMediaUploads($files);

        foreach ($uploadedPaths as $field => $newPath) {
            if (! empty($empresa->{$field})) {
                $filesToDeleteAfterCommit[] = (string) $empresa->{$field};
            }
            $payload[$field] = $newPath;
        }

        $this->db->transException(true)->transStart();

        if (! empty($payload['is_landing_principal'])) {
            $this->clearLandingPrincipalFlag($id);
        }

        $empresa->fill($payload);
        $this->empresaModel->save($empresa);

        $this->db->transComplete();

        foreach (array_unique($filesToDeleteAfterCommit) as $oldFile) {
            $this->deletePublicFile($oldFile);
        }

        $this->invalidateCache($id, $oldSlug);
        $this->invalidateCache($id, $payload['slug']);

        /** @var Empresa $updated */
        $updated = $this->empresaModel->find($id);

        return $updated;
    }

    /**
     * Exclui (soft delete) uma empresa e limpa o cache.
     */
    public function delete(int $id): void
    {
        $empresa = $this->findForCurrentUser($id);

        if ($empresa === null) {
            throw new DomainException('Empresa não encontrada.');
        }

        $this->empresaModel->delete($id);
        $this->invalidateCache($id, (string) $empresa->slug);
    }

    /**
     * Retorna empresa + unidade principal em cache (uso em cabeçalhos de relatórios).
     *
     * @return array{empresa: Empresa, unidade_principal: \App\Entities\EnderecoEmpresa|null}|null
     */
    public function getCachedProfile(int $empresaId): ?array
    {
        $cacheKey = $this->profileCacheKey($empresaId);

        /** @var array{empresa: Empresa, unidade_principal: \App\Entities\EnderecoEmpresa|null}|null $data */
        $data = cache()->remember($cacheKey, self::CACHE_TTL, function () use ($empresaId): ?array {
            /** @var Empresa|null $empresa */
            $empresa = $this->empresaModel->find($empresaId);

            if ($empresa === null) {
                return null;
            }

            return [
                'empresa'           => $empresa,
                'unidade_principal' => $this->enderecoModel->findPrincipalByEmpresa($empresaId),
            ];
        });

        return $data;
    }

    /**
     * Retorna dados em cache para a Landing Page (por slug ou empresa principal).
     *
     * @return array{empresa: Empresa, unidades: list<\App\Entities\EnderecoEmpresa>, unidade_principal: \App\Entities\EnderecoEmpresa|null}|null
     */
    public function getCachedForLanding(?string $slug = null): ?array
    {
        $cacheKey = $slug !== null && $slug !== ''
            ? $this->landingSlugCacheKey($slug)
            : self::CACHE_LANDING_KEY;

        /** @var array{empresa: Empresa, unidades: list<\App\Entities\EnderecoEmpresa>, unidade_principal: \App\Entities\EnderecoEmpresa|null}|null $data */
        $data = cache()->remember($cacheKey, self::CACHE_TTL, function () use ($slug): ?array {
            $empresa = ($slug !== null && $slug !== '')
                ? $this->empresaModel->where('slug', $slug)->where('ativo', 1)->first()
                : $this->empresaModel->findLandingPrincipal();

            if (! $empresa instanceof Empresa || $empresa->id === null) {
                return null;
            }

            $unidades = $this->enderecoModel->findByEmpresa($empresa->id, true);

            return [
                'empresa'           => $empresa,
                'unidades'          => $unidades,
                'unidade_principal' => $unidades[0] ?? null,
            ];
        });

        return $data;
    }

    /**
     * Invalida caches relacionados a uma empresa.
     */
    public function invalidateCache(int $empresaId, ?string $slug = null): void
    {
        $cache = cache();
        $cache->delete($this->profileCacheKey($empresaId));
        $cache->delete(self::CACHE_LANDING_KEY);

        if ($slug !== null && $slug !== '') {
            $cache->delete($this->landingSlugCacheKey($slug));
        }
    }

    private function profileCacheKey(int $empresaId): string
    {
        return 'company_profile_' . $empresaId;
    }

    private function landingSlugCacheKey(string $slug): string
    {
        return 'company_landing_slug_' . md5($slug);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function preparePayload(array $data): array
    {
        $redes = [
            'instagram' => trim((string) ($data['instagram'] ?? '')),
            'facebook'  => trim((string) ($data['facebook'] ?? '')),
            'linkedin'  => trim((string) ($data['linkedin'] ?? '')),
            'youtube'   => trim((string) ($data['youtube'] ?? '')),
        ];

        $redes = array_filter($redes, static fn(string $v): bool => $v !== '');

        return [
            'slug'                 => trim((string) ($data['slug'] ?? '')),
            'razao_social'         => trim((string) ($data['razao_social'] ?? '')),
            'nome_fantasia'        => trim((string) ($data['nome_fantasia'] ?? '')),
            'cnpj'                 => preg_replace('/\D/', '', (string) ($data['cnpj'] ?? '')) ?? '',
            'inscricao_estadual'   => $this->nullIfEmpty($data['inscricao_estadual'] ?? null),
            'inscricao_municipal'  => $this->nullIfEmpty($data['inscricao_municipal'] ?? null),
            'email_principal'      => $this->nullIfEmpty($data['email_principal'] ?? null),
            'telefone_principal'   => $this->nullIfEmpty($data['telefone_principal'] ?? null),
            'whatsapp'             => $this->nullIfEmpty($data['whatsapp'] ?? null),
            'site'                 => $this->nullIfEmpty($data['site'] ?? null),
            'slogan'               => $this->nullIfEmpty($data['slogan'] ?? null),
            'sobre'                => $this->nullIfEmpty($data['sobre'] ?? null),
            'missao'               => $this->nullIfEmpty($data['missao'] ?? null),
            'visao'                => $this->nullIfEmpty($data['visao'] ?? null),
            'valores'              => $this->nullIfEmpty($data['valores'] ?? null),
            'redes_sociais'        => $redes !== [] ? $redes : null,
            'meta_description'     => $this->nullIfEmpty($data['meta_description'] ?? null),
            'is_landing_principal' => ! empty($data['is_landing_principal']) ? 1 : 0,
            'ativo'                => isset($data['ativo']) ? (int) (bool) $data['ativo'] : 1,
        ];
    }

    private function clearLandingPrincipalFlag(?int $exceptId = null): void
    {
        $builder = $this->db->table('empresas')->set('is_landing_principal', 0);

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        $builder->where('is_landing_principal', 1)->update();
    }

    private function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        helper('url');

        $base = url_title(mb_strtolower($source), '-', true);
        $base = $base !== '' ? $base : 'empresa';
        $slug = $base;
        $i    = 2;

        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        $builder = $this->db->table('empresas')->where('slug', $slug);

        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * @param array<string, UploadedFile|null> $files
     *
     * @return array<string, string>
     */
    private function handleMediaUploads(array $files): array
    {
        $saved     = [];
        $targetDir = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::UPLOAD_RELATIVE_DIR;

        if (! is_dir($targetDir) && ! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            throw new DomainException('Não foi possível criar o diretório de uploads da empresa.');
        }

        foreach (['logo_clara', 'logo_escura', 'favicon'] as $field) {
            $file = $files[$field] ?? null;

            if (! $file instanceof UploadedFile || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if (! $file->isValid() || $file->hasMoved()) {
                throw new DomainException("Falha no upload do arquivo '{$field}'.");
            }

            $newName = $field . '_' . $file->getRandomName();
            $file->move($targetDir, $newName);

            $saved[$field] = self::UPLOAD_RELATIVE_DIR . '/' . $newName;
        }

        return $saved;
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
