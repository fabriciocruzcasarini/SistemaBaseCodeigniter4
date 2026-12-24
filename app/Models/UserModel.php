<?php

declare(strict_types=1);

namespace App\Models;

use App\Entities\User;
use App\Traits\AuditableTrait;
use CodeIgniter\Shield\Models\UserModel as ShieldUserModel;

class UserModel extends ShieldUserModel
{
    use AuditableTrait;

    protected $returnType = User::class;

    protected function initialize(): void
    {
        parent::initialize();

        $this->allowedFields = [
            ...$this->allowedFields,
            'nome',
            'empresa_id',
        ];

        $this->registerAuditableCallbacks();
    }
}