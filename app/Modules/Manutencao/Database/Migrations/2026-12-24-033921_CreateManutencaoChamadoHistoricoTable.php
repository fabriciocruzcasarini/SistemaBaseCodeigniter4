<?php

declare(strict_types=1);

namespace Modules\Manutencao\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da linha do tempo de eventos e mudanças de status dos chamados.
 */
class CreateManutencaoChamadoHistoricoTable extends Migration
{
    /**
     * Cria a tabela `manutencao_chamado_historico`.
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
            'chamado_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'status_anterior' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'status_novo' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'comentario' => [
                'type' => 'TEXT',
                'null' => true,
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
        $this->forge->addKey(['empresa_id', 'chamado_id', 'created_at'], false, false, 'idx_man_cham_hist_chamado');

        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_man_cham_hist_empresa_id');
        $this->forge->addForeignKey('chamado_id', 'manutencao_chamados', 'id', 'CASCADE', 'CASCADE', 'fk_man_cham_hist_chamado_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_cham_hist_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_cham_hist_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_cham_hist_deleted_by');

        $this->forge->createTable('manutencao_chamado_historico', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `manutencao_chamado_historico`.
     */
    public function down(): void
    {
        $this->forge->dropTable('manutencao_chamado_historico', true);
    }
}