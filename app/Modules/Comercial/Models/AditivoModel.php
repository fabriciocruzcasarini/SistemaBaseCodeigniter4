<?php

declare(strict_types=1);

namespace Modules\Comercial\Models;

use Modules\Comercial\Entities\Aditivo;
use App\Traits\AuditableTrait;
use CodeIgniter\Model;

/**
 * Model responsável pela persistência dos termos aditivos de contratos.
 */
class AditivoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'cliente_contrato_aditivos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Aditivo::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'contrato_id',
        'numero_aditivo',
        'tipo',
        'descricao',
        'data_assinatura',
        'nova_data_fim',
        'valor_mensal',
        'valor_global',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Lista todos os aditivos de um contrato em ordem cronológica.
     *
     * @param int $contratoId ID do contrato.
     *
     * @return list<Aditivo>
     */
    public function findByContrato(int $contratoId): array
    {
        return $this->where('contrato_id', $contratoId)
            ->orderBy('data_assinatura', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Verifica se já existe um aditivo com o mesmo número no contrato (incluindo lixeira).
     *
     * @param int      $contratoId    ID do contrato.
     * @param string   $numeroAditivo Número do aditivo.
     * @param int|null $ignoreId      ID a ignorar em operações de atualização.
     */
    public function existsNumeroNoContrato(int $contratoId, string $numeroAditivo, ?int $ignoreId = null): bool
    {
        $builder = $this->withDeleted()
            ->where('contrato_id', $contratoId)
            ->where('numero_aditivo', trim($numeroAditivo));

        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Calcula os totais acumulados de aditivos (valores e maior data final) para uma lista de contratos.
     * Evita consultas N+1 na listagem do Hub do Cliente.
     *
     * @param list<int> $contratoIds IDs dos contratos.
     *
     * @return array<int, array{total_aditivos: int, soma_valor_mensal: float, soma_valor_global: float, maior_nova_data_fim: string|null}>
     */
    public function getResumoPorContratos(array $contratoIds): array
    {
        if ($contratoIds === []) {
            return [];
        }

        $rows = $this->db->table($this->table)
            ->select('contrato_id')
            ->selectCount('id', 'total_aditivos')
            ->selectSum('valor_mensal', 'soma_valor_mensal')
            ->selectSum('valor_global', 'soma_valor_global')
            ->selectMax('nova_data_fim', 'maior_nova_data_fim')
            ->whereIn('contrato_id', $contratoIds)
            ->where('deleted_at', null)
            ->groupBy('contrato_id')
            ->get()
            ->getResultArray();

        $resumo = [];

        foreach ($rows as $row) {
            $cId = (int) $row['contrato_id'];
            $resumo[$cId] = [
                'total_aditivos'      => (int) ($row['total_aditivos'] ?? 0),
                'soma_valor_mensal'   => (float) ($row['soma_valor_mensal'] ?? 0.0),
                'soma_valor_global'   => (float) ($row['soma_valor_global'] ?? 0.0),
                'maior_nova_data_fim' => $row['maior_nova_data_fim'] ?: null,
            ];
        }

        return $resumo;
    }
}
