<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.orcamentos.index')) ?>">Orçamentos</a></li>
    <li class="breadcrumb-item active" aria-current="page">Novo</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<form action="<?= site_url(route_to('admin.orcamentos.create')) ?>" method="post" id="form-orcamento">
    <?= csrf_field() ?>

    <?= $this->include('Modules\Comercial\Views\orcamentos\_form') ?>

    <div class="card mt-3">
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.orcamentos.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar Orçamento
            </button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= $this->include('Modules\Comercial\Views\orcamentos\_form_scripts') ?>
<?= $this->endSection() ?>