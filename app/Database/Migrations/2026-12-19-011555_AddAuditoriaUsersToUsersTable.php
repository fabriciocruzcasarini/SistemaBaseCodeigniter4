<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Forge;
use CodeIgniter\Database\Migration;
use Config\Auth;

class AddAuditoriaUsersToUsersTable extends Migration
{
    private string $usersTable;

    public function __construct(?Forge $forge = null)
    {
        parent::__construct($forge);

        /** @var Auth $authConfig */
        $authConfig       = config('Auth');
        $this->usersTable = $authConfig->tables['users'] ?? 'users';
    }

    public function up(): void
    {
        $this->db->resetDataCache();

        $columnsToAdd = [];

        if (! $this->columnExists('empresa_id')) {
            $columnsToAdd['empresa_id'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id',
            ];
        }

        if (! $this->columnExists('created_by')) {
            $columnsToAdd['created_by'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'last_active',
            ];
        }

        if (! $this->columnExists('updated_by')) {
            $columnsToAdd['updated_by'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'created_by',
            ];
        }

        if (! $this->columnExists('deleted_by')) {
            $columnsToAdd['deleted_by'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'updated_by',
            ];
        }

        if ($columnsToAdd !== []) {
            $this->forge->addColumn($this->usersTable, $columnsToAdd);
        }

        // Garante definição idêntica à PK de empresas(id) antes de criar a FK
        $this->forge->modifyColumn($this->usersTable, [
            'empresa_id' => [
                'name'       => 'empresa_id',
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
        ]);

        // Higieniza eventuais empresa_id órfãos em bancos já populados
        $this->db->query(
            "UPDATE `{$this->usersTable}` u
             LEFT JOIN `empresas` e ON e.`id` = u.`empresa_id`
             SET u.`empresa_id` = NULL
             WHERE u.`empresa_id` IS NOT NULL AND e.`id` IS NULL"
        );

        $indexes = [
            'idx_users_empresa_id' => 'empresa_id',
            'idx_users_created_by' => 'created_by',
            'idx_users_updated_by' => 'updated_by',
            'idx_users_deleted_by' => 'deleted_by',
        ];

        foreach ($indexes as $indexName => $column) {
            if (! $this->indexExists($indexName)) {
                $this->db->query(
                    "ALTER TABLE `{$this->usersTable}` ADD INDEX `{$indexName}` (`{$column}`)"
                );
            }
        }

        $foreignKeys = [
            'fk_users_empresa_id' => ['empresa_id', 'empresas'],
            'fk_users_created_by' => ['created_by', $this->usersTable],
            'fk_users_updated_by' => ['updated_by', $this->usersTable],
            'fk_users_deleted_by' => ['deleted_by', $this->usersTable],
        ];

        foreach ($foreignKeys as $fkName => [$column, $refTable]) {
            if (! $this->foreignKeyExists($fkName)) {
                $this->db->query(
                    "ALTER TABLE `{$this->usersTable}`
                     ADD CONSTRAINT `{$fkName}`
                     FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}` (`id`)
                     ON DELETE SET NULL
                     ON UPDATE CASCADE"
                );
            }
        }

        $this->db->resetDataCache();
    }

    public function down(): void
    {
        $this->db->resetDataCache();

        $foreignKeys = [
            'fk_users_empresa_id',
            'fk_users_created_by',
            'fk_users_updated_by',
            'fk_users_deleted_by',
        ];

        foreach ($foreignKeys as $fkName) {
            if ($this->foreignKeyExists($fkName)) {
                $this->db->query("ALTER TABLE `{$this->usersTable}` DROP FOREIGN KEY `{$fkName}`");
            }
        }

        $indexes = [
            'idx_users_empresa_id',
            'idx_users_created_by',
            'idx_users_updated_by',
            'idx_users_deleted_by',
        ];

        foreach ($indexes as $indexName) {
            if ($this->indexExists($indexName)) {
                $this->db->query("ALTER TABLE `{$this->usersTable}` DROP INDEX `{$indexName}`");
            }
        }

        $columnsToDrop = [];
        foreach (['created_by', 'updated_by', 'deleted_by'] as $column) {
            if ($this->columnExists($column)) {
                $columnsToDrop[] = $column;
            }
        }

        if ($columnsToDrop !== []) {
            $this->forge->dropColumn($this->usersTable, $columnsToDrop);
        }

        $this->db->resetDataCache();
    }

    private function columnExists(string $columnName): bool
    {
        $row = $this->db->query(
            'SELECT 1
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND COLUMN_NAME = ?
              LIMIT 1',
            [$this->usersTable, $columnName]
        )->getRowArray();

        return $row !== null;
    }

    private function indexExists(string $indexName): bool
    {
        $row = $this->db->query(
            'SELECT 1
               FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND INDEX_NAME = ?
              LIMIT 1',
            [$this->usersTable, $indexName]
        )->getRowArray();

        return $row !== null;
    }

    private function foreignKeyExists(string $constraintName): bool
    {
        $row = $this->db->query(
            "SELECT 1
               FROM information_schema.TABLE_CONSTRAINTS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND CONSTRAINT_NAME = ?
                AND CONSTRAINT_TYPE = 'FOREIGN KEY'
              LIMIT 1",
            [$this->usersTable, $constraintName]
        )->getRowArray();

        return $row !== null;
    }
}