<?php

declare(strict_types=1);

namespace Modules\Comercial\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da tabela de contratos dos clientes.
 */
class CreateClienteContratosTable extends Migration
{
    /**
     * Executa a criação da tabela `cliente_contratos` com índices e chaves estrangeiras.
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
            'cliente_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'numero_contrato' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'titulo' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'objeto' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'data_assinatura' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'data_inicio' => [
                'type' => 'DATE',
            ],
            'data_fim' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'valor_mensal' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
            ],
            'valor_global' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
            ],
            'renovacao_automatica' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['rascunho', 'ativo', 'suspenso', 'encerrado', 'cancelado'],
                'default'    => 'ativo',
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

        // Chave primária e índices de unicidade e performance
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['empresa_id', 'numero_contrato'], 'uq_cliente_contratos_empresa_numero');
        $this->forge->addKey(['empresa_id', 'cliente_id', 'deleted_at'], false, false, 'idx_contratos_empresa_cliente_deleted');
        $this->forge->addKey(['empresa_id', 'status', 'data_fim'], false, false, 'idx_contratos_empresa_status_fim');

        // Chaves estrangeiras de domínio e auditoria
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_cliente_contratos_empresa_id');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', 'CASCADE', 'CASCADE', 'fk_cliente_contratos_cliente_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_cliente_contratos_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_cliente_contratos_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_cliente_contratos_deleted_by');

        $this->forge->createTable('cliente_contratos', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `cliente_contratos`.
     */
    public function down(): void
    {
        $this->forge->dropTable('cliente_contratos', true);
    }
}
