<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Painel de Manutenção</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary mb-3">
    <div class="card-body py-2">
        <form action="<?= site_url(route_to('admin.manutencao.painel')) ?>" method="get" class="row g-2 align-items-center">
            <div class="col-md-auto fw-semibold text-muted small">Filtrar indicadores:</div>

            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-3">
                    <select name="empresa_id" class="form-select form-select-sm">
                        <option value="">Todas as empresas</option>
                        <?php foreach ($empresas as $emp): ?>
                            <option value="<?= (int) $emp->id ?>" <?= $empresaFilter === (int) $emp->id ? 'selected' : '' ?>>
                                <?= esc($emp->nome_fantasia) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-3">
                <select name="unidade_id" class="form-select form-select-sm">
                    <option value="">Todas as unidades</option>
                    <?php foreach ($unidades as $un): ?>
                        <option value="<?= (int) $un->id ?>" <?= $unidadeFilter === (int) $un->id ? 'selected' : '' ?>>
                            <?= esc($un->nome_unidade) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-auto d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Aplicar
                </button>
                <a href="<?= site_url(route_to('admin.manutencao.painel')) ?>" class="btn btn-outline-secondary btn-sm">Limpar</a>
            </div>

            <div class="col-md ms-auto d-flex justify-content-md-end gap-2">
                <?php if (auth()->user()?->can('chamados.create')): ?>
                    <a href="<?= site_url(route_to('admin.manutencao.chamados.new')) ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Abrir Chamado
                    </a>
                <?php endif; ?>
                <?php if (auth()->user()?->can('estoque.list')): ?>
                    <a href="<?= site_url(route_to('admin.manutencao.estoque.relatorio')) . '?abaixo_minimo=1' . ($unidadeFilter ? '&unidade_id=' . (int) $unidadeFilter : '') ?>"
                       target="_blank"
                       class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-printer me-1"></i> Relatório Estoque Mínimo
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-primary">
            <div class="inner">
                <h3><?= (int) $kpis['chamados_abertos'] ?></h3>
                <p>Chamados em Aberto</p>
            </div>
            <i class="small-box-icon bi bi-clipboard2-pulse"></i>
            <a href="<?= site_url(route_to('admin.manutencao.chamados.index')) ?>" class="small-box-footer link-light link-underline-opacity-0">
                Ver chamados <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-danger">
            <div class="inner">
                <h3><?= (int) $kpis['maquinas_indisponiveis'] ?></h3>
                <p>Máquinas Paradas / Manut.</p>
            </div>
            <i class="small-box-icon bi bi-exclamation-octagon"></i>
            <a href="<?= site_url(route_to('admin.manutencao.maquinas.index')) ?>" class="small-box-footer link-light link-underline-opacity-0">
                Ver máquinas <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-warning">
            <div class="inner">
                <h3><?= (int) $kpis['itens_abaixo_minimo'] ?></h3>
                <p>Itens Abaixo do Mínimo</p>
            </div>
            <i class="small-box-icon bi bi-boxes"></i>
            <a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) . '?abaixo_minimo=1' . ($unidadeFilter ? '&unidade_id=' . (int) $unidadeFilter : '') ?>" class="small-box-footer link-dark link-underline-opacity-0">
                Ver reposição <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-success">
            <div class="inner">
                <h3><?= (int) $kpis['concluidos_30d'] ?></h3>
                <p>
                    Concluídos (30d)
                    <?php if ($kpis['tempo_medio_horas'] !== null): ?>
                        • MTTR: <?= esc(number_format((float) $kpis['tempo_medio_horas'], 1, ',', '.')) ?>h
                    <?php endif; ?>
                </p>
            </div>
            <i class="small-box-icon bi bi-check2-circle"></i>
            <a href="<?= site_url(route_to('admin.manutencao.chamados.index')) . '?status=concluido' ?>" class="small-box-footer link-light link-underline-opacity-0">
                Ver concluídos <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-outline card-danger h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="bi bi-fire me-1"></i> Fila Prioritária de Chamados</h3>
                <span class="badge text-bg-danger"><?= (int) $kpis['chamados_urgentes'] ?> crítico(s)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>OS</th>
                                <th>Máquina / Problema</th>
                                <th>Unidade</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($chamadosCriticos)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Nenhum chamado em aberto no momento.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($chamadosCriticos as $ch): ?>
                                    <tr>
                                        <td>
                                            <code><?= esc($ch->protocolo) ?></code>
                                            <?php if ($ch->maquina_parada): ?>
                                                <span class="badge text-bg-danger d-block mt-1">Parada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= esc($ch->titulo) ?></div>
                                            <small class="text-muted"><?= esc($ch->codigo_patrimonio ?? '') ?> — <?= esc($ch->maquina_nome ?? '') ?></small>
                                        </td>
                                        <td class="small"><?= esc($ch->nome_unidade ?? '—') ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= esc($ch->getPrioridadeBadgeClass(), 'attr') ?> d-block mb-1"><?= esc($ch->getPrioridadeLabel()) ?></span>
                                            <span class="badge <?= esc($ch->getStatusBadgeClass(), 'attr') ?>"><?= esc($ch->getStatusLabel()) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= site_url(route_to('admin.manutencao.chamados.show', $ch->id)) ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-outline card-warning h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="bi bi-exclamation-triangle me-1"></i> Alertas de Estoque Mínimo</h3>
                <?php if (auth()->user()?->can('estoque.list')): ?>
                    <a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) . '?abaixo_minimo=1' ?>" class="btn btn-outline-secondary btn-sm">Ver todos</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Peça / Unidade</th>
                                <th class="text-end">Atual</th>
                                <th class="text-end">Mín.</th>
                                <th class="text-end">Repor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($alertasEstoque)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Todos os itens estão acima do estoque mínimo.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($alertasEstoque as $saldo): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= esc($saldo->peca_nome ?? '') ?></div>
                                            <small class="text-muted">
                                                <code><?= esc($saldo->codigo_sku ?? '') ?></code> • <?= esc($saldo->nome_unidade ?? '') ?>
                                            </small>
                                        </td>
                                        <td class="text-end text-danger fw-bold">
                                            <?= esc($saldo->getEstoqueAtualFormatado()) ?>
                                            <small><?= esc(strtoupper((string) ($saldo->unidade_medida ?? 'un'))) ?></small>
                                        </td>
                                        <td class="text-end"><?= esc($saldo->getEstoqueMinimoFormatado()) ?></td>
                                        <td class="text-end">
                                            <?php if (auth()->user()?->can('estoque.entrada')): ?>
                                                <a href="<?= site_url(route_to('admin.manutencao.estoque.entrada_form')) . '?unidade_id=' . (int) $saldo->unidade_id . '&peca_id=' . (int) $saldo->peca_id ?>"
                                                   class="btn btn-outline-success btn-sm"
                                                   title="Registrar Entrada na Unidade">
                                                    <i class="bi bi-plus-lg"></i>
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
    </div>
</div>
<?= $this->endSection() ?>