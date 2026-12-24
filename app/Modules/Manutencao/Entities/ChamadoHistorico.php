<?php

declare(strict_types=1);

namespace Modules\Manutencao\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade que representa um evento na linha do tempo de um Chamado.
 */
class ChamadoHistorico extends Entity
{
    protected $datamap = [];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id'         => '?integer',
        'empresa_id' => 'integer',
        'chamado_id' => 'integer',
        'created_by' => '?integer',
        'updated_by' => '?integer',
        'deleted_by' => '?integer',
    ];

    public function getStatusAnteriorLabel(): ?string
    {
        $status = $this->attributes['status_anterior'] ?? null;

        if (! is_string($status) || $status === '') {
            return null;
        }

        return Chamado::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    public function getStatusNovoLabel(): string
    {
        $status = (string) ($this->attributes['status_novo'] ?? '');

        return Chamado::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    public function getStatusNovoBadgeClass(): string
    {
        $status = (string) ($this->attributes['status_novo'] ?? '');

        return Chamado::STATUS_BADGES[$status] ?? 'text-bg-secondary';
    }
}