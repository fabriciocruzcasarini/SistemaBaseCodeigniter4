<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Endereços e Filiais</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Endereços, Sede e Filiais</h3>
        <?php if (auth()->user()?->can('branches.create')): ?>
        <a href="<?= site_url(route_to('admin.enderecos.new')) . ($empresaFilter ? '?empresa_id=' . $empresaFilter : '') ?>"
            class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Novo Endereço / Unidade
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

        <form action="<?= site_url(route_to('admin.enderecos.index')) ?>" method="get" class="row g-2 mb-3">
            <?php if ($isGlobalAdmin): ?>
            <div class="col-md-4">
                <select name="empresa_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Todas as empresas</option>
                    <?php foreach ($empresas as $emp): ?>
                    <option value="<?= (int) $emp->id ?>" <?= $empresaFilter === $emp->id ? 'selected' : '' ?>>
                        <?= esc($emp->nome_fantasia) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="col-md-5">
                <div class="input-group">
                    <input type="text" name="q" class="form-control"
                        placeholder="Buscar por unidade, cidade ou logradouro..." value="<?= esc($search, 'attr') ?>">
                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if ($search !== '' || $empresaFilter !== null): ?>
                    <a href="<?= site_url(route_to('admin.enderecos.index')) ?>" class="btn btn-outline-danger"
                        title="Limpar filtros">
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
                        <?php if ($isGlobalAdmin): ?>
                        <th>Empresa</th>
                        <?php endif; ?>
                        <th>Unidade</th>
                        <th>Tipo</th>
                        <th>Endereço</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 130px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($unidades)): ?>
                    <tr>
                        <td colspan="<?= $isGlobalAdmin ? 6 : 5 ?>" class="text-center text-muted py-4">
                            Nenhum endereço/unidade cadastrado.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($unidades as $unidade): ?>
                    <tr>
                        <?php if ($isGlobalAdmin): ?>
                        <td class="fw-semibold"><?= esc((string) ($unidade->empresa_nome ?? '')) ?></td>
                        <?php endif; ?>
                        <td>
                            <div class="fw-semibold">
                                <?= esc($unidade->nome_unidade) ?>
                                <?php if ($unidade->is_principal): ?>
                                <span class="badge text-bg-primary ms-1">Principal</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($unidade->getCnpjFormatado() !== null): ?>
                            <small class="text-muted">CNPJ:
                                <code><?= esc($unidade->getCnpjFormatado()) ?></code></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge text-bg-light border"><?= esc($unidade->getTipoLabel()) ?></span></td>
                        <td class="small"><?= esc($unidade->getEnderecoCompleto()) ?></td>
                        <td class="text-center">
                            <?php if ($unidade->ativo): ?>
                            <span class="badge text-bg-success">Ativa</span>
                            <?php else: ?>
                            <span class="badge text-bg-secondary">Inativa</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if (auth()->user()?->can('branches.edit')): ?>
                            <a href="<?= site_url(route_to('admin.enderecos.edit', $unidade->id)) ?>"
                                class="btn btn-outline-primary btn-sm" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>

                            <?php if (auth()->user()?->can('branches.delete')): ?>
                            <form action="<?= site_url(route_to('admin.enderecos.delete', $unidade->id)) ?>"
                                method="post" class="d-inline"
                                onsubmit="return confirm('Excluir a unidade <?= esc($unidade->nome_unidade, 'js') ?>?');">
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