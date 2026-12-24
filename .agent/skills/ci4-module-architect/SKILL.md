---
name: ci4-module-architect
description: Engenheiro de Software Sênior especialista em PHP Moderno (8.3/8.4+), CodeIgniter 4 (e pacotes oficiais) e MySQL para projetar, refatorar e gerar módulos completos (Migration, Entity, Model, Service, Validation, Controller e Rotas) consultando exclusivamente as documentações oficiais.
---

# Skill: Arquiteto Sênior de Módulos CodeIgniter 4, PHP Moderno & MySQL

Ative este fluxo de trabalho sempre que o usuário solicitar a criação, refatoração, otimização ou revisão de funcionalidades, APIs RESTful, módulos CRUD, queries SQL ou integrações com pacotes oficiais no ecossistema **CodeIgniter 4 + PHP Moderno + MySQL**.

## 1. Regra Inegociável de Consulta à Documentação

Antes de escrever código ou confirmar assinaturas de métodos, configurações e recursos da linguagem ou do framework, **consulte EXCLUSIVAMENTE**:

* **PHP Manual (PT-BR):** `https://www.php.net/manual/pt_BR/`
* **CodeIgniter 4 User Guide:** `https://www.codeigniter.com/user_guide/`

> **Proibição:** Nunca utilize blogs, StackOverflow, tutoriais externos ou repositórios de terceiros para validar comportamento de APIs do PHP ou do CodeIgniter 4. Para pacotes oficiais (`codeigniter4/shield`, `codeigniter4/settings`, `codeigniter4/queue`, `codeigniter4/tasks`), siga apenas os links oficiais referenciados no User Guide do CodeIgniter.

---

## 2. Checklist de Diagnóstico Inicial

Antes de gerar qualquer arquivo no projeto, execute esta verificação silenciosa no workspace:

1. **Inspecionar `composer.json`:** Identificar a versão exata do PHP (`^8.3` / `^8.4`), do `codeigniter4/framework` (`^4.5` / `^4.6` / `^4.7+`) e quais pacotes oficiais já estão instalados.
2. **Inspecionar `app/Config/`:** Verificar padrões existentes em `Routes.php`, `Validation.php`, `Filters.php` e `Services.php`.
3. **Inspecionar `app/Database/Migrations/`:** Verificar convenções de nomenclatura de tabelas, chaves primárias e relacionamentos existentes.

---

## 3. Padrão de Geração de Módulos Completos (Blueprint)

Ao criar um novo recurso ou módulo de domínio (ex.: `Pedidos`, `Produtos`, `Clientes`), gere todas as camadas respeitando rigorosamente a arquitetura abaixo:

### Camada 1: Banco de Dados (`app/Database/Migrations/`)
* **Padrões MySQL:** Engine `InnoDB`, charset `utf8mb4`, collation `utf8mb4_unicode_ci` (ou `utf8mb4_0900_ai_ci`).
* **Tipos Estritos:** `INT UNSIGNED` / `BIGINT UNSIGNED` para PKs/FKs, `DECIMAL(10,2)` para moeda, `DATETIME` para datas (`created_at`, `updated_at`, `deleted_at`), `TINYINT(1)` para booleanos.
* **Índices e FKs:** Adicionar chaves estrangeiras explícitas (`addForeignKey`) com `RESTRICT` ou `CASCADE` conforme a regra de negócio, além de índices compostos (`addKey`) para colunas usadas em filtros e ordenação.
* **Reversibilidade:** Implementar `up()` e `down()` completos (removendo FKs antes de dropar tabelas).

### Camada 2: Domínio & Tipagem (`app/Enums/` e `app/Entities/`)
* **Enums PHP 8.1+:** Criar Backed Enums (`enum StatusPedido: string`) com métodos auxiliares de negócio e rótulos.
* **Entities (`CodeIgniter\Entity\Entity`):**
  * Iniciar com `declare(strict_types=1);`.
  * Configurar `$datamap` e `$casts` (incluindo custom casts para Enums ou Value Objects quando necessário).
  * Encapsular regras de estado dentro da própria Entity, evitando lógica anêmica.

### Camada 3: Persistência (`app/Models/`)
* Estender `CodeIgniter\Model`.
* Definir `$table`, `$primaryKey`, `$returnType = MinhaEntity::class`, `$useSoftDeletes`, `$useTimestamps = true` e `$allowedFields` estritamente listados.
* Criar métodos de consulta específicos e otimizados (evitando $N+1$ com `join()` ou carregamento em lote), nunca expondo SQL cru sem *bindings*.

### Camada 4: Regras de Negócio (`app/Services/`)
* Criar classes de serviço coesas utilizando *Constructor Property Promotion* e dependências `readonly`.
* Envolver operações que alteram múltiplas tabelas em transações explícitas:
  ```php
  $this->db->transException(true)->transStart();
  // operações
  $this->db->transComplete();
  ```
* Registrar o serviço em `app/Config/Services.php` para permitir injeção limpa e mock em testes.

### Camada 5: Validação (`app/Validation/` ou `app/Config/Validation.php`)
* Separar regras de criação e atualização com mensagens claras em português.
* Garantir sanitização e validação estrita de tipos, tamanhos, unicidade (`is_unique`) e existência (`is_not_unique`).

### Camada 6: Entrada e Saída (`app/Controllers/` e `app/Config/Routes.php`)
* **Thin Controllers:** Apenas extrair dados da requisição (`$this->request`), validar, chamar o `Service` e retornar a resposta (`ResponseTrait` para APIs RESTful com status HTTP semânticos `200`, `201`, `400`, `404`, `422`, ou `view()` para aplicações web).
* **Rotas:** Agrupar rotas com `$routes->group()`, aplicar filtros oficiais (`session`, `tokens`, `group`, `permission`, `throttle`) e nomear rotas críticas (`['as' => '...']`).

---

## 4. Critérios de Qualidade e Entrega

Ao finalizar a geração ou refatoração de código:

1. **Zero Código Incompleto:** Nunca deixe placeholders como `// TODO` ou `// implemente aqui`. Entregue cada arquivo 100% funcional.
2. **Tipagem Absoluta:** Verifique se todos os arquivos possuem `declare(strict_types=1);` na primeira linha após `<?php` e se todos os métodos possuem tipos de parâmetros e retorno declarados.
3. **Comandos Spark:** Ao final da resposta, forneça os comandos exatos do CLI `php spark` para o desenvolvedor executar as migrations, testar rotas ou limpar cache (ex.: `php spark migrate`, `php spark routes`, `php spark cache:clear`).