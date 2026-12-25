<?php

declare(strict_types=1);

namespace Modules\Comercial\Entities;

use CodeIgniter\Entity\Entity;

class Cliente extends Entity
{
    public const STATUS_LABELS = [
        'ativo'     => 'Ativo',
        'inativo'   => 'Inativo',
        'bloqueado' => 'Bloqueado',
        'prospecto' => 'Prospecto',
    ];

    public const STATUS_BADGES = [
        'ativo'     => 'text-bg-success',
        'inativo'   => 'text-bg-secondary',
        'bloqueado' => 'text-bg-danger',
        'prospecto' => 'text-bg-info',
    ];

    protected $datamap = [];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id'               => '?integer',
        'empresa_id'       => 'integer',
        'is_orgao_publico' => 'boolean',
        'created_by'       => '?integer',
        'updated_by'       => '?integer',
        'deleted_by'       => '?integer',
    ];

    public function setCnpj(string $cnpj): self
    {
        $this->attributes['cnpj'] = preg_replace('/\D/', '', $cnpj) ?? '';

        return $this;
    }

    public function setCep(string $cep): self
    {
        $this->attributes['cep'] = preg_replace('/\D/', '', $cep) ?? '';

        return $this;
    }

    public function setUf(string $uf): self
    {
        $this->attributes['uf'] = strtoupper(trim($uf));

        return $this;
    }

    public function getCnpjFormatado(): string
    {
        $digits = (string) ($this->attributes['cnpj'] ?? '');

        if (strlen($digits) !== 14) {
            return $digits;
        }

        return sprintf(
            '%s.%s.%s/%s-%s',
            substr($digits, 0, 2),
            substr($digits, 2, 3),
            substr($digits, 5, 3),
            substr($digits, 8, 4),
            substr($digits, 12, 2)
        );
    }

    public function getCepFormatado(): string
    {
        $digits = (string) ($this->attributes['cep'] ?? '');

        if (strlen($digits) !== 8) {
            return $digits;
        }

        return substr($digits, 0, 5) . '-' . substr($digits, 5, 3);
    }

    public function getNomeExibicao(): string
    {
        $fantasia = trim((string) ($this->attributes['nome_fantasia'] ?? ''));

        if ($fantasia !== '') {
            return $fantasia;
        }

        return (string) ($this->attributes['razao_social'] ?? '');
    }

    public function getLogoUrl(): ?string
    {
        $path = $this->attributes['logo'] ?? null;

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return base_url($path);
    }

    public function getEnderecoCompleto(): string
    {
        return trim(sprintf(
            '%s, %s%s - %s, %s/%s - CEP %s',
            (string) ($this->attributes['logradouro'] ?? ''),
            (string) ($this->attributes['numero'] ?? ''),
            ! empty($this->attributes['complemento']) ? ' (' . $this->attributes['complemento'] . ')' : '',
            (string) ($this->attributes['bairro'] ?? ''),
            (string) ($this->attributes['cidade'] ?? ''),
            (string) ($this->attributes['uf'] ?? ''),
            $this->getCepFormatado()
        ));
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

    public function getWhatsappUrl(?string $mensagem = null): ?string
    {
        $digits = preg_replace('/\D/', '', (string) ($this->attributes['whatsapp'] ?? ''));

        if ($digits === null || $digits === '') {
            return null;
        }

        if (! str_starts_with($digits, '55') && strlen($digits) <= 11) {
            $digits = '55' . $digits;
        }

        $url = 'https://wa.me/' . $digits;

        if ($mensagem !== null && $mensagem !== '') {
            $url .= '?text=' . rawurlencode($mensagem);
        }

        return $url;
    }

    public function isDeleted(): bool
    {
        return ! empty($this->attributes['deleted_at']);
    }
}
