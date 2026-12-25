<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.chamados.index')) ?>">Chamados</a></li>
    <li class="breadcrumb-item">
        <a href="<?= site_url(route_to('admin.manutencao.chamados.show', $chamado->id)) ?>"><?= esc($chamado->protocolo) ?></a>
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
    <div class="card-header">
        <h3 class="card-title mb-0">Editar Chamado <?= esc($chamado->protocolo) ?></h3>
    </div>

    <form action="<?= site_url(route_to('admin.manutencao.chamados.update', $chamado->id)) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="card-body">
            <?= $this->include('Modules\Manutencao\Views\chamados\_form') ?>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.manutencao.chamados.show', $chamado->id)) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar Alterações
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
