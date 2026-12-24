<?php

declare(strict_types=1);

namespace Modules\Manutencao\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade do catálogo corporativo de Peças de Manutenção (saldos são controlados por unidade).
 */
class Peca extends Entity
{
    public const UNIDADES_MEDIDA = [
        'un'  => 'Unidade (UN)',
        'pc'  => 'Peça (PC)',
        'kit' => 'Kit (KIT)',
        'cx'  => 'Caixa (CX)',
        'kg'  => 'Quilograma (KG)',
        'g'   => 'Grama (G)',
        'l'   => 'Litro (L)',
        'ml'  => 'Mililitro (ML)',
        'm'   => 'Metro (M)',
        'cm'  => 'Centímetro (CM)',
    ];

    protected $datamap = [];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id'         => '?integer',
        'empresa_id' => 'integer',
        'ativo'      => 'boolean',
        'created_by' => '?integer',
        'updated_by' => '?integer',
        'deleted_by' => '?integer',
    ];

    /**
     * Normaliza o SKU em caixa alta.
     */
    public function setCodigoSku(string $sku): self
    {
        $this->attributes['codigo_sku'] = strtoupper(trim($sku));

        return $this;
    }

    public function getUnidadeMedidaLabel(): string
    {
        $um = (string) ($this->attributes['unidade_medida'] ?? 'un');

        return self::UNIDADES_MEDIDA[$um] ?? strtoupper($um);
    }

    public function getIdentificacaoCompleta(): string
    {
        return trim(sprintf(
            '%s — %s',
            (string) ($this->attributes['codigo_sku'] ?? ''),
            (string) ($this->attributes['nome'] ?? '')
        ));
    }
}