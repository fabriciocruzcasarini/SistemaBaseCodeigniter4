<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.produtos.index')) ?>">Produtos e Serviços</a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= esc($produto->codigo) ?></li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$statusBadge = $produto->getStatusBadge();
$imagemUrl   = $produto->getImagemUrl();
$margem      = $produto->getMargemLucroPercentual();
?>

<?php if (session('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= esc(session('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<?php if (session('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<div class="card card-outline card-primary mb-3">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <?php if ($imagemUrl !== null): ?>
                <img src="<?= esc($imagemUrl, 'attr') ?>"
                     alt="<?= esc($produto->nome, 'attr') ?>"
                     class="rounded border object-fit-cover"
                     style="width: 72px; height: 72px;">
            <?php else: ?>
                <div class="rounded border bg-body-secondary d-flex align-items-center justify-content-center text-muted fs-2"
                     style="width: 72px; height: 72px;">
                    <i class="bi <?= $produto->tipo === 'servico' ? 'bi-tools' : 'bi-box-seam' ?>"></i>
                </div>
            <?php endif; ?>

            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <span class="badge text-bg-dark"><?= esc($produto->codigo) ?></span>
                    <span class="badge <?= esc($produto->getTipoBadgeClass(), 'attr') ?>">
                        <?= esc($produto->getTipoLabel()) ?>
                    </span>
                    <span class="badge <?= esc($statusBadge['badge'], 'attr') ?>">
                        <?= esc($statusBadge['label']) ?>
                    </span>
                </div>
                <h4 class="mb-0"><?= esc($produto->nome) ?></h4>
                <?php if ($isGlobalAdmin && ! empty($produto->empresa_nome)): ?>
                    <small class="text-muted">Empresa: <?= esc($produto->empresa_nome) ?></small>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="<?= site_url(route_to('admin.produtos.index')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Voltar
            </a>

            <?php if (auth()->user()?->can('produtos.edit')): ?>
                <a href="<?= site_url(route_to('admin.produtos.edit', $produto->id)) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Editar
                </a>
            <?php endif; ?>

            <?php if (auth()->user()?->can('produtos.delete')): ?>
                <form action="<?= site_url(route_to('admin.produtos.delete', $produto->id)) ?>"
                      method="post"
                      class="d-inline"
                      onsubmit="return confirm('Deseja realmente excluir <?= esc($produto->nome, 'js') ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash me-1"></i> Excluir
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="info-box mb-0">
            <span class="info-box-icon text-bg-primary shadow-sm">
                <i class="bi bi-tag"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Preço de Venda</span>
                <span class="info-box-number fs-5"><?= esc($produto->getPrecoVendaFormatado()) ?></span>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="info-box mb-0">
            <span class="info-box-icon text-bg-secondary shadow-sm">
                <i class="bi bi-cash-coin"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Preço de Custo (Interno)</span>
                <span class="info-box-number fs-5"><?= esc($produto->getPrecoCustoFormatado()) ?></span>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="info-box mb-0">
            <span class="info-box-icon <?= $margem !== null && $margem < 0 ? 'text-bg-danger' : 'text-bg-success' ?> shadow-sm">
                <i class="bi bi-graph-up-arrow"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Margem de Lucro</span>
                <span class="info-box-number fs-5"><?= esc($produto->getMargemLucroFormatada()) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">Informações Cadastrais e Comerciais</h3>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Código / SKU</dt>
            <dd class="col-sm-9"><code><?= esc($produto->codigo) ?></code></dd>

            <dt class="col-sm-3">Tipo</dt>
            <dd class="col-sm-9"><?= esc($produto->getTipoLabel()) ?></dd>

            <dt class="col-sm-3">Categoria</dt>
            <dd class="col-sm-9"><?= esc($produto->categoria ?: '—') ?></dd>

            <dt class="col-sm-3">Unidade de Medida</dt>
            <dd class="col-sm-9"><?= esc($produto->getUnidadeLabel()) ?></dd>

            <?php if ($produto->tipo === 'produto'): ?>
                <dt class="col-sm-3">NCM</dt>
                <dd class="col-sm-9"><?= esc($produto->getNcmFormatado()) ?></dd>
            <?php else: ?>
                <dt class="col-sm-3">Código do Serviço</dt>
                <dd class="col-sm-9"><?= esc($produto->codigo_servico ?: '—') ?></dd>
            <?php endif; ?>

            <dt class="col-sm-3">Descrição</dt>
            <dd class="col-sm-9">
                <?php if (! empty($produto->descricao)): ?>
                    <?= nl2br(esc($produto->descricao)) ?>
                <?php else: ?>
                    <span class="text-muted">Nenhuma descrição informada.</span>
                <?php endif; ?>
            </dd>

            <dt class="col-sm-3">Cadastrado em</dt>
            <dd class="col-sm-9">
                <?= $produto->created_at ? esc($produto->created_at->format('d/m/Y H:i')) : '—' ?>
            </dd>

            <dt class="col-sm-3">Última atualização</dt>
            <dd class="col-sm-9 mb-0">
                <?= $produto->updated_at ? esc($produto->updated_at->format('d/m/Y H:i')) : '—' ?>
            </dd>
        </dl>
    </div>
</div>
<?= $this->endSection() ?>