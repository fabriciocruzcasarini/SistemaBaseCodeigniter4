<?php

declare(strict_types=1);

namespace Modules\Comercial\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Comercial\Entities\Orcamento;

/**
 * Model responsável pela persistência dos orçamentos comerciais.
 */
class OrcamentoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'comercial_orcamentos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Orcamento::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'unidade_id',
        'cliente_id',
        'contato_id',
        'vendedor_id',
        'numero_orcamento',
        'revisao',
        'titulo',
        'data_emissao',
        'data_validade',
        'cliente_nome',
        'cliente_documento',
        'cliente_email',
        'cliente_telefone',
        'contato_nome',
        'subtotal_itens',
        'desconto_tipo',
        'desconto_valor',
        'acrescimo_frete',
        'valor_total',
        'condicao_pagamento',
        'prazo_entrega',
        'observacoes_cliente',
        'observacoes_internas',
        'status',
        'contrato_gerado_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Verifica se o número de orçamento já foi utilizado na empresa (incluindo registros na lixeira).
     *
     * @param int      $empresaId       ID da empresa (tenant).
     * @param string   $numeroOrcamento Número do orçamento.
     * @param int|null $ignoreId        ID a ignorar em operações de edição.
     */
    public function existsNumeroNaEmpresa(int $empresaId, string $numeroOrcamento, ?int $ignoreId = null): bool
    {
        $builder = $this->withDeleted()
            ->where('empresa_id', $empresaId)
            ->where('numero_orcamento', strtoupper(trim($numeroOrcamento)));

        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Lista todos os orçamentos vinculados a um cliente específico (usado no Hub do Cliente).
     *
     * @param int $empresaId ID da empresa (tenant).
     * @param int $clienteId ID do cliente.
     *
     * @return list<Orcamento>
     */
    public function findByCliente(int $empresaId, int $clienteId): array
    {
        return $this->select('comercial_orcamentos.*, users.username AS vendedor_username')
            ->join('users', 'users.id = comercial_orcamentos.vendedor_id', 'left')
            ->where('comercial_orcamentos.empresa_id', $empresaId)
            ->where('comercial_orcamentos.cliente_id', $clienteId)
            ->orderBy('comercial_orcamentos.data_emissao', 'DESC')
            ->orderBy('comercial_orcamentos.id', 'DESC')
            ->findAll();
    }

    /**
     * Retorna o maior número sequencial já gerado no padrão `ORC-YYYY-XXXX` na empresa/ano.
     * Considera registros excluídos via soft delete para não colidir com a chave UNIQUE.
     */
    public function getMaiorSequencialNoAno(int $empresaId, int $ano): int
    {
        $prefixo = sprintf('ORC-%04d-', $ano);

        $rows = $this->db->table($this->table)
            ->select('numero_orcamento')
            ->where('empresa_id', $empresaId)
            ->like('numero_orcamento', $prefixo, 'after')
            ->get()
            ->getResultArray();

        $maior = 0;

        foreach ($rows as $row) {
            $numero = (string) ($row['numero_orcamento'] ?? '');
            $sufixo = substr($numero, strlen($prefixo));

            if (ctype_digit($sufixo)) {
                $valor = (int) $sufixo;
                if ($valor > $maior) {
                    $maior = $valor;
                }
            }
        }

        return $maior;
    }
}