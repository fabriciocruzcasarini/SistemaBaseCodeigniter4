<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.enderecos.index')) ?>">Endereços e Filiais</a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">Novo</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Novo Endereço / Unidade</h3>
    </div>

    <form action="<?= site_url(route_to('admin.enderecos.create')) ?>" method="post">
        <?= csrf_field() ?>

        <div class="card-body">
            <?= $this->include('Modules\Empresa\Views\admin\enderecos_empresa\_form') ?>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.enderecos.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
