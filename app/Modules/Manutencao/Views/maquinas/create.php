<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.maquinas.index')) ?>">Máquinas</a></li>
    <li class="breadcrumb-item active" aria-current="page">Nova</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Cadastrar Nova Máquina</h3>
    </div>

    <form action="<?= site_url(route_to('admin.manutencao.maquinas.create')) ?>" method="post">
        <?= csrf_field() ?>

        <div class="card-body">
            <?= $this->include('Modules\Manutencao\Views\maquinas\_form') ?>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.manutencao.maquinas.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar Máquina
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>