<?php

declare(strict_types=1);

namespace Modules\AccessControl\Services;

#use Modules\AccessControl\Entities\User;
use App\Entities\User;
use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Pager\Pager;
use CodeIgniter\Shield\Models\UserModel;
use DomainException;

class UserService
{
    private UserModel $userModel;
    private BaseConnection $db;
    private GroupService $groupService;
    private PermissionService $permissionService;
    private TenantService $tenantService;

    public function __construct(
        ?UserModel $userModel = null,
        ?BaseConnection $db = null,
        ?GroupService $groupService = null,
        ?PermissionService $permissionService = null,
        ?TenantService $tenantService = null
    ) {
        $this->userModel         = $userModel ?? auth()->getProvider();
        $this->db                = $db ?? db_connect();
        $this->groupService      = $groupService ?? new GroupService();
        $this->permissionService = $permissionService ?? new PermissionService();
        $this->tenantService     = $tenantService ?? new TenantService();
    }

    /**
     * @return array{users: list<User>, pager: Pager}
     */
    public function paginate(?string $search = null, int $perPage = 15): array
    {
        $builder = $this->userModel
            ->select('users.*, empresas.nome_fantasia AS empresa_nome')
            ->join('empresas', 'empresas.id = users.empresa_id', 'left')
            ->withIdentities()
            ->withGroups();

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('users.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        }

        $search = trim((string) $search);

        if ($search !== '') {
            $builder->join(
                'auth_identities',
                "auth_identities.user_id = users.id AND auth_identities.type = 'email_password'",
                'left'
            )
                ->groupStart()
                ->like('users.username', $search)
                ->orLike('auth_identities.secret', $search)
                ->orLike('empresas.nome_fantasia', $search)
                ->groupEnd()
                ->groupBy('users.id');
        }

        $users = $builder->orderBy('users.id', 'DESC')->paginate($perPage);

        return [
            'users' => $users,
            'pager' => $this->userModel->pager,
        ];
    }

    public function find(int $id): ?User
    {
        /** @var User|null $user */
        $user = $this->userModel
            ->withIdentities()
            ->withGroups()
            ->withPermissions()
            ->findById($id);

        if ($user !== null && ! $this->tenantService->isGlobalAdmin()) {
            $this->tenantService->assertCanAccessEmpresa((int) ($user->empresa_id ?? 0));
        }

        return $user;
    }

    /**
     * @param array{
     *     username: string,
     *     email: string,
     *     password: string,
     *     empresa_id?: int|null,
     *     active: bool,
     *     groups: list<string>,
     *     permissions: list<string>
     * } $data
     */
    public function create(array $data): User
    {
        $validGroups      = $this->filterValidGroups($data['groups']);
        $validPermissions = $this->filterValidPermissions($data['permissions']);
        $empresaId        = $this->resolveUserEmpresaId($data['empresa_id'] ?? null, $validGroups);

        $this->db->transException(true)->transStart();

        $user = new User([
            'username'   => trim($data['username']),
            'email'      => strtolower(trim($data['email'])),
            'password'   => $data['password'],
            'empresa_id' => $empresaId,
        ]);

        $this->userModel->save($user);

        /** @var User $created */
        $created = $this->userModel->findById((int) $this->userModel->getInsertID());

        if ($data['active']) {
            $created->activate();
        } else {
            $created->deactivate();
        }

        if ($validGroups !== []) {
            $created->syncGroups(...$validGroups);
        } else {
            $this->userModel->addToDefaultGroup($created);
        }

        if ($validPermissions !== []) {
            $created->syncPermissions(...$validPermissions);
        }

        $this->db->transComplete();

        return $created;
    }

    /**
     * @param array{
     *     username: string,
     *     email: string,
     *     password: string,
     *     empresa_id?: int|null,
     *     active: bool,
     *     banned: bool,
     *     ban_reason: string,
     *     groups: list<string>,
     *     permissions: list<string>
     * } $data
     */
    public function update(int $id, array $data, int $actorId): User
    {
        $user = $this->find($id);

        if ($user === null) {
            throw new DomainException('Usuário não encontrado.');
        }

        $validGroups      = $this->filterValidGroups($data['groups']);
        $validPermissions = $this->filterValidPermissions($data['permissions']);

        if ($user->id === $actorId && (! $data['active'] || $data['banned'])) {
            throw new DomainException('Você não pode desativar ou banir a sua própria conta.');
        }

        if ($user->inGroup('superadmin') && ! in_array('superadmin', $validGroups, true)) {
            if ($this->countSuperAdmins() <= 1) {
                throw new DomainException('Não é possível remover o grupo superadmin do único superadministrador ativo.');
            }
        }

        $empresaId = $this->resolveUserEmpresaId($data['empresa_id'] ?? null, $validGroups);

        $this->db->transException(true)->transStart();

        $payload = [
            'username'   => trim($data['username']),
            'email'      => strtolower(trim($data['email'])),
            'empresa_id' => $empresaId,
        ];

        if ($data['password'] !== '') {
            $payload['password'] = $data['password'];
        }

        $user->fill($payload);
        $this->userModel->save($user);

        if ($data['active'] && ! $user->isActivated()) {
            $user->activate();
        } elseif (! $data['active'] && $user->isActivated()) {
            $user->deactivate();
        }

        if ($data['banned'] && ! $user->isBanned()) {
            $user->ban(trim($data['ban_reason']) ?: 'Conta suspensa pela administração.');
        } elseif (! $data['banned'] && $user->isBanned()) {
            $user->unBan();
        }

        $user->syncGroups(...$validGroups);
        $user->syncPermissions(...$validPermissions);

        $this->db->transComplete();

        return $user;
    }

    public function delete(int $id, int $actorId): void
    {
        if ($id === $actorId) {
            throw new DomainException('Você não pode excluir a sua própria conta.');
        }

        $user = $this->find($id);

        if ($user === null) {
            throw new DomainException('Usuário não encontrado.');
        }

        if ($user->inGroup('superadmin') && $this->countSuperAdmins() <= 1) {
            throw new DomainException('Não é possível excluir o único superadministrador do sistema.');
        }

        $this->userModel->delete($id);
    }

    /**
     * Resolve o empresa_id do usuário sendo criado/editado:
     * - Se o ator não for superadmin, força sempre a empresa do ator.
     * - Se o ator for superadmin, permite null (ex.: outros superadmins) ou o ID selecionado.
     *
     * @param list<string> $groups
     */
    private function resolveUserEmpresaId(?int $requestedEmpresaId, array $groups): ?int
    {
        if (! $this->tenantService->isGlobalAdmin()) {
            return $this->tenantService->resolveEmpresaIdForWrite(null);
        }

        if ($requestedEmpresaId === null || $requestedEmpresaId <= 0) {
            if (! in_array('superadmin', $groups, true)) {
                throw new DomainException('Usuários que não são Super Admin devem estar vinculados a uma empresa.');
            }

            return null;
        }

        return $requestedEmpresaId;
    }

    /**
     * @param list<string> $groups
     * @return list<string>
     */
    private function filterValidGroups(array $groups): array
    {
        $registered = array_keys($this->groupService->all());

        // Impede que usuário não-global promova alguém para superadmin
        if (! $this->tenantService->isGlobalAdmin()) {
            $registered = array_values(array_diff($registered, ['superadmin']));
        }

        return array_values(array_unique(array_intersect($groups, $registered)));
    }

    /**
     * @param list<string> $permissions
     * @return list<string>
     */
    private function filterValidPermissions(array $permissions): array
    {
        $registered = array_keys($this->permissionService->all());

        return array_values(array_unique(array_intersect($permissions, $registered)));
    }

    private function countSuperAdmins(): int
    {
        return (int) $this->db->table('auth_groups_users')
            ->join('users', 'users.id = auth_groups_users.user_id')
            ->where('auth_groups_users.group', 'superadmin')
            ->where('users.deleted_at', null)
            ->countAllResults();
    }
}
