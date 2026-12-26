<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Forge;
use CodeIgniter\Database\Migration;
use Config\Auth;

final class AddFieldIdEmpresaToUser extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $tables;

    public function __construct(?Forge $forge = null)
    {
        parent::__construct($forge);

        /** @var Auth $authConfig */
        $authConfig   = config('Auth');
        $this->tables = $authConfig->tables;
    }

    public function up(): void
    {
        if ($this->db->fieldExists('empresa_id', $this->tables['users'])) {
            return;
        }

        $fields = [
            'empresa_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id',
            ],
        ];

        $this->forge->addColumn($this->tables['users'], $fields);
    }

    public function down(): void
    {
        if ($this->db->fieldExists('empresa_id', $this->tables['users'])) {
            $this->forge->dropColumn($this->tables['users'], ['empresa_id']);
        }
    }
}