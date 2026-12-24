<?php

declare(strict_types=1);

namespace Modules\AccessControl\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Settings\Settings;
use DomainException;

class GroupService
{
    private const PROTECTED_GROUPS = ['superadmin'];

    private Settings $settings;
    private BaseConnection $db;
    private PermissionService $permissionService;

    public function __construct(
        ?Settings $settings = null,
        ?BaseConnection $db = null,
        ?PermissionService $permissionService = null
    ) {
        $this->settings          = $settings ?? service('settings');
        $this->db                = $db ?? db_connect();
        $this->permissionService = $permissionService ?? new PermissionService($this->settings, $this->db);
    }

    /**
     * Retorna todos os grupos com suas permissões atribuídas e contagem de usuários.
     *
     * @return array<string, array{title: string, description: string, permissions: list<string>, users_count: int, protected: bool}>
     */
    public function all(): array
    {
        /** @var array<string, array{title: string, description: string}> $groups */
        $groups = $this->settings->get('AuthGroups.groups') ?? [];
        /** @var array<string, list<string>> $matrix */
        $matrix = $this->settings->get('AuthGroups.matrix') ?? [];

        $counts = $this->getUserCountsByGroup();
        $result = [];

        foreach ($groups as $key => $data) {
            $result[$key] = [
                'title'       => $data['title'] ?? $key,
                'description' => $data['description'] ?? '',
                'permissions' => $matrix[$key] ?? [],
                'users_count' => $counts[$key] ?? 0,
                'protected'   => $this->isProtected($key),
            ];
        }

        ksort($result);

        return $result;
    }

    /**
     * Busca um grupo específico pela chave.
     *
     * @return array{key: string, title: string, description: string, permissions: list<string>, protected: bool}|null
     */
    public function find(string $key): ?array
    {
        /** @var array<string, array{title: string, description: string}> $groups */
        $groups = $this->settings->get('AuthGroups.groups') ?? [];

        if (! array_key_exists($key, $groups)) {
            return null;
        }

        /** @var array<string, list<string>> $matrix */
        $matrix = $this->settings->get('AuthGroups.matrix') ?? [];

        return [
            'key'         => $key,
            'title'       => $groups[$key]['title'] ?? $key,
            'description' => $groups[$key]['description'] ?? '',
            'permissions' => $matrix[$key] ?? [],
            'protected'   => $this->isProtected($key),
        ];
    }

    /**
     * Agrupa todas as permissões cadastradas pelo prefixo (recurso) para exibição em checkboxes.
     *
     * @return array<string, array<string, string>>
     */
    public function getPermissionsGrouped(): array
    {
        $grouped = [];

        foreach ($this->permissionService->all() as $key => $description) {
            $resource = str_contains($key, '.') ? explode('.', $key, 2)[0] : 'geral';
            $grouped[$resource][$key] = $description;
        }

        ksort($grouped);

        return $grouped;
    }

    /**
     * Cria um novo grupo e salva sua matriz de permissões.
     *
     * @param list<string> $permissions
     */
    public function create(string $key, string $title, string $description, array $permissions = []): void
    {
        $key = strtolower(trim($key));
        /** @var array<string, array{title: string, description: string}> $groups */
        $groups = $this->settings->get('AuthGroups.groups') ?? [];

        if (array_key_exists($key, $groups)) {
            throw new DomainException("O grupo '{$key}' já existe.");
        }

        $validPermissions = $this->filterValidPermissions($permissions);

        $groups[$key] = [
            'title'       => trim($title),
            'description' => trim($description),
        ];
        ksort($groups);

        /** @var array<string, list<string>> $matrix */
        $matrix       = $this->settings->get('AuthGroups.matrix') ?? [];
        $matrix[$key] = $validPermissions;

        $this->db->transException(true)->transStart();
        $this->settings->set('AuthGroups.groups', $groups);
        $this->settings->set('AuthGroups.matrix', $matrix);
        $this->db->transComplete();
    }

    /**
     * Atualiza título, descrição e permissões (matriz) de um grupo existente.
     *
     * @param list<string> $permissions
     */
    public function update(string $key, string $title, string $description, array $permissions = []): void
    {
        /** @var array<string, array{title: string, description: string}> $groups */
        $groups = $this->settings->get('AuthGroups.groups') ?? [];

        if (! array_key_exists($key, $groups)) {
            throw new DomainException("Grupo '{$key}' não encontrado.");
        }

        $validPermissions = $this->filterValidPermissions($permissions);

        $groups[$key] = [
            'title'       => trim($title),
            'description' => trim($description),
        ];

        /** @var array<string, list<string>> $matrix */
        $matrix       = $this->settings->get('AuthGroups.matrix') ?? [];
        $matrix[$key] = $validPermissions;

        $this->db->transException(true)->transStart();
        $this->settings->set('AuthGroups.groups', $groups);
        $this->settings->set('AuthGroups.matrix', $matrix);
        $this->db->transComplete();
    }

    /**
     * Exclui um grupo, sua entrada na matriz e os vínculos em auth_groups_users.
     */
    public function delete(string $key): void
    {
        if ($this->isProtected($key)) {
            throw new DomainException("O grupo '{$key}' é protegido e não pode ser excluído.");
        }

        /** @var array<string, array{title: string, description: string}> $groups */
        $groups = $this->settings->get('AuthGroups.groups') ?? [];

        if (! array_key_exists($key, $groups)) {
            throw new DomainException("Grupo '{$key}' não encontrado.");
        }

        /** @var array<string, list<string>> $matrix */
        $matrix = $this->settings->get('AuthGroups.matrix') ?? [];

        unset($groups[$key], $matrix[$key]);

        $this->db->transException(true)->transStart();
        $this->settings->set('AuthGroups.groups', $groups);
        $this->settings->set('AuthGroups.matrix', $matrix);
        $this->db->table('auth_groups_users')->where('group', $key)->delete();
        $this->db->transComplete();
    }

    private function isProtected(string $key): bool
    {
        $defaultGroup = (string) ($this->settings->get('AuthGroups.defaultGroup') ?? 'user');

        return in_array($key, self::PROTECTED_GROUPS, true) || $key === $defaultGroup;
    }

    /**
     * Filtra apenas permissões que realmente existem no cadastro.
     *
     * @param list<string> $permissions
     * @return list<string>
     */
    private function filterValidPermissions(array $permissions): array
    {
        $registered = array_keys($this->permissionService->all());

        return array_values(array_unique(array_intersect($permissions, $registered)));
    }

    /**
     * @return array<string, int>
     */
    private function getUserCountsByGroup(): array
    {
        $rows = $this->db->table('auth_groups_users')
            ->select('group, COUNT(*) AS total')
            ->groupBy('group')
            ->get()
            ->getResultArray();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['group']] = (int) $row['total'];
        }

        return $counts;
    }
}
