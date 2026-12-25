<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.produtos.index')) ?>">Produtos e Serviços</a></li>
    <li class="breadcrumb-item">
        <a href="<?= site_url(route_to('admin.produtos.show', $produto->id)) ?>"><?= esc($produto->codigo) ?></a>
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
        <h3 class="card-title mb-0">Editar: <?= esc($produto->codigo) ?> — <?= esc($produto->nome) ?></h3>
    </div>

    <form action="<?= site_url(route_to('admin.produtos.update', $produto->id)) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="card-body">
            <?= $this->include('Modules\Comercial\Views\produtos\_form') ?>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.produtos.show', $produto->id)) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Atualizar Produto
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tipoSelect = document.getElementById('tipo');
    const grupoNcm = document.getElementById('grupo-ncm');
    const grupoServico = document.getElementById('grupo-codigo-servico');
    const custoInput = document.getElementById('preco_custo');
    const vendaInput = document.getElementById('preco_venda');
    const previewMargem = document.getElementById('preview-margem');

    function parseValor(str) {
        if (!str) return null;
        let clean = str.replace(/[^\d,.\-]/g, '');
        if (!clean) return null;
        if (clean.includes(',')) {
            clean = clean.replace(/\./g, '').replace(',', '.');
        }
        const num = parseFloat(clean);
        return Number.isNaN(num) ? null : num;
    }

    function atualizarCamposTipo() {
        if (!tipoSelect) return;
        const isServico = tipoSelect.value === 'servico';
        if (grupoNcm) grupoNcm.classList.toggle('d-none', isServico);
        if (grupoServico) grupoServico.classList.toggle('d-none', !isServico);
    }

    function atualizarMargem() {
        if (!previewMargem) return;
        const custo = parseValor(custoInput ? custoInput.value : '');
        const venda = parseValor(vendaInput ? vendaInput.value : '');

        if (custo === null || venda === null || venda <= 0) {
            previewMargem.textContent = '—';
            previewMargem.classList.remove('text-success', 'text-danger');
            return;
        }

        const margem = ((venda - custo) / venda) * 100;
        previewMargem.textContent = margem.toFixed(2).replace('.', ',') + '%';
        previewMargem.classList.toggle('text-success', margem >= 0);
        previewMargem.classList.toggle('text-danger', margem < 0);
    }

    if (tipoSelect) tipoSelect.addEventListener('change', atualizarCamposTipo);
    if (custoInput) custoInput.addEventListener('input', atualizarMargem);
    if (vendaInput) vendaInput.addEventListener('input', atualizarMargem);

    atualizarCamposTipo();
    atualizarMargem();
});
</script>
<?= $this->endSection() ?>