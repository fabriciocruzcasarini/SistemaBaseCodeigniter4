<?php

declare(strict_types=1);

namespace Modules\Empresa\Models;

use Modules\Empresa\Entities\Empresa;
use App\Traits\AuditableTrait;
use CodeIgniter\Model;

class EmpresaModel extends Model
{
    use AuditableTrait;

    protected $table            = 'empresas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Empresa::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'slug',
        'razao_social',
        'nome_fantasia',
        'cnpj',
        'inscricao_estadual',
        'inscricao_municipal',
        'email_principal',
        'telefone_principal',
        'whatsapp',
        'site',
        'logo_clara',
        'logo_escura',
        'favicon',
        'slogan',
        'sobre',
        'missao',
        'visao',
        'valores',
        'redes_sociais',
        'meta_description',
        'is_landing_principal',
        'ativo',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * @return list<Empresa>
     */
    public function findAtivas(): array
    {
        return $this->where('ativo', 1)
            ->orderBy('nome_fantasia', 'ASC')
            ->findAll();
    }

    public function findLandingPrincipal(): ?Empresa
    {
        /** @var Empresa|null $empresa */
        $empresa = $this->where('is_landing_principal', 1)
            ->where('ativo', 1)
            ->first();

        return $empresa;
    }
}
