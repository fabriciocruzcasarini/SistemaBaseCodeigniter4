<?php

declare(strict_types=1);

namespace Modules\Comercial\Entities;

use CodeIgniter\Entity\Entity;
use CodeIgniter\I18n\Time;

/**
 * Entidade que representa um contrato vinculado a um cliente.
 */
class Contrato extends Entity
{
    /**
     * Rótulos legíveis para os status do contrato.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'rascunho'  => 'Rascunho',
        'ativo'     => 'Ativo',
        'suspenso'  => 'Suspenso',
        'encerrado' => 'Encerrado',
        'cancelado' => 'Cancelado',
    ];

    /**
     * Classes de badge Bootstrap 5 associadas a cada status.
     *
     * @var array<string, string>
     */
    public const STATUS_BADGES = [
        'rascunho'  => 'text-bg-secondary',
        'ativo'     => 'text-bg-success',
        'suspenso'  => 'text-bg-warning',
        'encerrado' => 'text-bg-dark',
        'cancelado' => 'text-bg-danger',
    ];

    /**
     * @var array<string, string>
     */
    protected $datamap = [];

    /**
     * @var list<string>
     */
    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'id'                   => '?integer',
        'empresa_id'           => 'integer',
        'cliente_id'           => 'integer',
        'valor_mensal'         => '?float',
        'valor_global'         => '?float',
        'renovacao_automatica' => 'boolean',
        'created_by'           => '?integer',
        'updated_by'           => '?integer',
        'deleted_by'           => '?integer',
    ];

    /**
     * Retorna o rótulo legível do status do contrato.
     */
    public function getStatusLabel(): string
    {
        $status = (string) ($this->attributes['status'] ?? '');

        return self::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    /**
     * Retorna a classe CSS do badge Bootstrap 5 para o status atual.
     */
    public function getStatusBadgeClass(): string
    {
        $status = (string) ($this->attributes['status'] ?? '');

        return self::STATUS_BADGES[$status] ?? 'text-bg-secondary';
    }

    /**
     * Formata uma data no padrão brasileiro (dd/mm/aaaa).
     */
    public function formatarData(?string $date): string
    {
        if ($date === null || trim($date) === '') {
            return '-';
        }

        return Time::parse($date)->toLocalizedString('dd/MM/yyyy');
    }

    /**
     * Formata um valor monetário em Real brasileiro (R$ 0.000,00).
     */
    public function formatarMoeda(?float $valor): string
    {
        if ($valor === null) {
            return '-';
        }

        return 'R$ ' . number_format($valor, 2, ',', '.');
    }

    /**
     * Calcula a situação de vencimento considerando a data final vigente (original ou prorrogada por aditivo).
     *
     * @param string|null $dataFimVigente Data final efetiva (formato Y-m-d).
     *
     * @return array{label: string, badge: string}|null
     */
    public function getAlertaVigencia(?string $dataFimVigente = null): ?array
    {
        $status = (string) ($this->attributes['status'] ?? '');

        // Contratos encerrados, cancelados ou em rascunho não geram alerta de vencimento
        if ($status !== 'ativo') {
            return null;
        }

        $dataFim = $dataFimVigente ?? ($this->attributes['data_fim'] ?? null);

        if (! is_string($dataFim) || trim($dataFim) === '') {
            return ['label' => 'Prazo Indeterminado', 'badge' => 'text-bg-info'];
        }

        $hoje     = Time::today();
        $fim      = Time::parse($dataFim);
        $diffDias = (int) $hoje->difference($fim)->getDays();

        if ($diffDias < 0) {
            return ['label' => 'Vencido', 'badge' => 'text-bg-danger'];
        }

        if ($diffDias <= 30) {
            return ['label' => "Vence em {$diffDias} dia(s)", 'badge' => 'text-bg-warning'];
        }

        return null;
    }
}
