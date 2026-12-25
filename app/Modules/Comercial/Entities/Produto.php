<?php

declare(strict_types=1);

namespace Modules\Comercial\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade que representa um produto ou serviço comercializado pela empresa.
 */
class Produto extends Entity
{
    /**
     * Tipos disponíveis para classificação do item comercial.
     *
     * @var array<string, string>
     */
    public const TIPOS = [
        'produto' => 'Produto',
        'servico' => 'Serviço',
    ];

    /**
     * Classes de badge Bootstrap 5 associadas a cada tipo.
     *
     * @var array<string, string>
     */
    public const TIPO_BADGES = [
        'produto' => 'text-bg-primary',
        'servico' => 'text-bg-info',
    ];

    /**
     * Unidades de medida padronizadas para produtos e serviços.
     *
     * @var array<string, string>
     */
    public const UNIDADES_MEDIDA = [
        'un'  => 'Unidade (un)',
        'cx'  => 'Caixa (cx)',
        'pc'  => 'Peça (pc)',
        'kg'  => 'Quilograma (kg)',
        'g'   => 'Grama (g)',
        'm'   => 'Metro (m)',
        'm2'  => 'Metro Quadrado (m²)',
        'm3'  => 'Metro Cúbico (m³)',
        'l'   => 'Litro (l)',
        'h'   => 'Hora (h)',
        'dia' => 'Dia (dia)',
        'mes' => 'Mês (mês)',
        'vb'  => 'Verba (vb)',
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
        'id'          => '?integer',
        'empresa_id'  => 'integer',
        'preco_custo' => '?float',
        'preco_venda' => 'float',
        'ativo'       => 'boolean',
        'created_by'  => '?integer',
        'updated_by'  => '?integer',
        'deleted_by'  => '?integer',
    ];

    /**
     * Normaliza o código comercial sempre em maiúsculas e sem espaços nas bordas.
     */
    public function setCodigo(string $codigo): self
    {
        $this->attributes['codigo'] = strtoupper(trim($codigo));

        return $this;
    }

    /**
     * Armazena o NCM apenas com dígitos numéricos (ou nulo quando vazio).
     */
    public function setNcm(?string $ncm): self
    {
        if ($ncm === null || trim($ncm) === '') {
            $this->attributes['ncm'] = null;

            return $this;
        }

        $digits                  = preg_replace('/\D/', '', $ncm) ?? '';
        $this->attributes['ncm'] = $digits !== '' ? $digits : null;

        return $this;
    }

    /**
     * Retorna o rótulo legível do tipo ('Produto' ou 'Serviço').
     */
    public function getTipoLabel(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? 'produto');

        return self::TIPOS[$tipo] ?? ucfirst($tipo);
    }

    /**
     * Retorna a classe CSS de badge Bootstrap 5 para o tipo do item.
     */
    public function getTipoBadgeClass(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? 'produto');

        return self::TIPO_BADGES[$tipo] ?? 'text-bg-secondary';
    }

    /**
     * Retorna o rótulo legível da unidade de medida.
     */
    public function getUnidadeLabel(): string
    {
        $unidade = (string) ($this->attributes['unidade_medida'] ?? 'un');

        return self::UNIDADES_MEDIDA[$unidade] ?? strtoupper($unidade);
    }

    /**
     * Retorna o rótulo e a classe Bootstrap 5 do status ativo/inativo.
     *
     * @return array{label: string, badge: string}
     */
    public function getStatusBadge(): array
    {
        return $this->ativo
            ? ['label' => 'Ativo', 'badge' => 'text-bg-success']
            : ['label' => 'Inativo', 'badge' => 'text-bg-secondary'];
    }

    /**
     * Retorna o preço de venda formatado em Real brasileiro.
     */
    public function getPrecoVendaFormatado(): string
    {
        return $this->formatarMoeda($this->preco_venda);
    }

    /**
     * Retorna o preço de custo formatado em Real brasileiro (ou '-' se não informado).
     */
    public function getPrecoCustoFormatado(): string
    {
        return $this->formatarMoeda($this->preco_custo);
    }

    /**
     * Calcula a margem de lucro percentual sobre o preço de venda: ((venda - custo) / venda) * 100.
     * Retorna null quando o custo não foi informado ou o preço de venda é zero.
     */
    public function getMargemLucroPercentual(): ?float
    {
        $custo = $this->preco_custo;
        $venda = $this->preco_venda;

        if ($custo === null || $venda <= 0.0) {
            return null;
        }

        return round((($venda - $custo) / $venda) * 100, 2);
    }

    /**
     * Retorna a margem de lucro formatada (ex.: '35,50%' ou '-').
     */
    public function getMargemLucroFormatada(): string
    {
        $margem = $this->getMargemLucroPercentual();

        if ($margem === null) {
            return '-';
        }

        return number_format($margem, 2, ',', '.') . '%';
    }

    /**
     * Retorna o NCM formatado (0000.00.00) quando possuir 8 dígitos.
     */
    public function getNcmFormatado(): string
    {
        $ncm = $this->attributes['ncm'] ?? null;

        if (! is_string($ncm) || $ncm === '') {
            return '-';
        }

        if (strlen($ncm) === 8) {
            return substr($ncm, 0, 4) . '.' . substr($ncm, 4, 2) . '.' . substr($ncm, 6, 2);
        }

        return $ncm;
    }

    /**
     * Retorna a URL pública da imagem do produto quando o arquivo existir em disco.
     */
    public function getImagemUrl(): ?string
    {
        $path = $this->attributes['imagem'] ?? null;

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $relative = ltrim($path, '/\\');
        $fullPath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative;

        if (! is_file($fullPath)) {
            return null;
        }

        return base_url($relative);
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
}