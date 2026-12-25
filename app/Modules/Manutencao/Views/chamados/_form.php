<?php
$errors  = session('errors') ?? [];
$chamado = $chamado ?? null;
?>

<div class="row g-3">
    <?php if ($chamado === null): ?>
        <div class="col-md-8">
            <label for="maquina_id" class="form-label">Máquina / Ativo <span class="text-danger">*</span></label>
            <select name="maquina_id"
                    id="maquina_id"
                    class="form-select <?= isset($errors['maquina_id']) ? 'is-invalid' : '' ?>"
                    required>
                <option value="">Selecione a máquina...</option>
                <?php foreach ($maquinas as $maq): ?>
                    <option value="<?= (int) $maq->id ?>" <?= (int) old('maquina_id', $selectedMaquinaId ?? '') === (int) $maq->id ? 'selected' : '' ?>>
                        <?= esc($maq->getIdentificacaoCompleta()) ?> — <?= esc($maq->nome_unidade ?? '') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['maquina_id'])): ?>
                <div class="invalid-feedback"><?= esc($errors['maquina_id']) ?></div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="col-md-8">
            <label class="form-label">Máquina / Unidade</label>
            <input type="text"
                   class="form-control"
                   value="<?= esc(($chamado->codigo_patrimonio ?? '') . ' — ' . ($chamado->maquina_nome ?? '') . ' (' . ($chamado->nome_unidade ?? '') . ')', 'attr') ?>"
                   disabled>
        </div>
    <?php endif; ?>

    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input type="hidden" name="maquina_parada" value="0">
            <input class="form-check-input"
                   type="checkbox"
                   role="switch"
                   id="maquina_parada"
                   name="maquina_parada"
                   value="1"
                   <?= old('maquina_parada', $chamado?->maquina_parada ?? 0) ? 'checked' : '' ?>>
            <label class="form-check-label fw-semibold text-danger" for="maquina_parada">
                Máquina parada?
            </label>
        </div>
    </div>

    <div class="col-md-4">
        <label for="tipo" class="form-label">Tipo de Manutenção <span class="text-danger">*</span></label>
        <select name="tipo" id="tipo" class="form-select <?= isset($errors['tipo']) ? 'is-invalid' : '' ?>" required>
            <?php foreach ($tipoOptions as $key => $label): ?>
                <option value="<?= esc($key, 'attr') ?>" <?= old('tipo', $chamado?->tipo ?? 'corretiva') === $key ? 'selected' : '' ?>>
                    <?= esc($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-4">
        <label for="prioridade" class="form-label">Prioridade <span class="text-danger">*</span></label>
        <select name="prioridade" id="prioridade" class="form-select <?= isset($errors['prioridade']) ? 'is-invalid' : '' ?>" required>
            <?php foreach ($prioridadeOptions as $key => $label): ?>
                <option value="<?= esc($key, 'attr') ?>" <?= old('prioridade', $chamado?->prioridade ?? 'media') === $key ? 'selected' : '' ?>>
                    <?= esc($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-4">
        <label for="tecnico_id" class="form-label">Técnico Responsável</label>
        <select name="tecnico_id" id="tecnico_id" class="form-select">
            <option value="">Atribuir depois...</option>
            <?php foreach ($tecnicos as $tec): ?>
                <option value="<?= (int) $tec->id ?>" <?= (int) old('tecnico_id', $chamado?->tecnico_id ?? '') === (int) $tec->id ? 'selected' : '' ?>>
                    <?= esc($tec->username) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-12">
        <label for="titulo" class="form-label">Título Resumido <span class="text-danger">*</span></label>
        <input type="text"
               name="titulo"
               id="titulo"
               class="form-control <?= isset($errors['titulo']) ? 'is-invalid' : '' ?>"
               placeholder="Ex.: Vazamento hidráulico no pistão principal"
               value="<?= esc(old('titulo', $chamado?->titulo ?? ''), 'attr') ?>"
               maxlength="180"
               required>
        <?php if (isset($errors['titulo'])): ?>
            <div class="invalid-feedback"><?= esc($errors['titulo']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-12">
        <label for="descricao_problema" class="form-label">Descrição Detalhada do Problema <span class="text-danger">*</span></label>
        <textarea name="descricao_problema"
                  id="descricao_problema"
                  rows="4"
                  class="form-control <?= isset($errors['descricao_problema']) ? 'is-invalid' : '' ?>"
                  required><?= esc(old('descricao_problema', $chamado?->descricao_problema ?? '')) ?></textarea>
        <?php if (isset($errors['descricao_problema'])): ?>
            <div class="invalid-feedback"><?= esc($errors['descricao_problema']) ?></div>
        <?php endif; ?>
    </div>

    <?php if ($chamado !== null): ?>
        <div class="col-md-6">
            <label for="diagnostico" class="form-label">Diagnóstico Técnico</label>
            <textarea name="diagnostico" id="diagnostico" rows="3" class="form-control"><?= esc(old('diagnostico', $chamado->diagnostico ?? '')) ?></textarea>
        </div>

        <div class="col-md-6">
            <label for="solucao_aplicada" class="form-label">Solução Aplicada</label>
            <textarea name="solucao_aplicada" id="solucao_aplicada" rows="3" class="form-control"><?= esc(old('solucao_aplicada', $chamado->solucao_aplicada ?? '')) ?></textarea>
        </div>
    <?php endif; ?>
</div>
