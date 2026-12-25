<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    /**
     * --------------------------------------------------------------------
     * Default Group
     * --------------------------------------------------------------------
     * The group that a newly registered user is added to.
     */
    public string $defaultGroup = 'user';

    /**
     * --------------------------------------------------------------------
     * Groups
     * --------------------------------------------------------------------
     *
     * @var array<string, array<string, string>>
     */
    public array $groups = [
        'superadmin' => [
            'title'       => 'Super Admin',
            'description' => 'Controle total do sistema.',
        ],
        'admin' => [
            'title'       => 'Administrador',
            'description' => 'Administradores operacionais do sistema.',
        ],
        'developer' => [
            'title'       => 'Desenvolvedor',
            'description' => 'Equipe técnica e manutenção.',
        ],
        'user' => [
            'title'       => 'Usuário',
            'description' => 'Usuários gerais do sistema.',
        ],
        'beta' => [
            'title'       => 'Usuário Beta',
            'description' => 'Acesso a recursos em fase de testes.',
        ],
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions
     * --------------------------------------------------------------------
     */
    public array $permissions = [
        'admin.access'        => 'Pode acessar o painel administrativo',
        'admin.settings'      => 'Pode acessar as configurações gerais do sistema',
        'users.manage-admins' => 'Pode gerenciar administradores e superadmins',
        'users.list'          => 'Pode listar usuários',
        'users.create'        => 'Pode criar novos usuários',
        'users.edit'          => 'Pode editar usuários existentes',
        'users.delete'        => 'Pode excluir usuários existentes',
        'groups.list'         => 'Pode listar grupos de acesso',
        'groups.create'       => 'Pode criar novos grupos de acesso',
        'groups.edit'         => 'Pode editar grupos e matriz de permissões',
        'groups.delete'       => 'Pode excluir grupos de acesso',
        'permissions.list'    => 'Pode listar permissões do sistema',
        'permissions.create'  => 'Pode cadastrar novas permissões',
        'permissions.edit'    => 'Pode editar descrições de permissões',
        'permissions.delete'  => 'Pode excluir permissões do sistema',
        'beta.access'         => 'Pode acessar funcionalidades beta',

        //Permissões para Empresa e Endereço Emnpresa
        'companies.list'   => 'Listar empresas',
        'companies.create' => 'Cadastrar novas empresas',
        'companies.edit'   => 'Editar dados da empresa',
        'companies.delete' => 'Excluir empresas',

        'branches.list'    => 'Listar endereços e filiais',
        'branches.create'  => 'Cadastrar endereços e filiais',
        'branches.edit'    => 'Editar endereços e filiais',
        'branches.delete'  => 'Excluir endereços e filiais',

        // Permissões para Clientes:
        'clientes.list'    => 'Listar clientes',
        'clientes.view'    => 'Visualizar ficha do cliente',
        'clientes.create'  => 'Cadastrar novos clientes',
        'clientes.edit'    => 'Editar dados de clientes',
        'clientes.delete'  => 'Excluir clientes',
        'clientes.restore' => 'Reativar clientes excluídos',

        // Permissões para Contratos
        'contratos.list'   => 'Listar contratos e aditivos de clientes',
        'contratos.view'   => 'Visualizar contratos, aditivos e baixar anexos',
        'contratos.create' => 'Cadastrar contratos, aditivos e anexos',
        'contratos.edit'   => 'Editar contratos e aditivos',
        'contratos.delete' => 'Excluir contratos, aditivos e anexos',

        // Permissões do submódulo de Contatos de Clientes
        'contatos.list'   => 'Listar contatos de clientes',
        'contatos.create' => 'Cadastrar contatos de clientes',
        'contatos.edit'   => 'Editar contatos de clientes',
        'contatos.delete' => 'Excluir contatos de clientes',


	'maquinas.list'      => 'Listar máquinas',
'maquinas.view'      => 'Visualizar ficha da máquina',
'maquinas.create'    => 'Cadastrar máquinas',
'maquinas.edit'      => 'Editar máquinas',
'maquinas.delete'    => 'Excluir máquinas',

'chamados.list'      => 'Listar chamados de manutenção',
'chamados.view'      => 'Visualizar detalhes do chamado (OS)',
'chamados.create'    => 'Abrir chamados de manutenção',
'chamados.edit'      => 'Editar dados de chamados',
'chamados.execute'   => 'Executar chamados, alterar status e movimentar peças na OS',

'pecas.list'         => 'Listar catálogo de peças',
'pecas.view'         => 'Visualizar ficha da peça e saldos por unidade',
'pecas.create'       => 'Cadastrar peças no catálogo',
'pecas.edit'         => 'Editar peças do catálogo',
'pecas.delete'       => 'Excluir peças do catálogo',

'estoque.list'       => 'Visualizar posição de estoque e Kardex',
'estoque.entrada'    => 'Registrar entradas de peças por unidade',
'estoque.saida'      => 'Registrar saídas manuais de peças',
'estoque.ajuste'     => 'Registrar ajustes de inventário e estoque mínimo',
'estoque.transferir' => 'Transferir peças entre unidades',

'produtos.list'   => 'Listar produtos e serviços comerciais',
'produtos.view'   => 'Visualizar detalhes de produtos e serviços',
'produtos.create' => 'Cadastrar produtos e serviços',
'produtos.edit'   => 'Editar produtos e serviços',
'produtos.delete' => 'Excluir produtos e serviços',

'orcamentos.list'   => 'Listar orçamentos comerciais',
'orcamentos.view'   => 'Visualizar e imprimir orçamentos comerciais',
'orcamentos.create' => 'Criar e duplicar orçamentos comerciais',
'orcamentos.edit'   => 'Editar orçamentos comerciais',
'orcamentos.delete' => 'Excluir orçamentos comerciais',
'orcamentos.status' => 'Alterar status de orçamentos (aprovar, rejeitar, cancelar)',
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions Matrix
     * --------------------------------------------------------------------
     */
    public array $matrix = [
        'superadmin' => [
            'admin.*',
            'users.*',
            'groups.*',
            'permissions.*',
            'beta.*',
        ],
        'admin' => [
            'admin.access',
            'users.list',
            'users.create',
            'users.edit',
            'users.delete',
            'groups.list',
            'permissions.list',
            'beta.access',
        ],
        'developer' => [
            'admin.access',
            'admin.settings',
            'users.list',
            'groups.list',
            'permissions.list',
            'beta.access',
        ],
        'user' => [],
        'beta' => [
            'beta.access',
        ],
    ];
}
