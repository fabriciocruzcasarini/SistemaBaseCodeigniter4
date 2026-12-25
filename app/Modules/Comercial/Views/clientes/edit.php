<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.clientes.index')) ?>">Clientes</a></li>
    <li class="breadcrumb-item">
        <a
            href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) ?>"><?= esc($cliente->getNomeExibicao()) ?></a>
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

<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Editar Cliente: <?= esc($cliente->getNomeExibicao()) ?></h3>
        <?php if (auth()->user()?->can('clientes.view')): ?>
        <a href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) ?>"
            class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-eye me-1"></i> Ver Ficha
        </a>
        <?php endif; ?>
    </div>

    <form action="<?= site_url(route_to('admin.clientes.update', $cliente->id)) ?>" method="post"
        enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="card-body">
            <?= $this->include('Modules\Comercial\Views\clientes\_form') ?>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) ?>"
                class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Atualizar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
