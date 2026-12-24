<?php

declare(strict_types=1);

namespace App\Entities;

use CodeIgniter\Shield\Entities\User as ShieldUser;

class User extends ShieldUser
{
    public function __construct(?array $data = null)
    {
        parent::__construct($data);

        $this->casts['empresa_id'] = '?integer';
        $this->casts['created_by'] = '?integer';
        $this->casts['updated_by'] = '?integer';
        $this->casts['deleted_by'] = '?integer';
    }

    public function canAccessEmpresa(int $empresaId): bool
    {
        if ($this->inGroup('superadmin')) {
            return true;
        }

        return $this->empresa_id !== null && $this->empresa_id === $empresaId;
    }
}