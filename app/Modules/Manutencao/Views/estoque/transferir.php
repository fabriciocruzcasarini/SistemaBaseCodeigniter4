<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>">Estoque</a></li>
    <li class="breadcrumb-item active" aria-current="page">Transferência</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>

<?php if (session('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endif; ?>

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title mb-0"><i class="bi bi-arrow-left-right me-1"></i> Transferir Peça entre Unidades</h3>
    </div>

    <form action="<?= site_url(route_to('admin.manutencao.estoque.transferir')) ?>" method="post">
        <?= csrf_field() ?>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="unidade_origem_id" class="form-label">Unidade de Origem <span class="text-danger">*</span></label>
                    <select name="unidade_origem_id" id="unidade_origem_id" class="form-select <?= isset($errors['unidade_origem_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Selecione a unidade de saída...</option>
                        <?php foreach ($unidades as $un): ?>
                            <option value="<?= (int) $un->id ?>" <?= (int) old('unidade_origem_id', $selectedUnidadeId ?? '') === (int) $un->id ? 'selected' : '' ?>>
                                <?= esc($un->nome_unidade) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="unidade_destino_id" class="form-label">Unidade de Destino <span class="text-danger">*</span></label>
                    <select name="unidade_destino_id" id="unidade_destino_id" class="form-select <?= isset($errors['unidade_destino_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Selecione a unidade que receberá a peça...</option>
                        <?php foreach ($unidades as $un): ?>
                            <option value="<?= (int) $un->id ?>" <?= (int) old('unidade_destino_id', '') === (int) $un->id ? 'selected' : '' ?>>
                                <?= esc($un->nome_unidade) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="peca_id" class="form-label">Peça <span class="text-danger">*</span></label>
                    <select name="peca_id" id="peca_id" class="form-select <?= isset($errors['peca_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Selecione a peça...</option>
                        <?php foreach ($pecas as $peca): ?>
                            <option value="<?= (int) $peca->id ?>" <?= (int) old('peca_id', $selectedPecaId ?? '') === (int) $peca->id ? 'selected' : '' ?>>
                                <?= esc($peca->getIdentificacaoCompleta()) ?> (<?= esc(strtoupper((string) $peca->unidade_medida)) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="quantidade" class="form-label">Quantidade <span class="text-danger">*</span></label>
                    <input type="text"
                           name="quantidade"
                           id="quantidade"
                           class="form-control <?= isset($errors['quantidade']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('quantidade', ''), 'attr') ?>"
                           required>
                </div>

                <div class="col-md-3">
                    <label for="documento_ref" class="form-label">Guia / Documento</label>
                    <input type="text"
                           name="documento_ref"
                           id="documento_ref"
                           class="form-control"
                           value="<?= esc(old('documento_ref', ''), 'attr') ?>"
                           maxlength="80">
                </div>

                <div class="col-12">
                    <label for="observacao" class="form-label">Observações</label>
                    <textarea name="observacao" id="observacao" rows="2" class="form-control"><?= esc(old('observacao', '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-info text-white">
                <i class="bi bi-check-lg me-1"></i> Confirmar Transferência
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
