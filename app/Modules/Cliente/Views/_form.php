<?php
$cliente           = $cliente ?? null;
$errors            = session('errors') ?? [];
$selectedEmpresaId = old('empresa_id') !== null
    ? (int) old('empresa_id')
    : ($cliente !== null ? $cliente->empresa_id : ($selectedEmpresaId ?? null));

$val = static function (string $field, mixed $default = '') use ($cliente): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($cliente !== null && isset($cliente->{$field})) {
        return (string) $cliente->{$field};
    }

    return (string) $default;
};

$cnpjValue = old('cnpj') !== null
    ? (string) old('cnpj')
    : ($cliente !== null ? $cliente->getCnpjFormatado() : '');

$cepValue = old('cep') !== null
    ? (string) old('cep')
    : ($cliente !== null ? $cliente->getCepFormatado() : '');

$isOrgaoPublico = old('is_orgao_publico') !== null
    ? (bool) old('is_orgao_publico')
    : ($cliente !== null ? (bool) $cliente->is_orgao_publico : false);

$logoUrl = $cliente?->getLogoUrl();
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

<ul class="nav nav-tabs mb-4" id="clienteFormTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="tab-cliente-dados-btn" data-bs-toggle="tab"
            data-bs-target="#tab-cliente-dados" type="button" role="tab">
            <i class="bi bi-building me-1"></i> Dados Empresariais & Fiscais
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-cliente-endereco-btn" data-bs-toggle="tab"
            data-bs-target="#tab-cliente-endereco" type="button" role="tab">
            <i class="bi bi-geo-alt me-1"></i> Endereço
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-cliente-contato-btn" data-bs-toggle="tab" data-bs-target="#tab-cliente-contato"
            type="button" role="tab">
            <i class="bi bi-telephone me-1"></i> Contatos & Observações
        </button>
    </li>
</ul>

