<?php

declare(strict_types=1);

namespace Modules\Comercial\Entities;

use CodeIgniter\Entity\Entity;
use CodeIgniter\I18n\Time;

/**
 * Entidade de domínio para Orçamentos Comerciais.
 */
class Orcamento extends Entity
{
    /**
     * Rótulos legíveis dos status do ciclo de vida do orçamento.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'rascunho'      => 'Rascunho',
        'enviado'       => 'Enviado',
        'em_negociacao' => 'Em Negociação',
        'aprovado'      => 'Aprovado',
        'rejeitado'     => 'Rejeitado',
        'expirado'      => 'Expirado',
        'cancelado'     => 'Cancelado',
    ];

    /**
     * Classes de badge Bootstrap 5 associadas a cada status.
     *
     * @var array<string, string>
     */
    public const STATUS_BADGES = [
        'rascunho'      => 'text-bg-secondary',
        'enviado'       => 'text-bg-primary',
        'em_negociacao' => 'text-bg-warning',
        'aprovado'      => 'text-bg-success',
        'rejeitado'     => 'text-bg-danger',
        'expirado'      => 'text-bg-dark',
        'cancelado'     => 'text-bg-secondary',
    ];

    /**
     * Status considerados abertos/ativos no funil comercial.
     *
     * @var list<string>
     */
    public const STATUS_ABERTOS = ['rascunho', 'enviado', 'em_negociacao'];

    /**
     * Status que bloqueiam edição direta (exigem duplicação / nova revisão).
     *
     * @var list<string>
     */
    public const STATUS_BLOQUEADOS = ['aprovado', 'rejeitado', 'cancelado'];

    /**
     * Tipos de desconto suportados no orçamento e nos itens.
     *
     * @var array<string, string>
     */
    public const DESCONTO_TIPOS = [
        'valor'      => 'Valor (R$)',
        'percentual' => 'Percentual (%)',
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
        'id'                 => '?integer',
        'empresa_id'         => 'integer',
        'unidade_id'         => '?integer',
        'cliente_id'         => '?integer',
        'contato_id'         => '?integer',
        'vendedor_id'        => '?integer',
        'revisao'            => 'integer',
        'subtotal_itens'     => 'float',
        'desconto_valor'     => 'float',
        'acrescimo_frete'    => 'float',
        'valor_total'        => 'float',
        'contrato_gerado_id' => '?integer',
        'created_by'         => '?integer',
        'updated_by'         => '?integer',
        'deleted_by'         => '?integer',
    ];

    /**
     * Armazena o CPF/CNPJ do destinatário apenas com dígitos (ou nulo quando vazio).
     */
    public function setClienteDocumento(?string $documento): self
    {
        if ($documento === null || trim($documento) === '') {
            $this->attributes['cliente_documento'] = null;

            return $this;
        }

        $digits                                = preg_replace('/\D/', '', $documento) ?? '';
        $this->attributes['cliente_documento'] = $digits !== '' ? $digits : null;

        return $this;
    }

    /**
     * Retorna o CPF (000.000.000-00) ou CNPJ (00.000.000/0000-00) formatado.
     */
    public function getClienteDocumentoFormatado(): string
    {
        $digits = (string) ($this->attributes['cliente_documento'] ?? '');

        if ($digits === '') {
            return '—';
        }

        if (strlen($digits) === 11) {
            return sprintf(
                '%s.%s.%s-%s',
                substr($digits, 0, 3),
                substr($digits, 3, 3),
                substr($digits, 6, 3),
                substr($digits, 9, 2)
            );
        }

        if (strlen($digits) === 14) {
            return sprintf(
                '%s.%s.%s/%s-%s',
                substr($digits, 0, 2),
                substr($digits, 2, 3),
                substr($digits, 5, 3),
                substr($digits, 8, 4),
                substr($digits, 12, 2)
            );
        }

        return $digits;
    }

    /**
     * Indica se o orçamento está vinculado a um cliente já cadastrado na tabela `clientes`.
     */
    public function isClienteCadastrado(): bool
    {
        return $this->cliente_id !== null && $this->cliente_id > 0;
    }

