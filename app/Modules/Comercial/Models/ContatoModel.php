<?php

declare(strict_types=1);

namespace Modules\Comercial\Models;

use Modules\Comercial\Entities\Contato;
use App\Traits\AuditableTrait;
use CodeIgniter\Model;

/**
 * Model responsável pela persistência dos contatos de clientes.
 */
class ContatoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'cliente_contatos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Contato::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'cliente_id',
        'nome',
        'cargo',
        'departamento',
        'tipo',
        'avatar',
        'email',
        'telefone',
        'celular',
        'whatsapp',
        'ramal',
        'is_principal',
        'recebe_notificacoes',
        'ativo',
        'observacoes',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Lista os contatos de um cliente ordenados com o principal primeiro, seguidos pelos ativos e nome.
     *
     * @param int  $empresaId     ID da empresa (tenant).
     * @param int  $clienteId     ID do cliente.
     * @param bool $somenteAtivos Quando true, retorna apenas contatos ativos.
     *
     * @return list<Contato>
     */
    public function findByCliente(int $empresaId, int $clienteId, bool $somenteAtivos = false): array
    {
        $builder = $this->where('empresa_id', $empresaId)
            ->where('cliente_id', $clienteId);

        if ($somenteAtivos) {
            $builder->where('ativo', 1);
        }

        return $builder
            ->orderBy('is_principal', 'DESC')
            ->orderBy('ativo', 'DESC')
            ->orderBy('nome', 'ASC')
            ->findAll();
    }

    /**
     * Retorna o contato principal ativo do cliente (ou o primeiro ativo como fallback).
     *
     * @param int $empresaId ID da empresa (tenant).
     * @param int $clienteId ID do cliente.
     */
    public function findPrincipalByCliente(int $empresaId, int $clienteId): ?Contato
    {
        /** @var Contato|null $contato */
        $contato = $this->where('empresa_id', $empresaId)
            ->where('cliente_id', $clienteId)
            ->where('ativo', 1)
            ->orderBy('is_principal', 'DESC')
            ->orderBy('id', 'ASC')
            ->first();

        return $contato;
    }

    /**
     * Retorna contatos ativos com e-mail preenchido e habilitados para receber notificações.
     *
     * @param int $empresaId ID da empresa (tenant).
     * @param int $clienteId ID do cliente.
     *
     * @return list<Contato>
     */
    public function findNotificaveisByCliente(int $empresaId, int $clienteId): array
    {
        return $this->where('empresa_id', $empresaId)
            ->where('cliente_id', $clienteId)
            ->where('ativo', 1)
            ->where('recebe_notificacoes', 1)
            ->where('email !=', null)
            ->where('email !=', '')
            ->orderBy('is_principal', 'DESC')
            ->orderBy('nome', 'ASC')
            ->findAll();
    }
}
