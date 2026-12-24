<?php

declare(strict_types=1);

namespace Modules\Empresa\Models;

use Modules\Empresa\Entities\EnderecoEmpresa;
use App\Traits\AuditableTrait;
use CodeIgniter\Model;

class EnderecoEmpresaModel extends Model
{
    use AuditableTrait;

    protected $table            = 'endereco_empresa';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = EnderecoEmpresa::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'nome_unidade',
        'tipo',
        'cnpj',
        'inscricao_estadual',
        'cep',
        'logradouro',
        'numero',
        'complemento',
        'bairro',
        'cidade',
        'uf',
        'telefone',
        'whatsapp',
        'email',
        'horario_funcionamento',
        'mapa_url',
        'is_principal',
        'ativo',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * @return list<EnderecoEmpresa>
     */
    public function findByEmpresa(int $empresaId, bool $somenteAtivos = false): array
    {
        $builder = $this->where('empresa_id', $empresaId);

        if ($somenteAtivos) {
            $builder->where('ativo', 1);
        }

        return $builder
            ->orderBy('is_principal', 'DESC')
            ->orderBy('nome_unidade', 'ASC')
            ->findAll();
    }

    public function findPrincipalByEmpresa(int $empresaId): ?EnderecoEmpresa
    {
        /** @var EnderecoEmpresa|null $unidade */
        $unidade = $this->where('empresa_id', $empresaId)
            ->where('ativo', 1)
            ->orderBy('is_principal', 'DESC')
            ->orderBy('id', 'ASC')
            ->first();

        return $unidade;
    }
}
