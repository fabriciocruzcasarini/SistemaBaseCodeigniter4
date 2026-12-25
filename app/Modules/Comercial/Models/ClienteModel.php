<?php

declare(strict_types=1);

namespace Modules\Comercial\Models;;

use Modules\Comercial\Entities\Cliente;
use App\Traits\AuditableTrait;
use CodeIgniter\Model;

class ClienteModel extends Model
{
    use AuditableTrait;

    protected $table            = 'clientes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Cliente::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'cnpj',
        'razao_social',
        'nome_fantasia',
        'inscricao_estadual',
        'inscricao_municipal',
        'is_orgao_publico',
        'logo',
        'cep',
        'logradouro',
        'numero',
        'complemento',
        'bairro',
        'cidade',
        'uf',
        'email_principal',
        'telefone_principal',
        'whatsapp',
        'site',
        'status',
        'observacoes',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Busca um cliente por empresa e CNPJ (opcionalmente incluindo excluídos via soft delete).
     */
    public function findByEmpresaAndCnpj(int $empresaId, string $cnpj, bool $withDeleted = false): ?Cliente
    {
        $digits = preg_replace('/\D/', '', $cnpj) ?? '';

        if ($digits === '') {
            return null;
        }

        $builder = $withDeleted ? $this->withDeleted() : $this;

        /** @var Cliente|null $cliente */
        $cliente = $builder
            ->where('empresa_id', $empresaId)
            ->where('cnpj', $digits)
            ->first();

        return $cliente;
    }

    /**
     * Retorna clientes ativos da empresa ordenados por razão social (ideal para selects).
     *
     * @return list<Cliente>
     */
    public function findAtivosByEmpresa(int $empresaId): array
    {
        return $this->where('empresa_id', $empresaId)
            ->where('status', 'ativo')
            ->orderBy('razao_social', 'ASC')
            ->findAll();
    }
}
