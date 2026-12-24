<?php

declare(strict_types=1);

namespace Modules\Manutencao\Services;

use App\Models\UserModel;
use App\Services\Company\TenantService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use CodeIgniter\Pager\Pager;
use DomainException;
use Modules\Manutencao\Entities\Chamado;
use Modules\Manutencao\Entities\ChamadoHistorico;
use Modules\Manutencao\Entities\EstoqueMovimentacao;
use Modules\Manutencao\Entities\EstoqueSaldo;
use Modules\Manutencao\Entities\Maquina;
use Modules\Manutencao\Models\ChamadoHistoricoModel;
use Modules\Manutencao\Models\ChamadoModel;
use Modules\Manutencao\Models\EstoqueMovimentacaoModel;
use Modules\Manutencao\Models\MaquinaModel;

/**
 * Serviço de regras de negócio para Ordens de Serviço (Chamados de Manutenção).
 */
class ChamadoService
{
    private ChamadoModel $chamadoModel;
    private ChamadoHistoricoModel $historicoModel;
    private MaquinaModel $maquinaModel;
    private EstoqueMovimentacaoModel $movimentacaoModel;
    private EstoqueService $estoqueService;
    private UserModel $userModel;
    private TenantService $tenantService;
    private BaseConnection $db;

    public function __construct(
        ?ChamadoModel $chamadoModel = null,
        ?ChamadoHistoricoModel $historicoModel = null,
        ?MaquinaModel $maquinaModel = null,
        ?EstoqueMovimentacaoModel $movimentacaoModel = null,
        ?EstoqueService $estoqueService = null,
        ?UserModel $userModel = null,
        ?TenantService $tenantService = null,
        ?BaseConnection $db = null
    ) {
        $this->chamadoModel      = $chamadoModel ?? new ChamadoModel();
        $this->historicoModel    = $historicoModel ?? new ChamadoHistoricoModel();
        $this->maquinaModel      = $maquinaModel ?? new MaquinaModel();
        $this->movimentacaoModel = $movimentacaoModel ?? new EstoqueMovimentacaoModel();
        $this->estoqueService    = $estoqueService ?? new EstoqueService();
        $this->userModel         = $userModel ?? new UserModel();
        $this->tenantService     = $tenantService ?? new TenantService();
        $this->db                = $db ?? db_connect();
    }

    /**
     * Lista chamados paginados com filtros e isolamento multi-empresa.
     *
     * @param array{
     *     q?: string|null,
     *     empresa_id?: int|null,
     *     unidade_id?: int|null,
     *     maquina_id?: int|null,
     *     status?: string|null,
     *     prioridade?: string|null,
     *     tipo?: string|null,
     *     tecnico_id?: int|null
     * } $filters
     *
     * @return array{chamados: list<Chamado>, pager: Pager}
     */
    public function paginate(array $filters = [], int $perPage = 15): array
    {
        $builder = $this->chamadoModel
            ->select(
                'manutencao_chamados.*, '
                . 'manutencao_maquinas.codigo_patrimonio, manutencao_maquinas.nome AS maquina_nome, '
                . 'endereco_empresa.nome_unidade, empresas.nome_fantasia AS empresa_nome, '
                . 'u_sol.username AS solicitante_username, u_tec.username AS tecnico_username'
            )
            ->join('manutencao_maquinas', 'manutencao_maquinas.id = manutencao_chamados.maquina_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_chamados.unidade_id', 'inner')
            ->join('empresas', 'empresas.id = manutencao_chamados.empresa_id', 'inner')
            ->join('users u_sol', 'u_sol.id = manutencao_chamados.solicitante_id', 'left')
            ->join('users u_tec', 'u_tec.id = manutencao_chamados.tecnico_id', 'left');

        if (! $this->tenantService->isGlobalAdmin()) {
            $builder->where('manutencao_chamados.empresa_id', $this->tenantService->currentEmpresaId() ?? 0);
        } elseif (! empty($filters['empresa_id']) && (int) $filters['empresa_id'] > 0) {
            $builder->where('manutencao_chamados.empresa_id', (int) $filters['empresa_id']);
        }

        if (! empty($filters['unidade_id']) && (int) $filters['unidade_id'] > 0) {
            $builder->where('manutencao_chamados.unidade_id', (int) $filters['unidade_id']);
        }

        if (! empty($filters['maquina_id']) && (int) $filters['maquina_id'] > 0) {
            $builder->where('manutencao_chamados.maquina_id', (int) $filters['maquina_id']);
        }

        if (! empty($filters['tecnico_id']) && (int) $filters['tecnico_id'] > 0) {
            $builder->where('manutencao_chamados.tecnico_id', (int) $filters['tecnico_id']);
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && array_key_exists($status, Chamado::STATUS_LABELS)) {
            $builder->where('manutencao_chamados.status', $status);
        }

        $prioridade = trim((string) ($filters['prioridade'] ?? ''));
        if ($prioridade !== '' && array_key_exists($prioridade, Chamado::PRIORIDADE_LABELS)) {
            $builder->where('manutencao_chamados.prioridade', $prioridade);
        }

        $tipo = trim((string) ($filters['tipo'] ?? ''));
        if ($tipo !== '' && array_key_exists($tipo, Chamado::TIPO_LABELS)) {
            $builder->where('manutencao_chamados.tipo', $tipo);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('manutencao_chamados.protocolo', $search)
                ->orLike('manutencao_chamados.titulo', $search)
                ->orLike('manutencao_maquinas.codigo_patrimonio', $search)
                ->orLike('manutencao_maquinas.nome', $search)
                ->groupEnd();
        }

        return [
            'chamados' => $builder
                ->orderBy('manutencao_chamados.aberto_em', 'DESC')
                ->orderBy('manutencao_chamados.id', 'DESC')
                ->paginate($perPage),
            'pager' => $this->chamadoModel->pager,
        ];
    }

