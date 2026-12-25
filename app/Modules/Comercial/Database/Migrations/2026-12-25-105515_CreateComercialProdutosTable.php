<?php

declare(strict_types=1);

namespace Modules\Comercial\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação do catálogo comercial de produtos e serviços da empresa.
 */
class CreateComercialProdutosTable extends Migration
{
    /**
     * Cria a tabela `comercial_produtos` com isolamento multi-empresa, índices e auditoria.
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
            'codigo' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['produto', 'servico'],
                'default'    => 'produto',
            ],
            'categoria' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'descricao' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'imagem' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'unidade_medida' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'default'    => 'un',
            ],
            'preco_custo' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
            ],
            'preco_venda' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'ncm' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
            ],
            'codigo_servico' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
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

        // Chave primária e índices de unicidade e busca
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['empresa_id', 'codigo'], 'uq_comercial_produtos_empresa_codigo');
        $this->forge->addKey(['empresa_id', 'ativo', 'deleted_at'], false, false, 'idx_comercial_produtos_emp_ativo_del');
        $this->forge->addKey(['empresa_id', 'tipo', 'deleted_at'], false, false, 'idx_comercial_produtos_emp_tipo_del');
        $this->forge->addKey(['empresa_id', 'nome'], false, false, 'idx_comercial_produtos_emp_nome');

        // Chaves estrangeiras de domínio e auditoria
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_comercial_produtos_empresa_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_produtos_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_produtos_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_produtos_deleted_by');

        $this->forge->createTable('comercial_produtos', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `comercial_produtos`.
     */
    public function down(): void
    {
        $this->forge->dropTable('comercial_produtos', true);
    }
}