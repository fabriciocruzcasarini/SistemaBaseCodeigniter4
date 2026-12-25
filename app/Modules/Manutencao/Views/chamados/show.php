<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.chamados.index')) ?>">Chamados</a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= esc($chamado->protocolo) ?></li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= esc(session('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<?php if (session('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<div class="card card-outline card-primary mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="card-title mb-0">
                <code><?= esc($chamado->protocolo) ?></code> — <?= esc($chamado->titulo) ?>
            </h3>
            <span class="badge <?= esc($chamado->getStatusBadgeClass(), 'attr') ?> ms-2"><?= esc($chamado->getStatusLabel()) ?></span>
            <span class="badge <?= esc($chamado->getPrioridadeBadgeClass(), 'attr') ?> ms-1"><?= esc($chamado->getPrioridadeLabel()) ?></span>
            <?php if ($chamado->maquina_parada): ?>
                <span class="badge text-bg-danger ms-1">Máquina Parada</span>
            <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
            <?php if (auth()->user()?->can('chamados.edit') && ! $chamado->isEncerrado()): ?>
                <a href="<?= site_url(route_to('admin.manutencao.chamados.edit', $chamado->id)) ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Editar Dados
                </a>
            <?php endif; ?>
		<a href="<?= site_url(route_to('admin.manutencao.chamados.imprimir', $chamado->id)) ?>"
   target="_blank"
   class="btn btn-outline-dark btn-sm">
    <i class="bi bi-printer me-1"></i> Imprimir OS
</a>
            <a href="<?= site_url(route_to('admin.manutencao.chamados.index')) ?>" class="btn btn-outline-secondary btn-sm">Voltar</a>
        </div>

    </div>

    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Máquina</div>
                <div class="fw-semibold">
                    <a href="<?= site_url(route_to('admin.manutencao.maquinas.show', $chamado->maquina_id)) ?>" class="text-decoration-none">
                        <code><?= esc($chamado->codigo_patrimonio ?? '') ?></code> — <?= esc($chamado->maquina_nome ?? '') ?>
                    </a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Unidade / Setor</div>
                <div class="fw-semibold">
                    <?= esc($chamado->nome_unidade ?? '—') ?>
                    <?php if (! empty($chamado->maquina_setor)): ?>
                        <small class="text-muted d-block"><?= esc($chamado->maquina_setor) ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-2">
                <div class="text-muted small">Tipo</div>
                <div class="fw-semibold"><?= esc($chamado->getTipoLabel()) ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Solicitante / Técnico</div>
                <div>
                    <small class="text-muted">Solic.:</small> <?= esc($chamado->solicitante_username ?? '—') ?><br>
                    <small class="text-muted">Técn.:</small> <strong><?= esc($chamado->tecnico_username ?? 'Não atribuído') ?></strong>
                </div>
            </div>

            <div class="col-md-4">
                <div class="text-muted small">Abertura</div>
                <div><?= $chamado->aberto_em ? esc($chamado->aberto_em->format('d/m/Y H:i')) : '—' ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Início da Execução</div>
                <div><?= $chamado->iniciado_em ? esc($chamado->iniciado_em->format('d/m/Y H:i')) : '—' ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Conclusão</div>
                <div><?= $chamado->concluido_em ? esc($chamado->concluido_em->format('d/m/Y H:i')) : '—' ?></div>
            </div>

            <div class="col-12">
                <div class="text-muted small">Descrição do Problema</div>
                <div class="border rounded p-2 bg-body-tertiary"><?= nl2br(esc($chamado->descricao_problema)) ?></div>
            </div>

            <?php if (! empty($chamado->diagnostico)): ?>
                <div class="col-md-6">
                    <div class="text-muted small">Diagnóstico Técnico</div>
                    <div class="border rounded p-2 bg-body-tertiary"><?= nl2br(esc($chamado->diagnostico)) ?></div>
                </div>
            <?php endif; ?>

            <?php if (! empty($chamado->solucao_aplicada)): ?>
                <div class="col-md-6">
                    <div class="text-muted small">Solução Aplicada</div>
                    <div class="border rounded p-2 bg-body-tertiary"><?= nl2br(esc($chamado->solucao_aplicada)) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-outline card-warning mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="bi bi-box-seam me-1"></i> Peças Utilizadas (Estoque da Unidade: <?= esc($chamado->nome_unidade ?? '') ?>)</h3>
            </div>

            <div class="card-body">
                <?php if (auth()->user()?->can('chamados.execute') && ! $chamado->isEncerrado()): ?>
                    <?php if (empty($saldosUnidade)): ?>
                        <div class="alert alert-warning py-2 small mb-3">
                            Não há peças com saldo disponível no almoxarifado de <strong><?= esc($chamado->nome_unidade ?? '') ?></strong>.
                            <?php if (auth()->user()?->can('estoque.entrada')): ?>
                                <a href="<?= site_url(route_to('admin.manutencao.estoque.entrada_form')) . '?unidade_id=' . (int) $chamado->unidade_id ?>" class="alert-link">Registrar entrada agora</a>.
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <form action="<?= site_url(route_to('admin.manutencao.chamados.consumir_peca', $chamado->id)) ?>" method="post" class="row g-2 mb-3 align-items-end">
                            <?= csrf_field() ?>
                            <div class="col-md-6">
                                <label for="peca_id" class="form-label small mb-1">Peça Disponível na Unidade</label>
                                <select name="peca_id" id="peca_id" class="form-select form-select-sm" required>
                                    <option value="">Selecione...</option>
                                    <?php foreach ($saldosUnidade as $saldo): ?>
                                        <option value="<?= (int) $saldo->peca_id ?>">
                                            <?= esc($saldo->codigo_sku ?? '') ?> — <?= esc($saldo->peca_nome ?? '') ?>
                                            (Disp.: <?= esc($saldo->getEstoqueAtualFormatado()) ?> <?= esc(strtoupper((string) ($saldo->unidade_medida ?? 'un'))) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="quantidade" class="form-label small mb-1">Qtd</label>
                                <input type="text" name="quantidade" id="quantidade" class="form-control form-control-sm" placeholder="1" required>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-warning btn-sm w-100">
                                    <i class="bi bi-plus-circle me-1"></i> Baixar Peça
                                </button>
                            </div>
                            <div class="col-12">
                                <input type="text" name="observacao" class="form-control form-control-sm" placeholder="Observação opcional do consumo...">
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Peça</th>
                                <th class="text-center">Tipo</th>
                                <th class="text-end">Qtd</th>
                                <th class="text-end">Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($movimentacoesPecas)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">Nenhuma peça movimentada nesta OS.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($movimentacoesPecas as $mov): ?>
                                    <tr>
                                        <td class="text-nowrap small"><?= $mov->created_at ? esc($mov->created_at->format('d/m/Y H:i')) : '—' ?></td>
                                        <td>
                                            <code><?= esc($mov->codigo_sku ?? '') ?></code>
                                            <span class="ms-1"><?= esc($mov->peca_nome ?? '') ?></span>
                                            <small class="text-muted d-block">Unidade: <?= esc($mov->nome_unidade ?? '') ?></small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= esc($mov->getTipoBadgeClass(), 'attr') ?>"><?= esc($mov->getMotivoLabel()) ?></span>
                                        </td>
                                        <td class="text-end fw-semibold">
                                            <?= esc($mov->getQuantidadeFormatada()) ?> <?= esc(strtoupper((string) ($mov->unidade_medida ?? 'un'))) ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if (
                                                auth()->user()?->can('chamados.execute')
                                                && ! $chamado->isEncerrado()
                                                && $mov->tipo === 'saida'
                                                && $mov->motivo === 'consumo_chamado'
                                            ): ?>
                                                <form action="<?= site_url(route_to('admin.manutencao.chamados.devolver_peca', $chamado->id, $mov->id)) ?>"
                                                      method="post"
                                                      class="d-inline"
                                                      onsubmit="return confirm('Devolver <?= esc($mov->getQuantidadeFormatada(), 'js') ?> unidade(s) desta peça ao estoque da unidade?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="quantidade" value="<?= esc((string) $mov->quantidade, 'attr') ?>">
                                                    <button type="submit" class="btn btn-outline-success btn-sm" title="Devolver ao Estoque">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted small">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-clock-history me-1"></i> Linha do Tempo do Atendimento</h3>
            </div>
            <div class="card-body">
                <?php if (empty($historico)): ?>
                    <p class="text-muted mb-0">Sem eventos registrados.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($historico as $evento): ?>
                            <li class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge <?= esc($evento->getStatusNovoBadgeClass(), 'attr') ?>">
                                            <?= esc($evento->getStatusNovoLabel()) ?>
                                        </span>
                                        <small class="text-muted ms-2">por <?= esc($evento->autor_username ?? 'Sistema') ?></small>
                                    </div>
                                    <small class="text-muted"><?= $evento->created_at ? esc($evento->created_at->format('d/m/Y H:i')) : '—' ?></small>
                                </div>
                                <?php if (! empty($evento->comentario)): ?>
                                    <div class="small mt-1"><?= nl2br(esc($evento->comentario)) ?></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <?php if (auth()->user()?->can('chamados.execute') && ! $chamado->isEncerrado()): ?>
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="bi bi-tools me-1"></i> Executar / Atualizar Atendimento</h3>
                </div>
                <form action="<?= site_url(route_to('admin.manutencao.chamados.status', $chamado->id)) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="status" class="form-label">Novo Status <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-select" required>
                                <?php foreach ($statusOptions as $key => $label): ?>
                                    <option value="<?= esc($key, 'attr') ?>" <?= old('status', $chamado->status) === $key ? 'selected' : '' ?>>
                                        <?= esc($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="tecnico_id" class="form-label">Técnico Responsável</label>
                            <select name="tecnico_id" id="tecnico_id" class="form-select">
                                <option value="">Não atribuído</option>
                                <?php foreach ($tecnicos as $tec): ?>
                                    <option value="<?= (int) $tec->id ?>" <?= (int) old('tecnico_id', $chamado->tecnico_id ?? '') === (int) $tec->id ? 'selected' : '' ?>>
                                        <?= esc($tec->username) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="diagnostico" class="form-label">Diagnóstico Técnico</label>
                            <textarea name="diagnostico" id="diagnostico" rows="2" class="form-control"><?= esc(old('diagnostico', $chamado->diagnostico ?? '')) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="solucao_aplicada" class="form-label">Solução Aplicada <small class="text-muted">(obrigatória ao concluir)</small></label>
                            <textarea name="solucao_aplicada" id="solucao_aplicada" rows="3" class="form-control"><?= esc(old('solucao_aplicada', $chamado->solucao_aplicada ?? '')) ?></textarea>
                        </div>

                        <div class="mb-0">
                            <label for="comentario" class="form-label">Comentário para a Linha do Tempo</label>
                            <textarea name="comentario" id="comentario" rows="2" class="form-control" placeholder="Registre o avanço do atendimento..."><?= esc(old('comentario', '')) ?></textarea>
                        </div>
                    </div>
                    <div class="card-footer d-grid">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check2-circle me-1"></i> Registrar Atualização
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="card card-outline card-secondary">
                <div class="card-body text-center text-muted py-4">
                    <i class="bi bi-lock fs-3 d-block mb-2"></i>
                    <?php if ($chamado->isEncerrado()): ?>
                        Este chamado está <strong><?= esc($chamado->getStatusLabel()) ?></strong> e bloqueado para novas movimentações.
                    <?php else: ?>
                        Você possui acesso apenas de visualização para este chamado.
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
