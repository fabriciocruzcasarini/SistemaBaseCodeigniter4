<?php
$errors  = session('errors') ?? [];
$maquina = $maquina ?? null;
?>

<div class="row g-3">
    <?php if ($isGlobalAdmin && $maquina === null): ?>
        <div class="col-md-6">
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

    <div class="col-md-6">
        <label for="unidade_id" class="form-label">Unidade / Planta <span class="text-danger">*</span></label>
        <select name="unidade_id"
                id="unidade_id"
                class="form-select <?= isset($errors['unidade_id']) ? 'is-invalid' : '' ?>"
                required>
            <option value="">Selecione a unidade...</option>
            <?php foreach ($unidades as $un): ?>
                <option value="<?= (int) $un->id ?>" <?= (int) old('unidade_id', $maquina?->unidade_id ?? '') === (int) $un->id ? 'selected' : '' ?>>
                    <?= esc($un->nome_unidade) ?><?= ! empty($un->empresa_nome) ? ' (' . esc($un->empresa_nome) . ')' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['unidade_id'])): ?>
            <div class="invalid-feedback"><?= esc($errors['unidade_id']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="codigo_patrimonio" class="form-label">Código Patrimonial <span class="text-danger">*</span></label>
        <input type="text"
               name="codigo_patrimonio"
               id="codigo_patrimonio"
               class="form-control text-uppercase <?= isset($errors['codigo_patrimonio']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('codigo_patrimonio', $maquina?->codigo_patrimonio ?? ''), 'attr') ?>"
               maxlength="60"
               required>
        <?php if (isset($errors['codigo_patrimonio'])): ?>
            <div class="invalid-feedback"><?= esc($errors['codigo_patrimonio']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-8">
        <label for="nome" class="form-label">Nome da Máquina <span class="text-danger">*</span></label>
        <input type="text"
               name="nome"
               id="nome"
               class="form-control <?= isset($errors['nome']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('nome', $maquina?->nome ?? ''), 'attr') ?>"
               maxlength="180"
               required>
        <?php if (isset($errors['nome'])): ?>
            <div class="invalid-feedback"><?= esc($errors['nome']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="fabricante" class="form-label">Fabricante</label>
        <input type="text"
               name="fabricante"
               id="fabricante"
               class="form-control <?= isset($errors['fabricante']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('fabricante', $maquina?->fabricante ?? ''), 'attr') ?>"
               maxlength="120">
    </div>

    <div class="col-md-4">
        <label for="modelo" class="form-label">Modelo</label>
        <input type="text"
               name="modelo"
               id="modelo"
               class="form-control <?= isset($errors['modelo']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('modelo', $maquina?->modelo ?? ''), 'attr') ?>"
               maxlength="120">
    </div>

    <div class="col-md-4">
        <label for="numero_serie" class="form-label">Número de Série</label>
        <input type="text"
               name="numero_serie"
               id="numero_serie"
               class="form-control <?= isset($errors['numero_serie']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('numero_serie', $maquina?->numero_serie ?? ''), 'attr') ?>"
               maxlength="100">
    </div>

    <div class="col-md-4">
        <label for="setor_linha" class="form-label">Setor / Linha de Produção</label>
        <input type="text"
               name="setor_linha"
               id="setor_linha"
               class="form-control <?= isset($errors['setor_linha']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('setor_linha', $maquina?->setor_linha ?? ''), 'attr') ?>"
               maxlength="120">
    </div>

    <div class="col-md-3">
        <label for="criticidade" class="form-label">Criticidade <span class="text-danger">*</span></label>
        <select name="criticidade"
                id="criticidade"
                class="form-select <?= isset($errors['criticidade']) ? 'is-invalid' : '' ?>"
                required>
            <?php foreach ($criticidadeOptions as $key => $label): ?>
                <option value="<?= esc($key, 'attr') ?>" <?= old('criticidade', $maquina?->criticidade ?? 'media') === $key ? 'selected' : '' ?>>
                    <?= esc($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-3">
        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status"
                id="status"
                class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>"
                required>
            <?php foreach ($statusOptions as $key => $label): ?>
                <option value="<?= esc($key, 'attr') ?>" <?= old('status', $maquina?->status ?? 'operacional') === $key ? 'selected' : '' ?>>
                    <?= esc($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-2">
        <label for="data_aquisicao" class="form-label">Aquisição</label>
        <input type="date"
               name="data_aquisicao"
               id="data_aquisicao"
               class="form-control <?= isset($errors['data_aquisicao']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('data_aquisicao', $maquina?->data_aquisicao ?? ''), 'attr') ?>">
    </div>

    <div class="col-12">
        <label for="observacoes" class="form-label">Observações Técnicas</label>
        <textarea name="observacoes"
                  id="observacoes"
                  rows="3"
                  class="form-control <?= isset($errors['observacoes']) ? 'is-invalid' : '' ?>"><?= esc(old('observacoes', $maquina?->observacoes ?? '')) ?></textarea>
    </div>
</div>