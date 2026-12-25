<?php

declare(strict_types=1);

namespace Modules\Manutencao\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade imutável do Kardex de movimentações de estoque por unidade.
 */
class EstoqueMovimentacao extends Entity
{
    public const TIPO_LABELS = [
        'entrada'               => 'Entrada',
        'saida'                 => 'Saída',
        'ajuste_positivo'       => 'Ajuste (+)',
        'ajuste_negativo'       => 'Ajuste (-)',
        'transferencia_saida'   => 'Transf. Saída',
        'transferencia_entrada' => 'Transf. Entrada',
        'estorno'               => 'Estorno',
    ];

    public const TIPO_BADGES = [
        'entrada'               => 'text-bg-success',
        'saida'                 => 'text-bg-danger',
        'ajuste_positivo'       => 'text-bg-info',
        'ajuste_negativo'       => 'text-bg-warning',
        'transferencia_saida'   => 'text-bg-secondary',
        'transferencia_entrada' => 'text-bg-primary',
        'estorno'               => 'text-bg-dark',
    ];

    public const MOTIVO_LABELS = [
        'compra'            => 'Compra / Reposição',
        'consumo_chamado'   => 'Consumo em Chamado (OS)',
        'devolucao_chamado' => 'Devolução de Chamado (OS)',
        'transferencia'     => 'Transferência entre Unidades',
        'inventario'        => 'Ajuste de Inventário',
        'avaria_perda'      => 'Avaria / Perda',
        'outro'             => 'Outro',
    ];

    protected $datamap = [];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id'                 => '?integer',
        'empresa_id'         => 'integer',
        'unidade_id'         => 'integer',
        'unidade_destino_id' => '?integer',
        'peca_id'            => 'integer',
        'chamado_id'         => '?integer',
        'quantidade'         => 'float',
        'saldo_anterior'     => 'float',
        'saldo_posterior'    => 'float',
        'custo_unitario'     => '?float',
        'created_by'         => '?integer',
        'updated_by'         => '?integer',
        'deleted_by'         => '?integer',
    ];

    public function getTipoLabel(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? '');

        return self::TIPO_LABELS[$tipo] ?? ucfirst($tipo);
    }

    public function getTipoBadgeClass(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? '');

        return self::TIPO_BADGES[$tipo] ?? 'text-bg-secondary';
    }

    public function getMotivoLabel(): string
    {
        $motivo = (string) ($this->attributes['motivo'] ?? '');

        return self::MOTIVO_LABELS[$motivo] ?? ucfirst($motivo);
    }

    public function isEntrada(): bool
    {
        return in_array(
            $this->attributes['tipo'] ?? '',
            ['entrada', 'ajuste_positivo', 'transferencia_entrada', 'estorno'],
            true
        );
    }

    public function getQuantidadeFormatada(): string
    {
        return EstoqueSaldo::formatarQuantidade((float) ($this->attributes['quantidade'] ?? 0));
    }

    public function getSaldoPosteriorFormatado(): string
    {
        return EstoqueSaldo::formatarQuantidade((float) ($this->attributes['saldo_posterior'] ?? 0));
    }
}