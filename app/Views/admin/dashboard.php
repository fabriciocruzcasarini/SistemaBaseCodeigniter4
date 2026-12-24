<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4 col-md-6">
        <div class="small-box text-bg-primary">
            <div class="inner">
                <h3><?= esc((string) $totalUsers) ?></h3>
                <p>Usuários Cadastrados</p>
            </div>
            <i class="small-box-icon bi bi-people-fill"></i>
            <a href="<?= site_url('admin/users') ?>" class="small-box-footer link-light link-underline-opacity-0">
                Ver detalhes <i class="bi bi-arrow-right-circle"></i>
            </a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>