<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.permissions.index')) ?>">Permissões</a></li>
    <li class="breadcrumb-item active" aria-current="page">Editar</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Editar Permissão</h3>
    </div>

    <form action="<?= site_url(route_to('admin.permissions.update', rawurlencode($permission['key']))) ?>"
        method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="card-body">
            <?php if (session('error')): ?>
            <div class="alert alert-danger"><?= esc(session('error')) ?></div>
            <?php endif; ?>

            <div class="mb-3">
                <label for="key" class="form-label">Chave da Permissão</label>
                <input type="text" id="key" class="form-control" value="<?= esc($permission['key'], 'attr') ?>"
                    disabled>
                <div class="form-text">A chave não pode ser alterada para manter a integridade das rotas e verificações.
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Descrição</label>
                <input type="text" name="description" id="description"
                    class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                    value="<?= esc(old('description', $permission['description']), 'attr') ?>" required>
                <?php if (isset($errors['description'])): ?>
                <div class="invalid-feedback"><?= esc($errors['description']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.permissions.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Atualizar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>