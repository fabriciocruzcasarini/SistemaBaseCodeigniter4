<?php
$errors  = session('errors') ?? [];
$isEdit  = isset($produto) && $produto->id !== null;
$tipoVal = (string) old('tipo', $isEdit ? $produto->tipo : 'produto');

$formatInputMoney = static function (?float $valor): string {
    if ($valor === null) {
        return '';
    }

    return number_format($valor, 2, ',', '.');
};

$precoVendaVal = (string) old('preco_venda', $isEdit ? $formatInputMoney($produto->preco_venda) : '');
$precoCustoVal = (string) old('preco_custo', $isEdit ? $formatInputMoney($produto->preco_custo) : '');
$ativoChecked  = (string) old('ativo', $isEdit ? ($produto->ativo ? '1' : '0') : '1') === '1';
?>

<?php if ($isGlobalAdmin): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="empresa_id" class="form-label">Empresa <span class="text-danger">*</span></label>
            <?php if ($isEdit): ?>
                <input type="text"
                       class="form-control"
                       value="<?= esc($produto->empresa_nome ?? ('Empresa #' . $produto->empresa_id), 'attr') ?>"
                       disabled>
                <div class="form-text">A empresa proprietária não pode ser alterada após o cadastro.</div>
            <?php else: ?>
                <?php $empresaAtual = (int) old('empresa_id', (string) ($selectedEmpresaId ?? '')); ?>
                <select name="empresa_id"
                        id="empresa_id"
                        class="form-select <?= isset($errors['empresa_id']) ? 'is-invalid' : '' ?>"
                        required>
                    <option value="">Selecione a empresa...</option>
                    <?php foreach ($empresas as $emp): ?>
                        <option value="<?= (int) $emp->id ?>" <?= $empresaAtual === (int) $emp->id ? 'selected' : '' ?>>
                            <?= esc($emp->nome_fantasia) ?> (<?= esc($emp->razao_social) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['empresa_id'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['empresa_id']) ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-3">
        <label for="codigo" class="form-label">Código / SKU <span class="text-danger">*</span></label>
        <input type="text"
               name="codigo"
               id="codigo"
               maxlength="60"
               class="form-control text-uppercase <?= isset($errors['codigo']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('codigo', $isEdit ? $produto->codigo : ''), 'attr') ?>"
               placeholder="Ex.: PRD-001"
               required>
        <?php if (isset($errors['codigo'])): ?>
            <div class="invalid-feedback"><?= esc($errors['codigo']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-6">
        <label for="nome" class="form-label">Nome do Produto / Serviço <span class="text-danger">*</span></label>
        <input type="text"
               name="nome"
               id="nome"
               maxlength="180"
               class="form-control <?= isset($errors['nome']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('nome', $isEdit ? $produto->nome : ''), 'attr') ?>"
               required>
        <?php if (isset($errors['nome'])): ?>
            <div class="invalid-feedback"><?= esc($errors['nome']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-3">
        <label for="tipo" class="form-label">Tipo <span class="text-danger">*</span></label>
        <select name="tipo"
                id="tipo"
                class="form-select <?= isset($errors['tipo']) ? 'is-invalid' : '' ?>"
                required>
            <?php foreach ($tiposOptions as $key => $label): ?>
                <option value="<?= esc($key, 'attr') ?>" <?= $tipoVal === $key ? 'selected' : '' ?>>
                    <?= esc($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['tipo'])): ?>
            <div class="invalid-feedback"><?= esc($errors['tipo']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="categoria" class="form-label">Categoria</label>
        <input type="text"
               name="categoria"
               id="categoria"
               list="lista-categorias-form"
               maxlength="100"
               class="form-control <?= isset($errors['categoria']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('categoria', $isEdit ? ($produto->categoria ?? '') : ''), 'attr') ?>"
               placeholder="Ex.: Equipamentos, Consultoria...">
        <datalist id="lista-categorias-form">
            <?php foreach ($categorias as $cat): ?>
                <option value="<?= esc($cat, 'attr') ?>">
            <?php endforeach; ?>
        </datalist>
        <?php if (isset($errors['categoria'])): ?>
            <div class="invalid-feedback"><?= esc($errors['categoria']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-3">
        <label for="unidade_medida" class="form-label">Unidade de Medida <span class="text-danger">*</span></label>
        <?php $unAtual = (string) old('unidade_medida', $isEdit ? $produto->unidade_medida : 'un'); ?>
        <select name="unidade_medida"
                id="unidade_medida"
                class="form-select <?= isset($errors['unidade_medida']) ? 'is-invalid' : '' ?>"
                required>
            <?php foreach ($unidadesOptions as $key => $label): ?>
                <option value="<?= esc($key, 'attr') ?>" <?= $unAtual === $key ? 'selected' : '' ?>>
                    <?= esc($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['unidade_medida'])): ?>
            <div class="invalid-feedback"><?= esc($errors['unidade_medida']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-5 <?= $tipoVal === 'servico' ? 'd-none' : '' ?>" id="grupo-ncm">
        <label for="ncm" class="form-label">NCM (8 dígitos)</label>
        <input type="text"
               name="ncm"
               id="ncm"
               maxlength="10"
               class="form-control <?= isset($errors['ncm']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('ncm', $isEdit ? ($produto->ncm ?? '') : ''), 'attr') ?>"
               placeholder="Ex.: 84713012">
        <?php if (isset($errors['ncm'])): ?>
            <div class="invalid-feedback"><?= esc($errors['ncm']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-5 <?= $tipoVal === 'servico' ? '' : 'd-none' ?>" id="grupo-codigo-servico">
        <label for="codigo_servico" class="form-label">Código do Serviço (LC 116 / Municipal)</label>
        <input type="text"
               name="codigo_servico"
               id="codigo_servico"
               maxlength="20"
               class="form-control <?= isset($errors['codigo_servico']) ? 'is-invalid' : '' ?>"
               value="<?= esc(old('codigo_servico', $isEdit ? ($produto->codigo_servico ?? '') : ''), 'attr') ?>"
               placeholder="Ex.: 14.01">
        <?php if (isset($errors['codigo_servico'])): ?>
            <div class="invalid-feedback"><?= esc($errors['codigo_servico']) ?></div>
        <?php endif; ?>
    </div>
</div>

<hr class="my-4">

<div class="row g-3 align-items-end">
    <div class="col-md-4">
        <label for="preco_custo" class="form-label">Preço de Custo (R$)</label>
        <div class="input-group">
            <span class="input-group-text">R$</span>
            <input type="text"
                   name="preco_custo"
                   id="preco_custo"
                   inputmode="decimal"
                   class="form-control <?= isset($errors['preco_custo']) ? 'is-invalid' : '' ?>"
                   value="<?= esc($precoCustoVal, 'attr') ?>"
                   placeholder="0,00">
            <?php if (isset($errors['preco_custo'])): ?>
                <div class="invalid-feedback"><?= esc($errors['preco_custo']) ?></div>
            <?php endif; ?>
        </div>
        <div class="form-text">Uso interno; nunca é exibido ao cliente no orçamento.</div>
    </div>

    <div class="col-md-4">
        <label for="preco_venda" class="form-label">Preço de Venda (R$) <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text">R$</span>
            <input type="text"
                   name="preco_venda"
                   id="preco_venda"
                   inputmode="decimal"
                   class="form-control <?= isset($errors['preco_venda']) ? 'is-invalid' : '' ?>"
                   value="<?= esc($precoVendaVal, 'attr') ?>"
                   placeholder="0,00"
                   required>
            <?php if (isset($errors['preco_venda'])): ?>
                <div class="invalid-feedback"><?= esc($errors['preco_venda']) ?></div>
            <?php endif; ?>
        </div>
        <div class="form-text">Valor unitário sugerido automaticamente nos orçamentos.</div>
    </div>

    <div class="col-md-4">
        <label class="form-label">Margem Estimada</label>
        <div class="form-control bg-body-tertiary fw-semibold" id="preview-margem">—</div>
        <div class="form-text">Cálculo: (Venda - Custo) / Venda.</div>
    </div>
</div>

<hr class="my-4">

<div class="row g-3">
    <div class="col-md-8">
        <label for="descricao" class="form-label">Descrição Comercial / Especificação</label>
        <textarea name="descricao"
                  id="descricao"
                  rows="4"
                  class="form-control <?= isset($errors['descricao']) ? 'is-invalid' : '' ?>"
                  placeholder="Detalhes técnicos ou comerciais padrão que auxiliam na composição de orçamentos..."><?= esc(old('descricao', $isEdit ? ($produto->descricao ?? '') : '')) ?></textarea>
        <?php if (isset($errors['descricao'])): ?>
            <div class="invalid-feedback"><?= esc($errors['descricao']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="imagem" class="form-label">Imagem do Produto (Opcional)</label>
        <input type="file"
               name="imagem"
               id="imagem"
               accept="image/png,image/jpeg,image/webp"
               class="form-control <?= isset($errors['imagem']) ? 'is-invalid' : '' ?>">
        <?php if (isset($errors['imagem'])): ?>
            <div class="invalid-feedback"><?= esc($errors['imagem']) ?></div>
        <?php endif; ?>
        <div class="form-text">PNG, JPG ou WEBP até 2 MB.</div>

        <?php if ($isEdit && $produto->getImagemUrl() !== null): ?>
            <div class="mt-2 d-flex align-items-center gap-3 p-2 border rounded bg-body-tertiary">
                <img src="<?= esc($produto->getImagemUrl(), 'attr') ?>"
                     alt="<?= esc($produto->nome, 'attr') ?>"
                     class="rounded border object-fit-cover"
                     style="width: 56px; height: 56px;">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="remove_imagem" value="1" id="remove_imagem">
                    <label class="form-check-label small text-danger" for="remove_imagem">
                        Remover imagem atual
                    </label>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="ativo" value="0">
            <input class="form-check-input"
                   type="checkbox"
                   role="switch"
                   name="ativo"
                   id="ativo"
                   value="1"
                   <?= $ativoChecked ? 'checked' : '' ?>>
            <label class="form-check-label" for="ativo">
                Item ativo no catálogo (disponível para seleção em novos orçamentos)
            </label>
        </div>
    </div>
</div>