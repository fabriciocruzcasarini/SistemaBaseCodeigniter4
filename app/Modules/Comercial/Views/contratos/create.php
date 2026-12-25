<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.clientes.index')) ?>">Clientes</a></li>
    <li class="breadcrumb-item">
        <a
            href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) ?>"><?= esc($cliente->getNomeExibicao()) ?></a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">Novo Contrato</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session('error')): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= esc(session('error')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
</div>
<?php endif; ?>

<?php if (! empty($orcamentoOrigem)): ?>
    <div class="alert alert-info d-flex align-items-center gap-2">
        <i class="bi bi-file-earmark-check fs-5"></i>
        <div>
            Gerando contrato a partir do orçamento aprovado <strong><?= esc($orcamentoOrigem->numero_orcamento) ?></strong>
            (Valor total: <strong><?= esc($orcamentoOrigem->getValorTotalFormatado()) ?></strong>).
            Os campos abaixo foram pré-preenchidos e podem ser ajustados antes de salvar.
        </div>
    </div>
<?php endif; ?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Novo Contrato — <?= esc($cliente->getNomeExibicao()) ?></h3>
    </div>

    <form action="<?= site_url(route_to('admin.clientes.contratos.create', $cliente->id)) ?>" method="post"
        enctype="multipart/form-data">
        <?= csrf_field() ?>
        <?php if (! empty($orcamentoOrigem) || old('orcamento_id')): ?>
            <input type="hidden" name="orcamento_id" value="<?= esc((string) old('orcamento_id', (string) ($orcamentoOrigem->id ?? '')), 'attr') ?>">
        <?php endif; ?>
        <div class="card-body">
            <?= $this->include('Modules\Comercial\Views\contratos\_form') ?>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) . '#hub-contratos' ?>"
                class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar Contrato
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
