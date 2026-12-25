<?php

declare(strict_types=1);

namespace Modules\Comercial\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Comercial\Entities\Produto;

/**
 * Model responsável pela persistência do catálogo comercial de produtos e serviços.
 */
class ProdutoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'comercial_produtos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Produto::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'codigo',
        'nome',
        'tipo',
        'categoria',
        'descricao',
        'imagem',
        'unidade_medida',
        'preco_custo',
        'preco_venda',
        'ncm',
        'codigo_servico',
        'ativo',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Verifica se o código comercial já está em uso na empresa (incluindo registros excluídos).
     *
     * @param int      $empresaId ID da empresa (tenant).
     * @param string   $codigo    Código comercial do produto/serviço.
     * @param int|null $ignoreId  ID a ignorar em operações de atualização.
     */
    public function existsCodigoNaEmpresa(int $empresaId, string $codigo, ?int $ignoreId = null): bool
    {
        $builder = $this->withDeleted()
            ->where('empresa_id', $empresaId)
            ->where('codigo', strtoupper(trim($codigo)));

        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Retorna todos os produtos/serviços ativos da empresa ordenados por nome (ideal para orçamentos).
     *
     * @param int $empresaId ID da empresa (tenant).
     *
     * @return list<Produto>
     */
    public function findAtivosByEmpresa(int $empresaId): array
    {
        return $this->where('empresa_id', $empresaId)
            ->where('ativo', 1)
            ->orderBy('nome', 'ASC')
            ->findAll();
    }

    /**
     * Lista categorias distintas já cadastradas para facilitar filtros e autocomplete.
     *
     * @param int|null $empresaId Filtra por empresa quando informado.
     *
     * @return list<string>
     */
    public function listCategorias(?int $empresaId = null): array
    {
        $builder = $this->builder()
            ->select('categoria')
            ->distinct()
            ->where('deleted_at IS NULL')
            ->where('categoria IS NOT NULL')
            ->where('categoria !=', '');

        if ($empresaId !== null && $empresaId > 0) {
            $builder->where('empresa_id', $empresaId);
        }

        $rows = $builder->orderBy('categoria', 'ASC')->get()->getResultArray();

        return array_values(array_map(static fn (array $row): string => (string) $row['categoria'], $rows));
    }
}