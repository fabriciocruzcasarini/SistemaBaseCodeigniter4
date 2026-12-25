<?php

declare(strict_types=1);

namespace Modules\Comercial\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da tabela de múltiplos anexos de contratos e aditivos.
 */
class CreateClienteContratoAnexosTable extends Migration
{
    /**
     * Executa a criação da tabela `cliente_contrato_anexos`.
     * Quando `aditivo_id` for NULL, o anexo pertence diretamente ao contrato.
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
            'aditivo_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'titulo' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
            ],
            'arquivo_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'arquivo_nome_original' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'arquivo_mime' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'arquivo_tamanho' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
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

        // Chave primária e índice composto para busca de anexos por contrato/aditivo
        $this->forge->addKey('id', true);
        $this->forge->addKey(['empresa_id', 'contrato_id', 'aditivo_id', 'deleted_at'], false, false, 'idx_anexos_empresa_contrato_aditivo');

        // Chaves estrangeiras de domínio e auditoria
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_contrato_anexos_empresa_id');
        $this->forge->addForeignKey('contrato_id', 'cliente_contratos', 'id', 'CASCADE', 'CASCADE', 'fk_contrato_anexos_contrato_id');
        $this->forge->addForeignKey('aditivo_id', 'cliente_contrato_aditivos', 'id', 'CASCADE', 'CASCADE', 'fk_contrato_anexos_aditivo_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_contrato_anexos_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_contrato_anexos_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_contrato_anexos_deleted_by');

        $this->forge->createTable('cliente_contrato_anexos', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `cliente_contrato_anexos`.
     */
    public function down(): void
    {
        $this->forge->dropTable('cliente_contrato_anexos', true);
    }
}
