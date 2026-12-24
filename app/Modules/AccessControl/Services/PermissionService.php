<?php

declare(strict_types=1);

namespace Modules\AccessControl\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Settings\Settings;
use DomainException;

class PermissionService
{
    private Settings $settings;
    private BaseConnection $db;

    public function __construct(?Settings $settings = null, ?BaseConnection $db = null)
    {
        $this->settings = $settings ?? service('settings');
        $this->db       = $db ?? db_connect();
    }

    /**
     * Retorna todas as permissões ordenadas pela chave.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        /** @var array<string, string> $permissions */
        $permissions = $this->settings->get('AuthGroups.permissions') ?? [];
        ksort($permissions);

        return $permissions;
    }

    /**
     * Busca uma permissão específica pela chave.
     *
     * @return array{key: string, description: string}|null
     */
    public function find(string $key): ?array
    {
        $permissions = $this->all();

        if (! array_key_exists($key, $permissions)) {
            return null;
        }

        return [
            'key'         => $key,
            'description' => $permissions[$key],
        ];
    }

    /**
     * Cria uma nova permissão no padrão recurso.acao.
     */
    public function create(string $key, string $description): void
    {
        $key         = strtolower(trim($key));
        $description = trim($description);
        $permissions = $this->all();

        if (array_key_exists($key, $permissions)) {
            throw new DomainException("A permissão '{$key}' já existe.");
        }

        $permissions[$key] = $description;
        ksort($permissions);

        $this->settings->set('AuthGroups.permissions', $permissions);
    }

    /**
     * Atualiza apenas a descrição de uma permissão existente.
     */
    public function update(string $key, string $description): void
    {
        $permissions = $this->all();

        if (! array_key_exists($key, $permissions)) {
            throw new DomainException("Permissão '{$key}' não encontrada.");
        }

        $permissions[$key] = trim($description);

        $this->settings->set('AuthGroups.permissions', $permissions);
    }

    /**
     * Remove a permissão do Settings, limpa referências na matriz de grupos
     * e revoga atribuições diretas na tabela auth_permissions_users.
     */
    public function delete(string $key): void
    {
        $permissions = $this->all();

        if (! array_key_exists($key, $permissions)) {
            throw new DomainException("Permissão '{$key}' não encontrada.");
        }

        $this->db->transException(true)->transStart();

        // 1. Remove da lista de permissões
        unset($permissions[$key]);
        $this->settings->set('AuthGroups.permissions', $permissions);

        // 2. Remove da matriz de grupos (AuthGroups.matrix)
        /** @var array<string, list<string>> $matrix */
        $matrix  = $this->settings->get('AuthGroups.matrix') ?? [];
        $changed = false;

        foreach ($matrix as $group => $groupPermissions) {
            $filtered = array_values(array_filter(
                $groupPermissions,
                static fn (string $perm): bool => $perm !== $key
            ));

            if (count($filtered) !== count($groupPermissions)) {
                $matrix[$group] = $filtered;
                $changed        = true;
            }
        }

        if ($changed) {
            $this->settings->set('AuthGroups.matrix', $matrix);
        }

        // 3. Remove permissões diretas atribuídas a usuários no Shield
        $this->db->table('auth_permissions_users')
            ->where('permission', $key)
            ->delete();

        $this->db->transComplete();
    }
}
