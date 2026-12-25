<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.clientes.index')) ?>">Clientes</a></li>
    <li class="breadcrumb-item active" aria-current="page">Novo</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $trashClienteId = session('trash_cliente_id'); ?>

<?php if (session('error')): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><?= esc(session('error')) ?></span>
        <?php if (! empty($trashClienteId) && auth()->user()?->can('clientes.restore')): ?>
        <form action="<?= site_url(route_to('admin.clientes.restore', (int) $trashClienteId)) ?>" method="post"
            class="d-inline" onsubmit="return confirm('Deseja reativar este cadastro de cliente existente?');">
            <?= csrf_field() ?>
            <?php if (! empty($orcamentoOrigem) || old('orcamento_id')): ?>
            <input type="hidden" name="orcamento_id" value="<?= esc((string) old('orcamento_id', (string) ($orcamentoOrigem->id ?? '')), 'attr') ?>">
        <?php endif; ?>
            <button type="submit" class="btn btn-success btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Reativar Cliente Existente
            </button>
        </form>
        <?php endif; ?>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
</div>
<?php endif; ?>

<?php if (! empty($orcamentoOrigem)): ?>
    <?php $docDigitsOrigem = preg_replace('/\D/', '', (string) ($orcamentoOrigem->cliente_documento ?? '')) ?? ''; ?>
    <div class="alert alert-info d-flex align-items-center gap-2">
        <i class="bi bi-link-45deg fs-5"></i>
        <div>
            Cadastrando cliente a partir do orçamento <strong><?= esc($orcamentoOrigem->numero_orcamento) ?></strong>.
            Ao salvar, o orçamento será vinculado automaticamente a este cliente.
            <?php if (strlen($docDigitsOrigem) === 11): ?>
                <div class="small mt-1 text-warning-emphasis">
                    <strong>Atenção:</strong> o orçamento continha um CPF; como o cadastro de Clientes é apenas PJ, informe o CNPJ válido abaixo.
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Novo Cliente</h3>
    </div>

    <form action="<?= site_url(route_to('admin.clientes.create')) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="card-body">
            <?= $this->include('Modules\Comercial\Views\clientes\_form') ?>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.clientes.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
