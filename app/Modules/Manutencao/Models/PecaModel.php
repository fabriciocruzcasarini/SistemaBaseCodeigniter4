<?php

declare(strict_types=1);

namespace Modules\Manutencao\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Manutencao\Entities\Peca;

/**
 * Model responsável pelo catálogo corporativo de peças de manutenção.
 */
class PecaModel extends Model
{
    use AuditableTrait;

    protected $table            = 'manutencao_pecas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Peca::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'codigo_sku',
        'nome',
        'descricao',
        'categoria',
        'unidade_medida',
        'ativo',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Verifica se o SKU já existe na empresa (incluindo registros na lixeira).
     */
    public function existsSkuNaEmpresa(int $empresaId, string $codigoSku, ?int $ignoreId = null): bool
    {
        $builder = $this->withDeleted()
            ->where('empresa_id', $empresaId)
            ->where('codigo_sku', strtoupper(trim($codigoSku)));

        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Retorna todas as peças ativas da empresa ordenadas por nome (para selects de movimentação).
     *
     * @return list<Peca>
     */
    public function findAtivasByEmpresa(int $empresaId): array
    {
        return $this->where('empresa_id', $empresaId)
            ->where('ativo', 1)
            ->orderBy('nome', 'ASC')
            ->findAll();
    }
}