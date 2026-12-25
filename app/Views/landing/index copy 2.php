<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$errors         = session('errors') ?? [];
$navbarLogo     = $company['logoEscura'] ?: $company['logoClara'];
$hasSobre       = ($company['sobre'] !== '' || $company['missao'] !== '' || $company['visao'] !== '' || $company['valores'] !== '');
$hasUnidades    = ! empty($unidades);
$redes          = $company['redes'] ?? [];
$socialIcons    = [
    'instagram' => ['icon' => 'bi-instagram', 'label' => 'Instagram'],
    'facebook'  => ['icon' => 'bi-facebook', 'label' => 'Facebook'],
    'linkedin'  => ['icon' => 'bi-linkedin', 'label' => 'LinkedIn'],
    'youtube'   => ['icon' => 'bi-youtube', 'label' => 'YouTube'],
];
?>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top border-bottom border-secondary border-opacity-25">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= site_url('/') ?>">
            <?php if (! empty($navbarLogo)): ?>
            <img src="<?= esc($navbarLogo, 'attr') ?>" alt="<?= esc($company['name'], 'attr') ?>" class="navbar-logo">
            <?php else: ?>
            <i class="bi bi-signpost-split-fill text-warning"></i>
            <span><?= esc($company['name']) ?></span>
            <?php endif; ?>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Abrir navegação">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item">
                    <a class="nav-link" href="#servicos">Serviços</a>
                </li>
                <?php if ($hasSobre): ?>
                <li class="nav-item">
                    <a class="nav-link" href="#sobre">Sobre</a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="#diferenciais">Diferenciais</a>
                </li>
                <?php if ($hasUnidades): ?>
                <li class="nav-item">
                    <a class="nav-link" href="#unidades">Unidades</a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="#contato">Contato</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a class="btn btn-via btn-sm px-3" href="#contato">Solicitar Orçamento</a>
                </li>
                <?php
                $isLoggedIn  = function_exists('auth') && auth()->loggedIn();
                $loginError  = session('login_error');
                $loginErrors = session('login_errors') ?? [];
                $hasLoginErr = ! empty($loginError) || ! empty($loginErrors);
                ?>
                <li class="nav-item dropdown">
                    <?php if ($isLoggedIn): ?>
                    <button class="btn btn-outline-light btn-sm px-3 dropdown-toggle" type="button"
                        id="restrictedDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-check-fill me-1"></i><?= esc(auth()->user()->username ?? 'Conta') ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg mt-2" aria-labelledby="restrictedDropdown">
                        <li>
                            <a class="dropdown-item" href="<?= site_url(route_to('admin.dashboard')) ?>">
                                <i class="bi bi-speedometer2 me-2"></i>Acessar Painel
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= site_url(route_to('logout')) ?>">
                                <i class="bi bi-box-arrow-right me-2"></i>Sair
                            </a>
                        </li>
                    </ul>
                    <?php else: ?>
                    <button class="btn btn-outline-light btn-sm px-3 dropdown-toggle" type="button"
                        id="restrictedDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                        aria-expanded="false">
                        <i class="bi bi-lock-fill me-1"></i>Área Restrita
                    </button>

                    <div class="dropdown-menu dropdown-menu-end p-3 shadow-lg mt-2 login-dropdown-menu"
                        aria-labelledby="restrictedDropdown">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold small text-uppercase text-secondary">Acesso ao Sistema</span>
                            <i class="bi bi-shield-lock text-warning"></i>
                        </div>

                        <?php if (! empty($loginError)): ?>
                        <div class="alert alert-danger py-2 px-2 small mb-2" role="alert">
                            <?= esc($loginError) ?>
                        </div>
                        <?php endif; ?>

                        <form action="<?= site_url(route_to('landing.login')) ?>" method="post" novalidate>
                            <?= csrf_field() ?>

                            <div class="mb-2">
                                <label for="login_email" class="form-label small fw-semibold mb-1">E-mail</label>
                                <input type="email" name="email" id="login_email"
                                    class="form-control form-control-sm <?= isset($loginErrors['email']) ? 'is-invalid' : '' ?>"
                                    value="<?= esc(old('email', ''), 'attr') ?>" placeholder="seu@email.com"
                                    autocomplete="email" required>
                                <?php if (isset($loginErrors['email'])): ?>
                                <div class="invalid-feedback"><?= esc($loginErrors['email']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-2">
                                <label for="login_password" class="form-label small fw-semibold mb-1">Senha</label>
                                <input type="password" name="password" id="login_password"
                                    class="form-control form-control-sm <?= isset($loginErrors['password']) ? 'is-invalid' : '' ?>"
                                    placeholder="••••••••" autocomplete="current-password" required>
                                <?php if (isset($loginErrors['password'])): ?>
                                <div class="invalid-feedback"><?= esc($loginErrors['password']) ?></div>
                                <?php endif; ?>
                            </div>

                            <?php if (setting('Auth.sessionConfig')['allowRemembering'] ?? false): ?>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="remember" value="1"
                                    id="login_remember" <?= old('remember') ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="login_remember">
                                    Lembrar-me
                                </label>
                            </div>
                            <?php endif; ?>

                            <button type="submit" class="btn btn-via btn-sm w-100">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Entrar
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero -->
<header class="hero-via py-5">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge text-bg-warning text-dark mb-3 px-3 py-2">
                    <i class="bi bi-shield-check me-1"></i>Conformidade ABNT &amp; CONTRAN
                </span>
                <h1 class="display-5 fw-bold mb-3">
                    <?= esc($company['tagline']) ?>
                </h1>
                <p class="lead text-light text-opacity-75 mb-4">
                    Execução completa de <strong>placas viárias</strong> e <strong>pintura de solo</strong> para
                    rodovias, prefeituras, loteamentos, condomínios e pátios industriais.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#contato" class="btn btn-via btn-lg px-4">
                        <i class="bi bi-file-earmark-text me-2"></i>Pedir Orçamento
                    </a>
                    <?php if (! empty($company['whatsappUrl'])): ?>
                    <a href="<?= esc($company['whatsappUrl'], 'attr') ?>" target="_blank" rel="noopener noreferrer"
                        class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-whatsapp me-2"></i>WhatsApp
                    </a>
                    <?php else: ?>
                    <a href="#servicos" class="btn btn-outline-light btn-lg px-4">
                        Ver Serviços
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card bg-dark bg-opacity-50 border-secondary border-opacity-50 text-white">
                    <div class="card-body p-4">
                        <h2 class="h5 text-warning mb-3">
                            <i class="bi bi-check2-circle me-2"></i>Atuação Especializada
                        </h2>
                        <ul class="list-unstyled mb-0 d-grid gap-3">
                            <li class="d-flex gap-3">
                                <i class="bi bi-sign-turn-right-fill text-warning fs-4"></i>
                                <div>
                                    <div class="fw-semibold">Sinalização Vertical</div>
                                    <small class="text-light text-opacity-75">Placas refletivas, suportes metálicos e
                                        instalação em campo.</small>
                                </div>
                            </li>
                            <li class="d-flex gap-3">
                                <i class="bi bi-rulers text-warning fs-4"></i>
                                <div>
                                    <div class="fw-semibold">Pintura Viária Profissional</div>
                                    <small class="text-light text-opacity-75">Demarcação mecânica e manual com
                                        microesferas refletivas.</small>
                                </div>
                            </li>
                            <li class="d-flex gap-3">
                                <i class="bi bi-truck text-warning fs-4"></i>
                                <div>
                                    <div class="fw-semibold">Frota e Equipe Própria</div>
                                    <small class="text-light text-opacity-75">Mobilização rápida para obras públicas e
                                        privadas.</small>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Serviços -->
<section id="servicos" class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-uppercase fw-semibold text-warning small">O que fazemos</span>
            <h2 class="fw-bold mt-1">Soluções em Sinalização Viária</h2>
            <p class="text-secondary mx-auto" style="max-width: 640px;">
                Da fabricação das placas à demarcação final no pavimento, entregamos obras duráveis e dentro dos padrões
                exigidos pelos órgãos de trânsito.
            </p>
        </div>

        <div class="row g-4">
            <?php foreach ($services as $service): ?>
            <div class="col-lg-4">
                <div class="card h-100 service-card">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="service-icon mb-3">
                            <i class="bi <?= esc($service['icon'], 'attr') ?>"></i>
                        </div>
                        <h3 class="h5 fw-bold mb-2"><?= esc($service['title']) ?></h3>
                        <p class="text-secondary mb-3"><?= esc($service['description']) ?></p>
                        <ul class="list-unstyled mt-auto mb-0 d-grid gap-2 small">
                            <?php foreach ($service['items'] as $item): ?>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill text-warning mt-1"></i>
                                <span><?= esc($item) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($hasSobre): ?>
<!-- Sobre a Empresa -->
<section id="sobre" class="py-5 border-top">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-uppercase fw-semibold text-warning small">Institucional</span>
            <h2 class="fw-bold mt-1">Sobre a <?= esc($company['name']) ?></h2>
            <?php if ($company['sobre'] !== ''): ?>
            <p class="text-secondary mx-auto mt-3" style="max-width: 780px;">
                <?= nl2br(esc($company['sobre'])) ?>
            </p>
            <?php endif; ?>
        </div>

        <?php if ($company['missao'] !== '' || $company['visao'] !== '' || $company['valores'] !== ''): ?>
        <div class="row g-4">
            <?php if ($company['missao'] !== ''): ?>
            <div class="col-md-4">
                <div class="card h-100 service-card">
                    <div class="card-body p-4">
                        <div class="service-icon mb-3"><i class="bi bi-bullseye"></i></div>
                        <h3 class="h5 fw-bold mb-2">Missão</h3>
                        <p class="text-secondary mb-0 small"><?= nl2br(esc($company['missao'])) ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($company['visao'] !== ''): ?>
            <div class="col-md-4">
                <div class="card h-100 service-card">
                    <div class="card-body p-4">
                        <div class="service-icon mb-3"><i class="bi bi-eye-fill"></i></div>
                        <h3 class="h5 fw-bold mb-2">Visão</h3>
                        <p class="text-secondary mb-0 small"><?= nl2br(esc($company['visao'])) ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($company['valores'] !== ''): ?>
            <div class="col-md-4">
                <div class="card h-100 service-card">
                    <div class="card-body p-4">
                        <div class="service-icon mb-3"><i class="bi bi-gem"></i></div>
                        <h3 class="h5 fw-bold mb-2">Valores</h3>
                        <p class="text-secondary mb-0 small"><?= nl2br(esc($company['valores'])) ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- Diferenciais -->
<section id="diferenciais" class="section-muted py-5 border-top border-bottom">
    <div class="container py-4">
        <div class="row g-4 text-center">
            <div class="col-sm-6 col-lg-3">
                <i class="bi bi-award-fill fs-1 text-warning"></i>
                <h3 class="h6 fw-bold mt-3">Normas Técnicas</h3>
                <p class="small text-secondary mb-0">Execução alinhada aos manuais do CONTRAN, DNIT e ABNT NBR.</p>
            </div>
            <div class="col-sm-6 col-lg-3">
                <i class="bi bi-sun-fill fs-1 text-warning"></i>
                <h3 class="h6 fw-bold mt-3">Alta Retrorrefletância</h3>
                <p class="small text-secondary mb-0">Tintas, microesferas e películas que garantem leitura diurna e
                    noturna.</p>
            </div>
            <div class="col-sm-6 col-lg-3">
                <i class="bi bi-clock-history fs-1 text-warning"></i>
                <h3 class="h6 fw-bold mt-3">Prazo e Produtividade</h3>
                <p class="small text-secondary mb-0">Planejamento de campo para reduzir interferências no tráfego.</p>
            </div>
            <div class="col-sm-6 col-lg-3">
                <i class="bi bi-building-check fs-1 text-warning"></i>
                <h3 class="h6 fw-bold mt-3">Público e Privado</h3>
                <p class="small text-secondary mb-0">Atendimento a rodovias, prefeituras, indústrias e condomínios.</p>
            </div>
        </div>
    </div>
</section>

<?php if ($hasUnidades): ?>
<!-- Unidades / Filiais -->
<section id="unidades" class="py-5 border-bottom">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-uppercase fw-semibold text-warning small">Onde Estamos</span>
            <h2 class="fw-bold mt-1">Nossas Unidades</h2>
        </div>

        <div class="row g-4 justify-content-center">
            <?php foreach ($unidades as $unidade): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 unit-card">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h3 class="h6 fw-bold mb-0"><?= esc($unidade->nome_unidade) ?></h3>
                            <span class="badge text-bg-warning text-dark"><?= esc($unidade->getTipoLabel()) ?></span>
                        </div>

                        <p class="small text-secondary mb-3">
                            <i class="bi bi-geo-alt-fill text-warning me-1"></i>
                            <?= esc($unidade->getEnderecoCompleto()) ?>
                        </p>

                        <ul class="list-unstyled small text-secondary d-grid gap-1 mb-3">
                            <?php if (! empty($unidade->telefone)): ?>
                            <li><i class="bi bi-telephone me-1"></i><?= esc($unidade->telefone) ?></li>
                            <?php endif; ?>
                            <?php if (! empty($unidade->whatsapp)): ?>
                            <li><i class="bi bi-whatsapp me-1"></i><?= esc($unidade->whatsapp) ?></li>
                            <?php endif; ?>
                            <?php if (! empty($unidade->email)): ?>
                            <li><i class="bi bi-envelope me-1"></i><?= esc($unidade->email) ?></li>
                            <?php endif; ?>
                            <?php if (! empty($unidade->horario_funcionamento)): ?>
                            <li><i class="bi bi-clock me-1"></i><?= esc($unidade->horario_funcionamento) ?></li>
                            <?php endif; ?>
                        </ul>

                        <?php if (! empty($unidade->mapa_url)): ?>
                        <div class="mt-auto">
                            <a href="<?= esc($unidade->mapa_url, 'attr') ?>" target="_blank" rel="noopener noreferrer"
                                class="btn btn-outline-dark btn-sm">
                                <i class="bi bi-map me-1"></i>Ver no Mapa
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Contato / Orçamento -->
<section id="contato" class="py-5">
    <div class="container py-4">
        <div class="row g-5 align-items-start">
            <div class="col-lg-5">
                <span class="text-uppercase fw-semibold text-warning small">Fale Conosco</span>
                <h2 class="fw-bold mt-1 mb-3">Solicite um Orçamento Técnico</h2>
                <p class="text-secondary mb-4">
                    Envie os detalhes da sua obra ou necessidade de manutenção. Retornamos com uma proposta adequada ao
                    escopo e às normas vigentes.
                </p>

                <ul class="list-unstyled d-grid gap-3">
                    <li class="d-flex align-items-center gap-3">
                        <span class="service-icon"><i class="bi bi-telephone-fill"></i></span>
                        <div>
                            <div class="small text-secondary">Telefone / WhatsApp</div>
                            <div class="fw-semibold">
                                <?= esc($company['phone']) ?>
                                <?php if (! empty($company['whatsapp']) && $company['whatsapp'] !== $company['phone']): ?>
                                &bull; <?= esc($company['whatsapp']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="service-icon"><i class="bi bi-envelope-fill"></i></span>
                        <div>
                            <div class="small text-secondary">E-mail</div>
                            <div class="fw-semibold">
                                <a href="mailto:<?= esc($company['email'], 'attr') ?>"
                                    class="text-decoration-none text-dark">
                                    <?= esc($company['email']) ?>
                                </a>
                            </div>
                        </div>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="service-icon"><i class="bi bi-geo-alt-fill"></i></span>
                        <div>
                            <div class="small text-secondary">Localização</div>
                            <div class="fw-semibold"><?= esc($company['city']) ?></div>
                            <?php if ($company['address'] !== ''): ?>
                            <div class="small text-secondary"><?= esc($company['address']) ?></div>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php if ($company['hours'] !== ''): ?>
                    <li class="d-flex align-items-center gap-3">
                        <span class="service-icon"><i class="bi bi-clock-fill"></i></span>
                        <div>
                            <div class="small text-secondary">Horário de Atendimento</div>
                            <div class="fw-semibold"><?= esc($company['hours']) ?></div>
                        </div>
                    </li>
                    <?php endif; ?>
                </ul>

                <?php if (! empty($company['whatsappUrl'])): ?>
                <div class="mt-4">
                    <a href="<?= esc($company['whatsappUrl'], 'attr') ?>" target="_blank" rel="noopener noreferrer"
                        class="btn btn-success">
                        <i class="bi bi-whatsapp me-2"></i>Chamar no WhatsApp
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <?php if (session()->has('success')): ?>
                        <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                            <i class="bi bi-check-circle-fill"></i>
                            <span><?= esc(session('success')) ?></span>
                        </div>
                        <?php endif; ?>

                        <form action="<?= site_url(route_to('landing.contact')) ?>" method="post" novalidate>
                            <?= csrf_field() ?>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label fw-semibold">Nome *</label>
                                    <input type="text" id="name" name="name"
                                        value="<?= esc(old('name') ?? '', 'attr') ?>"
                                        class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" required>
                                    <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['name']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label for="company" class="form-label fw-semibold">Empresa / Prefeitura /
                                        Condomínio</label>
                                    <input type="text" id="company" name="company"
                                        value="<?= esc(old('company') ?? '', 'attr') ?>"
                                        class="form-control <?= isset($errors['company']) ? 'is-invalid' : '' ?>">
                                    <?php if (isset($errors['company'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['company']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label for="phone" class="form-label fw-semibold">Telefone / WhatsApp *</label>
                                    <input type="tel" id="phone" name="phone"
                                        value="<?= esc(old('phone') ?? '', 'attr') ?>" placeholder="(35) 99999-0000"
                                        class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                                        required>
                                    <?php if (isset($errors['phone'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['phone']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label for="service" class="form-label fw-semibold">Tipo de Serviço *</label>
                                    <?php $selectedService = old('service') ?? ''; ?>
                                    <select id="service" name="service"
                                        class="form-select <?= isset($errors['service']) ? 'is-invalid' : '' ?>"
                                        required>
                                        <option value="">Selecione...</option>
                                        <option value="placas" <?= $selectedService === 'placas' ? 'selected' : '' ?>>
                                            Sinalização Vertical (Placas)</option>
                                        <option value="pintura" <?= $selectedService === 'pintura' ? 'selected' : '' ?>>
                                            Sinalização Horizontal (Pintura Viária)</option>
                                        <option value="ambos" <?= $selectedService === 'ambos' ? 'selected' : '' ?>>
                                            Placas + Pintura Viária</option>
                                        <option value="dispositivos"
                                            <?= $selectedService === 'dispositivos' ? 'selected' : '' ?>>Tachas /
                                            Dispositivos Auxiliares</option>
                                    </select>
                                    <?php if (isset($errors['service'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['service']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <label for="message" class="form-label fw-semibold">Detalhes da Obra ou Necessidade
                                        *</label>
                                    <textarea id="message" name="message" rows="4"
                                        placeholder="Informe local, metragem estimada ou quantidade de placas..."
                                        class="form-control <?= isset($errors['message']) ? 'is-invalid' : '' ?>"
                                        required><?= esc(old('message') ?? '') ?></textarea>
                                    <?php if (isset($errors['message'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['message']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-via btn-lg w-100">
                                        <i class="bi bi-send-fill me-2"></i>Enviar Solicitação
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Rodapé -->
<footer class="bg-dark text-light py-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 small">
            <div>
                <strong><?= esc($company['razaoSocial']) ?></strong>
                <?php if ($company['cnpj'] !== ''): ?>
                <span class="text-light text-opacity-75">&mdash; CNPJ <?= esc($company['cnpj']) ?></span>
                <?php endif; ?>
                <div class="text-light text-opacity-75 mt-1"><?= esc($company['tagline']) ?></div>
            </div>

            <?php if ($redes !== []): ?>
            <div class="d-flex align-items-center gap-2">
                <?php foreach ($socialIcons as $key => $cfg): ?>
                <?php if (! empty($redes[$key])): ?>
                <a href="<?= esc($redes[$key], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="social-link"
                    aria-label="<?= esc($cfg['label'], 'attr') ?>" title="<?= esc($cfg['label'], 'attr') ?>">
                    <i class="bi <?= esc($cfg['icon'], 'attr') ?>"></i>
                </a>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="text-light text-opacity-75">
                &copy; <?= date('Y') ?> <?= esc($company['name']) ?>. Todos os direitos reservados.
            </div>
        </div>
    </div>
</footer>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if (! empty($hasLoginErr)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('restrictedDropdown');
    if (toggle && window.bootstrap) {
        bootstrap.Dropdown.getOrCreateInstance(toggle).show();
        document.getElementById('login_email')?.focus();
    }
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>