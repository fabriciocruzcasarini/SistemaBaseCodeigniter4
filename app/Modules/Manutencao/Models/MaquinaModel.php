<?php

declare(strict_types=1);

namespace Modules\Manutencao\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Manutencao\Entities\Maquina;

/**
 * Model responsável pela persistência das máquinas industriais.
 */
class MaquinaModel extends Model
{
    use AuditableTrait;

    protected $table            = 'manutencao_maquinas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Maquina::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'unidade_id',
        'codigo_patrimonio',
        'nome',
        'fabricante',
        'modelo',
        'numero_serie',
        'setor_linha',
        'criticidade',
        'status',
        'data_aquisicao',
        'observacoes',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Verifica duplicidade de código patrimonial na empresa (incluindo registros excluídos).
     */
    public function existsCodigoNaEmpresa(int $empresaId, string $codigoPatrimonio, ?int $ignoreId = null): bool
    {
        $builder = $this->withDeleted()
            ->where('empresa_id', $empresaId)
            ->where('codigo_patrimonio', strtoupper(trim($codigoPatrimonio)));

        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Retorna máquinas ativas (não inativas) da empresa ou unidade para selects.
     *
     * @return list<Maquina>
     */
    public function findAtivasByEmpresa(int $empresaId, ?int $unidadeId = null): array
    {
        $builder = $this->where('empresa_id', $empresaId)
            ->where('status !=', 'inativa');

        if ($unidadeId !== null) {
            $builder->where('unidade_id', $unidadeId);
        }

        return $builder
            ->orderBy('nome', 'ASC')
            ->findAll();
    }
}