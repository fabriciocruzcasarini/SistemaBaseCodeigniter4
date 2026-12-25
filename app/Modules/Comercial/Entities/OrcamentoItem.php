<?php

declare(strict_types=1);

namespace Modules\Comercial\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade de domínio que representa um item (produto/serviço) dentro de um orçamento.
 */
class OrcamentoItem extends Entity
{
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
        'id'               => '?integer',
        'empresa_id'       => 'integer',
        'orcamento_id'     => 'integer',
        'produto_id'       => 'integer',
        'quantidade'       => 'float',
        'valor_unitario'   => 'float',
        'desconto_valor'   => 'float',
        'valor_total_item' => 'float',
        'ordem'            => 'integer',
        'created_by'       => '?integer',
        'updated_by'       => '?integer',
        'deleted_by'       => '?integer',
    ];

    /**
     * Calcula o valor bruto do item (quantidade × valor unitário) antes do desconto.
     */
    public function getSubtotalBruto(): float
    {
        return round(((float) $this->quantidade) * ((float) $this->valor_unitario), 2);
    }

    /**
     * Calcula o valor em Reais do desconto aplicado especificamente neste item.
     */
    public function getDescontoCalculado(): float
    {
        $bruto = $this->getSubtotalBruto();
        $valor = (float) ($this->desconto_valor ?? 0.0);
        $tipo  = (string) ($this->attributes['desconto_tipo'] ?? 'valor');

        if ($valor <= 0.0 || $bruto <= 0.0) {
            return 0.0;
        }

        if ($tipo === 'percentual') {
            return round(min($bruto, $bruto * ($valor / 100)), 2);
        }

        return round(min($bruto, $valor), 2);
    }

    /**
     * Formata a quantidade removendo zeros decimais desnecessários (ex.: 2,000 → 2; 1,500 → 1,5).
     */
    public function getQuantidadeFormatada(): string
    {
        $formatted = number_format((float) $this->quantidade, 3, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    /**
     * Retorna o valor unitário formatado em Real brasileiro.
     */
    public function getValorUnitarioFormatado(): string
    {
        return $this->formatarMoeda($this->valor_unitario);
    }

    /**
     * Retorna o desconto formatado para exibição na tabela de itens.
     */
    public function getDescontoExibicao(): string
    {
        $valor = (float) ($this->desconto_valor ?? 0.0);

        if ($valor <= 0.0) {
            return '—';
        }

        if (($this->attributes['desconto_tipo'] ?? 'valor') === 'percentual') {
            return number_format($valor, 2, ',', '.') . '%';
        }

        return $this->formatarMoeda($valor);
    }

    /**
     * Retorna o total líquido do item formatado em Real brasileiro.
     */
    public function getValorTotalFormatado(): string
    {
        return $this->formatarMoeda($this->valor_total_item);
    }

    /**
     * Formata um valor monetário em Real brasileiro (R$ 0.000,00).
     */
    public function formatarMoeda(?float $valor): string
    {
        return 'R$ ' . number_format((float) ($valor ?? 0.0), 2, ',', '.');
    }
}