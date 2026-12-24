<?php

declare(strict_types=1);

namespace Modules\Empresa\Entities;

use CodeIgniter\Entity\Entity;

class EnderecoEmpresa extends Entity
{
    public const TIPOS = [
        'sede'       => 'Sede / Matriz',
        'filial'     => 'Filial',
        'fabrica'    => 'Fábrica',
        'escritorio' => 'Escritório',
        'cd'         => 'Centro de Distribuição',
    ];

    protected $datamap = [];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'id'           => '?integer',
        'empresa_id'   => 'integer',
        'is_principal' => 'boolean',
        'ativo'        => 'boolean',
        'created_by'   => '?integer',
        'updated_by'   => '?integer',
        'deleted_by'   => '?integer',
    ];

    public function setCep(string $cep): self
    {
        $this->attributes['cep'] = preg_replace('/\D/', '', $cep) ?? '';

        return $this;
    }

    public function setCnpj(?string $cnpj): self
    {
        if ($cnpj === null || trim($cnpj) === '') {
            $this->attributes['cnpj'] = null;

            return $this;
        }

        $this->attributes['cnpj'] = preg_replace('/\D/', '', $cnpj) ?? null;

        return $this;
    }

    public function setUf(string $uf): self
    {
        $this->attributes['uf'] = strtoupper(trim($uf));

        return $this;
    }

    public function getCepFormatado(): string
    {
        $digits = (string) ($this->attributes['cep'] ?? '');

        if (strlen($digits) !== 8) {
            return $digits;
        }

        return substr($digits, 0, 5) . '-' . substr($digits, 5, 3);
    }

    public function getCnpjFormatado(): ?string
    {
        $digits = $this->attributes['cnpj'] ?? null;

        if (! is_string($digits) || strlen($digits) !== 14) {
            return is_string($digits) ? $digits : null;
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

    public function getTipoLabel(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? '');

        return self::TIPOS[$tipo] ?? ucfirst($tipo);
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
}
