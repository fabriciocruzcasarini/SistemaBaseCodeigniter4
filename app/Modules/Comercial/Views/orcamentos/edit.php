<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.orcamentos.index')) ?>">Orçamentos</a></li>
    <li class="breadcrumb-item">
        <a href="<?= site_url(route_to('admin.orcamentos.show', $orcamento->id)) ?>"><?= esc($orcamento->numero_orcamento) ?></a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">Editar</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<form action="<?= site_url(route_to('admin.orcamentos.update', $orcamento->id)) ?>" method="post" id="form-orcamento">
    <?= csrf_field() ?>
    <input type="hidden" name="_method" value="PUT">

    <?= $this->include('Modules\Comercial\Views\orcamentos\_form') ?>

    <div class="card mt-3">
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.orcamentos.show', $orcamento->id)) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Atualizar Orçamento
            </button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= $this->include('Modules\Comercial\Views\orcamentos\_form_scripts') ?>
<?= $this->endSection() ?>