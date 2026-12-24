<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Permissões</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Permissões Cadastradas</h3>
        <?php if (auth()->user()?->can('permissions.create')): ?>
        <a href="<?= site_url(route_to('admin.permissions.new')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Nova Permissão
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

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 280px;">Chave</th>
                        <th>Descrição</th>
                        <th class="text-end" style="width: 150px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($permissions)): ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted py-4">
                            Nenhuma permissão cadastrada.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($permissions as $key => $description): ?>
                    <tr>
                        <td><code><?= esc($key) ?></code></td>
                        <td><?= esc($description) ?></td>
                        <td class="text-end">
                            <?php if (auth()->user()?->can('permissions.edit')): ?>
                            <a href="<?= site_url(route_to('admin.permissions.edit', rawurlencode($key))) ?>"
                                class="btn btn-outline-primary btn-sm" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>

                            <?php if (auth()->user()?->can('permissions.delete')): ?>
                            <form action="<?= site_url(route_to('admin.permissions.delete', rawurlencode($key))) ?>"
                                method="post" class="d-inline"
                                onsubmit="return confirm('Excluir a permissão <?= esc($key, 'js') ?>? Ela também será removida de todos os grupos e usuários.');">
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
    </div>
</div>
<?= $this->endSection() ?>