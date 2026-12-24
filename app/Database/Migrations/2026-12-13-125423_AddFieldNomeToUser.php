<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Forge;
use CodeIgniter\Database\Migration;
use Config\Auth;

final class AddFieldNomeToUser extends Migration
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
            'nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
        ];
        $this->forge->addColumn($this->tables['users'], $fields);
    }

    public function down(): void
    {
        $this->forge->dropColumn($this->tables['users'], ['nome']);
    }
}
