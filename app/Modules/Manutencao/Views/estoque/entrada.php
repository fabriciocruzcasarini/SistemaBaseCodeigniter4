<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>">Estoque</a></li>
    <li class="breadcrumb-item active" aria-current="page">Entrada</li>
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

<div class="card card-outline card-success">
    <div class="card-header">
        <h3 class="card-title mb-0"><i class="bi bi-box-arrow-in-down me-1"></i> Registrar Entrada de Peça na Unidade</h3>
    </div>

    <form action="<?= site_url(route_to('admin.manutencao.estoque.entrada')) ?>" method="post">
        <?= csrf_field() ?>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="unidade_id" class="form-label">Unidade de Entrada <span class="text-danger">*</span></label>
                    <select name="unidade_id" id="unidade_id" class="form-select <?= isset($errors['unidade_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Selecione a unidade onde a peça entrou...</option>
                        <?php foreach ($unidades as $un): ?>
                            <option value="<?= (int) $un->id ?>" <?= (int) old('unidade_id', $selectedUnidadeId ?? '') === (int) $un->id ? 'selected' : '' ?>>
                                <?= esc($un->nome_unidade) ?><?= ! empty($un->empresa_nome) ? ' (' . esc($un->empresa_nome) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['unidade_id'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['unidade_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="peca_id" class="form-label">Peça (Catálogo) <span class="text-danger">*</span></label>
                    <select name="peca_id" id="peca_id" class="form-select <?= isset($errors['peca_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Selecione a peça...</option>
                        <?php foreach ($pecas as $peca): ?>
                            <option value="<?= (int) $peca->id ?>" <?= (int) old('peca_id', $selectedPecaId ?? '') === (int) $peca->id ? 'selected' : '' ?>>
                                <?= esc($peca->getIdentificacaoCompleta()) ?> (<?= esc(strtoupper((string) $peca->unidade_medida)) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['peca_id'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['peca_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-3">
                    <label for="quantidade" class="form-label">Quantidade <span class="text-danger">*</span></label>
                    <input type="text"
                           name="quantidade"
                           id="quantidade"
                           class="form-control <?= isset($errors['quantidade']) ? 'is-invalid' : '' ?>"
                           placeholder="Ex.: 10 ou 2,5"
                           value="<?= esc(old('quantidade', ''), 'attr') ?>"
                           required>
                    <?php if (isset($errors['quantidade'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['quantidade']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-3">
                    <label for="custo_unitario" class="form-label">Custo Unitário (R$)</label>
                    <input type="text"
                           name="custo_unitario"
                           id="custo_unitario"
                           class="form-control"
                           placeholder="Ex.: 45,90"
                           value="<?= esc(old('custo_unitario', ''), 'attr') ?>">
                </div>

                <div class="col-md-3">
                    <label for="motivo" class="form-label">Motivo</label>
                    <select name="motivo" id="motivo" class="form-select">
                        <?php foreach ($motivos as $key => $label): ?>
                            <option value="<?= esc($key, 'attr') ?>" <?= old('motivo', 'compra') === $key ? 'selected' : '' ?>>
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="documento_ref" class="form-label">Nota Fiscal / Documento</label>
                    <input type="text"
                           name="documento_ref"
                           id="documento_ref"
                           class="form-control"
                           placeholder="Ex.: NF-12345"
                           value="<?= esc(old('documento_ref', ''), 'attr') ?>"
                           maxlength="80">
                </div>

                <div class="col-md-4">
                    <label for="localizacao" class="form-label">Localização Física na Unidade (opcional)</label>
                    <input type="text"
                           name="localizacao"
                           id="localizacao"
                           class="form-control"
                           placeholder="Ex.: Almoxarifado B - Prat. 04"
                           value="<?= esc(old('localizacao', ''), 'attr') ?>"
                           maxlength="120">
                </div>

                <div class="col-md-3">
                    <label for="estoque_minimo" class="form-label">Estoque Mínimo na Unidade (opcional)</label>
                    <input type="text"
                           name="estoque_minimo"
                           id="estoque_minimo"
                           class="form-control"
                           placeholder="Ex.: 5"
                           value="<?= esc(old('estoque_minimo', ''), 'attr') ?>">
                </div>

                <div class="col-12">
                    <label for="observacao" class="form-label">Observações</label>
                    <textarea name="observacao" id="observacao" rows="2" class="form-control"><?= esc(old('observacao', '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-success">
                <i class="bi bi-check-lg me-1"></i> Confirmar Entrada
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
