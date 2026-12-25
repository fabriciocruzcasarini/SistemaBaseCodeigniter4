<?php

declare(strict_types=1);

namespace Modules\Comercial\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade que representa um arquivo anexado a um contrato ou termo aditivo.
 */
class ContratoAnexo extends Entity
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
        'id'              => '?integer',
        'empresa_id'      => 'integer',
        'contrato_id'     => 'integer',
        'aditivo_id'      => '?integer',
        'arquivo_tamanho' => 'integer',
        'created_by'      => '?integer',
        'updated_by'      => '?integer',
        'deleted_by'      => '?integer',
    ];

    /**
     * Retorna o nome de exibição do anexo (título personalizado ou nome original do arquivo).
     */
    public function getNomeExibicao(): string
    {
        $titulo = trim((string) ($this->attributes['titulo'] ?? ''));

        if ($titulo !== '') {
            return $titulo;
        }

        return (string) ($this->attributes['arquivo_nome_original'] ?? 'Documento');
    }

    /**
     * Retorna o tamanho do arquivo formatado em B, KB ou MB.
     */
    public function getTamanhoFormatado(): string
    {
        $bytes = (int) ($this->attributes['arquivo_tamanho'] ?? 0);

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }

        return $bytes . ' B';
    }

    /**
     * Indica se o arquivo pode ser pré-visualizado diretamente no navegador (PDF ou imagem).
     */
    public function isVisualizavelNoNavegador(): bool
    {
        $mime = (string) ($this->attributes['arquivo_mime'] ?? '');

        return $mime === 'application/pdf' || str_starts_with($mime, 'image/');
    }

    /**
     * Retorna a classe de ícone Bootstrap Icons correspondente ao tipo MIME do arquivo.
     */
    public function getIconeBootstrap(): string
    {
        $mime = (string) ($this->attributes['arquivo_mime'] ?? '');

        return match (true) {
            $mime === 'application/pdf'        => 'bi-file-earmark-pdf text-danger',
            str_starts_with($mime, 'image/')   => 'bi-file-earmark-image text-info',
            str_contains($mime, 'word')        => 'bi-file-earmark-word text-primary',
            str_contains($mime, 'spreadsheet') || str_contains($mime, 'excel') => 'bi-file-earmark-excel text-success',
            default                            => 'bi-file-earmark-text text-secondary',
        };
    }
}
