<?php

declare(strict_types=1);

namespace Modules\Manutencao\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da tabela de chamados (Ordens de Serviço) de manutenção.
 */
class CreateManutencaoChamadosTable extends Migration
{
    /**
     * Cria a tabela `manutencao_chamados`.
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
            'maquina_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'protocolo' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['corretiva', 'preventiva', 'preditiva', 'melhoria'],
                'default'    => 'corretiva',
            ],
            'prioridade' => [
                'type'       => 'ENUM',
                'constraint' => ['baixa', 'media', 'alta', 'urgente'],
                'default'    => 'media',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['aberto', 'em_analise', 'aguardando_peca', 'em_execucao', 'concluido', 'cancelado'],
                'default'    => 'aberto',
            ],
            'maquina_parada' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'titulo' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'descricao_problema' => [
                'type' => 'TEXT',
            ],
            'diagnostico' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'solucao_aplicada' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'solicitante_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'tecnico_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'aberto_em' => [
                'type' => 'DATETIME',
            ],
            'iniciado_em' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'concluido_em' => [
                'type' => 'DATETIME',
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
        $this->forge->addUniqueKey(['empresa_id', 'protocolo'], 'uq_man_chamados_empresa_protocolo');
        $this->forge->addKey(['empresa_id', 'unidade_id', 'status', 'prioridade', 'deleted_at'], false, false, 'idx_man_chamados_emp_unid_status');
        $this->forge->addKey(['maquina_id', 'aberto_em'], false, false, 'idx_man_chamados_maquina_aberto');

        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_man_chamados_empresa_id');
        $this->forge->addForeignKey('unidade_id', 'endereco_empresa', 'id', 'RESTRICT', 'CASCADE', 'fk_man_chamados_unidade_id');
        $this->forge->addForeignKey('maquina_id', 'manutencao_maquinas', 'id', 'RESTRICT', 'CASCADE', 'fk_man_chamados_maquina_id');
        $this->forge->addForeignKey('solicitante_id', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_chamados_solicitante_id');
        $this->forge->addForeignKey('tecnico_id', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_chamados_tecnico_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_chamados_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_chamados_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_chamados_deleted_by');

        $this->forge->createTable('manutencao_chamados', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `manutencao_chamados`.
     */
    public function down(): void
    {
        $this->forge->dropTable('manutencao_chamados', true);
    }
}