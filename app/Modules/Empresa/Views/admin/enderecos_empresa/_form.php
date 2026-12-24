<?php

/** @var \App\Entities\EnderecoEmpresa|null $unidade */
$unidade           = $unidade ?? null;
$errors            = session('errors') ?? [];
$selectedEmpresaId = old('empresa_id') !== null
    ? (int) old('empresa_id')
    : ($unidade !== null ? $unidade->empresa_id : ($selectedEmpresaId ?? null));

$val = static function (string $field, mixed $default = '') use ($unidade): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($unidade !== null && isset($unidade->{$field})) {
        return (string) $unidade->{$field};
    }

    return (string) $default;
};

$cepValue = old('cep') !== null
    ? (string) old('cep')
    : ($unidade !== null ? $unidade->getCepFormatado() : '');

$cnpjValue = old('cnpj') !== null
    ? (string) old('cnpj')
    : ($unidade !== null ? (string) ($unidade->getCnpjFormatado() ?? '') : '');

$isPrincipal = old('is_principal') !== null
    ? (bool) old('is_principal')
    : ($unidade !== null ? (bool) $unidade->is_principal : false);

$isAtivo = old('ativo') !== null
    ? (bool) old('ativo')
    : ($unidade !== null ? (bool) $unidade->ativo : true);
?>