    /**
     * Busca um chamado por ID validando permissão de acesso do tenant.
     */
    public function findForCurrentUser(int $id): ?Chamado
    {
        /** @var Chamado|null $chamado */
        $chamado = $this->chamadoModel
            ->select(
                'manutencao_chamados.*, '
                . 'manutencao_maquinas.codigo_patrimonio, manutencao_maquinas.nome AS maquina_nome, manutencao_maquinas.setor_linha AS maquina_setor, manutencao_maquinas.status AS maquina_status, '
                . 'endereco_empresa.nome_unidade, empresas.nome_fantasia AS empresa_nome, '
                . 'u_sol.username AS solicitante_username, u_tec.username AS tecnico_username'
            )
            ->join('manutencao_maquinas', 'manutencao_maquinas.id = manutencao_chamados.maquina_id', 'inner')
            ->join('endereco_empresa', 'endereco_empresa.id = manutencao_chamados.unidade_id', 'inner')
            ->join('empresas', 'empresas.id = manutencao_chamados.empresa_id', 'inner')
            ->join('users u_sol', 'u_sol.id = manutencao_chamados.solicitante_id', 'left')
            ->join('users u_tec', 'u_tec.id = manutencao_chamados.tecnico_id', 'left')
            ->find($id);

        if ($chamado === null) {
            return null;
        }

        $this->tenantService->assertCanAccessEmpresa($chamado->empresa_id);

        return $chamado;
    }

    /**
     * Retorna todos os dados do Hub do Chamado (OS, linha do tempo e peças consumidas/devolvidas).
     *
     * @return array{
     *     chamado: Chamado,
     *     historico: list<ChamadoHistorico>,
     *     movimentacoes_pecas: list<EstoqueMovimentacao>
     * }|null
     */
    public function getDetalhesCompletos(int $id): ?array
    {
        $chamado = $this->findForCurrentUser($id);

        if ($chamado === null) {
            return null;
        }

        return [
            'chamado'             => $chamado,
            'historico'           => $this->historicoModel->findByChamado($chamado->empresa_id, $id),
            'movimentacoes_pecas' => $this->movimentacaoModel->findByChamado($chamado->empresa_id, $id),
        ];
    }

    /**
     * Lista usuários elegíveis como técnicos dentro da empresa do contexto.
     *
     * @return list<\App\Entities\User>
     */
    public function listTecnicosByEmpresa(int $empresaId): array
    {
        $this->tenantService->assertCanAccessEmpresa($empresaId);

        return $this->userModel
            ->where('active', 1)
            ->groupStart()
                ->where('empresa_id', $empresaId)
                ->orWhere('empresa_id IS NULL', null, false)
            ->groupEnd()
            ->orderBy('username', 'ASC')
            ->findAll();
    }

