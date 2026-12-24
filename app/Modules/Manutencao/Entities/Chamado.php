<?php

declare(strict_types=1);

namespace Modules\Manutencao\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade de domínio para Chamados / Ordens de Serviço de Manutenção.
 */
class Chamado extends Entity
{
    public const TIPO_LABELS = [
        'corretiva'  => 'Corretiva',
        'preventiva' => 'Preventiva',
        'preditiva'  => 'Preditiva',
        'melhoria'   => 'Melhoria',
    ];

    public const PRIORIDADE_LABELS = [
        'baixa'   => 'Baixa',
        'media'   => 'Média',
        'alta'    => 'Alta',
        'urgente' => 'Urgente',
    ];

    public const PRIORIDADE_BADGES = [
        'baixa'   => 'text-bg-secondary',
        'media'   => 'text-bg-info',
        'alta'    => 'text-bg-warning',
        'urgente' => 'text-bg-danger',
    ];

    public const STATUS_LABELS = [
        'aberto'          => 'Aberto',
        'em_analise'      => 'Em Análise',
        'aguardando_peca' => 'Aguardando Peça',
        'em_execucao'     => 'Em Execução',
        'concluido'       => 'Concluído',
        'cancelado'       => 'Cancelado',
    ];

    public const STATUS_BADGES = [
        'aberto'          => 'text-bg-primary',
        'em_analise'      => 'text-bg-info',
        'aguardando_peca' => 'text-bg-warning',
        'em_execucao'     => 'text-bg-dark',
        'concluido'       => 'text-bg-success',
        'cancelado'       => 'text-bg-secondary',
    ];

    /**
     * Status considerados encerrados (não permitem consumo de novas peças nem edição operacional).
     */
    public const STATUS_ENCERRADOS = ['concluido', 'cancelado'];

    protected $datamap = [];

    protected $dates = [
        'aberto_em',
        'iniciado_em',
        'concluido_em',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'             => '?integer',
        'empresa_id'     => 'integer',
        'unidade_id'     => 'integer',
        'maquina_id'     => 'integer',
        'maquina_parada' => 'boolean',
        'solicitante_id' => '?integer',
        'tecnico_id'     => '?integer',
        'created_by'     => '?integer',
        'updated_by'     => '?integer',
        'deleted_by'     => '?integer',
    ];

    public function getTipoLabel(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? '');

        return self::TIPO_LABELS[$tipo] ?? ucfirst($tipo);
    }

    public function getPrioridadeLabel(): string
    {
        $prioridade = (string) ($this->attributes['prioridade'] ?? '');

        return self::PRIORIDADE_LABELS[$prioridade] ?? ucfirst($prioridade);
    }

    public function getPrioridadeBadgeClass(): string
    {
        $prioridade = (string) ($this->attributes['prioridade'] ?? '');

        return self::PRIORIDADE_BADGES[$prioridade] ?? 'text-bg-secondary';
    }

    public function getStatusLabel(): string
    {
        $status = (string) ($this->attributes['status'] ?? '');

        return self::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    public function getStatusBadgeClass(): string
    {
        $status = (string) ($this->attributes['status'] ?? '');

        return self::STATUS_BADGES[$status] ?? 'text-bg-secondary';
    }

    /**
     * Indica se o chamado já foi encerrado (concluído ou cancelado).
     */
    public function isEncerrado(): bool
    {
        return in_array($this->attributes['status'] ?? '', self::STATUS_ENCERRADOS, true);
    }
}