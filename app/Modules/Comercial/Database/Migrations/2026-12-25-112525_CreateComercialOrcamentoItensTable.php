<?php

declare(strict_types=1);

namespace Modules\Comercial\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da tabela de itens dos orçamentos comerciais
 * com snapshot de produto e preço negociado.
 */
class CreateComercialOrcamentoItensTable extends Migration
{
    /**
     * Cria a tabela `comercial_orcamento_itens`.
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
            'orcamento_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'produto_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            // Snapshot do produto no momento da criação/edição
            'codigo_produto' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'nome_produto' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'descricao_complementar' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'unidade_medida' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'default'    => 'un',
            ],
            // Precificação do item
            'quantidade' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,3',
                'default'    => 1.000,
            ],
            'valor_unitario' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'desconto_tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['valor', 'percentual'],
                'default'    => 'valor',
            ],
            'desconto_valor' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'valor_total_item' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'ordem' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'default'    => 1,
            ],
            // Auditoria e timestamps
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
        $this->forge->addKey(['orcamento_id', 'ordem'], false, false, 'idx_comercial_orc_itens_orc_ordem');
        $this->forge->addKey(['empresa_id', 'produto_id'], false, false, 'idx_comercial_orc_itens_emp_prod');

        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_comercial_orc_itens_empresa_id');
        $this->forge->addForeignKey('orcamento_id', 'comercial_orcamentos', 'id', 'CASCADE', 'CASCADE', 'fk_comercial_orc_itens_orcamento_id');
        $this->forge->addForeignKey('produto_id', 'comercial_produtos', 'id', 'RESTRICT', 'CASCADE', 'fk_comercial_orc_itens_produto_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orc_itens_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orc_itens_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orc_itens_deleted_by');

        $this->forge->createTable('comercial_orcamento_itens', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `comercial_orcamento_itens`.
     */
    public function down(): void
    {
        $this->forge->dropTable('comercial_orcamento_itens', true);
    }
}