<?php

declare(strict_types=1);

namespace Modules\Empresa\Entities;

use CodeIgniter\Entity\Entity;

class Empresa extends Entity
{
    protected $datamap = [];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id'                   => '?integer',
        'redes_sociais'        => '?json-array',
        'is_landing_principal' => 'boolean',
        'ativo'                => 'boolean',
        'created_by'           => '?integer',
        'updated_by'           => '?integer',
        'deleted_by'           => '?integer',
    ];

    public function setCnpj(string $cnpj): self
    {
        $this->attributes['cnpj'] = preg_replace('/\D/', '', $cnpj) ?? '';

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

    public function getMediaUrl(string $field): ?string
    {
        $path = $this->attributes[$field] ?? null;

        if (! is_string($path) || $path === '') {
            return null;
        }

        return base_url($path);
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
}