    /**
     * Indica se o orçamento está bloqueado para edição direta.
     */
    public function isBloqueado(): bool
    {
        return in_array((string) ($this->attributes['status'] ?? ''), self::STATUS_BLOQUEADOS, true);
    }

    /**
     * Indica se o orçamento ainda pode ser editado diretamente.
     */
    public function isEditavel(): bool
    {
        return ! $this->isBloqueado();
    }

    /**
     * Indica se o orçamento está com a validade expirada (estando ainda em aberto).
     */
    public function isVencido(): bool
    {
        $status   = (string) ($this->attributes['status'] ?? '');
        $validade = (string) ($this->attributes['data_validade'] ?? '');

        if ($validade === '' || ! in_array($status, self::STATUS_ABERTOS, true)) {
            return false;
        }

        $hoje = Time::today()->toDateString();

        return $validade < $hoje;
    }

    /**
     * Indica se o orçamento aprovado está apto a gerar um contrato de cliente.
     */
    public function podeGerarContrato(): bool
    {
        return ($this->attributes['status'] ?? '') === 'aprovado'
            && $this->isClienteCadastrado()
            && $this->contrato_gerado_id === null;
    }

    /**
     * Retorna o rótulo legível do status atual.
     */
    public function getStatusLabel(): string
    {
        $status = (string) ($this->attributes['status'] ?? '');

        return self::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    /**
     * Retorna a classe CSS de badge Bootstrap 5 para o status atual.
     */
    public function getStatusBadgeClass(): string
    {
        $status = (string) ($this->attributes['status'] ?? '');

        return self::STATUS_BADGES[$status] ?? 'text-bg-secondary';
    }

    /**
     * Calcula o valor efetivo em Reais do desconto global aplicado sobre o subtotal dos itens.
     */
    public function getDescontoGlobalCalculado(): float
    {
        $subtotal = (float) ($this->subtotal_itens ?? 0.0);
        $valor    = (float) ($this->desconto_valor ?? 0.0);
        $tipo     = (string) ($this->attributes['desconto_tipo'] ?? 'valor');

        if ($valor <= 0.0 || $subtotal <= 0.0) {
            return 0.0;
        }

        if ($tipo === 'percentual') {
            return round(min($subtotal, $subtotal * ($valor / 100)), 2);
        }

        return round(min($subtotal, $valor), 2);
    }

    /**
     * Retorna a data de emissão formatada (dd/mm/aaaa).
     */
    public function getDataEmissaoFormatada(): string
    {
        return $this->formatarData($this->attributes['data_emissao'] ?? null);
    }

    /**
     * Retorna a data de validade formatada (dd/mm/aaaa).
     */
    public function getDataValidadeFormatada(): string
    {
        return $this->formatarData($this->attributes['data_validade'] ?? null);
    }

    /**
     * Retorna o subtotal dos itens formatado em Real brasileiro.
     */
    public function getSubtotalFormatado(): string
    {
        return $this->formatarMoeda($this->subtotal_itens);
    }

    /**
     * Retorna o valor do desconto global efetivo formatado em Real brasileiro.
     */
    public function getDescontoFormatado(): string
    {
        return $this->formatarMoeda($this->getDescontoGlobalCalculado());
    }

    /**
     * Retorna o acréscimo/frete formatado em Real brasileiro.
     */
    public function getAcrescimoFreteFormatado(): string
    {
        return $this->formatarMoeda($this->acrescimo_frete);
    }

    /**
     * Retorna o valor total do orçamento formatado em Real brasileiro.
     */
    public function getValorTotalFormatado(): string
    {
        return $this->formatarMoeda($this->valor_total);
    }

    /**
     * Formata um valor monetário em Real brasileiro (R$ 0.000,00).
     */
    public function formatarMoeda(?float $valor): string
    {
        return 'R$ ' . number_format((float) ($valor ?? 0.0), 2, ',', '.');
    }

    /**
     * Converte uma data YYYY-MM-DD para dd/mm/aaaa.
     */
    private function formatarData(mixed $date): string
    {
        if (! is_string($date) || trim($date) === '') {
            return '—';
        }

        try {
            return Time::parse($date)->format('d/m/Y');
        } catch (\Throwable) {
            return $date;
        }
    }
}