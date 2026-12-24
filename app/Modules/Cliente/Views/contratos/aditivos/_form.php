<?php
$aditivo = $aditivo ?? null;
$errors  = session('errors') ?? [];

$val = static function (string $field, mixed $default = '') use ($aditivo): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($aditivo !== null && isset($aditivo->{$field})) {
        return (string) $aditivo->{$field};
    }

    return (string) $default;
};

$moneyVal = static function (string $field) use ($aditivo): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($aditivo !== null && $aditivo->{$field} !== null) {
        return number_format((float) $aditivo->{$field}, 2, ',', '.');
    }

    return '';
};
?>

<?php if (! empty($errors)): ?>
<div class="alert alert-danger">
    <strong>Verifique os campos abaixo:</strong>
    <ul class="mb-0 mt-1">
        <?php foreach ($errors as $msg): ?>
        <li><?= esc($msg) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-4">
        <label for="numero_aditivo" class="form-label">Número do Aditivo *</label>
        <input type="text" name="numero_aditivo" id="numero_aditivo"
            class="form-control <?= isset($errors['numero_aditivo']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('numero_aditivo'), 'attr') ?>" placeholder="Ex: 1º Termo Aditivo" required>
        <?php if (isset($errors['numero_aditivo'])): ?>
        <div class="invalid-feedback"><?= esc($errors['numero_aditivo']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="tipo" class="form-label">Tipo do Aditivo *</label>
        <select name="tipo" id="tipo" class="form-select <?= isset($errors['tipo']) ? 'is-invalid' : '' ?>" required>
            <?php foreach ($tipoOptions as $key => $label): ?>
            <option value="<?= esc($key, 'attr') ?>" <?= $val('tipo', 'valor') === $key ? 'selected' : '' ?>>
                <?= esc($label) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['tipo'])): ?>
        <div class="invalid-feedback"><?= esc($errors['tipo']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="data_assinatura" class="form-label">Data de Assinatura</label>
        <input type="date" name="data_assinatura" id="data_assinatura"
            class="form-control <?= isset($errors['data_assinatura']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('data_assinatura'), 'attr') ?>">
        <?php if (isset($errors['data_assinatura'])): ?>
        <div class="invalid-feedback"><?= esc($errors['data_assinatura']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="nova_data_fim" class="form-label">Nova Data de Término <small class="text-muted">(se
                prorrogar)</small></label>
        <input type="date" name="nova_data_fim" id="nova_data_fim"
            class="form-control <?= isset($errors['nova_data_fim']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('nova_data_fim'), 'attr') ?>">
        <?php if (isset($errors['nova_data_fim'])): ?>
        <div class="invalid-feedback"><?= esc($errors['nova_data_fim']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="valor_mensal" class="form-label">Impacto no Valor Mensal (R$)</label>
        <input type="text" name="valor_mensal" id="valor_mensal"
            class="form-control <?= isset($errors['valor_mensal']) ? 'is-invalid' : '' ?>"
            value="<?= esc($moneyVal('valor_mensal'), 'attr') ?>" placeholder="Ex: 500,00 ou -200,00">
        <div class="form-text">Soma-se ao valor do contrato. Use sinal negativo (-) para supressão.</div>
    </div>

    <div class="col-md-4">
        <label for="valor_global" class="form-label">Impacto no Valor Global (R$)</label>
        <input type="text" name="valor_global" id="valor_global"
            class="form-control <?= isset($errors['valor_global']) ? 'is-invalid' : '' ?>"
            value="<?= esc($moneyVal('valor_global'), 'attr') ?>" placeholder="Ex: 6.000,00 ou -1.500,00">
        <div class="form-text">Soma-se ao valor global do contrato.</div>
    </div>

    <div class="col-12">
        <label for="descricao" class="form-label">Descrição / Justificativa *</label>
        <textarea name="descricao" id="descricao" rows="3"
            class="form-control <?= isset($errors['descricao']) ? 'is-invalid' : '' ?>"
            required><?= esc($val('descricao')) ?></textarea>
        <?php if (isset($errors['descricao'])): ?>
        <div class="invalid-feedback"><?= esc($errors['descricao']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-12">
        <hr class="my-1">
    </div>

    <div class="col-12">
        <label for="anexos" class="form-label">
            <i class="bi bi-paperclip me-1"></i>
            <?= $aditivo === null ? 'Anexar Documentos do Aditivo' : 'Adicionar Novos Documentos ao Aditivo' ?>
        </label>
        <input type="file" name="anexos[]" id="anexos" class="form-control" multiple
            accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
        <div class="form-text">
            Envie um ou múltiplos arquivos simultaneamente (PDF, DOC, DOCX, XLS, XLSX, PNG ou JPG — máx. 10 MB por
            arquivo).
        </div>
    </div>
</div>