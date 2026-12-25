<?php

declare(strict_types=1);

namespace Modules\Comercial\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da capa de orçamentos comerciais
 * (com suporte a clientes cadastrados e não cadastrados).
 */
class CreateComercialOrcamentosTable extends Migration
{
    /**
     * Cria a tabela `comercial_orcamentos` com snapshot do destinatário,
     * totalizadores financeiros, ciclo de vida e auditoria.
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
                'null'       => true,
            ],
            'cliente_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'contato_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'vendedor_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'numero_orcamento' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'revisao' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'titulo' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'data_emissao' => [
                'type' => 'DATE',
            ],
            'data_validade' => [
                'type' => 'DATE',
            ],
            // Snapshot do destinatário (obrigatório tanto para cadastrado quanto avulso)
            'cliente_nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'cliente_documento' => [
                'type'       => 'VARCHAR',
                'constraint' => 18,
                'null'       => true,
            ],
            'cliente_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'cliente_telefone' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'contato_nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            // Valores consolidados (recalculados no backend)
            'subtotal_itens' => [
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
            'acrescimo_frete' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'valor_total' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            // Condições comerciais
            'condicao_pagamento' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
            ],
            'prazo_entrega' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'observacoes_cliente' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'observacoes_internas' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            // Ciclo de vida e rastreabilidade de conversão em contrato
            'status' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'rascunho',
                    'enviado',
                    'em_negociacao',
                    'aprovado',
                    'rejeitado',
                    'expirado',
                    'cancelado',
                ],
                'default'    => 'rascunho',
            ],
            'contrato_gerado_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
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
        $this->forge->addUniqueKey(['empresa_id', 'numero_orcamento'], 'uq_comercial_orcamentos_numero');
        $this->forge->addKey(['empresa_id', 'status', 'data_emissao'], false, false, 'idx_comercial_orc_emp_status_emissao');
        $this->forge->addKey(['empresa_id', 'cliente_id', 'deleted_at'], false, false, 'idx_comercial_orc_emp_cliente_del');
        $this->forge->addKey(['empresa_id', 'data_validade'], false, false, 'idx_comercial_orc_emp_validade');

        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_comercial_orcamentos_empresa_id');
        $this->forge->addForeignKey('unidade_id', 'endereco_empresa', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orcamentos_unidade_id');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orcamentos_cliente_id');
        $this->forge->addForeignKey('contato_id', 'cliente_contatos', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orcamentos_contato_id');
        $this->forge->addForeignKey('vendedor_id', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orcamentos_vendedor_id');
        $this->forge->addForeignKey('contrato_gerado_id', 'cliente_contratos', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orcamentos_contrato_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orcamentos_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orcamentos_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_comercial_orcamentos_deleted_by');

        $this->forge->createTable('comercial_orcamentos', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `comercial_orcamentos`.
     */
    public function down(): void
    {
        $this->forge->dropTable('comercial_orcamentos', true);
    }
}