    /**
     * Abre um novo chamado de manutenção herdando empresa e unidade da máquina selecionada.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Chamado
    {
        $maquinaId = (int) ($data['maquina_id'] ?? 0);

        /** @var Maquina|null $maquina */
        $maquina = $this->maquinaModel->find($maquinaId);

        if ($maquina === null) {
            throw new DomainException('Máquina selecionada não encontrada.');
        }

        $this->tenantService->assertCanAccessEmpresa($maquina->empresa_id);

        if ($maquina->status === 'inativa') {
            throw new DomainException('Não é possível abrir chamado para uma máquina inativa.');
        }

        $tipo = (string) ($data['tipo'] ?? 'corretiva');
        if (! array_key_exists($tipo, Chamado::TIPO_LABELS)) {
            $tipo = 'corretiva';
        }

        $prioridade = (string) ($data['prioridade'] ?? 'media');
        if (! array_key_exists($prioridade, Chamado::PRIORIDADE_LABELS)) {
            $prioridade = 'media';
        }

        $maquinaParada = ! empty($data['maquina_parada']) ? 1 : 0;
        $tecnicoId     = ! empty($data['tecnico_id']) ? (int) $data['tecnico_id'] : null;
        $now           = Time::now()->toDateTimeString();

        $this->db->transException(true)->transStart();

        $protocolo = $this->gerarProximoProtocolo($maquina->empresa_id);

        $chamado = new Chamado([
            'empresa_id'         => $maquina->empresa_id,
            'unidade_id'         => $maquina->unidade_id,
            'maquina_id'         => (int) $maquina->id,
            'protocolo'          => $protocolo,
            'tipo'               => $tipo,
            'prioridade'         => $prioridade,
            'status'             => 'aberto',
            'maquina_parada'     => $maquinaParada,
            'titulo'             => trim((string) ($data['titulo'] ?? '')),
            'descricao_problema' => trim((string) ($data['descricao_problema'] ?? '')),
            'solicitante_id'     => $this->tenantService->currentUser()?->id,
            'tecnico_id'         => $tecnicoId,
            'aberto_em'          => $now,
        ]);

        $this->chamadoModel->insert($chamado);
        $chamadoId = (int) $this->chamadoModel->getInsertID();

        $this->registrarHistorico(
            $maquina->empresa_id,
            $chamadoId,
            null,
            'aberto',
            'Chamado aberto no sistema.'
        );

        // Se o solicitante indicou máquina parada, atualiza o status da máquina imediatamente
        if ($maquinaParada === 1 && $maquina->status !== 'parada') {
            $maquina->status = 'parada';
            $this->maquinaModel->save($maquina);
        }

        $this->db->transComplete();

        /** @var Chamado $created */
        $created = $this->findForCurrentUser($chamadoId);

