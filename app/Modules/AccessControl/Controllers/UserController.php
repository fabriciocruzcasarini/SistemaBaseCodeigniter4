<?php

declare(strict_types=1);

namespace Modules\AccessControl\Controllers;

use App\Controllers\BaseController;
use Modules\AccessControl\Services\GroupService;
use Modules\AccessControl\Services\UserService;
use Modules\Empresa\Services\EmpresaService;
use App\Services\Company\TenantService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

class UserController extends BaseController
{
    private UserService $userService;
    private GroupService $groupService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->userService    = new UserService();
        $this->groupService   = new GroupService();
        $this->empresaService = new EmpresaService();
        $this->tenantService  = new TenantService();
    }

    public function index(): string
    {
        $search = (string) ($this->request->getGet('q') ?? '');
        $result = $this->userService->paginate($search);

        return view('Modules\AccessControl\Views\users\index', [
            'title'         => 'Usuários',
            'users'         => $result['users'],
            'pager'         => $result['pager'],
            'search'        => $search,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function new(): string
    {
        $isGlobalAdmin = $this->tenantService->isGlobalAdmin();

        return view('Modules\AccessControl\Views\users\create', [
            'title'              => 'Novo Usuário',
            'groups'             => $this->availableGroups($isGlobalAdmin),
            'groupedPermissions' => $this->groupService->getPermissionsGrouped(),
            'empresas'           => $this->empresaService->listForSelect(),
            'isGlobalAdmin'      => $isGlobalAdmin,
        ]);
    }

    public function create(): RedirectResponse
    {
        $rules = [
            'username' => [
                'label' => 'Usuário',
                'rules' => 'required|min_length[3]|max_length[30]|regex_match[/\A[a-zA-Z0-9\.]+\z/]|is_unique[users.username]',
            ],
            'email' => [
                'label' => 'E-mail',
                'rules' => 'required|valid_email|max_length[254]|is_unique[auth_identities.secret]',
            ],
            'password' => [
                'label' => 'Senha',
                'rules' => 'required|strong_password',
            ],
            'password_confirm' => [
                'label' => 'Confirmação de Senha',
                'rules' => 'required|matches[password]',
            ],
            'empresa_id' => [
                'label' => 'Empresa Vinculada',
                'rules' => 'permit_empty|is_natural_no_zero|is_not_unique[empresas.id]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $rawEmpresaId = $this->request->getPost('empresa_id');

        try {
            $this->userService->create([
                'username'    => (string) $this->request->getPost('username'),
                'email'       => (string) $this->request->getPost('email'),
                'password'    => (string) $this->request->getPost('password'),
                'empresa_id'  => is_numeric($rawEmpresaId) ? (int)$rawEmpresaId : null,
                'active'      => (bool) $this->request->getPost('active'),
                'groups'      => (array) ($this->request->getPost('groups') ?? []),
                'permissions' => (array) ($this->request->getPost('permissions') ?? []),
            ]);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuário criado com sucesso.');
    }

    public function edit(int $id): string|RedirectResponse
    {
        try {
            $user = $this->userService->find($id);
        } catch (DomainException $e) {
            return redirect()->route('admin.users.index')
                ->with('error', $e->getMessage());
        }

        if ($user === null) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Usuário não encontrado.');
        }

        $isGlobalAdmin = $this->tenantService->isGlobalAdmin();

        return view('Modules\AccessControl\Views\users\edit', [
            'title'              => 'Editar Usuário',
            'user'               => $user,
            'groups'             => $this->availableGroups($isGlobalAdmin),
            'groupedPermissions' => $this->groupService->getPermissionsGrouped(),
            'empresas'           => $this->empresaService->listForSelect(),
            'isGlobalAdmin'      => $isGlobalAdmin,
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $password = (string) ($this->request->getPost('password') ?? '');

        $rules = [
            'username' => [
                'label' => 'Usuário',
                'rules' => "required|min_length[3]|max_length[30]|regex_match[/\A[a-zA-Z0-9\.]+\z/]|is_unique[users.username,id,{$id}]",
            ],
            'email' => [
                'label' => 'E-mail',
                'rules' => "required|valid_email|max_length[254]|is_unique[auth_identities.secret,user_id,{$id}]",
            ],
            'empresa_id' => [
                'label' => 'Empresa Vinculada',
                'rules' => 'permit_empty|is_natural_no_zero|is_not_unique[empresas.id]',
            ],
        ];

        if ($password !== '') {
            $rules['password'] = ['label' => 'Nova Senha', 'rules' => 'strong_password',];
            $rules['password_confirm'] = [
                'label' => 'Confirmação de Senha',
                'rules' => 'required|matches[password]',
            ];
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $rawEmpresaId = $this->request->getPost('empresa_id');

        try {
            $this->userService->update(
                $id,
                [
                    'username'    => (string) $this->request->getPost('username'),
                    'email'       => (string) $this->request->getPost('email'),
                    'password'    => $password,
                    'empresa_id'  => is_numeric($rawEmpresaId) ? (int)$rawEmpresaId : null,
                    'active'      => (bool) $this->request->getPost('active'),
                    'banned'      => (bool) $this->request->getPost('banned'),
                    'ban_reason'  => (string) ($this->request->getPost('ban_reason') ?? ''),
                    'groups'      => (array) ($this->request->getPost('groups') ?? []),
                    'permissions' => (array) ($this->request->getPost('permissions') ?? []),
                ],
                (int) auth()->id()
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuário atualizado com sucesso.');
    }

    public function delete(int $id): RedirectResponse
    {
        try {
            $this->userService->delete($id, (int) auth()->id());
        } catch (DomainException $e) {
            return redirect()->route('admin.users.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuário excluído com sucesso.');
    }

    /**
     * Oculta o grupo superadmin na interface caso o usuário logado não seja admin global.
     *
     * @return array<string, array<string, mixed>>
     */
    private function availableGroups(bool $isGlobalAdmin): array
    {
        $groups = $this->groupService->all();

        if (! $isGlobalAdmin) {
            unset($groups['superadmin']);
        }

        return $groups;
    }
}
