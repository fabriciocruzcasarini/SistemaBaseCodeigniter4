<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.pecas.index')) ?>">Peças</a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= esc($peca->codigo_sku) ?></li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (session('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= esc(session('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<div class="card card-outline card-primary mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="card-title mb-0"><?= esc($peca->getIdentificacaoCompleta()) ?></h3>
            <?php if ($peca->ativo): ?>
                <span class="badge text-bg-success ms-2">Ativa</span>
            <?php else: ?>
                <span class="badge text-bg-secondary ms-2">Inativa</span>
            <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
            <?php if (auth()->user()?->can('estoque.entrada')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.entrada_form')) . '?peca_id=' . (int) $peca->id ?>" class="btn btn-success btn-sm">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Registrar Entrada
                </a>
            <?php endif; ?>
            <?php if (auth()->user()?->can('pecas.edit')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.pecas.edit', $peca->id)) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Editar
                </a>
            <?php endif; ?>
            <a href="<?= site_url(route_to('admin.manutencao.pecas.index')) ?>" class="btn btn-outline-secondary btn-sm">Voltar</a>
        </div>
    </div>

    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Categoria</div>
                <div class="fw-semibold"><?= esc($peca->categoria ?: '—') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Unidade de Medida</div>
                <div class="fw-semibold"><?= esc($peca->getUnidadeMedidaLabel()) ?></div>
            </div>
            <?php if (! empty($peca->descricao)): ?>
                <div class="col-12">
                    <div class="text-muted small">Descrição</div>
                    <div><?= nl2br(esc($peca->descricao)) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card card-outline card-secondary">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Saldos por Unidade</h3>
        <?php if (auth()->user()?->can('estoque.list')): ?>
            <a href="<?= site_url(route_to('admin.manutencao.estoque.movimentacoes')) . '?peca_id=' . (int) $peca->id ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left-right me-1"></i> Ver Kardex desta Peça
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Unidade / Almoxarifado</th>
                        <th>Localização Física</th>
                        <th class="text-end">Saldo Atual</th>
                        <th class="text-end">Estoque Mínimo</th>
                        <th class="text-end">Último Custo</th>
                        <th class="text-center">Situação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($saldos)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Nenhuma entrada registrada em unidades até o momento.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($saldos as $saldo): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($saldo->nome_unidade ?? '—') ?></td>
                                <td><?= esc($saldo->localizacao ?: '—') ?></td>
                                <td class="text-end fw-semibold">
                                    <?= esc($saldo->getEstoqueAtualFormatado()) ?> <?= esc(strtoupper((string) $peca->unidade_medida)) ?>
                                </td>
                                <td class="text-end"><?= esc($saldo->getEstoqueMinimoFormatado()) ?></td>
                                <td class="text-end"><?= esc($saldo->getUltimoCustoFormatado()) ?></td>
                                <td class="text-center">
                                    <?php if ($saldo->isAbaixoDoMinimo()): ?>
                                        <span class="badge text-bg-danger">Abaixo do Mínimo</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-success">Normal</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>