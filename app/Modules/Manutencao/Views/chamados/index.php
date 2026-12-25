<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Chamados de Manutenção</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Chamados de Manutenção (Ordens de Serviço)</h3>
        <?php if (auth()->user()?->can('chamados.create')): ?>
            <a href="<?= site_url(route_to('admin.manutencao.chamados.new')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Abrir Chamado
            </a>
        <?php endif; ?>
    </div>

    <div class="card-body">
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

        <form action="<?= site_url(route_to('admin.manutencao.chamados.index')) ?>" method="get" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="text"
                       name="q"
                       class="form-control"
                       placeholder="Protocolo, título ou máquina..."
                       value="<?= esc($search, 'attr') ?>">
            </div>

            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-2">
                    <select name="empresa_id" class="form-select">
                        <option value="">Empresa</option>
                        <?php foreach ($empresas as $emp): ?>
                            <option value="<?= (int) $emp->id ?>" <?= $empresaFilter === (int) $emp->id ? 'selected' : '' ?>>
                                <?= esc($emp->nome_fantasia) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-2">
                <select name="unidade_id" class="form-select">
                    <option value="">Todas as unidades</option>
                    <?php foreach ($unidades as $un): ?>
                        <option value="<?= (int) $un->id ?>" <?= $unidadeFilter === (int) $un->id ? 'selected' : '' ?>>
                            <?= esc($un->nome_unidade) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Todos os status</option>
                    <?php foreach ($statusOptions as $key => $label): ?>
                        <option value="<?= esc($key, 'attr') ?>" <?= $statusFilter === $key ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <select name="prioridade" class="form-select">
                    <option value="">Prioridade</option>
                    <?php foreach ($prioridadeOptions as $key => $label): ?>
                        <option value="<?= esc($key, 'attr') ?>" <?= $prioridadeFilter === $key ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-outline-secondary w-100" title="Filtrar">
                    <i class="bi bi-search"></i>
                </button>
                <a href="<?= site_url(route_to('admin.manutencao.chamados.index')) ?>" class="btn btn-outline-danger" title="Limpar">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Protocolo</th>
                        <th>Chamado / Máquina</th>
                        <th>Unidade</th>
                        <th class="text-center">Prioridade</th>
                        <th class="text-center">Status</th>
                        <th>Técnico</th>
                        <th>Aberto em</th>
                        <th class="text-end" style="width: 110px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($chamados)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Nenhum chamado encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($chamados as $ch): ?>
                            <tr>
                                <td>
                                    <code><?= esc($ch->protocolo) ?></code>
                                    <?php if ($ch->maquina_parada): ?>
                                        <span class="badge text-bg-danger d-block mt-1">Máq. Parada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($ch->titulo) ?></div>
                                    <small class="text-muted">
                                        <code><?= esc($ch->codigo_patrimonio ?? '') ?></code> — <?= esc($ch->maquina_nome ?? '') ?>
                                        (<?= esc($ch->getTipoLabel()) ?>)
                                    </small>
                                </td>
                                <td><?= esc($ch->nome_unidade ?? '—') ?></td>
                                <td class="text-center">
                                    <span class="badge <?= esc($ch->getPrioridadeBadgeClass(), 'attr') ?>"><?= esc($ch->getPrioridadeLabel()) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= esc($ch->getStatusBadgeClass(), 'attr') ?>"><?= esc($ch->getStatusLabel()) ?></span>
                                </td>
                                <td><?= esc($ch->tecnico_username ?? 'Não atribuído') ?></td>
                                <td class="text-nowrap"><?= $ch->aberto_em ? esc($ch->aberto_em->format('d/m/Y H:i')) : '—' ?></td>
                                <td class="text-end">
                                    <?php if (auth()->user()?->can('chamados.view')): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.chamados.show', $ch->id)) ?>"
                                           class="btn btn-outline-primary btn-sm"
                                           title="Abrir Hub da OS">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (auth()->user()?->can('chamados.edit') && ! $ch->isEncerrado()): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.chamados.edit', $ch->id)) ?>"
                                           class="btn btn-outline-secondary btn-sm"
                                           title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
            <div class="mt-3">
                <?= $pager->links() ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
