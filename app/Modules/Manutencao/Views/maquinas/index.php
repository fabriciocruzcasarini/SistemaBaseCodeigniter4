<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Máquinas e Ativos</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Máquinas e Ativos Industriais</h3>
        <?php if (auth()->user()?->can('maquinas.create')): ?>
            <a href="<?= site_url(route_to('admin.manutencao.maquinas.new')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Nova Máquina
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

        <form action="<?= site_url(route_to('admin.manutencao.maquinas.index')) ?>" method="get" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="text"
                       name="q"
                       class="form-control"
                       placeholder="Patrimônio, nome, setor..."
                       value="<?= esc($search, 'attr') ?>">
            </div>

            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-2">
                    <select name="empresa_id" class="form-select">
                        <option value="">Todas as empresas</option>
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
                <select name="criticidade" class="form-select">
                    <option value="">Criticidade</option>
                    <?php foreach ($criticidadeOptions as $key => $label): ?>
                        <option value="<?= esc($key, 'attr') ?>" <?= $criticidadeFilter === $key ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-outline-secondary w-100" title="Filtrar">
                    <i class="bi bi-search"></i>
                </button>
                <a href="<?= site_url(route_to('admin.manutencao.maquinas.index')) ?>" class="btn btn-outline-danger" title="Limpar">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Patrimônio</th>
                        <th>Máquina / Modelo</th>
                        <th>Unidade / Setor</th>
                        <th class="text-center">Criticidade</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 170px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($maquinas)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Nenhuma máquina encontrada.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($maquinas as $maquina): ?>
                            <tr>
                                <td><code><?= esc($maquina->codigo_patrimonio) ?></code></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($maquina->nome) ?></div>
                                    <small class="text-muted">
                                        <?= esc(trim(($maquina->fabricante ?? '') . ' ' . ($maquina->modelo ?? '')) ?: '—') ?>
                                    </small>
                                </td>
                                <td>
                                    <div><?= esc($maquina->nome_unidade ?? '—') ?></div>
                                    <?php if (! empty($maquina->setor_linha)): ?>
                                        <small class="text-muted"><?= esc($maquina->setor_linha) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= esc($maquina->getCriticidadeBadgeClass(), 'attr') ?>">
                                        <?= esc($maquina->getCriticidadeLabel()) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= esc($maquina->getStatusBadgeClass(), 'attr') ?>">
                                        <?= esc($maquina->getStatusLabel()) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if (auth()->user()?->can('maquinas.view')): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.maquinas.show', $maquina->id)) ?>"
                                           class="btn btn-outline-secondary btn-sm"
                                           title="Visualizar Ficha">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('maquinas.edit')): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.maquinas.edit', $maquina->id)) ?>"
                                           class="btn btn-outline-primary btn-sm"
                                           title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('maquinas.delete')): ?>
                                        <form action="<?= site_url(route_to('admin.manutencao.maquinas.delete', $maquina->id)) ?>"
                                              method="post"
                                              class="d-inline"
                                              onsubmit="return confirm('Deseja realmente excluir a máquina <?= esc($maquina->nome, 'js') ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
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