<?php

declare(strict_types=1);

namespace Modules\Comercial\Entities;

use CodeIgniter\Entity\Entity;
use CodeIgniter\I18n\Time;

/**
 * Entidade que representa um termo aditivo vinculado a um contrato de cliente.
 */
class Aditivo extends Entity
{
    /**
     * Tipos suportados para termos aditivos.
     *
     * @var array<string, string>
     */
    public const TIPOS = [
        'prazo'       => 'Prorrogação de Prazo',
        'valor'       => 'Reajuste / Acréscimo de Valor',
        'prazo_valor' => 'Prazo e Valor',
        'supressao'   => 'Supressão / Desconto',
        'escopo'      => 'Alteração de Escopo',
        'outro'       => 'Outro',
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
        'id'           => '?integer',
        'empresa_id'   => 'integer',
        'contrato_id'  => 'integer',
        'valor_mensal' => '?float',
        'valor_global' => '?float',
        'created_by'   => '?integer',
        'updated_by'   => '?integer',
        'deleted_by'   => '?integer',
    ];

    /**
     * Retorna o rótulo legível do tipo de aditivo.
     */
    public function getTipoLabel(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? '');

        return self::TIPOS[$tipo] ?? ucfirst($tipo);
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
     * Formata um valor monetário com sinal explícito (+ ou -) para evidenciar acréscimo ou supressão.
     */
    public function formatarMoedaComSinal(?float $valor): string
    {
        if ($valor === null) {
            return '-';
        }

        $sinal = $valor > 0 ? '+' : ($valor < 0 ? '-' : '');

        return $sinal . ' R$ ' . number_format(abs($valor), 2, ',', '.');
    }
}
