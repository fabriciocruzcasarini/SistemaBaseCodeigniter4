<?php
$errors = session('errors') ?? [];
$peca   = $peca ?? null;
?>

<div class="row g-3">
    <?php if ($isGlobalAdmin && $peca === null): ?>
        <div class="col-md-12">
            <label for="empresa_id" class="form-label">Empresa <span class="text-danger">*</span></label>
            <select name="empresa_id"
                    id="empresa_id"
                    class="form-select <?= isset($errors['empresa_id']) ? 'is-invalid' : '' ?>"
                    required>
                <option value="">Selecione...</option>
                <?php foreach ($empresas as $emp): ?>
                    <option value="<?= (int) $emp->id ?>" <?= (int) old('empresa_id', $selectedEmpresaId ?? '') === (int) $emp->id ? 'selected' : '' ?>>
                        <?= esc($emp->nome_fantasia) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['empresa_id'])): ?>
                <div class="invalid-feedback"><?= esc($errors['empresa_id']) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="col-md-4">
        <label for="codigo_sku" class="form-label">Código SKU <span class="text-danger">*</span></label>
        <input type="text"
               name="codigo_sku"
               id="codigo_sku"
               class="form-control text-uppercase <?= isset($errors['codigo_sku']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('codigo_sku', $peca?->codigo_sku ?? ''), 'attr') ?>"
               maxlength="60"
               required>
        <?php if (isset($errors['codigo_sku'])): ?>
            <div class="invalid-feedback"><?= esc($errors['codigo_sku']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-8">
        <label for="nome" class="form-label">Nome da Peça <span class="text-danger">*</span></label>
        <input type="text"
               name="nome"
               id="nome"
               class="form-control <?= isset($errors['nome']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('nome', $peca?->nome ?? ''), 'attr') ?>"
               maxlength="180"
               required>
        <?php if (isset($errors['nome'])): ?>
            <div class="invalid-feedback"><?= esc($errors['nome']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-5">
        <label for="categoria" class="form-label">Categoria</label>
        <input type="text"
               name="categoria"
               id="categoria"
               class="form-control <?= isset($errors['categoria']) ? 'is-invalid' : '' ?>"
               placeholder="Ex.: Rolamentos, Elétrica, Hidráulica..."
               value="<?= esc(old('categoria', $peca?->categoria ?? ''), 'attr') ?>"
               maxlength="100">
    </div>

    <div class="col-md-4">
        <label for="unidade_medida" class="form-label">Unidade de Medida <span class="text-danger">*</span></label>
        <select name="unidade_medida"
                id="unidade_medida"
                class="form-select <?= isset($errors['unidade_medida']) ? 'is-invalid' : '' ?>"
                required>
            <?php foreach ($unidadesMedida as $key => $label): ?>
                <option value="<?= esc($key, 'attr') ?>" <?= old('unidade_medida', $peca?->unidade_medida ?? 'un') === $key ? 'selected' : '' ?>>
                    <?= esc($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input type="hidden" name="ativo" value="0">
            <input class="form-check-input"
                   type="checkbox"
                   role="switch"
                   id="ativo"
                   name="ativo"
                   value="1"
                   <?= old('ativo', $peca?->ativo ?? 1) ? 'checked' : '' ?>>
            <label class="form-check-label" for="ativo">Peça ativa</label>
        </div>
    </div>

    <div class="col-12">
        <label for="descricao" class="form-label">Especificação / Descrição</label>
        <textarea name="descricao"
                  id="descricao"
                  rows="3"
                  class="form-control <?= isset($errors['descricao']) ? 'is-invalid' : '' ?>"><?= esc(old('descricao', $peca?->descricao ?? '')) ?></textarea>
    </div>
</div>