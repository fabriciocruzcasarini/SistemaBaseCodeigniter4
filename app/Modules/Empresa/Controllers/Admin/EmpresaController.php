<?php

declare(strict_types=1);

namespace Modules\Empresa\Controllers\Admin;

use App\Controllers\BaseController;
use Modules\Empresa\Services\EmpresaService;
use App\Services\Company\TenantService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

class EmpresaController extends BaseController
{
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->empresaService = new EmpresaService();
        $this->tenantService  = new TenantService();
    }

    public function index(): string
    {
        $search = $this->request->getGet('q');
        $result = $this->empresaService->paginate(is_string($search) ? $search : null);

        return view('Modules\Empresa\Views\admin\empresas\index', [
            'title'         => 'Empresas',
            'empresas'      => $result['empresas'],
            'pager'         => $result['pager'],
            'search'        => is_string($search) ? $search : '',
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function new(): string|RedirectResponse
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            return redirect()->route('admin.empresas.index')
                ->with('error', 'Apenas administradores globais podem cadastrar novas empresas.');
        }

        return view('Modules\Empresa\Views\admin\empresas\create', [
            'title'         => 'Nova Empresa',
            'isGlobalAdmin' => true,
        ]);
    }

    public function create(): RedirectResponse
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            return redirect()->route('admin.empresas.index')
                ->with('error', 'Apenas administradores globais podem cadastrar novas empresas.');
        }

        $post = $this->sanitizedPost();

        if (! $this->validateData($post, $this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->validate($this->mediaValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $empresa = $this->empresaService->create($post, $this->uploadedMediaFiles());
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.empresas.edit', [$empresa->id])
            ->with('success', 'Empresa cadastrada com sucesso.');
    }

    public function edit(int $id): string|RedirectResponse
    {
        try {
            $empresa = $this->empresaService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->route('admin.empresas.index')->with('error', $e->getMessage());
        }

        if ($empresa === null) {
            return redirect()->route('admin.empresas.index')->with('error', 'Empresa não encontrada.');
        }

        return view('Modules\Empresa\Views\admin\empresas\edit', [
            'title'         => 'Editar Empresa',
            'empresa'       => $empresa,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $post = $this->sanitizedPost();

        // Evita que usuário não-global altere a flag da Landing principal
        if (! $this->tenantService->isGlobalAdmin()) {
            unset($post['is_landing_principal'], $post['ativo']);
        }

        if (! $this->validateData($post, $this->validationRules($id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->validate($this->mediaValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        /** @var list<string> $removeMedia */
        $removeMedia = array_values(array_filter(
            (array) ($this->request->getPost('remove_media') ?? []),
            static fn($v): bool => is_string($v)
        ));

        try {
            $this->empresaService->update($id, $post, $this->uploadedMediaFiles(), $removeMedia);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.empresas.edit', [$id])
            ->with('success', 'Dados da empresa atualizados com sucesso.');
    }

    public function delete(int $id): RedirectResponse
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            return redirect()->route('admin.empresas.index')
                ->with('error', 'Apenas administradores globais podem excluir empresas.');
        }

        try {
            $this->empresaService->delete($id);
        } catch (DomainException $e) {
            return redirect()->route('admin.empresas.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.empresas.index')
            ->with('success', 'Empresa excluída com sucesso.');
    }

    /**
     * Remove máscaras antes da validação de unicidade/tamanho.
     *
     * @return array<string, mixed>
     */
    private function sanitizedPost(): array
    {
        $post = (array) $this->request->getPost();

        if (isset($post['cnpj']) && is_string($post['cnpj'])) {
            $post['cnpj'] = preg_replace('/\D/', '', $post['cnpj']) ?? '';
        }

        return $post;
    }

    /**
     * @return array<string, \CodeIgniter\HTTP\Files\UploadedFile|null>
     */
    private function uploadedMediaFiles(): array
    {
        return [
            'logo_clara'  => $this->request->getFile('logo_clara'),
            'logo_escura' => $this->request->getFile('logo_escura'),
            'favicon'     => $this->request->getFile('favicon'),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(?int $ignoreId = null): array
    {
        $cnpjUnique = $ignoreId !== null
            ? "is_unique[empresas.cnpj,id,{$ignoreId}]"
            : 'is_unique[empresas.cnpj]';

        $slugUnique = $ignoreId !== null
            ? "is_unique[empresas.slug,id,{$ignoreId}]"
            : 'is_unique[empresas.slug]';

        return [
            'razao_social' => [
                'label' => 'Razão Social',
                'rules' => 'required|min_length[2]|max_length[180]',
            ],
            'nome_fantasia' => [
                'label' => 'Nome Fantasia',
                'rules' => 'required|min_length[2]|max_length[180]',
            ],
            'slug' => [
                'label' => 'Slug',
                'rules' => "permit_empty|max_length[120]|alpha_dash|{$slugUnique}",
            ],
            'cnpj' => [
                'label'  => 'CNPJ',
                'rules'  => "required|exact_length[14]|numeric|{$cnpjUnique}",
                'errors' => [
                    'exact_length' => 'Informe um CNPJ válido com 14 dígitos.',
                    'is_unique'    => 'Já existe uma empresa cadastrada com este CNPJ.',
                ],
            ],
            'inscricao_estadual' => [
                'label' => 'Inscrição Estadual',
                'rules' => 'permit_empty|max_length[30]',
            ],
            'inscricao_municipal' => [
                'label' => 'Inscrição Municipal',
                'rules' => 'permit_empty|max_length[30]',
            ],
            'email_principal' => [
                'label' => 'E-mail Principal',
                'rules' => 'permit_empty|valid_email|max_length[150]',
            ],
            'telefone_principal' => [
                'label' => 'Telefone Principal',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'site' => [
                'label' => 'Site Oficial',
                'rules' => 'permit_empty|valid_url_strict|max_length[255]',
            ],
            'slogan' => [
                'label' => 'Slogan',
                'rules' => 'permit_empty|max_length[255]',
            ],
            'meta_description' => [
                'label' => 'Meta Description',
                'rules' => 'permit_empty|max_length[255]',
            ],
            'instagram' => [
                'label' => 'Instagram',
                'rules' => 'permit_empty|valid_url_strict|max_length[255]',
            ],
            'facebook' => [
                'label' => 'Facebook',
                'rules' => 'permit_empty|valid_url_strict|max_length[255]',
            ],
            'linkedin' => [
                'label' => 'LinkedIn',
                'rules' => 'permit_empty|valid_url_strict|max_length[255]',
            ],
            'youtube' => [
                'label' => 'YouTube',
                'rules' => 'permit_empty|valid_url_strict|max_length[255]',
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function mediaValidationRules(): array
    {
        return [
            'logo_clara' => [
                'label' => 'Logo Principal (Fundo Claro)',
                'rules' => 'permit_empty|is_image[logo_clara]|mime_in[logo_clara,image/png,image/jpeg,image/webp,image/svg+xml]|max_size[logo_clara,2048]',
            ],
            'logo_escura' => [
                'label' => 'Logo Alternativa (Fundo Escuro)',
                'rules' => 'permit_empty|is_image[logo_escura]|mime_in[logo_escura,image/png,image/jpeg,image/webp,image/svg+xml]|max_size[logo_escura,2048]',
            ],
            'favicon' => [
                'label' => 'Favicon',
                'rules' => 'permit_empty|mime_in[favicon,image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/webp]|max_size[favicon,512]',
            ],
        ];
    }
}
