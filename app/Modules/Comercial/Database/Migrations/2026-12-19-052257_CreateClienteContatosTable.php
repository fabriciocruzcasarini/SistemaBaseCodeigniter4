<?php

declare(strict_types=1);

namespace Modules\Comercial\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration responsável pela criação da tabela de contatos vinculados aos clientes.
 */
class CreateClienteContatosTable extends Migration
{
    /**
     * Executa a criação da tabela `cliente_contatos` com suporte a avatar,
     * isolamento multi-empresa, soft delete e auditoria de usuários.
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
            'nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'cargo' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'departamento' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'comercial',
                    'financeiro',
                    'tecnico',
                    'juridico',
                    'administrativo',
                    'gestor_contrato',
                    'outro',
                ],
                'default'    => 'comercial',
            ],
            'avatar' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'telefone' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'celular' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'whatsapp' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'ramal' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'null'       => true,
            ],
            'is_principal' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'recebe_notificacoes' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'ativo' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 1,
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

        // Chave primária e índices compostos para listagem e ordenação por contato principal
        $this->forge->addKey('id', true);
        $this->forge->addKey(['empresa_id', 'cliente_id', 'deleted_at'], false, false, 'idx_contatos_empresa_cliente_deleted');
        $this->forge->addKey(['cliente_id', 'is_principal', 'ativo'], false, false, 'idx_contatos_cliente_principal');

        // Chaves estrangeiras de domínio e auditoria
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', 'CASCADE', 'CASCADE', 'fk_cliente_contatos_empresa_id');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', 'CASCADE', 'CASCADE', 'fk_cliente_contatos_cliente_id');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_cliente_contatos_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_cliente_contatos_updated_by');
        $this->forge->addForeignKey('deleted_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_cliente_contatos_deleted_by');

        $this->forge->createTable('cliente_contatos', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    /**
     * Reverte a criação da tabela `cliente_contatos`.
     */
    public function down(): void
    {
        $this->forge->dropTable('cliente_contatos', true);
    }
}
