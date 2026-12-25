<?php

declare(strict_types=1);

namespace Modules\Comercial\Entities;

use CodeIgniter\Entity\Entity;

/**
 * Entidade que representa um contato vinculado a um cliente.
 */
class Contato extends Entity
{
    /**
     * Tipos de contato suportados pelo módulo.
     *
     * @var array<string, string>
     */
    public const TIPOS = [
        'comercial'       => 'Comercial',
        'financeiro'      => 'Financeiro',
        'tecnico'         => 'Técnico',
        'juridico'        => 'Jurídico',
        'administrativo'  => 'Administrativo',
        'gestor_contrato' => 'Gestor de Contrato',
        'outro'           => 'Outro',
    ];

    /**
     * Classes de badge Bootstrap 5 associadas a cada tipo de contato.
     *
     * @var array<string, string>
     */
    public const TIPO_BADGES = [
        'comercial'       => 'text-bg-primary',
        'financeiro'      => 'text-bg-success',
        'tecnico'         => 'text-bg-info',
        'juridico'        => 'text-bg-dark',
        'administrativo'  => 'text-bg-secondary',
        'gestor_contrato' => 'text-bg-warning',
        'outro'           => 'text-bg-light border text-dark',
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
        'id'                  => '?integer',
        'empresa_id'          => 'integer',
        'cliente_id'          => 'integer',
        'is_principal'        => 'boolean',
        'recebe_notificacoes' => 'boolean',
        'ativo'               => 'boolean',
        'created_by'          => '?integer',
        'updated_by'          => '?integer',
        'deleted_by'          => '?integer',
    ];

    /**
     * Retorna o rótulo legível do tipo de contato.
     */
    public function getTipoLabel(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? '');

        return self::TIPOS[$tipo] ?? ucfirst($tipo);
    }

    /**
     * Retorna a classe CSS do badge Bootstrap 5 correspondente ao tipo do contato.
     */
    public function getTipoBadgeClass(): string
    {
        $tipo = (string) ($this->attributes['tipo'] ?? '');

        return self::TIPO_BADGES[$tipo] ?? 'text-bg-secondary';
    }

    /**
     * Retorna a URL pública do avatar do contato ou null quando não houver imagem cadastrada.
     */
    public function getAvatarUrl(): ?string
    {
        $path = $this->attributes['avatar'] ?? null;

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return base_url($path);
    }

    /**
     * Gera até duas iniciais a partir do nome do contato para uso como fallback visual do avatar.
     */
    public function getIniciais(): string
    {
        $nome = trim((string) ($this->attributes['nome'] ?? ''));

        if ($nome === '') {
            return '?';
        }

        $partes = preg_split('/\s+/', $nome) ?: [];

        if (count($partes) === 1) {
            return mb_strtoupper(mb_substr($partes[0], 0, 2));
        }

        $primeira = mb_substr($partes[0], 0, 1);
        $ultima   = mb_substr($partes[count($partes) - 1], 0, 1);

        return mb_strtoupper($primeira . $ultima);
    }

    /**
     * Retorna a descrição resumida de cargo e departamento para exibição na listagem.
     */
    public function getCargoDepartamento(): string
    {
        $cargo        = trim((string) ($this->attributes['cargo'] ?? ''));
        $departamento = trim((string) ($this->attributes['departamento'] ?? ''));

        if ($cargo !== '' && $departamento !== '') {
            return "{$cargo} — {$departamento}";
        }

        return $cargo !== '' ? $cargo : $departamento;
    }

    /**
     * Monta a URL direta do WhatsApp (wa.me) com DDI 55 automático quando omitido.
     *
     * @param string|null $mensagem Mensagem inicial opcional preenchida no aplicativo.
     */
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