        return $created;
    }

    /**
     * Atualiza dados cadastrais/operacionais de um chamado que ainda não foi encerrado.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): Chamado
    {
        $chamado = $this->findForCurrentUser($id);

        if ($chamado === null) {
            throw new DomainException('Chamado não encontrado.');
        }

        if ($chamado->isEncerrado()) {
            throw new DomainException('Chamados concluídos ou cancelados não podem ser editados.');
        }

        $tipo = (string) ($data['tipo'] ?? $chamado->tipo);
        if (! array_key_exists($tipo, Chamado::TIPO_LABELS)) {
            $tipo = (string) $chamado->tipo;
        }

        $prioridade = (string) ($data['prioridade'] ?? $chamado->prioridade);
        if (! array_key_exists($prioridade, Chamado::PRIORIDADE_LABELS)) {
            $prioridade = (string) $chamado->prioridade;
        }

        $chamado->fill([
            'tipo'               => $tipo,
            'prioridade'         => $prioridade,
            'maquina_parada'     => ! empty($data['maquina_parada']) ? 1 : 0,
            'titulo'             => trim((string) ($data['titulo'] ?? $chamado->titulo)),
            'descricao_problema' => trim((string) ($data['descricao_problema'] ?? $chamado->descricao_problema)),
            'diagnostico'        => $this->nullIfEmpty($data['diagnostico'] ?? $chamado->diagnostico),
            'solucao_aplicada'   => $this->nullIfEmpty($data['solucao_aplicada'] ?? $chamado->solucao_aplicada),
            'tecnico_id'         => ! empty($data['tecnico_id']) ? (int) $data['tecnico_id'] : null,
        ]);

        $this->chamadoModel->save($chamado);

        /** @var Chamado $updated */
        $updated = $this->findForCurrentUser($id);

        return $updated;
    }

    /**
     * Avança ou altera o status do chamado, registra na linha do tempo e sincroniza o status da máquina.
     *
     * @param array<string, mixed> $data
     */
    public function atualizarStatus(int $id, array $data): Chamado
    {
        $chamado = $this->findForCurrentUser($id);

        if ($chamado === null) {
            throw new DomainException('Chamado não encontrado.');
        }

        if ($chamado->isEncerrado()) {
            throw new DomainException('Este chamado já está encerrado e não pode ter o status alterado.');
        }

        $novoStatus = trim((string) ($data['status'] ?? ''));

        if (! array_key_exists($novoStatus, Chamado::STATUS_LABELS)) {
            throw new DomainException('Status de chamado inválido.');
        }

        $statusAnterior  = (string) $chamado->status;
        $comentario      = $this->nullIfEmpty($data['comentario'] ?? null);
        $diagnostico     = array_key_exists('diagnostico', $data) ? $this->nullIfEmpty($data['diagnostico']) : $chamado->diagnostico;
        $solucaoAplicada = array_key_exists('solucao_aplicada', $data) ? $this->nullIfEmpty($data['solucao_aplicada']) : $chamado->solucao_aplicada;

        if ($novoStatus === 'concluido' && $solucaoAplicada === null) {
            throw new DomainException('Informe a solução aplicada para concluir o chamado.');
        }

        $now = Time::now()->toDateTimeString();

        $this->db->transException(true)->transStart();

        $chamado->status           = $novoStatus;
        $chamado->diagnostico      = $diagnostico;
        $chamado->solucao_aplicada = $solucaoAplicada;

        if (array_key_exists('tecnico_id', $data)) {
            $chamado->tecnico_id = ! empty($data['tecnico_id']) ? (int) $data['tecnico_id'] : null;
        }

        if ($novoStatus === 'em_execucao' && $chamado->iniciado_em === null) {
            $chamado->iniciado_em = $now;
        }

        if ($novoStatus === 'concluido') {
            $chamado->concluido_em = $now;
        }

        $this->chamadoModel->save($chamado);

        $this->registrarHistorico(
            $chamado->empresa_id,
            $id,
            $statusAnterior,
            $novoStatus,
            $comentario ?? sprintf('Status alterado para "%s".', Chamado::STATUS_LABELS[$novoStatus])
        );

        $this->sincronizarStatusMaquina($chamado, $novoStatus);

        $this->db->transComplete();

        /** @var Chamado $updated */
        $updated = $this->findForCurrentUser($id);

        return $updated;
    }

    /**
     * Baixa uma peça do estoque (por padrão da mesma unidade da máquina) vinculando-a ao chamado.
     *
     * @param array<string, mixed> $data
     */
    public function consumirPeca(int $chamadoId, array $data): EstoqueMovimentacao
    {
        $chamado = $this->findForCurrentUser($chamadoId);

        if ($chamado === null) {
            throw new DomainException('Chamado não encontrado.');
        }

        if ($chamado->isEncerrado()) {
            throw new DomainException('Não é possível lançar peças em um chamado já encerrado.');
        }

        $unidadeId = ! empty($data['unidade_id']) ? (int) $data['unidade_id'] : $chamado->unidade_id;

        $this->db->transException(true)->transStart();

        $mov = $this->estoqueService->registrarSaida([
            'empresa_id'    => $chamado->empresa_id,
            'unidade_id'    => $unidadeId,
            'peca_id'       => (int) ($data['peca_id'] ?? 0),
            'chamado_id'    => $chamadoId,
            'quantidade'    => $data['quantidade'] ?? null,
            'motivo'        => 'consumo_chamado',
            'documento_ref' => $chamado->protocolo,
            'observacao'    => $data['observacao'] ?? null,
        ]);

        $this->registrarHistorico(
            $chamado->empresa_id,
            $chamadoId,
            (string) $chamado->status,
            (string) $chamado->status,
            sprintf(
                'Peça baixada do estoque (Qtd: %s).',
                EstoqueSaldo::formatarQuantidade((float) $mov->quantidade)
            )
        );

        $this->db->transComplete();

        return $mov;
    }

    /**
     * Devolve ao almoxarifado da unidade original uma peça que foi baixada para este chamado.
     */
    public function devolverPeca(
        int $chamadoId,
        int $movimentacaoSaidaId,
        mixed $quantidade,
        ?string $observacao = null
    ): EstoqueMovimentacao {
        $chamado = $this->findForCurrentUser($chamadoId);

        if ($chamado === null) {
            throw new DomainException('Chamado não encontrado.');
        }

        if ($chamado->isEncerrado()) {
            throw new DomainException('Não é possível devolver peças de um chamado já encerrado.');
        }

        /** @var EstoqueMovimentacao|null $movOriginal */
        $movOriginal = $this->movimentacaoModel->find($movimentacaoSaidaId);

        if (
            $movOriginal === null
            || $movOriginal->chamado_id !== $chamadoId
            || $movOriginal->tipo !== 'saida'
            || $movOriginal->motivo !== 'consumo_chamado'
        ) {
            throw new DomainException('Movimentação de consumo não encontrada para este chamado.');
        }

        $this->db->transException(true)->transStart();

        $movDevolucao = $this->estoqueService->registrarEntrada([
            'empresa_id'     => $chamado->empresa_id,
            'unidade_id'     => $movOriginal->unidade_id,
            'peca_id'        => $movOriginal->peca_id,
            'chamado_id'     => $chamadoId,
            'quantidade'     => $quantidade,
            'custo_unitario' => $movOriginal->custo_unitario,
            'motivo'         => 'devolucao_chamado',
            'documento_ref'  => $chamado->protocolo,
            'observacao'     => $observacao ?? 'Devolução de sobra de peça do chamado.',
        ]);

        $this->registrarHistorico(
            $chamado->empresa_id,
            $chamadoId,
            (string) $chamado->status,
            (string) $chamado->status,
            sprintf(
                'Peça devolvida ao estoque da unidade (Qtd: %s).',
                EstoqueSaldo::formatarQuantidade((float) $movDevolucao->quantidade)
            )
        );

        $this->db->transComplete();

        return $movDevolucao;
    }

    /**
     * Gera o próximo número sequencial anual do protocolo por empresa (ex.: OS-2026-0001).
     */
    private function gerarProximoProtocolo(int $empresaId): string
    {
        $ano    = (int) date('Y');
        $ultimo = $this->chamadoModel->findUltimoProtocoloNoAno($empresaId, $ano);
        $seq    = 1;

        if ($ultimo !== null && preg_match('/OS-\d{4}-(\d+)$/', $ultimo, $matches) === 1) {
            $seq = ((int) $matches[1]) + 1;
        }

        return sprintf('OS-%d-%04d', $ano, $seq);
    }

    /**
     * Insere um evento na linha do tempo do chamado.
     */
    private function registrarHistorico(
        int $empresaId,
        int $chamadoId,
        ?string $statusAnterior,
        string $statusNovo,
        ?string $comentario
    ): void {
        $historico = new ChamadoHistorico([
            'empresa_id'      => $empresaId,
            'chamado_id'      => $chamadoId,
            'status_anterior' => $statusAnterior,
            'status_novo'     => $statusNovo,
            'comentario'      => $comentario,
        ]);

        $this->historicoModel->insert($historico);
    }

    /**
     * Atualiza o status da máquina conforme o avanço ou encerramento do chamado.
     */
    private function sincronizarStatusMaquina(Chamado $chamado, string $novoStatus): void
    {
        /** @var Maquina|null $maquina */
        $maquina = $this->maquinaModel->find($chamado->maquina_id);

        if ($maquina === null || $maquina->status === 'inativa') {
            return;
        }

        if ($novoStatus === 'em_execucao' && $maquina->status === 'operacional') {
            $maquina->status = 'em_manutencao';
            $this->maquinaModel->save($maquina);

            return;
        }

        if (in_array($novoStatus, Chamado::STATUS_ENCERRADOS, true) && $maquina->isIndisponivel()) {
            $outrosAbertos = $this->chamadoModel->countEmAbertoByMaquina(
                $chamado->empresa_id,
                $chamado->maquina_id,
                (int) $chamado->id
            );

            if ($outrosAbertos === 0) {
                $maquina->status = 'operacional';
                $this->maquinaModel->save($maquina);
            }
        }
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
