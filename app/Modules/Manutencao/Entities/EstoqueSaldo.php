<?php

declare(strict_types=1);

namespace Modules\Manutencao\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade que representa o saldo físico de uma Peça em uma Unidade específica.
 */
class EstoqueSaldo extends Entity
{
    protected $datamap = [];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id'             => '?integer',
        'empresa_id'     => 'integer',
        'unidade_id'     => 'integer',
        'peca_id'        => 'integer',
        'estoque_atual'  => 'float',
        'estoque_minimo' => 'float',
        'ultimo_custo'   => '?float',
        'created_by'     => '?integer',
        'updated_by'     => '?integer',
        'deleted_by'     => '?integer',
    ];

    /**
     * Verifica se o saldo atual atingiu ou está abaixo do estoque mínimo configurado na unidade.
     */
    public function isAbaixoDoMinimo(): bool
    {
        $minimo = (float) ($this->attributes['estoque_minimo'] ?? 0);

        if ($minimo <= 0.0) {
            return false;
        }

        return (float) ($this->attributes['estoque_atual'] ?? 0) <= $minimo;
    }

    /**
     * Formata quantidade removendo zeros decimais desnecessários (ex.: 10,000 -> 10; 2,500 -> 2,5).
     */
    public function getEstoqueAtualFormatado(): string
    {
        return self::formatarQuantidade((float) ($this->attributes['estoque_atual'] ?? 0));
    }

    public function getEstoqueMinimoFormatado(): string
    {
        return self::formatarQuantidade((float) ($this->attributes['estoque_minimo'] ?? 0));
    }

    public function getUltimoCustoFormatado(): string
    {
        $custo = $this->attributes['ultimo_custo'] ?? null;

        if ($custo === null || $custo === '') {
            return '—';
        }

        return 'R$ ' . number_format((float) $custo, 2, ',', '.');
    }

    public static function formatarQuantidade(float $valor): string
    {
        $formatado = number_format($valor, 3, ',', '.');

        return rtrim(rtrim($formatado, '0'), ',');
    }
}