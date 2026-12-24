<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.groups.index')) ?>">Grupos</a></li>
    <li class="breadcrumb-item active" aria-current="page">Editar</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$errors   = session('errors') ?? [];
$selected = old('permissions') !== null ? (array) old('permissions') : $group['permissions'];
?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Editar Grupo: <code><?= esc($group['key']) ?></code></h3>
    </div>

    <form action="<?= site_url(route_to('admin.groups.update', rawurlencode($group['key']))) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="card-body">
            <?php if (session('error')): ?>
            <div class="alert alert-danger"><?= esc(session('error')) ?></div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="key" class="form-label">Chave do Grupo</label>
                    <input type="text" id="key" class="form-control" value="<?= esc($group['key'], 'attr') ?>" disabled>
                </div>

                <div class="col-md-4">
                    <label for="title" class="form-label">Título</label>
                    <input type="text" name="title" id="title"
                        class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                        value="<?= esc(old('title', $group['title']), 'attr') ?>" required>
                    <?php if (isset($errors['title'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['title']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label for="description" class="form-label">Descrição</label>
                    <input type="text" name="description" id="description"
                        class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                        value="<?= esc(old('description', $group['description']), 'attr') ?>">
                    <?php if (isset($errors['description'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['description']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <h5 class="mb-3">Matriz de Permissões</h5>
            <div class="row g-3">
                <?php foreach ($groupedPermissions as $resource => $perms): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border">
                        <div class="card-header py-2 bg-body-tertiary fw-semibold text-uppercase small">
                            <?= esc($resource) ?>
                        </div>
                        <div class="card-body py-2">
                            <?php foreach ($perms as $permKey => $permDesc): ?>
                            <?php
                                    $isChecked = in_array($permKey, $selected, true)
                                        || in_array($resource . '.*', $selected, true);
                                    ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="permissions[]"
                                    value="<?= esc($permKey, 'attr') ?>"
                                    id="perm_<?= esc(str_replace('.', '_', $permKey), 'attr') ?>"
                                    <?= $isChecked ? 'checked' : '' ?>>
                                <label class="form-check-label"
                                    for="perm_<?= esc(str_replace('.', '_', $permKey), 'attr') ?>">
                                    <code><?= esc($permKey) ?></code>
                                    <small class="d-block text-muted"><?= esc($permDesc) ?></small>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.groups.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Atualizar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>