<?php

declare(strict_types=1);

namespace App\Services\Company;

use App\Entities\User;
use DomainException;

class TenantService
{
    /**
     * Retorna o usuário autenticado tipado.
     */
    public function currentUser(): ?User
    {
        if (! function_exists('auth')) {
            helper('auth');
        }

        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Superadmin tem visão global sobre todas as empresas.
     */
    public function isGlobalAdmin(): bool
    {
        $user = $this->currentUser();

        return $user !== null && $user->inGroup('superadmin');
    }

    /**
     * Retorna o empresa_id do usuário logado (null para superadmin sem vínculo).
     */
    public function currentEmpresaId(): ?int
    {
        return $this->currentUser()?->empresa_id;
    }

    /**
     * Garante que o usuário logado tem permissão para acessar/alterar a empresa informada.
     *
     * @throws DomainException
     */
    public function assertCanAccessEmpresa(int $empresaId): void
    {
        if ($this->isGlobalAdmin()) {
            return;
        }

        $userEmpresaId = $this->currentEmpresaId();

        if ($userEmpresaId === null || $userEmpresaId !== $empresaId) {
            throw new DomainException('Você não tem permissão para acessar dados desta empresa.');
        }
    }

    /**
     * Resolve qual empresa_id deve ser aplicado em operações de escrita.
     * Ignora qualquer empresa_id manipulado no POST caso o usuário não seja superadmin.
     *
     * @throws DomainException
     */
    public function resolveEmpresaIdForWrite(?int $requestedEmpresaId): int
    {
        if ($this->isGlobalAdmin()) {
            if ($requestedEmpresaId === null || $requestedEmpresaId <= 0) {
                throw new DomainException('Selecione uma empresa válida.');
            }

            return $requestedEmpresaId;
        }

        $userEmpresaId = $this->currentEmpresaId();

        if ($userEmpresaId === null) {
            throw new DomainException('Seu usuário não está vinculado a nenhuma empresa.');
        }

        return $userEmpresaId;
    }
}