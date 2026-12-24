<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= $lixeira ? 'Clientes (Lixeira)' : 'Clientes' ?></li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline <?= $lixeira ? 'card-secondary' : 'card-primary' ?>">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h3 class="card-title mb-0"><?= esc($title) ?></h3>
            <div class="btn-group btn-group-sm ms-2" role="group" aria-label="Alternar visualização">
                <a href="<?= site_url(route_to('admin.clientes.index')) ?>"
                    class="btn <?= ! $lixeira ? 'btn-primary' : 'btn-outline-secondary' ?>">
                    Ativos
                </a>
                <a href="<?= site_url(route_to('admin.clientes.index')) . '?lixeira=1' ?>"
                    class="btn <?= $lixeira ? 'btn-secondary' : 'btn-outline-secondary' ?>">
                    <i class="bi bi-trash me-1"></i> Lixeira
                </a>
            </div>
        </div>

        <?php if (! $lixeira && auth()->user()?->can('clientes.create')): ?>
        <a href="<?= site_url(route_to('admin.clientes.new')) . ($empresaFilter ? '?empresa_id=' . $empresaFilter : '') ?>"
            class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Novo Cliente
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

        <form action="<?= site_url(route_to('admin.clientes.index')) ?>" method="get" class="row g-2 mb-3">
            <?php if ($lixeira): ?>
            <input type="hidden" name="lixeira" value="1">
            <?php endif; ?>

            <?php if ($isGlobalAdmin): ?>
            <div class="col-md-3">
                <select name="empresa_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Todas as empresas</option>
                    <?php foreach ($empresas as $emp): ?>
                    <option value="<?= (int) $emp->id ?>" <?= $empresaFilter === $emp->id ? 'selected' : '' ?>>
                        <?= esc($emp->nome_fantasia) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Todos os status</option>
                    <?php foreach ($statusOptions as $key => $label): ?>
                    <option value="<?= esc($key, 'attr') ?>" <?= $statusFilter === $key ? 'selected' : '' ?>>
                        <?= esc($label) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-<?= $isGlobalAdmin ? '5' : '6' ?>">
                <div class="input-group input-group-sm">
                    <input type="text" name="q" class="form-control"
                        placeholder="Buscar por razão social, nome fantasia, CNPJ ou cidade..."
                        value="<?= esc($search, 'attr') ?>">
                    <button type="submit" class="btn btn-outline-secondary" title="Buscar">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if (! empty(array_filter([$search, $statusFilter, $empresaFilter], static fn($v) => $v !== null && $v !== ''))): ?>
                    <a href="<?= site_url(route_to('admin.clientes.index')) . ($lixeira ? '?lixeira=1' : '') ?>"
                        class="btn btn-outline-danger" title="Limpar filtros">
                        <i class="bi bi-x-lg"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 58px;">Logo</th>
                        <th>Cliente</th>
                        <?php if ($isGlobalAdmin): ?>
                        <th>Empresa</th>
                        <?php endif; ?>
                        <th>CNPJ</th>
                        <th>Cidade/UF</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 150px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clientes)): ?>
                    <tr>
                        <td colspan="<?= $isGlobalAdmin ? 7 : 6 ?>" class="text-center text-muted py-4">
                            <?= $lixeira ? 'Nenhum cliente na lixeira.' : 'Nenhum cliente encontrado.' ?>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($clientes as $cliente): ?>
                    <?php $logoUrl = $cliente->getLogoUrl(); ?>
                    <tr>
                        <td>
                            <?php if ($logoUrl !== null): ?>
                            <img src="<?= esc($logoUrl, 'attr') ?>"
                                alt="<?= esc($cliente->getNomeExibicao(), 'attr') ?>" class="img-thumbnail"
                                style="width: 44px; height: 44px; object-fit: contain;">
                            <?php else: ?>
                            <div class="bg-body-secondary rounded d-flex align-items-center justify-content-center text-muted"
                                style="width: 44px; height: 44px;">
                                <i class="bi bi-briefcase"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold">
                                <?php if (auth()->user()?->can('clientes.view')): ?>
                                <a href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) ?>"
                                    class="text-decoration-none">
                                    <?= esc($cliente->getNomeExibicao()) ?>
                                </a>
                                <?php else: ?>
                                <?= esc($cliente->getNomeExibicao()) ?>
                                <?php endif; ?>

                                <?php if ($cliente->is_orgao_publico): ?>
                                <span class="badge text-bg-warning ms-1">Órgão Público</span>
                                <?php endif; ?>
                            </div>
                            <?php if (! empty($cliente->nome_fantasia) && $cliente->nome_fantasia !== $cliente->razao_social): ?>
                            <small class="text-muted d-block"><?= esc($cliente->razao_social) ?></small>
                            <?php endif; ?>
                        </td>
                        <?php if ($isGlobalAdmin): ?>
                        <td class="small"><?= esc((string) ($cliente->empresa_nome ?? '-')) ?></td>
                        <?php endif; ?>
                        <td><code><?= esc($cliente->getCnpjFormatado()) ?></code></td>
                        <td class="small"><?= esc($cliente->cidade) ?>/<?= esc($cliente->uf) ?></td>
                        <td class="text-center">
                            <?php if ($lixeira): ?>
                            <span class="badge text-bg-dark">Excluído</span>
                            <?php else: ?>
                            <span class="badge <?= esc($cliente->getStatusBadgeClass(), 'attr') ?>">
                                <?= esc($cliente->getStatusLabel()) ?>
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if (auth()->user()?->can('clientes.view')): ?>
                            <a href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) ?>"
                                class="btn btn-outline-secondary btn-sm" title="Visualizar Ficha">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php endif; ?>

                            <?php if ($lixeira): ?>
                            <?php if (auth()->user()?->can('clientes.restore')): ?>
                            <form action="<?= site_url(route_to('admin.clientes.restore', $cliente->id)) ?>"
                                method="post" class="d-inline"
                                onsubmit="return confirm('Reativar o cliente <?= esc($cliente->getNomeExibicao(), 'js') ?>?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-success btn-sm" title="Reativar Cliente">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <?php else: ?>
                            <?php if (auth()->user()?->can('clientes.edit')): ?>
                            <a href="<?= site_url(route_to('admin.clientes.edit', $cliente->id)) ?>"
                                class="btn btn-outline-primary btn-sm" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>

                            <?php if (auth()->user()?->can('clientes.delete')): ?>
                            <form action="<?= site_url(route_to('admin.clientes.delete', $cliente->id)) ?>"
                                method="post" class="d-inline"
                                onsubmit="return confirm('Mover o cliente <?= esc($cliente->getNomeExibicao(), 'js') ?> para a lixeira?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
    <div class="card-footer d-flex justify-content-end">
        <?= $pager->links() ?>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>