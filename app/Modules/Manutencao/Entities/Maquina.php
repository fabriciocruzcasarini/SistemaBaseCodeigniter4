<?php

declare(strict_types=1);

namespace Modules\Manutencao\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade de domínio para Máquinas e Ativos Industriais.
 */
class Maquina extends Entity
{
    public const CRITICIDADE_LABELS = [
        'baixa'   => 'Baixa',
        'media'   => 'Média',
        'alta'    => 'Alta',
        'critica' => 'Crítica',
    ];

    public const CRITICIDADE_BADGES = [
        'baixa'   => 'text-bg-secondary',
        'media'   => 'text-bg-info',
        'alta'    => 'text-bg-warning',
        'critica' => 'text-bg-danger',
    ];

    public const STATUS_LABELS = [
        'operacional'   => 'Operacional',
        'em_manutencao' => 'Em Manutenção',
        'parada'        => 'Parada',
        'inativa'       => 'Inativa',
    ];

    public const STATUS_BADGES = [
        'operacional'   => 'text-bg-success',
        'em_manutencao' => 'text-bg-warning',
        'parada'        => 'text-bg-danger',
        'inativa'       => 'text-bg-secondary',
    ];

    protected $datamap = [];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id'         => '?integer',
        'empresa_id' => 'integer',
        'unidade_id' => 'integer',
        'created_by' => '?integer',
        'updated_by' => '?integer',
        'deleted_by' => '?integer',
    ];

    /**
     * Normaliza o código patrimonial em caixa alta sem espaços nas extremidades.
     */
    public function setCodigoPatrimonio(string $codigo): self
    {
        $this->attributes['codigo_patrimonio'] = strtoupper(trim($codigo));

        return $this;
    }

    /**
     * Retorna o rótulo legível da criticidade.
     */
    public function getCriticidadeLabel(): string
    {
        $criticidade = (string) ($this->attributes['criticidade'] ?? '');

        return self::CRITICIDADE_LABELS[$criticidade] ?? ucfirst($criticidade);
    }

    /**
     * Retorna a classe de badge Bootstrap 5 da criticidade.
     */
    public function getCriticidadeBadgeClass(): string
    {
        $criticidade = (string) ($this->attributes['criticidade'] ?? '');

        return self::CRITICIDADE_BADGES[$criticidade] ?? 'text-bg-secondary';
    }

    /**
     * Retorna o rótulo legível do status atual da máquina.
     */
    public function getStatusLabel(): string
    {
        $status = (string) ($this->attributes['status'] ?? '');

        return self::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    /**
     * Retorna a classe de badge Bootstrap 5 do status da máquina.
     */
    public function getStatusBadgeClass(): string
    {
        $status = (string) ($this->attributes['status'] ?? '');

        return self::STATUS_BADGES[$status] ?? 'text-bg-secondary';
    }

    /**
     * Retorna identificação combinada (Patrimônio - Nome) para selects e cabeçalhos.
     */
    public function getIdentificacaoCompleta(): string
    {
        return trim(sprintf(
            '%s — %s',
            (string) ($this->attributes['codigo_patrimonio'] ?? ''),
            (string) ($this->attributes['nome'] ?? '')
        ));
    }

    /**
     * Indica se a máquina está parada ou em manutenção.
     */
    public function isIndisponivel(): bool
    {
        return in_array($this->attributes['status'] ?? '', ['parada', 'em_manutencao'], true);
    }
}