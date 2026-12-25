<?php

declare(strict_types=1);

namespace Modules\Comercial\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Comercial\Entities\OrcamentoItem;

/**
 * Model responsável pela persistência dos itens de cada orçamento comercial.
 */
class OrcamentoItemModel extends Model
{
    use AuditableTrait;

    protected $table            = 'comercial_orcamento_itens';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = OrcamentoItem::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'orcamento_id',
        'produto_id',
        'codigo_produto',
        'nome_produto',
        'descricao_complementar',
        'unidade_medida',
        'quantidade',
        'valor_unitario',
        'desconto_tipo',
        'desconto_valor',
        'valor_total_item',
        'ordem',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Lista os itens de um orçamento respeitando a ordem definida na proposta.
     *
     * @param int $empresaId   ID da empresa (tenant).
     * @param int $orcamentoId ID do orçamento.
     *
     * @return list<OrcamentoItem>
     */
    public function findByOrcamento(int $empresaId, int $orcamentoId): array
    {
        return $this->where('empresa_id', $empresaId)
            ->where('orcamento_id', $orcamentoId)
            ->orderBy('ordem', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Remove fisicamente os itens anteriores durante a regravação transacional de um rascunho/edição,
     * evitando acúmulo de registros órfãos na lixeira a cada salvamento.
     */
    public function purgeByOrcamento(int $empresaId, int $orcamentoId): void
    {
        $this->db->table($this->table)
            ->where('empresa_id', $empresaId)
            ->where('orcamento_id', $orcamentoId)
            ->delete();
    }
}