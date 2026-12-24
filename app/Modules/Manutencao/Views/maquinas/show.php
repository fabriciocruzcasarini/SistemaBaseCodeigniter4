<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.maquinas.index')) ?>">Máquinas</a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= esc($maquina->codigo_patrimonio) ?></li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= esc(session('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<div class="card card-outline card-primary mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="card-title mb-0"><?= esc($maquina->getIdentificacaoCompleta()) ?></h3>
            <span class="badge <?= esc($maquina->getStatusBadgeClass(), 'attr') ?> ms-2"><?= esc($maquina->getStatusLabel()) ?></span>
            <span class="badge <?= esc($maquina->getCriticidadeBadgeClass(), 'attr') ?> ms-1">Criticidade: <?= esc($maquina->getCriticidadeLabel()) ?></span>
        </div>
        <div class="d-flex gap-2">
            <?php if (auth()->user()?->can('chamados.create') && $maquina->status !== 'inativa'): ?>
                <a href="<?= site_url(route_to('admin.manutencao.chamados.new')) . '?maquina_id=' . (int) $maquina->id ?>" class="btn btn-warning btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Abrir Chamado (OS)
                </a>
            <?php endif; ?>
            <?php if (auth()->user()?->can('maquinas.edit')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.maquinas.edit', $maquina->id)) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Editar
                </a>
            <?php endif; ?>
            <a href="<?= site_url(route_to('admin.manutencao.maquinas.index')) ?>" class="btn btn-outline-secondary btn-sm">Voltar</a>
        </div>
    </div>

    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Unidade / Planta</div>
                <div class="fw-semibold"><?= esc($maquina->nome_unidade ?? '—') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Setor / Linha</div>
                <div class="fw-semibold"><?= esc($maquina->setor_linha ?: '—') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Fabricante / Modelo</div>
                <div class="fw-semibold"><?= esc(trim(($maquina->fabricante ?? '') . ' ' . ($maquina->modelo ?? '')) ?: '—') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Número de Série</div>
                <div><?= esc($maquina->numero_serie ?: '—') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Data de Aquisição</div>
                <div><?= ! empty($maquina->data_aquisicao) ? esc(date('d/m/Y', strtotime((string) $maquina->data_aquisicao))) : '—' ?></div>
            </div>
            <?php if (! empty($maquina->observacoes)): ?>
                <div class="col-12">
                    <div class="text-muted small">Observações Técnicas</div>
                    <div><?= nl2br(esc($maquina->observacoes)) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (auth()->user()?->can('chamados.list')): ?>
<div class="card card-outline card-secondary">
    <div class="card-header">
        <h3 class="card-title mb-0">Histórico de Chamados desta Máquina</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Protocolo</th>
                        <th>Título</th>
                        <th>Tipo</th>
                        <th class="text-center">Prioridade</th>
                        <th class="text-center">Status</th>
                        <th>Aberto em</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($chamados)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Nenhum chamado registrado para esta máquina.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($chamados as $ch): ?>
                            <tr>
                                <td><code><?= esc($ch->protocolo) ?></code></td>
                                <td class="fw-semibold"><?= esc($ch->titulo) ?></td>
                                <td><?= esc($ch->getTipoLabel()) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= esc($ch->getPrioridadeBadgeClass(), 'attr') ?>"><?= esc($ch->getPrioridadeLabel()) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= esc($ch->getStatusBadgeClass(), 'attr') ?>"><?= esc($ch->getStatusLabel()) ?></span>
                                </td>
                                <td><?= $ch->aberto_em ? esc($ch->aberto_em->format('d/m/Y H:i')) : '—' ?></td>
                                <td class="text-end">
                                    <?php if (auth()->user()?->can('chamados.view')): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.chamados.show', $ch->id)) ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-eye"></i>
                                        </a>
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
<?php endif; ?>
<?= $this->endSection() ?>