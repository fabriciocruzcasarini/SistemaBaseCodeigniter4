<?php

declare(strict_types=1);

namespace Modules\Manutencao\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Manutencao\Entities\EstoqueSaldo;

/**
 * Model responsável pelos saldos de peças por unidade (filial/fábrica).
 */
class EstoqueSaldoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'manutencao_estoque_saldos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = EstoqueSaldo::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'unidade_id',
        'peca_id',
        'estoque_atual',
        'estoque_minimo',
        'localizacao',
        'ultimo_custo',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Busca o saldo de uma peça em uma unidade específica.
     */
    public function findByUnidadeAndPeca(int $empresaId, int $unidadeId, int $pecaId): ?EstoqueSaldo
    {
        /** @var EstoqueSaldo|null $saldo */
        $saldo = $this->where('empresa_id', $empresaId)
            ->where('unidade_id', $unidadeId)
            ->where('peca_id', $pecaId)
            ->first();

        return $saldo;
    }

    /**
     * Lista a distribuição de saldo de uma peça em todas as unidades da empresa.
     *
     * @return list<EstoqueSaldo>
     */
    public function findSaldosByPeca(int $empresaId, int $pecaId): array
    {
        return $this->select('manutencao_estoque_saldos.*, endereco_empresa.nome_unidade')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_estoque_saldos.unidade_id', 'inner')
            ->where('manutencao_estoque_saldos.empresa_id', $empresaId)
            ->where('manutencao_estoque_saldos.peca_id', $pecaId)
            ->orderBy('endereco_empresa.nome_unidade', 'ASC')
            ->findAll();
    }

    /**
     * Lista itens com saldo abaixo ou igual ao mínimo configurado (alerta de reposição).
     *
     * @return list<EstoqueSaldo>
     */
    public function findAbaixoDoMinimo(int $empresaId, ?int $unidadeId = null): array
    {
        $builder = $this->select(
            'manutencao_estoque_saldos.*, manutencao_pecas.codigo_sku, manutencao_pecas.nome AS peca_nome, manutencao_pecas.unidade_medida, endereco_empresa.nome_unidade'
        )
            ->join('manutencao_pecas', 'manutencao_pecas.id = manutencao_estoque_saldos.peca_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_estoque_saldos.unidade_id', 'inner')
            ->where('manutencao_estoque_saldos.empresa_id', $empresaId)
            ->where('manutencao_estoque_saldos.estoque_minimo >', 0)
            ->where('manutencao_estoque_saldos.estoque_atual <= manutencao_estoque_saldos.estoque_minimo', null, false);

        if ($unidadeId !== null) {
            $builder->where('manutencao_estoque_saldos.unidade_id', $unidadeId);
        }

        return $builder
            ->orderBy('endereco_empresa.nome_unidade', 'ASC')
            ->orderBy('manutencao_pecas.nome', 'ASC')
            ->findAll();
    }
}