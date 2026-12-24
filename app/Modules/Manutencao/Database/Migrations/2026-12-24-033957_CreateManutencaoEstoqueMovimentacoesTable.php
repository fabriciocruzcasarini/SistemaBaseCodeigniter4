<?php

declare(strict_types=1);

namespace Modules\Manutencao\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pelo Kardex (extrato imutável de entradas, saídas, ajustes e transferências).
 */
class CreateManutencaoEstoqueMovimentacoesTable extends Migration
{
    /**
     * Cria a tabela `manutencao_estoque_movimentacoes`.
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
            'unidade_destino_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'peca_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'chamado_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'entrada',
                    'saida',
                    'ajuste_positivo',
                    'ajuste_negativo',
                    'transferencia_saida',
                    'transferencia_entrada',
                    'estorno',
                ],
            ],
            'motivo' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'compra',
                    'consumo_chamado',
                    'devolucao_chamado',
                    'transferencia',
                    'inventario',
                    'avaria_perda',
                    'outro',
                ],
                'default'    => 'outro',
            ],
            'quantidade' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,3',
            ],
            'saldo_anterior' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,3',
            ],
            'saldo_posterior' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,3',
            ],
            'custo_unitario' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
            ],
            'documento_ref' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'observacao' => [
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
        $this->forge->addKey(['empresa_id', 'unidade_id', 'peca_id', 'created_at'], false, false, 'idx_man_mov_kardex');
        $this->forge->addKey(['empresa_id', 'chamado_id'], false, false, 'idx_man_mov_chamado');
        $this->forge->addKey(['empresa_id', 'unidade_id', 'tipo', 'created_at'], false, false, 'idx_man_mov_tipo_data');

        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_man_mov_empresa_id');
        $this->forge->addForeignKey('unidade_id', 'endereco_empresa', 'id', 'RESTRICT', 'CASCADE', 'fk_man_mov_unidade_id');
        $this->forge->addForeignKey('unidade_destino_id', 'endereco_empresa', 'id', 'RESTRICT', 'CASCADE', 'fk_man_mov_unidade_dest_id');
        $this->forge->addForeignKey('peca_id', 'manutencao_pecas', 'id', 'RESTRICT', 'CASCADE', 'fk_man_mov_peca_id');
        $this->forge->addForeignKey('chamado_id', 'manutencao_chamados', 'id', 'RESTRICT', 'CASCADE', 'fk_man_mov_chamado_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_mov_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_mov_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_man_mov_deleted_by');

        $this->forge->createTable('manutencao_estoque_movimentacoes', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `manutencao_estoque_movimentacoes`.
     */
    public function down(): void
    {
        $this->forge->dropTable('manutencao_estoque_movimentacoes', true);
    }
}