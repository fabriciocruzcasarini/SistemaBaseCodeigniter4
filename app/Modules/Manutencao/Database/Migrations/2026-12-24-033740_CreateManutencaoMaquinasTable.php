<?php

declare(strict_types=1);

namespace Modules\Manutencao\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da tabela de máquinas e ativos industriais.
 */
class CreateManutencaoMaquinasTable extends Migration
{
    /**
     * Cria a tabela `manutencao_maquinas` vinculada à empresa e à unidade física.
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
            'codigo_patrimonio' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'fabricante' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'modelo' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'numero_serie' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'setor_linha' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'criticidade' => [
                'type'       => 'ENUM',
                'constraint' => ['baixa', 'media', 'alta', 'critica'],
                'default'    => 'media',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['operacional', 'em_manutencao', 'parada', 'inativa'],
                'default'    => 'operacional',
            ],
            'data_aquisicao' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'observacoes' => [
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
        $this->forge->addUniqueKey(['empresa_id', 'codigo_patrimonio'], 'uq_man_maquinas_empresa_codigo');
        $this->forge->addKey(['empresa_id', 'unidade_id', 'status', 'deleted_at'], false, false, 'idx_man_maquinas_emp_unid_status');

        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_man_maquinas_empresa_id');
        $this->forge->addForeignKey('unidade_id', 'endereco_empresa', 'id', 'RESTRICT', 'CASCADE', 'fk_man_maquinas_unidade_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_maquinas_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_maquinas_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_maquinas_deleted_by');

        $this->forge->createTable('manutencao_maquinas', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `manutencao_maquinas`.
     */
    public function down(): void
    {
        $this->forge->dropTable('manutencao_maquinas', true);
    }
}