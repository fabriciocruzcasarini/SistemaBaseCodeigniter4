<?php

declare(strict_types=1);

namespace Modules\Comercial\Models;

use Modules\Comercial\Entities\ContratoAnexo;
use App\Traits\AuditableTrait;
use CodeIgniter\Model;

/**
 * Model responsável pela persistência dos anexos de contratos e aditivos.
 */
class ContratoAnexoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'cliente_contrato_anexos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = ContratoAnexo::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'contrato_id',
        'aditivo_id',
        'titulo',
        'arquivo_path',
        'arquivo_nome_original',
        'arquivo_mime',
        'arquivo_tamanho',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Lista todos os anexos de um contrato (incluindo os vinculados a aditivos).
     *
     * @param int $contratoId ID do contrato.
     *
     * @return list<ContratoAnexo>
     */
    public function findByContrato(int $contratoId): array
    {
        return $this->where('contrato_id', $contratoId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Retorna a contagem total de anexos por contrato para exibição em listagens sem N+1.
     *
     * @param list<int> $contratoIds IDs dos contratos.
     *
     * @return array<int, int>
     */
    public function countPorContratos(array $contratoIds): array
    {
        if ($contratoIds === []) {
            return [];
        }

        $rows = $this->db->table($this->table)
            ->select('contrato_id')
            ->selectCount('id', 'total')
            ->whereIn('contrato_id', $contratoIds)
            ->where('deleted_at', null)
            ->groupBy('contrato_id')
            ->get()
            ->getResultArray();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['contrato_id']] = (int) $row['total'];
        }

        return $counts;
    }
}
