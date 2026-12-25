<?php

declare(strict_types=1);

namespace Modules\Comercial\Models;

use Modules\Comercial\Entities\Contrato;
use App\Traits\AuditableTrait;
use CodeIgniter\Model;

/**
 * Model responsável pela persistência dos contratos de clientes.
 */
class ContratoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'cliente_contratos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Contrato::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'cliente_id',
        'numero_contrato',
        'titulo',
        'objeto',
        'data_assinatura',
        'data_inicio',
        'data_fim',
        'valor_mensal',
        'valor_global',
        'renovacao_automatica',
        'status',
        'observacoes',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Lista todos os contratos ativos de um cliente específico ordenados pela data de início.
     *
     * @param int $empresaId ID da empresa (tenant).
     * @param int $clienteId ID do cliente.
     *
     * @return list<Contrato>
     */
    public function findByCliente(int $empresaId, int $clienteId): array
    {
        return $this->where('empresa_id', $empresaId)
            ->where('cliente_id', $clienteId)
            ->orderBy('data_inicio', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Verifica se já existe um contrato com o mesmo número na empresa (incluindo lixeira).
     *
     * @param int      $empresaId      ID da empresa.
     * @param string   $numeroContrato Número do contrato.
     * @param int|null $ignoreId       ID a ignorar em operações de atualização.
     */
    public function existsNumeroNaEmpresa(int $empresaId, string $numeroContrato, ?int $ignoreId = null): bool
    {
        $builder = $this->withDeleted()
            ->where('empresa_id', $empresaId)
            ->where('numero_contrato', trim($numeroContrato));

        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }
}
