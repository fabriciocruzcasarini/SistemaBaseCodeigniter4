<?php

declare(strict_types=1);

namespace Modules\Manutencao\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;
use Modules\Manutencao\Entities\Chamado;

/**
 * Model responsável pela persistência dos chamados (Ordens de Serviço) de manutenção.
 */
class ChamadoModel extends Model
{
    use AuditableTrait;

    protected $table            = 'manutencao_chamados';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = Chamado::class;
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'empresa_id',
        'unidade_id',
        'maquina_id',
        'protocolo',
        'tipo',
        'prioridade',
        'status',
        'maquina_parada',
        'titulo',
        'descricao_problema',
        'diagnostico',
        'solucao_aplicada',
        'solicitante_id',
        'tecnico_id',
        'aberto_em',
        'iniciado_em',
        'concluido_em',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Lista o histórico de chamados de uma máquina específica.
     *
     * @return list<Chamado>
     */
    public function findByMaquina(int $empresaId, int $maquinaId): array
    {
        return $this->where('empresa_id', $empresaId)
            ->where('maquina_id', $maquinaId)
            ->orderBy('aberto_em', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Conta quantos chamados ainda abertos/em andamento existem para uma máquina.
     */
    public function countEmAbertoByMaquina(int $empresaId, int $maquinaId, ?int $ignoreChamadoId = null): int
    {
        $builder = $this->where('empresa_id', $empresaId)
            ->where('maquina_id', $maquinaId)
            ->whereNotIn('status', Chamado::STATUS_ENCERRADOS);

        if ($ignoreChamadoId !== null) {
            $builder->where('id !=', $ignoreChamadoId);
        }

        return $builder->countAllResults();
    }

    /**
     * Retorna o último protocolo gerado no ano para a empresa (base para numeração sequencial).
     */
    public function findUltimoProtocoloNoAno(int $empresaId, int $ano): ?string
    {
        $prefixo = sprintf('OS-%d-', $ano);

        /** @var Chamado|null $ultimo */
        $ultimo = $this->withDeleted()
            ->select('protocolo')
            ->where('empresa_id', $empresaId)
            ->like('protocolo', $prefixo, 'after')
            ->orderBy('id', 'DESC')
            ->first();

        return $ultimo?->protocolo;
    }
}