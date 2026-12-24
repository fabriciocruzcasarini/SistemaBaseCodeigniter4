<?php

declare(strict_types=1);

namespace Modules\Manutencao\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Manutencao\Entities\ChamadoHistorico;

/**
 * Model responsável pela linha do tempo de eventos dos chamados.
 */
class ChamadoHistoricoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'manutencao_chamado_historico';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = ChamadoHistorico::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'chamado_id',
        'status_anterior',
        'status_novo',
        'comentario',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Lista a linha do tempo de um chamado com o nome do usuário responsável pelo evento.
     *
     * @return list<ChamadoHistorico>
     */
    public function findByChamado(int $empresaId, int $chamadoId): array
    {
        return $this->select('manutencao_chamado_historico.*, users.username AS autor_username')
            ->join('users', 'users.id = manutencao_chamado_historico.created_by', 'left')
            ->where('manutencao_chamado_historico.empresa_id', $empresaId)
            ->where('manutencao_chamado_historico.chamado_id', $chamadoId)
            ->orderBy('manutencao_chamado_historico.created_at', 'DESC')
            ->orderBy('manutencao_chamado_historico.id', 'DESC')
            ->findAll();
    }
}