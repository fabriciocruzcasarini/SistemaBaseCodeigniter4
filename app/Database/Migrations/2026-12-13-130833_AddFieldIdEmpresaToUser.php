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
        $fields = [
            'empresa_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
        ];

        $this->forge->addColumn($this->tables['users'], $fields);

        $this->forge->addKey('empresa_id', false, false, 'idx_users_empresa_id');
        $this->forge->addForeignKey('empresa_id', 'empresa', 'id', 'CASCADE', 'SET NULL', 'fk_id_empresa_on_users');
        $this->forge->processIndexes($this->tables['users']);
    }

    public function down(): void
    {
        $this->forge->dropForeignKey($this->tables['users'], 'fk_id_empresa_on_users');
        $this->forge->dropKey($this->tables['users'], 'idx_users_empresa_id', false);
        $this->forge->dropColumn($this->tables['users'], ['empresa_id']);
    }
}
