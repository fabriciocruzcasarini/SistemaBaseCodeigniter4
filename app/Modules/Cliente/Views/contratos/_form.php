<?php
$contrato = $contrato ?? null;
$errors   = session('errors') ?? [];

$val = static function (string $field, mixed $default = '') use ($contrato): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($contrato !== null && isset($contrato->{$field})) {
        return (string) $contrato->{$field};
    }

    return (string) $default;
};

$moneyVal = static function (string $field) use ($contrato): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($contrato !== null && $contrato->{$field} !== null) {
        return number_format((float) $contrato->{$field}, 2, ',', '.');
    }

    return '';
};

$renovacaoAuto = old('renovacao_automatica') !== null
    ? (bool) old('renovacao_automatica')
    : ($contrato !== null ? (bool) $contrato->renovacao_automatica : false);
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
        <label for="numero_contrato" class="form-label">Número do Contrato *</label>
        <input type="text" name="numero_contrato" id="numero_contrato"
            class="form-control <?= isset($errors['numero_contrato']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('numero_contrato'), 'attr') ?>" placeholder="Ex: CT-2026/001" required>
        <?php if (isset($errors['numero_contrato'])): ?>
        <div class="invalid-feedback"><?= esc($errors['numero_contrato']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-5">
        <label for="titulo" class="form-label">Título / Identificação *</label>
        <input type="text" name="titulo" id="titulo"
            class="form-control <?= isset($errors['titulo']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('titulo'), 'attr') ?>" placeholder="Ex: Sinalização Viária Horizontal e Vertical"
            required>
        <?php if (isset($errors['titulo'])): ?>
        <div class="invalid-feedback"><?= esc($errors['titulo']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-3">
        <label for="status" class="form-label">Status *</label>
        <select name="status" id="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>"
            required>
            <?php foreach ($statusOptions as $key => $label): ?>
            <option value="<?= esc($key, 'attr') ?>" <?= $val('status', 'ativo') === $key ? 'selected' : '' ?>>
                <?= esc($label) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])): ?>
        <div class="invalid-feedback"><?= esc($errors['status']) ?></div>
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
        <label for="data_inicio" class="form-label">Início da Vigência *</label>
        <input type="date" name="data_inicio" id="data_inicio"
            class="form-control <?= isset($errors['data_inicio']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('data_inicio'), 'attr') ?>" required>
        <?php if (isset($errors['data_inicio'])): ?>
        <div class="invalid-feedback"><?= esc($errors['data_inicio']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="data_fim" class="form-label">Término da Vigência <small class="text-muted">(vazio =
                indeterminado)</small></label>
        <input type="date" name="data_fim" id="data_fim"
            class="form-control <?= isset($errors['data_fim']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('data_fim'), 'attr') ?>">
        <?php if (isset($errors['data_fim'])): ?>
        <div class="invalid-feedback"><?= esc($errors['data_fim']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="valor_mensal" class="form-label">Valor Mensal Original (R$)</label>
        <input type="text" name="valor_mensal" id="valor_mensal"
            class="form-control <?= isset($errors['valor_mensal']) ? 'is-invalid' : '' ?>"
            value="<?= esc($moneyVal('valor_mensal'), 'attr') ?>" placeholder="0,00">
        <?php if (isset($errors['valor_mensal'])): ?>
        <div class="invalid-feedback"><?= esc($errors['valor_mensal']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="valor_global" class="form-label">Valor Global Original (R$)</label>
        <input type="text" name="valor_global" id="valor_global"
            class="form-control <?= isset($errors['valor_global']) ? 'is-invalid' : '' ?>"
            value="<?= esc($moneyVal('valor_global'), 'attr') ?>" placeholder="0,00">
        <?php if (isset($errors['valor_global'])): ?>
        <div class="invalid-feedback"><?= esc($errors['valor_global']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4 d-flex align-items-center pt-md-4">
        <div class="form-check form-switch">
            <input type="hidden" name="renovacao_automatica" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="renovacao_automatica"
                id="renovacao_automatica" value="1" <?= $renovacaoAuto ? 'checked' : '' ?>>
            <label class="form-check-label" for="renovacao_automatica">Renovação automática</label>
        </div>
    </div>

    <div class="col-12">
        <label for="objeto" class="form-label">Objeto do Contrato</label>
        <textarea name="objeto" id="objeto" rows="3"
            class="form-control <?= isset($errors['objeto']) ? 'is-invalid' : '' ?>"><?= esc($val('objeto')) ?></textarea>
    </div>

    <div class="col-12">
        <label for="observacoes" class="form-label">Observações</label>
        <textarea name="observacoes" id="observacoes" rows="2"
            class="form-control <?= isset($errors['observacoes']) ? 'is-invalid' : '' ?>"><?= esc($val('observacoes')) ?></textarea>
    </div>

    <div class="col-12">
        <hr class="my-1">
    </div>

    <div class="col-12">
        <label for="anexos" class="form-label">
            <i class="bi bi-paperclip me-1"></i>
            <?= $contrato === null ? 'Anexar Documentos do Contrato' : 'Adicionar Novos Documentos ao Contrato' ?>
        </label>
        <input type="file" name="anexos[]" id="anexos" class="form-control" multiple
            accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
        <div class="form-text">
            Você pode selecionar um ou múltiplos arquivos simultaneamente (PDF, DOC, DOCX, XLS, XLSX, PNG ou JPG — máx.
            10 MB por arquivo).
        </div>
    </div>
</div>