<div class="tab-content" id="clienteFormTabsContent">
    <div class="tab-pane fade show active" id="tab-cliente-dados" role="tabpanel"
        aria-labelledby="tab-cliente-dados-btn">
        <div class="row g-3">
            <?php if ($isGlobalAdmin && $cliente === null): ?>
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

            <div class="col-md-4">
                <label for="cnpj" class="form-label">CNPJ *</label>
                <input type="text" name="cnpj" id="cnpj"
                    class="form-control <?= isset($errors['cnpj']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($cnpjValue, 'attr') ?>" placeholder="00.000.000/0000-00" maxlength="18" required>
                <?php if (isset($errors['cnpj'])): ?>
                <div class="invalid-feedback"><?= esc($errors['cnpj']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <label for="status" class="form-label">Status *</label>
                <select name="status" id="status"
                    class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" required>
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

            <div class="col-md-6">
                <label for="razao_social" class="form-label">Razão Social *</label>
                <input type="text" name="razao_social" id="razao_social"
                    class="form-control <?= isset($errors['razao_social']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('razao_social'), 'attr') ?>" required>
                <?php if (isset($errors['razao_social'])): ?>
                <div class="invalid-feedback"><?= esc($errors['razao_social']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="nome_fantasia" class="form-label">Nome Fantasia</label>
                <input type="text" name="nome_fantasia" id="nome_fantasia"
                    class="form-control <?= isset($errors['nome_fantasia']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('nome_fantasia'), 'attr') ?>">
                <?php if (isset($errors['nome_fantasia'])): ?>
                <div class="invalid-feedback"><?= esc($errors['nome_fantasia']) ?></div>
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

            <div class="col-md-4">
                <label for="inscricao_municipal" class="form-label">Inscrição Municipal</label>
                <input type="text" name="inscricao_municipal" id="inscricao_municipal"
                    class="form-control <?= isset($errors['inscricao_municipal']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('inscricao_municipal'), 'attr') ?>">
                <?php if (isset($errors['inscricao_municipal'])): ?>
                <div class="invalid-feedback"><?= esc($errors['inscricao_municipal']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-4 d-flex align-items-center pt-md-4">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_orgao_publico" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="is_orgao_publico"
                        id="is_orgao_publico" value="1" <?= $isOrgaoPublico ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_orgao_publico">Órgão Público / Prefeitura</label>
                </div>
            </div>

            <div class="col-12">
                <hr class="my-1">
            </div>

            <div class="col-md-6">
                <label for="logo" class="form-label">Logo do Cliente</label>
                <input type="file" name="logo" id="logo"
                    class="form-control <?= isset($errors['logo']) ? 'is-invalid' : '' ?>"
                    accept="image/png,image/jpeg,image/webp,image/svg+xml">
                <div class="form-text">PNG, JPG, WEBP ou SVG (máx. 2MB).</div>
                <?php if (isset($errors['logo'])): ?>
                <div class="invalid-feedback"><?= esc($errors['logo']) ?></div>
                <?php endif; ?>

                <?php if ($logoUrl !== null): ?>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_logo" id="remove_logo" value="1">
                    <label class="form-check-label small text-danger" for="remove_logo">
                        Remover logo atual
                    </label>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-6 d-flex align-items-center">
                <div class="border rounded p-2 bg-light text-center" style="min-width: 140px; min-height: 90px;">
                    <?php if ($logoUrl !== null): ?>
                    <img src="<?= esc($logoUrl, 'attr') ?>" alt="<?= esc($cliente->getNomeExibicao(), 'attr') ?>"
                        class="img-fluid" style="max-height: 74px; object-fit: contain;">
                    <?php else: ?>
                    <span class="text-muted small d-inline-block mt-4">Sem logo</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-cliente-endereco" role="tabpanel" aria-labelledby="tab-cliente-endereco-btn">
        <div class="row g-3">
            <div class="col-md-3">
                <label for="cep" class="form-label">CEP *</label>
                <div class="input-group">
                    <input type="text" name="cep" id="cep"
                        class="form-control <?= isset($errors['cep']) ? 'is-invalid' : '' ?>"
                        value="<?= esc($cepValue, 'attr') ?>" placeholder="00000-000" maxlength="9" required>
                    <button type="button" class="btn btn-outline-secondary" id="btnBuscarCep"
                        title="Buscar endereço pelo CEP">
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
        </div>
    </div>

    <div class="tab-pane fade" id="tab-cliente-contato" role="tabpanel" aria-labelledby="tab-cliente-contato-btn">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="email_principal" class="form-label">E-mail Principal</label>
                <input type="email" name="email_principal" id="email_principal"
                    class="form-control <?= isset($errors['email_principal']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('email_principal'), 'attr') ?>">
                <?php if (isset($errors['email_principal'])): ?>
                <div class="invalid-feedback"><?= esc($errors['email_principal']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="site" class="form-label">Site</label>
                <input type="url" name="site" id="site"
                    class="form-control <?= isset($errors['site']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('site'), 'attr') ?>" placeholder="https://www.cliente.com.br">
                <?php if (isset($errors['site'])): ?>
                <div class="invalid-feedback"><?= esc($errors['site']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="telefone_principal" class="form-label">Telefone Principal</label>
                <input type="text" name="telefone_principal" id="telefone_principal"
                    class="form-control <?= isset($errors['telefone_principal']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('telefone_principal'), 'attr') ?>" placeholder="(35) 3421-0000">
            </div>

            <div class="col-md-6">
                <label for="whatsapp" class="form-label">WhatsApp</label>
                <input type="text" name="whatsapp" id="whatsapp"
                    class="form-control <?= isset($errors['whatsapp']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('whatsapp'), 'attr') ?>" placeholder="(35) 99999-0000">
            </div>

            <div class="col-12">
                <label for="observacoes" class="form-label">Observações Gerais</label>
                <textarea name="observacoes" id="observacoes" rows="4"
                    class="form-control <?= isset($errors['observacoes']) ? 'is-invalid' : '' ?>"><?= esc($val('observacoes')) ?></textarea>
                <?php if (isset($errors['observacoes'])): ?>
                <div class="invalid-feedback"><?= esc($errors['observacoes']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const cnpjInput = document.getElementById('cnpj');
    const cepInput = document.getElementById('cep');
    const btnBuscar = document.getElementById('btnBuscarCep');
    const feedback = document.getElementById('cepFeedback');

    if (cnpjInput) {
        cnpjInput.addEventListener('input', () => {
            let v = cnpjInput.value.replace(/\D/g, '').slice(0, 14);
            v = v.replace(/^(\d{2})(\d)/, '$1.$2');
            v = v.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
            v = v.replace(/\.(\d{3})(\d)/, '.$1/$2');
            v = v.replace(/(\d{4})(\d)/, '$1-$2');
            cnpjInput.value = v;
        });
    }

    if (cepInput) {
        cepInput.addEventListener('input', () => {
            let v = cepInput.value.replace(/\D/g, '').slice(0, 8);
            if (v.length > 5) {
                v = v.slice(0, 5) + '-' + v.slice(5);
            }
            cepInput.value = v;
        });
    }

    if (cepInput && btnBuscar) {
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
    }
});
</script>
<?= $this->endSection() ?>