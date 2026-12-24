<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Empresas</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Empresas</h3>
        <?php if ($isGlobalAdmin && auth()->user()?->can('companies.create')): ?>
        <a href="<?= site_url(route_to('admin.empresas.new')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Nova Empresa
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

        <form action="<?= site_url(route_to('admin.empresas.index')) ?>" method="get" class="row g-2 mb-3">
            <div class="col-md-5">
                <div class="input-group">
                    <input type="text" name="q" class="form-control"
                        placeholder="Buscar por razão social, nome fantasia ou CNPJ..."
                        value="<?= esc($search, 'attr') ?>">
                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if ($search !== ''): ?>
                    <a href="<?= site_url(route_to('admin.empresas.index')) ?>" class="btn btn-outline-danger"
                        title="Limpar busca">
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
                        <th style="width: 64px;">Logo</th>
                        <th>Empresa</th>
                        <th>CNPJ</th>
                        <th>Contato</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 170px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($empresas)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Nenhuma empresa encontrada.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($empresas as $empresa): ?>
                    <?php $logoUrl = $empresa->getMediaUrl('logo_clara'); ?>
                    <tr>
                        <td>
                            <?php if ($logoUrl !== null): ?>
                            <img src="<?= esc($logoUrl, 'attr') ?>" alt="<?= esc($empresa->nome_fantasia, 'attr') ?>"
                                class="img-thumbnail" style="max-width: 48px; max-height: 48px; object-fit: contain;">
                            <?php else: ?>
                            <div class="bg-body-secondary rounded d-flex align-items-center justify-content-center text-muted"
                                style="width: 48px; height: 48px;">
                                <i class="bi bi-building"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold">
                                <?= esc($empresa->nome_fantasia) ?>
                                <?php if ($empresa->is_landing_principal): ?>
                                <span class="badge text-bg-info ms-1">Landing Principal</span>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted d-block"><?= esc($empresa->razao_social) ?></small>
                            <small class="text-muted"><code><?= esc($empresa->slug) ?></code></small>
                        </td>
                        <td><code><?= esc($empresa->getCnpjFormatado()) ?></code></td>
                        <td>
                            <?php if (! empty($empresa->email_principal)): ?>
                            <div class="small"><i class="bi bi-envelope me-1"></i><?= esc($empresa->email_principal) ?>
                            </div>
                            <?php endif; ?>
                            <?php if (! empty($empresa->telefone_principal)): ?>
                            <div class="small text-muted"><i
                                    class="bi bi-telephone me-1"></i><?= esc($empresa->telefone_principal) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($empresa->ativo): ?>
                            <span class="badge text-bg-success">Ativa</span>
                            <?php else: ?>
                            <span class="badge text-bg-secondary">Inativa</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if (auth()->user()?->can('branches.list')): ?>
                            <a href="<?= site_url(route_to('admin.enderecos.index')) . '?empresa_id=' . (int) $empresa->id ?>"
                                class="btn btn-outline-secondary btn-sm" title="Endereços e Filiais">
                                <i class="bi bi-geo-alt"></i>
                            </a>
                            <?php endif; ?>

                            <?php if (auth()->user()?->can('companies.edit')): ?>
                            <a href="<?= site_url(route_to('admin.empresas.edit', $empresa->id)) ?>"
                                class="btn btn-outline-primary btn-sm" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>

                            <?php if ($isGlobalAdmin && auth()->user()?->can('companies.delete')): ?>
                            <form action="<?= site_url(route_to('admin.empresas.delete', $empresa->id)) ?>"
                                method="post" class="d-inline"
                                onsubmit="return confirm('Deseja realmente excluir a empresa <?= esc($empresa->nome_fantasia, 'js') ?>?');">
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