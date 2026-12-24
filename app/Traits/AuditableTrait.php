<?php

declare(strict_types=1);

namespace App\Traits;

use Throwable;

/**
 * Preenche automaticamente created_by, updated_by e deleted_by em Models do CI4
 * utilizando o usuário autenticado no CodeIgniter Shield.
 *
 * Requisitos no Model consumidor:
 * - Estender CodeIgniter\Model
 * - Declarar `use AuditableTrait;` DENTRO da classe (o `use` no topo do arquivo apenas importa o nome)
 * - Manter created_by, updated_by e deleted_by FORA de $allowedFields
 *   (os callbacks rodam após o filtro de $allowedFields, então a injeção continua funcionando)
 * - Se o Model sobrescrever initialize(), chamar $this->registerAuditableCallbacks();
 *   caso contrário a auditoria de insert/update é desativada silenciosamente
 * - Se o Model sobrescrever doDelete(), chamar parent::doDelete() para manter o deleted_by
 *
 * Comportamento:
 * - Insert: created_by e updated_by
 * - Update (unitário e em lote): updated_by
 * - Soft delete: deleted_by e updated_by gravados no MESMO UPDATE de deleted_at (atômico),
 *   inclusive em exclusões por where() sem ID
 * - Valores informados explicitamente (ex.: Seeders, filas) não são sobrescritos
 */
trait AuditableTrait
{
    /**
     * Registra automaticamente os callbacks ao instanciar o Model.
     */
    protected function initialize(): void
    {
        $this->registerAuditableCallbacks();
    }

    /**
     * Anexa os callbacks de auditoria sem sobrescrever hooks já existentes no Model.
     */
    protected function registerAuditableCallbacks(): void
    {
        $this->appendAuditCallback('beforeInsert', 'auditOnInsert');
        $this->appendAuditCallback('beforeInsertBatch', 'auditOnInsertBatch');
        $this->appendAuditCallback('beforeUpdate', 'auditOnUpdate');
        $this->appendAuditCallback('beforeUpdateBatch', 'auditOnUpdateBatch');
    }

    /**
     * Nomes das colunas de auditoria.
     * Métodos (em vez de propriedades) permitem sobrescrita no Model sem colisão de Trait no PHP 8+.
     * Retorne string vazia para desativar uma coluna.
     */
    protected function auditCreatedByField(): string
    {
        return 'created_by';
    }

    protected function auditUpdatedByField(): string
    {
        return 'updated_by';
    }

    protected function auditDeletedByField(): string
    {
        return 'deleted_by';
    }

    /**
     * Resolve o ID do usuário autenticado via Shield com fallback seguro para CLI, Seeders e filas.
     */
    protected function resolveAuditUserId(): ?int
    {
        try {
            if (! function_exists('auth')) {
                helper('auth');
            }

            if (! function_exists('auth')) {
                return null;
            }

            $userId = auth()->id();

            return $userId !== null ? (int) $userId : null;
        } catch (Throwable $e) {
            log_message('error', 'AuditableTrait: falha ao resolver o usuário autenticado: {message}', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Callback beforeInsert.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function auditOnInsert(array $data): array
    {
        return $this->injectAuditFields($data, [$this->auditCreatedByField(), $this->auditUpdatedByField()], false);
    }

    /**
     * Callback beforeInsertBatch.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function auditOnInsertBatch(array $data): array
    {
        return $this->injectAuditFields($data, [$this->auditCreatedByField(), $this->auditUpdatedByField()], true);
    }

    /**
     * Callback beforeUpdate.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function auditOnUpdate(array $data): array
    {
        return $this->injectAuditFields($data, [$this->auditUpdatedByField()], false);
    }

    /**
     * Callback beforeUpdateBatch.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function auditOnUpdateBatch(array $data): array
    {
        return $this->injectAuditFields($data, [$this->auditUpdatedByField()], true);
    }

    /**
     * Soft delete: acrescenta deleted_by/updated_by ao mesmo UPDATE que grava deleted_at,
     * garantindo atomicidade e cobrindo exclusões feitas via where()->delete() (sem ID).
     *
     * @param array<int|string>|int|string|null $id
     *
     * @return bool|string
     */
    protected function doDelete($id = null, bool $purge = false)
    {
        if ($this->useSoftDeletes && ! $purge) {
            $hasConstraint = (is_array($id) && $id !== [])
                || $this->builder()->getCompiledQBWhere() !== [];

            // Sem where o parent lança exceção; não deixamos SET pendente no builder nesse caso.
            if ($hasConstraint && ($userId = $this->resolveAuditUserId()) !== null) {
                foreach ([$this->auditDeletedByField(), $this->auditUpdatedByField()] as $field) {
                    if ($field !== '') {
                        $this->builder()->set($field, $userId);
                    }
                }
            }
        }

        return parent::doDelete($id, $purge);
    }

    /**
     * Injeta o ID do usuário nos campos informados, sem sobrescrever valores já definidos.
     *
     * @param array<string, mixed> $data
     * @param list<string>         $fields
     *
     * @return array<string, mixed>
     */
    private function injectAuditFields(array $data, array $fields, bool $batch): array
    {
        $fields = array_filter($fields, static fn (string $field): bool => $field !== '');

        if ($fields === [] || ! isset($data['data']) || ! is_array($data['data'])) {
            return $data;
        }

        $userId = $this->resolveAuditUserId();

        if ($userId === null) {
            return $data;
        }

        $apply = static function (array $row) use ($fields, $userId): array {
            foreach ($fields as $field) {
                if (! isset($row[$field])) {
                    $row[$field] = $userId;
                }
            }

            return $row;
        };

        if ($batch) {
            foreach ($data['data'] as $key => $row) {
                if (is_array($row)) {
                    $data['data'][$key] = $apply($row);
                }
            }

            return $data;
        }

        $data['data'] = $apply($data['data']);

        return $data;
    }

    private function appendAuditCallback(string $event, string $method): void
    {
        if (! in_array($method, $this->{$event}, true)) {
            $this->{$event}[] = $method;
        }
    }
}