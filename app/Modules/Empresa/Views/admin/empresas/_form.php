<?php

/** @var \App\Entities\Empresa|null $empresa */
$empresa = $empresa ?? null;
$errors  = session('errors') ?? [];
$redes   = is_array($empresa?->redes_sociais) ? $empresa->redes_sociais : [];

$val = static function (string $field, mixed $default = '') use ($empresa): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($empresa !== null && isset($empresa->{$field})) {
        return (string) $empresa->{$field};
    }

    return (string) $default;
};

$cnpjValue = old('cnpj') !== null
    ? (string) old('cnpj')
    : ($empresa !== null ? $empresa->getCnpjFormatado() : '');

$isAtivo = old('ativo') !== null
    ? (bool) old('ativo')
    : ($empresa !== null ? (bool) $empresa->ativo : true);

$isLandingPrincipal = old('is_landing_principal') !== null
    ? (bool) old('is_landing_principal')
    : ($empresa !== null ? (bool) $empresa->is_landing_principal : false);
?>

<?php if (session('error')): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= esc(session('error')) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
</div>
<?php endif; ?>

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

<ul class="nav nav-tabs mb-4" id="empresaTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="tab-geral-btn" data-bs-toggle="tab" data-bs-target="#tab-geral"
            type="button" role="tab">
            <i class="bi bi-building me-1"></i> Dados Gerais & Fiscais
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-contato-btn" data-bs-toggle="tab" data-bs-target="#tab-contato" type="button"
            role="tab">
            <i class="bi bi-telephone me-1"></i> Contatos & Redes
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-midia-btn" data-bs-toggle="tab" data-bs-target="#tab-midia" type="button"
            role="tab">
            <i class="bi bi-image me-1"></i> Identidade Visual
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-lp-btn" data-bs-toggle="tab" data-bs-target="#tab-lp" type="button" role="tab">
            <i class="bi bi-globe me-1"></i> Landing Page & SEO
        </button>
    </li>
</ul>

