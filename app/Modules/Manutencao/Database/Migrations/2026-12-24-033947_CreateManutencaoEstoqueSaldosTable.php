<?php

declare(strict_types=1);

namespace Modules\Manutencao\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela tabela de saldos de estoque de peças por unidade (filial/fábrica).
 */
class CreateManutencaoEstoqueSaldosTable extends Migration
{
    /**
     * Cria a tabela `manutencao_estoque_saldos` com unicidade por empresa, unidade e peça.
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
            'unidade_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'peca_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'estoque_atual' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,3',
                'default'    => 0.000,
            ],
            'estoque_minimo' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,3',
                'default'    => 0.000,
            ],
            'localizacao' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'ultimo_custo' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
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
        $this->forge->addUniqueKey(['empresa_id', 'unidade_id', 'peca_id'], 'uq_man_saldos_emp_unid_peca');
        $this->forge->addKey(['empresa_id', 'unidade_id', 'estoque_atual', 'deleted_at'], false, false, 'idx_man_saldos_emp_unid_atual');

        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_man_saldos_empresa_id');
        $this->forge->addForeignKey('unidade_id', 'endereco_empresa', 'id', 'RESTRICT', 'CASCADE', 'fk_man_saldos_unidade_id');
        $this->forge->addForeignKey('peca_id', 'manutencao_pecas', 'id', 'RESTRICT', 'CASCADE', 'fk_man_saldos_peca_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_saldos_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_saldos_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_saldos_deleted_by');

        $this->forge->createTable('manutencao_estoque_saldos', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `manutencao_estoque_saldos`.
     */
    public function down(): void
    {
        $this->forge->dropTable('manutencao_estoque_saldos', true);
    }
}