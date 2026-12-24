<?php

declare(strict_types=1);

namespace Modules\Manutencao\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação do catálogo corporativo de peças de manutenção.
 */
class CreateManutencaoPecasTable extends Migration
{
    /**
     * Cria a tabela `manutencao_pecas` (catálogo único por empresa; saldos ficam por unidade).
     */
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'empresa_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'codigo_sku' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'descricao' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'categoria' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'unidade_medida' => [
                'type'       => 'ENUM',
                'constraint' => ['un', 'kg', 'g', 'l', 'ml', 'm', 'cm', 'cx', 'pc', 'kit'],
                'default'    => 'un',
            ],
            'ativo' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'deleted_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['empresa_id', 'codigo_sku'], 'uq_man_pecas_empresa_sku');
        $this->forge->addKey(['empresa_id', 'ativo', 'deleted_at'], false, false, 'idx_man_pecas_emp_ativo_deleted');

        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_man_pecas_empresa_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_pecas_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_pecas_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_pecas_deleted_by');

        $this->forge->createTable('manutencao_pecas', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `manutencao_pecas`.
     */
    public function down(): void
    {
        $this->forge->dropTable('manutencao_pecas', true);
    }
}