<?php if (session('error')): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= esc(session('error')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
</div>
<?php endif; ?>

<div class="row g-3">
    <?php if ($isGlobalAdmin && $unidade === null): ?>
    <div class="col-md-4">
        <label for="empresa_id" class="form-label">Empresa *</label>
        <select name="empresa_id" id="empresa_id"
            class="form-select <?= isset($errors['empresa_id']) ? 'is-invalid' : '' ?>" required>
            <option value="">Selecione...</option>
            <?php foreach ($empresas as $emp): ?>
            <option value="<?= (int) $emp->id ?>" <?= $selectedEmpresaId === $emp->id ? 'selected' : '' ?>>
                <?= esc($emp->nome_fantasia) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['empresa_id'])): ?>
        <div class="invalid-feedback"><?= esc($errors['empresa_id']) ?></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="col-md-<?= ($isGlobalAdmin && $unidade === null) ? '5' : '8' ?>">
        <label for="nome_unidade" class="form-label">Nome da Unidade *</label>
        <input type="text" name="nome_unidade" id="nome_unidade"
            class="form-control <?= isset($errors['nome_unidade']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('nome_unidade'), 'attr') ?>"
            placeholder="Ex: Matriz Pouso Alegre, Fábrica Sul, Filial SP" required>
        <?php if (isset($errors['nome_unidade'])): ?>
        <div class="invalid-feedback"><?= esc($errors['nome_unidade']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-3">
        <label for="tipo" class="form-label">Tipo *</label>
        <select name="tipo" id="tipo" class="form-select <?= isset($errors['tipo']) ? 'is-invalid' : '' ?>" required>
            <?php foreach ($tipos as $tipoKey => $tipoLabel): ?>
            <option value="<?= esc($tipoKey, 'attr') ?>" <?= $val('tipo', 'sede') === $tipoKey ? 'selected' : '' ?>>
                <?= esc($tipoLabel) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['tipo'])): ?>
        <div class="invalid-feedback"><?= esc($errors['tipo']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="cnpj" class="form-label">CNPJ da Filial <small class="text-muted">(opcional)</small></label>
        <input type="text" name="cnpj" id="cnpj" class="form-control <?= isset($errors['cnpj']) ? 'is-invalid' : '' ?>"
            value="<?= esc($cnpjValue, 'attr') ?>" placeholder="Preencha se diferir da matriz" maxlength="18">
        <?php if (isset($errors['cnpj'])): ?>
        <div class="invalid-feedback"><?= esc($errors['cnpj']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="inscricao_estadual" class="form-label">Inscrição Estadual</label>
        <input type="text" name="inscricao_estadual" id="inscricao_estadual"
            class="form-control <?= isset($errors['inscricao_estadual']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('inscricao_estadual'), 'attr') ?>">
        <?php if (isset($errors['inscricao_estadual'])): ?>
        <div class="invalid-feedback"><?= esc($errors['inscricao_estadual']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-12">
        <hr class="my-1">
    </div>

    <div class="col-md-3">
        <label for="cep" class="form-label">CEP *</label>
        <div class="input-group">
            <input type="text" name="cep" id="cep" class="form-control <?= isset($errors['cep']) ? 'is-invalid' : '' ?>"
                value="<?= esc($cepValue, 'attr') ?>" placeholder="00000-000" maxlength="9" required>
            <button type="button" class="btn btn-outline-secondary" id="btnBuscarCep" title="Buscar endereço pelo CEP">
                <i class="bi bi-search"></i>
            </button>
            <?php if (isset($errors['cep'])): ?>
            <div class="invalid-feedback"><?= esc($errors['cep']) ?></div>
            <?php endif; ?>
        </div>
        <div id="cepFeedback" class="form-text"></div>
    </div>

    <div class="col-md-6">
        <label for="logradouro" class="form-label">Logradouro *</label>
        <input type="text" name="logradouro" id="logradouro"
            class="form-control <?= isset($errors['logradouro']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('logradouro'), 'attr') ?>" required>
        <?php if (isset($errors['logradouro'])): ?>
        <div class="invalid-feedback"><?= esc($errors['logradouro']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-3">
        <label for="numero" class="form-label">Número *</label>
        <input type="text" name="numero" id="numero"
            class="form-control <?= isset($errors['numero']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('numero'), 'attr') ?>" required>
        <?php if (isset($errors['numero'])): ?>
        <div class="invalid-feedback"><?= esc($errors['numero']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="complemento" class="form-label">Complemento</label>
        <input type="text" name="complemento" id="complemento"
            class="form-control <?= isset($errors['complemento']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('complemento'), 'attr') ?>">
    </div>

    <div class="col-md-4">
        <label for="bairro" class="form-label">Bairro *</label>
        <input type="text" name="bairro" id="bairro"
            class="form-control <?= isset($errors['bairro']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('bairro'), 'attr') ?>" required>
        <?php if (isset($errors['bairro'])): ?>
        <div class="invalid-feedback"><?= esc($errors['bairro']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-3">
        <label for="cidade" class="form-label">Cidade *</label>
        <input type="text" name="cidade" id="cidade"
            class="form-control <?= isset($errors['cidade']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('cidade'), 'attr') ?>" required>
        <?php if (isset($errors['cidade'])): ?>
        <div class="invalid-feedback"><?= esc($errors['cidade']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-1">
        <label for="uf" class="form-label">UF *</label>
        <input type="text" name="uf" id="uf" maxlength="2"
            class="form-control text-uppercase <?= isset($errors['uf']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('uf'), 'attr') ?>" required>
        <?php if (isset($errors['uf'])): ?>
        <div class="invalid-feedback"><?= esc($errors['uf']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-12">
        <hr class="my-1">
    </div>

    <div class="col-md-4">
        <label for="telefone" class="form-label">Telefone da Unidade</label>
        <input type="text" name="telefone" id="telefone" class="form-control"
            value="<?= esc($val('telefone'), 'attr') ?>">
    </div>

    <div class="col-md-4">
        <label for="whatsapp" class="form-label">WhatsApp da Unidade</label>
        <input type="text" name="whatsapp" id="whatsapp" class="form-control"
            value="<?= esc($val('whatsapp'), 'attr') ?>">
    </div>

    <div class="col-md-4">
        <label for="email" class="form-label">E-mail da Unidade</label>
        <input type="email" name="email" id="email"
            class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('email'), 'attr') ?>">
        <?php if (isset($errors['email'])): ?>
        <div class="invalid-feedback"><?= esc($errors['email']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-6">
        <label for="horario_funcionamento" class="form-label">Horário de Funcionamento</label>
        <input type="text" name="horario_funcionamento" id="horario_funcionamento" class="form-control"
            value="<?= esc($val('horario_funcionamento'), 'attr') ?>" placeholder="Ex: Seg a Sex, 08h às 18h">
    </div>

    <div class="col-md-6">
        <label for="mapa_url" class="form-label">Link / Embed do Google Maps</label>
        <input type="text" name="mapa_url" id="mapa_url" class="form-control"
            value="<?= esc($val('mapa_url'), 'attr') ?>" placeholder="https://maps.google.com/...">
    </div>

    <div class="col-md-4 pt-2">
        <div class="form-check form-switch">
            <input type="hidden" name="is_principal" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="is_principal" id="is_principal"
                value="1" <?= $isPrincipal ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_principal">Unidade Principal (padrão em relatórios e LP)</label>
        </div>
    </div>

    <div class="col-md-4 pt-2">
        <div class="form-check form-switch">
            <input type="hidden" name="ativo" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="ativo" id="ativo" value="1"
                <?= $isAtivo ? 'checked' : '' ?>>
            <label class="form-check-label" for="ativo">Unidade ativa</label>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const cepInput = document.getElementById('cep');
    const btnBuscar = document.getElementById('btnBuscarCep');
    const feedback = document.getElementById('cepFeedback');

    if (!cepInput || !btnBuscar) return;

    const buscarCep = async () => {
        const digits = cepInput.value.replace(/\D/g, '');
        if (digits.length !== 8) {
            feedback.textContent = 'Informe um CEP com 8 dígitos.';
            feedback.className = 'form-text text-danger';
            return;
        }

        feedback.textContent = 'Consultando ViaCEP...';
        feedback.className = 'form-text text-muted';

        try {
            const response = await fetch(`https://viacep.com.br/ws/${digits}/json/`);
            const data = await response.json();

            if (data.erro) {
                feedback.textContent = 'CEP não encontrado.';
                feedback.className = 'form-text text-danger';
                return;
            }

            document.getElementById('logradouro').value = data.logradouro || '';
            document.getElementById('bairro').value = data.bairro || '';
            document.getElementById('cidade').value = data.localidade || '';
            document.getElementById('uf').value = (data.uf || '').toUpperCase();
            feedback.textContent = 'Endereço preenchido automaticamente.';
            feedback.className = 'form-text text-success';
            document.getElementById('numero')?.focus();
        } catch {
            feedback.textContent = 'Não foi possível consultar o CEP no momento.';
            feedback.className = 'form-text text-danger';
        }
    };

    btnBuscar.addEventListener('click', buscarCep);
    cepInput.addEventListener('blur', () => {
        if (cepInput.value.replace(/\D/g, '').length === 8) {
            buscarCep();
        }
    });
});
</script>
<?= $this->endSection() ?>