<div class="tab-content" id="empresaTabsContent">
    <!-- Aba 1: Dados Gerais e Fiscais -->
    <div class="tab-pane fade show active" id="tab-geral" role="tabpanel" aria-labelledby="tab-geral-btn">
        <div class="row g-3">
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
                <label for="nome_fantasia" class="form-label">Nome Fantasia *</label>
                <input type="text" name="nome_fantasia" id="nome_fantasia"
                    class="form-control <?= isset($errors['nome_fantasia']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('nome_fantasia'), 'attr') ?>" required>
                <?php if (isset($errors['nome_fantasia'])): ?>
                <div class="invalid-feedback"><?= esc($errors['nome_fantasia']) ?></div>
                <?php endif; ?>
            </div>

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

            <div class="col-md-6">
                <label for="slug" class="form-label">Slug (URL amigável)</label>
                <input type="text" name="slug" id="slug"
                    class="form-control <?= isset($errors['slug']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('slug'), 'attr') ?>" placeholder="Deixe vazio para gerar automaticamente">
                <div class="form-text">Usado para identificar a empresa em URLs públicas (ex.: minha-empresa).</div>
                <?php if (isset($errors['slug'])): ?>
                <div class="invalid-feedback"><?= esc($errors['slug']) ?></div>
                <?php endif; ?>
            </div>

            <?php if ($isGlobalAdmin): ?>
            <div class="col-md-3 d-flex align-items-center pt-md-4">
                <div class="form-check form-switch">
                    <input type="hidden" name="ativo" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="ativo" id="ativo" value="1"
                        <?= $isAtivo ? 'checked' : '' ?>>
                    <label class="form-check-label" for="ativo">Empresa ativa</label>
                </div>
            </div>

            <div class="col-md-3 d-flex align-items-center pt-md-4">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_landing_principal" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="is_landing_principal"
                        id="is_landing_principal" value="1" <?= $isLandingPrincipal ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_landing_principal">Principal da Landing Page</label>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Aba 2: Contatos e Redes Sociais -->
    <div class="tab-pane fade" id="tab-contato" role="tabpanel" aria-labelledby="tab-contato-btn">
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
                <label for="site" class="form-label">Site Oficial</label>
                <input type="url" name="site" id="site"
                    class="form-control <?= isset($errors['site']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('site'), 'attr') ?>" placeholder="https://www.empresa.com.br">
                <?php if (isset($errors['site'])): ?>
                <div class="invalid-feedback"><?= esc($errors['site']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="telefone_principal" class="form-label">Telefone Principal</label>
                <input type="text" name="telefone_principal" id="telefone_principal"
                    class="form-control <?= isset($errors['telefone_principal']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('telefone_principal'), 'attr') ?>" placeholder="(35) 3421-0000">
                <?php if (isset($errors['telefone_principal'])): ?>
                <div class="invalid-feedback"><?= esc($errors['telefone_principal']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="whatsapp" class="form-label">WhatsApp</label>
                <input type="text" name="whatsapp" id="whatsapp"
                    class="form-control <?= isset($errors['whatsapp']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('whatsapp'), 'attr') ?>" placeholder="(35) 99999-0000">
                <?php if (isset($errors['whatsapp'])): ?>
                <div class="invalid-feedback"><?= esc($errors['whatsapp']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-12">
                <hr class="my-2">
            </div>

            <div class="col-md-6">
                <label for="instagram" class="form-label"><i class="bi bi-instagram me-1"></i>Instagram</label>
                <input type="url" name="instagram" id="instagram"
                    class="form-control <?= isset($errors['instagram']) ? 'is-invalid' : '' ?>"
                    value="<?= esc(old('instagram', $redes['instagram'] ?? ''), 'attr') ?>"
                    placeholder="https://instagram.com/suaempresa">
                <?php if (isset($errors['instagram'])): ?>
                <div class="invalid-feedback"><?= esc($errors['instagram']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="facebook" class="form-label"><i class="bi bi-facebook me-1"></i>Facebook</label>
                <input type="url" name="facebook" id="facebook"
                    class="form-control <?= isset($errors['facebook']) ? 'is-invalid' : '' ?>"
                    value="<?= esc(old('facebook', $redes['facebook'] ?? ''), 'attr') ?>"
                    placeholder="https://facebook.com/suaempresa">
                <?php if (isset($errors['facebook'])): ?>
                <div class="invalid-feedback"><?= esc($errors['facebook']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="linkedin" class="form-label"><i class="bi bi-linkedin me-1"></i>LinkedIn</label>
                <input type="url" name="linkedin" id="linkedin"
                    class="form-control <?= isset($errors['linkedin']) ? 'is-invalid' : '' ?>"
                    value="<?= esc(old('linkedin', $redes['linkedin'] ?? ''), 'attr') ?>"
                    placeholder="https://linkedin.com/company/suaempresa">
                <?php if (isset($errors['linkedin'])): ?>
                <div class="invalid-feedback"><?= esc($errors['linkedin']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="youtube" class="form-label"><i class="bi bi-youtube me-1"></i>YouTube</label>
                <input type="url" name="youtube" id="youtube"
                    class="form-control <?= isset($errors['youtube']) ? 'is-invalid' : '' ?>"
                    value="<?= esc(old('youtube', $redes['youtube'] ?? ''), 'attr') ?>"
                    placeholder="https://youtube.com/@suaempresa">
                <?php if (isset($errors['youtube'])): ?>
                <div class="invalid-feedback"><?= esc($errors['youtube']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Aba 3: Identidade Visual -->
    <div class="tab-pane fade" id="tab-midia" role="tabpanel" aria-labelledby="tab-midia-btn">
        <div class="row g-4">
            <?php
            $mediaFields = [
                'logo_clara'  => ['label' => 'Logo Principal (Fundo Claro / Relatórios)', 'bg' => 'bg-light', 'hint' => 'PNG, JPG, WEBP ou SVG (máx. 2MB)'],
                'logo_escura' => ['label' => 'Logo Alternativa (Fundo Escuro / Rodapé)', 'bg' => 'bg-dark', 'hint' => 'PNG, JPG, WEBP ou SVG (máx. 2MB)'],
                'favicon'     => ['label' => 'Favicon (Ícone do Navegador)', 'bg' => 'bg-light', 'hint' => 'PNG, ICO, WEBP ou SVG (máx. 512KB)'],
            ];
            ?>
            <?php foreach ($mediaFields as $field => $cfg): ?>
            <?php $currentUrl = $empresa?->getMediaUrl($field); ?>
            <div class="col-md-4">
                <div class="card h-100 border">
                    <div class="card-header py-2 fw-semibold small"><?= esc($cfg['label']) ?></div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="rounded p-3 mb-3 text-center <?= esc($cfg['bg'], 'attr') ?>"
                            style="min-height: 110px;">
                            <?php if ($currentUrl !== null): ?>
                            <img src="<?= esc($currentUrl, 'attr') ?>" alt="<?= esc($cfg['label'], 'attr') ?>"
                                class="img-fluid" style="max-height: 80px; object-fit: contain;">
                            <?php else: ?>
                            <span class="text-muted small d-inline-block mt-4">Nenhuma imagem enviada</span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <input type="file" name="<?= esc($field, 'attr') ?>" id="<?= esc($field, 'attr') ?>"
                                class="form-control form-control-sm <?= isset($errors[$field]) ? 'is-invalid' : '' ?>"
                                accept="image/*,.ico">
                            <div class="form-text"><?= esc($cfg['hint']) ?></div>
                            <?php if (isset($errors[$field])): ?>
                            <div class="invalid-feedback"><?= esc($errors[$field]) ?></div>
                            <?php endif; ?>

                            <?php if ($currentUrl !== null): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_media[]"
                                    value="<?= esc($field, 'attr') ?>" id="remove_<?= esc($field, 'attr') ?>">
                                <label class="form-check-label small text-danger"
                                    for="remove_<?= esc($field, 'attr') ?>">
                                    Remover imagem atual
                                </label>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Aba 4: Landing Page e SEO -->
    <div class="tab-pane fade" id="tab-lp" role="tabpanel" aria-labelledby="tab-lp-btn">
        <div class="row g-3">
            <div class="col-12">
                <label for="slogan" class="form-label">Slogan / Tagline</label>
                <input type="text" name="slogan" id="slogan"
                    class="form-control <?= isset($errors['slogan']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('slogan'), 'attr') ?>" placeholder="Frase de destaque na Landing Page">
                <?php if (isset($errors['slogan'])): ?>
                <div class="invalid-feedback"><?= esc($errors['slogan']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-12">
                <label for="sobre" class="form-label">Sobre a Empresa</label>
                <textarea name="sobre" id="sobre" rows="4" class="form-control"><?= esc($val('sobre')) ?></textarea>
            </div>

            <div class="col-md-4">
                <label for="missao" class="form-label">Missão</label>
                <textarea name="missao" id="missao" rows="3" class="form-control"><?= esc($val('missao')) ?></textarea>
            </div>

            <div class="col-md-4">
                <label for="visao" class="form-label">Visão</label>
                <textarea name="visao" id="visao" rows="3" class="form-control"><?= esc($val('visao')) ?></textarea>
            </div>

            <div class="col-md-4">
                <label for="valores" class="form-label">Valores</label>
                <textarea name="valores" id="valores" rows="3"
                    class="form-control"><?= esc($val('valores')) ?></textarea>
            </div>

            <div class="col-12">
                <label for="meta_description" class="form-label">Meta Description (SEO)</label>
                <input type="text" name="meta_description" id="meta_description" maxlength="255"
                    class="form-control <?= isset($errors['meta_description']) ? 'is-invalid' : '' ?>"
                    value="<?= esc($val('meta_description'), 'attr') ?>"
                    placeholder="Descrição curta exibida nos buscadores (até 160 caracteres recomendados)">
                <?php if (isset($errors['meta_description'])): ?>
                <div class="invalid-feedback"><?= esc($errors['meta_description']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>