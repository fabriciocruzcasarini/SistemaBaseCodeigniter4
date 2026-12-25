<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Grupos</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Grupos e Matriz de Permissões</h3>
        <?php if (auth()->user()?->can('groups.create')): ?>
        <a href="<?= site_url(route_to('admin.groups.new')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Novo Grupo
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
                        <th>Chave</th>
                        <th>Título</th>
                        <th>Descrição</th>
                        <th class="text-center">Permissões</th>
                        <th class="text-center">Usuários</th>
                        <th class="text-end" style="width: 140px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($groups)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Nenhum grupo cadastrado.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($groups as $key => $group): ?>
                    <tr>
                        <td>
                            <code><?= esc($key) ?></code>
                            <?php if ($group['protected']): ?>
                            <span class="badge text-bg-secondary ms-1">Sistema</span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?= esc($group['title']) ?></td>
                        <td><?= esc($group['description']) ?></td>
                        <td class="text-center">
                            <span class="badge text-bg-info"><?= count($group['permissions']) ?></span>
                        </td>
                        <td class="text-center">
                            <span class="badge text-bg-primary"><?= esc((string) $group['users_count']) ?></span>
                        </td>
                        <td class="text-end">
                            <?php if (auth()->user()?->can('groups.edit')): ?>
                            <a href="<?= site_url(route_to('admin.groups.edit', rawurlencode($key))) ?>"
                                class="btn btn-outline-primary btn-sm" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>

                            <?php if (! $group['protected'] && auth()->user()?->can('groups.delete')): ?>
                            <form action="<?= site_url(route_to('admin.groups.delete', rawurlencode($key))) ?>"
                                method="post" class="d-inline"
                                onsubmit="return confirm('Excluir o grupo <?= esc($key, 'js') ?>? Todos os vínculos de usuários serão removidos.');">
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