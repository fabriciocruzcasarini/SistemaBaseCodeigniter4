<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.permissions.index')) ?>">Permissões</a></li>
    <li class="breadcrumb-item active" aria-current="page">Nova</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Nova Permissão</h3>
    </div>

    <form action="<?= site_url(route_to('admin.permissions.create')) ?>" method="post">
        <?= csrf_field() ?>

        <div class="card-body">
            <?php if (session('error')): ?>
            <div class="alert alert-danger"><?= esc(session('error')) ?></div>
            <?php endif; ?>

            <div class="mb-3">
                <label for="key" class="form-label">Chave da Permissão</label>
                <input type="text" name="key" id="key"
                    class="form-control <?= isset($errors['key']) ? 'is-invalid' : '' ?>"
                    value="<?= esc(old('key', ''), 'attr') ?>" placeholder="Ex: clientes.editar" required>
                <div class="form-text">Use letras minúsculas no padrão <code>recurso.acao</code>.</div>
                <?php if (isset($errors['key'])): ?>
                <div class="invalid-feedback"><?= esc($errors['key']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Descrição</label>
                <input type="text" name="description" id="description"
                    class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                    value="<?= esc(old('description', ''), 'attr') ?>"
                    placeholder="Ex: Permite editar dados de clientes" required>
                <?php if (isset($errors['description'])): ?>
                <div class="invalid-feedback"><?= esc($errors['description']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.permissions.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>