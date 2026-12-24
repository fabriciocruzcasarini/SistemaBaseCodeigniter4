<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAuditoriaUsersToUsersTable extends Migration
{
    public function up(): void
    {
        // 1. Garante que empresa_id seja compatível com empresas.id (INT UNSIGNED NULL)
        if ($this->db->fieldExists('empresa_id', 'users')) {
            $this->forge->modifyColumn('users', [
                'empresa_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
            ]);
        } else {
            $this->forge->addColumn('users', [
                'empresa_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'id',
                ],
            ]);
        }

        // 2. Adiciona colunas de auditoria apenas se ainda não existirem
        $auditColumns = [];

        if (! $this->db->fieldExists('created_by', 'users')) {
            $auditColumns['created_by'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'last_active',
            ];
        }

        if (! $this->db->fieldExists('updated_by', 'users')) {
            $auditColumns['updated_by'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'created_by',
            ];
        }

        if (! $this->db->fieldExists('deleted_by', 'users')) {
            $auditColumns['deleted_by'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'updated_by',
            ];
        }

        if ($auditColumns !== []) {
            $this->forge->addColumn('users', $auditColumns);
        }

        // 3. Limpa vínculos órfãos antes de aplicar a Foreign Key
        $this->db->query(
            'UPDATE `users`
                SET `empresa_id` = NULL
              WHERE `empresa_id` IS NOT NULL
                AND `empresa_id` NOT IN (SELECT `id` FROM `empresas`)'
        );

        // 4. Cria índices e Foreign Keys
        $this->db->query(
            'ALTER TABLE `users`
                ADD INDEX `idx_users_empresa_id` (`empresa_id`),
                ADD INDEX `idx_users_created_by` (`created_by`),
                ADD INDEX `idx_users_updated_by` (`updated_by`),
                ADD INDEX `idx_users_deleted_by` (`deleted_by`),
                ADD CONSTRAINT `fk_users_empresa_id`
                    FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
                    ON DELETE SET NULL
                    ON UPDATE CASCADE,
                ADD CONSTRAINT `fk_users_created_by`
                    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL
                    ON UPDATE CASCADE,
                ADD CONSTRAINT `fk_users_updated_by`
                    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL
                    ON UPDATE CASCADE,
                ADD CONSTRAINT `fk_users_deleted_by`
                    FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL
                    ON UPDATE CASCADE'
        );
    }

    public function down(): void
    {
        $this->forge->dropForeignKey('users', 'fk_users_empresa_id');
        $this->forge->dropForeignKey('users', 'fk_users_created_by');
        $this->forge->dropForeignKey('users', 'fk_users_updated_by');
        $this->forge->dropForeignKey('users', 'fk_users_deleted_by');

        $this->forge->dropKey('users', 'idx_users_empresa_id');
        $this->forge->dropKey('users', 'idx_users_created_by');
        $this->forge->dropKey('users', 'idx_users_updated_by');
        $this->forge->dropKey('users', 'idx_users_deleted_by');

        $this->forge->dropColumn('users', ['created_by', 'updated_by', 'deleted_by']);
    }
}