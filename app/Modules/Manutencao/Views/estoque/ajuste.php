<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>">Estoque</a></li>
    <li class="breadcrumb-item active" aria-current="page">Ajuste de Inventário</li>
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

<div class="card card-outline card-warning">
    <div class="card-header">
        <h3 class="card-title mb-0"><i class="bi bi-sliders me-1"></i> Ajuste de Inventário por Unidade</h3>
    </div>

    <form action="<?= site_url(route_to('admin.manutencao.estoque.ajuste')) ?>" method="post">
        <?= csrf_field() ?>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="unidade_id" class="form-label">Unidade <span class="text-danger">*</span></label>
                    <select name="unidade_id" id="unidade_id" class="form-select <?= isset($errors['unidade_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Selecione a unidade...</option>
                        <?php foreach ($unidades as $un): ?>
                            <option value="<?= (int) $un->id ?>" <?= (int) old('unidade_id', $selectedUnidadeId ?? '') === (int) $un->id ? 'selected' : '' ?>>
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
                                <?= esc($peca->getIdentificacaoCompleta()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="tipo" class="form-label">Tipo de Ajuste <span class="text-danger">*</span></label>
                    <select name="tipo" id="tipo" class="form-select <?= isset($errors['tipo']) ? 'is-invalid' : '' ?>" required>
                        <option value="ajuste_positivo" <?= old('tipo') === 'ajuste_positivo' ? 'selected' : '' ?>>Ajuste Positivo (+) — Sobra de Inventário</option>
                        <option value="ajuste_negativo" <?= old('tipo') === 'ajuste_negativo' ? 'selected' : '' ?>>Ajuste Negativo (-) — Falta de Inventário</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="quantidade" class="form-label">Quantidade do Ajuste <span class="text-danger">*</span></label>
                    <input type="text"
                           name="quantidade"
                           id="quantidade"
                           class="form-control <?= isset($errors['quantidade']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('quantidade', ''), 'attr') ?>"
                           required>
                </div>

                <div class="col-12">
                    <label for="observacao" class="form-label">Justificativa Obrigatória <span class="text-danger">*</span></label>
                    <textarea name="observacao"
                              id="observacao"
                              rows="3"
                              class="form-control <?= isset($errors['observacao']) ? 'is-invalid' : '' ?>"
                              required><?= esc(old('observacao', '')) ?></textarea>
                    <?php if (isset($errors['observacao'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['observacao']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-warning">
                <i class="bi bi-check-lg me-1"></i> Registrar Ajuste
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
