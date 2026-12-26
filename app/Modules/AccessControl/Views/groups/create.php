<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.groups.index')) ?>">Grupos</a></li>
    <li class="breadcrumb-item active" aria-current="page">Novo</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$errors      = session('errors') ?? [];
$oldSelected = (array) old('permissions', []);
$this->setVar('selectedPermissions', $oldSelected);
?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Novo Grupo</h3>
    </div>

    <form action="<?= site_url(route_to('admin.groups.create')) ?>" method="post">
        <?= csrf_field() ?>

        <div class="card-body">
            <?php if (session('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= esc(session('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="key" class="form-label">Chave do Grupo</label>
                    <input type="text"
                           name="key"
                           id="key"
                           class="form-control <?= isset($errors['key']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('key', ''), 'attr') ?>"
                           placeholder="Ex: financeiro"
                           required>
                    <?php if (isset($errors['key'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['key']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label for="title" class="form-label">Título</label>
                    <input type="text"
                           name="title"
                           id="title"
                           class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('title', ''), 'attr') ?>"
                           placeholder="Ex: Financeiro"
                           required>
                    <?php if (isset($errors['title'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['title']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label for="description" class="form-label">Descrição</label>
                    <input type="text"
                           name="description"
                           id="description"
                           class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('description', ''), 'attr') ?>"
                           placeholder="Resumo das responsabilidades">
                    <?php if (isset($errors['description'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['description']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <h5 class="mb-2">Matriz de Permissões</h5>
            <?= $this->include('Modules\AccessControl\Views\partials\_permissions_cards') ?>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.groups.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>