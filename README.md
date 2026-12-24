# SGE Base — Sistema de Gestão Empresarial (Base Modular)

Projeto base multi-empresa (**Multi-Tenant**) construído com **CodeIgniter 4**, **CodeIgniter Shield** e **AdminLTE 4**, projetado para servir como fundação limpa e escalável para novos sistemas de gestão.

---

## Stack Tecnológica

- **Backend:** PHP 8.1+ e [CodeIgniter 4](https://codeigniter.com/)
- **Autenticação e Autorização:** [CodeIgniter Shield](https://shield.codeigniter.com/) + [CodeIgniter Settings](https://github.com/codeigniter4/settings)
- **Banco de Dados:** MySQL / MariaDB (InnoDB, `utf8mb4_unicode_ci`)
- **Frontend Administrativo:** [AdminLTE 4](https://adminlte.io/) + Bootstrap 5 (puro, sem jQuery) + Bootstrap Icons
- **Arquitetura:** Modular nativa do CI4 (`app/Modules/`) com isolamento multi-empresa

---

## Funcionalidades e Módulos Incluídos

### Núcleo (`App\`)
- **Isolamento Multi-Empresa (`TenantService`):** Proteção contra IDOR garantindo que usuários comuns acessem e manipulem apenas dados da sua própria empresa (`empresa_id`), enquanto usuários do grupo `superadmin` possuem visão global.
- **Auditoria Automática (`AuditableTrait`):** Preenchimento automático de `created_by`, `updated_by` e `deleted_by` em conjunto com `SoftDeletes` (`deleted_at`).
- **Extensão do Shield:** `App\Entities\User` e `App\Models\UserModel` estendidos com suporte a `empresa_id` e campos de auditoria.
- **Layouts Prontos:** `layouts/admin` (AdminLTE 4 com sidebar dinâmica baseada em permissões) e `layouts/public` (Landing Page institucional com cache).

### Módulo `Modules\AccessControl`
- **Usuários (`/admin/users`):** CRUD completo com vínculo de empresa (`empresa_id`), status ativo/banido, atribuição de grupos e permissões diretas.
- **Grupos (`/admin/groups`):** Gestão de grupos e matriz visual de permissões persistida em banco via `codeigniter4/settings`.
- **Permissões (`/admin/permissions`):** Cadastro e manutenção de permissões no padrão `recurso.acao`, com limpeza automática na matriz e em atribuições diretas ao excluir.

### Módulo `Modules\Empresa`
- **Empresas (`/admin/empresas`):** Cadastro completo (dados fiscais, identidade visual com upload de logos/favicon, dados institucionais, redes sociais e flag de empresa principal da Landing Page) com cache e invalidação automática.
- **Endereços e Filiais (`/admin/enderecos-empresa`):** Gestão de sede, filiais, fábricas, escritórios e centros de distribuição por empresa, com busca automática de CEP via **ViaCEP** e controle de unidade principal (`is_principal`).

---

## Estrutura de Diretórios

```text
app/
├── Config/
│   ├── Autoload.php          # Registro PSR-4 dos módulos (Modules\*)
│   ├── Auth.php              # Configuração do Shield (UserModel customizado)
│   ├── AuthGroups.php        # Grupos e permissões padrão (fallback do Settings)
│   └── Routes.php            # Rotas públicas, autenticação Shield e Dashboard
├── Entities/User.php         # Entidade User estendida (empresa_id + auditoria)
├── Models/UserModel.php      # Model User estendido
├── Services/Company/
│   └── TenantService.php     # Resolução segura de contexto multi-empresa
├── Traits/
│   └── AuditableTrait.php    # Auditoria automática de escrita e exclusão
├── Views/
│   ├── layouts/              # Layouts admin (AdminLTE 4) e public (Landing)
│   └── landing/              # Views da Landing Page pública
└── Modules/
    ├── AccessControl/        # Usuários, Grupos e Permissões
    │   ├── Config/Routes.php
    │   ├── Controllers/
    │   ├── Services/
    │   └── Views/
    └── Empresa/              # Empresas e Endereços/Filiais
        ├── Config/Routes.php
        ├── Controllers/Admin/
        ├── Database/Migrations/
        ├── Entities/
        ├── Models/
        ├── Services/
        └── Views/
```

---

## Requisitos

- PHP >= 8.1 com extensões: `intl`, `mbstring`, `json`, `mysqlnd`, `curl`, `fileinfo`
- Composer 2+
- MySQL 8+ ou MariaDB 10.6+
- Servidor Web Apache (com `mod_rewrite`) ou Nginx apontando para `public/`

---

## Instalação e Configuração

### 1. Clonar o repositório
```bash
git clone <URL_DO_REPOSITORIO> sge_base
cd sge_base
```

### 2. Instalar dependências
```bash
composer install
```

### 3. Configurar o ambiente (`.env`)
Copie o arquivo de exemplo e ajuste as credenciais do banco de dados e a URL base:
```bash
cp env .env
```

Edite o `.env`:
```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost/sge_base/public/'

database.default.hostname = localhost
database.default.database = sge_base
database.default.username = seu_usuario
database.default.password = sua_senha
database.default.DBDriver = MySQLi
database.default.port = 3306
```

### 4. Permissões de escrita
Garanta permissão de escrita nas pastas de cache, logs, sessões e uploads:
```bash
chmod -R 775 writable public/uploads
```

### 5. Executar as migrations
Execute todas as migrations (Core, Shield, Settings e Módulos):
```bash
php spark migrate --all
```

Para conferir o status das migrations por namespace:
```bash
php spark migrate:status
```

### 6. Criar o primeiro usuário Super Admin
```bash
php spark shield:user create
php spark shield:user addgroup -n <username> -g superadmin
```

---

## Como Criar Novos Módulos

Para expandir o sistema mantendo o padrão arquitetural:

1. Crie a pasta do módulo em `app/Modules/NomeModulo/` com a estrutura:
   `Config/`, `Controllers/`, `Database/Migrations/`, `Entities/`, `Models/`, `Services/`, `Views/`.
2. Registre o namespace PSR-4 em `app/Config/Autoload.php`:
   ```php
   'Modules\NomeModulo' => APPPATH . 'Modules/NomeModulo',
   ```
3. Declare as rotas do módulo em `app/Modules/NomeModulo/Config/Routes.php` dentro do grupo `admin` com filtro `session` e filtros granulares `permission:*`.
4. Utilize `App\Services\Company\TenantService` nos Services para isolamento multi-empresa e `App\Traits\AuditableTrait` nos Models para auditoria.
5. Valide o registro e as rotas com:
   ```bash
   php spark namespaces
   php spark routes
   ```

---

## Padrões de Segurança Adotados

- `AutoRoute` desabilitado (`$routes->setAutoRoute(false)`).
- Proteção CSRF ativa em todos os formulários (`csrf_field()`).
- Escape obrigatório de saída nas views (`esc()`).
- Validação de tenant no backend (`TenantService`) ignorando qualquer `empresa_id` manipulado via POST por usuários não-`superadmin`.
- Rotas administrativas protegidas por `session` e permissões granulares do Shield (`permission:recurso.acao`).

---

## Licença

Projeto interno / base privada. Adapte conforme a necessidade da sua organização.