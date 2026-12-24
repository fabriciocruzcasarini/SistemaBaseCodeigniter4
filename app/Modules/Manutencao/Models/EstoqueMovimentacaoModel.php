<?php

declare(strict_types=1);

namespace Modules\Manutencao\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Manutencao\Entities\EstoqueMovimentacao;

/**
 * Model responsável pelo Kardex (extrato imutável de entradas, saídas e transferências por unidade).
 */
class EstoqueMovimentacaoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'manutencao_estoque_movimentacoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = EstoqueMovimentacao::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'unidade_id',
        'unidade_destino_id',
        'peca_id',
        'chamado_id',
        'tipo',
        'motivo',
        'quantidade',
        'saldo_anterior',
        'saldo_posterior',
        'custo_unitario',
        'documento_ref',
        'observacao',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Lista todas as movimentações de peças vinculadas a um chamado (consumos e devoluções).
     *
     * @return list<EstoqueMovimentacao>
     */
    public function findByChamado(int $empresaId, int $chamadoId): array
    {
        return $this->select(
            'manutencao_estoque_movimentacoes.*, manutencao_pecas.codigo_sku, manutencao_pecas.nome AS peca_nome, manutencao_pecas.unidade_medida, endereco_empresa.nome_unidade, users.username AS autor_username'
        )
            ->join('manutencao_pecas', 'manutencao_pecas.id = manutencao_estoque_movimentacoes.peca_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_estoque_movimentacoes.unidade_id', 'inner')
            ->join('users', 'users.id = manutencao_estoque_movimentacoes.created_by', 'left')
            ->where('manutencao_estoque_movimentacoes.empresa_id', $empresaId)
            ->where('manutencao_estoque_movimentacoes.chamado_id', $chamadoId)
            ->orderBy('manutencao_estoque_movimentacoes.created_at', 'DESC')
            ->orderBy('manutencao_estoque_movimentacoes.id', 'DESC')
            ->findAll();
    }
}