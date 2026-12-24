<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Usuários</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0">Usuários Cadastrados</h3>

        <div class="d-flex align-items-center gap-2">
            <form action="<?= site_url(route_to('admin.users.index')) ?>" method="get" class="d-flex">
                <div class="input-group input-group-sm">
                    <input type="search" name="q" class="form-control" value="<?= esc($search, 'attr') ?>"
                        placeholder="Buscar usuário ou e-mail...">
                    <button type="submit" class="btn btn-outline-secondary" title="Buscar">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>

            <?php if (auth()->user()?->can('users.create')): ?>
            <a href="<?= site_url(route_to('admin.users.new')) ?>" class="btn btn-primary btn-sm text-nowrap">
                <i class="bi bi-person-plus me-1"></i> Novo Usuário
            </a>
            <?php endif; ?>
        </div>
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
                        <th style="width: 70px;">#</th>
                        <th>Usuário</th>
                        <th>E-mail</th>
                        <th>Grupos</th>
                        <th class="text-center">Status</th>
                        <th>Último Acesso</th>
                        <th class="text-end" style="width: 130px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Nenhum usuário encontrado.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= esc((string) $user->id) ?></td>
                        <td class="fw-semibold">
                            <?= esc($user->username ?? '-') ?>
                            <?php if ($user->id === auth()->id()): ?>
                            <span class="badge text-bg-light border ms-1">Você</span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($user->email ?? '-') ?></td>
                        <td>
                            <?php foreach ($user->getGroups() as $group): ?>
                            <span class="badge text-bg-primary me-1"><?= esc($group) ?></span>
                            <?php endforeach; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($user->isBanned()): ?>
                            <span class="badge text-bg-danger">Banido</span>
                            <?php elseif ($user->isActivated()): ?>
                            <span class="badge text-bg-success">Ativo</span>
                            <?php else: ?>
                            <span class="badge text-bg-warning">Inativo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted small">
                            <?= $user->last_active ? esc($user->last_active->humanize()) : 'Nunca' ?>
                        </td>
                        <td class="text-end">
                            <?php if (auth()->user()?->can('users.edit')): ?>
                            <a href="<?= site_url(route_to('admin.users.edit', $user->id)) ?>"
                                class="btn btn-outline-primary btn-sm" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>

                            <?php if ($user->id !== auth()->id() && auth()->user()?->can('users.delete')): ?>
                            <form action="<?= site_url(route_to('admin.users.delete', $user->id)) ?>" method="post"
                                class="d-inline"
                                onsubmit="return confirm('Excluir o usuário <?= esc($user->username ?? '', 'js') ?>?');">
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

    <?php if ($pager->getPageCount() > 1): ?>
    <div class="card-footer d-flex justify-content-end">
        <?= $pager->links() ?>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>