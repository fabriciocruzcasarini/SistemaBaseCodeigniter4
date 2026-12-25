<?php

declare(strict_types=1);

namespace Modules\Comercial\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da tabela de aditivos de contratos.
 */
class CreateClienteContratoAditivosTable extends Migration
{
    /**
     * Executa a criação da tabela `cliente_contrato_aditivos` com índices e chaves estrangeiras.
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
            'contrato_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'numero_aditivo' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['prazo', 'valor', 'escopo', 'prazo_valor', 'supressao', 'outro'],
                'default'    => 'valor',
            ],
            'descricao' => [
                'type' => 'TEXT',
            ],
            'data_assinatura' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'nova_data_fim' => [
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

        // Chave primária e índices de unicidade e consulta
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['contrato_id', 'numero_aditivo'], 'uq_aditivos_contrato_numero');
        $this->forge->addKey(['empresa_id', 'contrato_id', 'deleted_at'], false, false, 'idx_aditivos_empresa_contrato_deleted');

        // Chaves estrangeiras de domínio e auditoria
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_contrato_aditivos_empresa_id');
        $this->forge->addForeignKey('contrato_id', 'cliente_contratos', 'id', 'CASCADE', 'CASCADE', 'fk_contrato_aditivos_contrato_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_contrato_aditivos_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_contrato_aditivos_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_contrato_aditivos_deleted_by');

        $this->forge->createTable('cliente_contrato_aditivos', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `cliente_contrato_aditivos`.
     */
    public function down(): void
    {
        $this->forge->dropTable('cliente_contrato_aditivos', true);
    }
}
