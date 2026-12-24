<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top border-bottom border-secondary border-opacity-25">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= site_url('/') ?>">
            <i class="bi bi-signpost-split-fill text-warning"></i>
            <span><?= esc($company['name']) ?></span>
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
                <li class="nav-item">
                    <a class="nav-link" href="#diferenciais">Diferenciais</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#contato">Contato</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a class="btn btn-via btn-sm px-3" href="#contato">Solicitar Orçamento</a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-outline-light btn-sm px-3" href="<?= site_url('login') ?>">
                        <i class="bi bi-lock-fill me-1"></i>Área Restrita
                    </a>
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
                    Sinalização de Trânsito com Precisão Técnica e Alta Visibilidade
                </h1>
                <p class="lead text-light text-opacity-75 mb-4">
                    Execução completa de <strong>placas viárias</strong> e <strong>pintura de solo</strong> para
                    rodovias, prefeituras, loteamentos, condomínios e pátios industriais.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#contato" class="btn btn-via btn-lg px-4">
                        <i class="bi bi-file-earmark-text me-2"></i>Pedir Orçamento
                    </a>
                    <a href="#servicos" class="btn btn-outline-light btn-lg px-4">
                        Ver Serviços
                    </a>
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
                            <div class="fw-semibold"><?= esc($company['phone']) ?></div>
                        </div>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="service-icon"><i class="bi bi-envelope-fill"></i></span>
                        <div>
                            <div class="small text-secondary">E-mail</div>
                            <div class="fw-semibold"><?= esc($company['email']) ?></div>
                        </div>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="service-icon"><i class="bi bi-geo-alt-fill"></i></span>
                        <div>
                            <div class="small text-secondary">Região de Atendimento</div>
                            <div class="fw-semibold"><?= esc($company['city']) ?></div>
                        </div>
                    </li>
                </ul>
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

                        <form action="<?= route_to('landing.contact') ?>" method="post" novalidate>
                        <form action="<?= url_to('landing.contact') ?>" method="post" novalidate>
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
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small">
        <div>
            <strong><?= esc($company['name']) ?></strong> &mdash; <?= esc($company['tagline']) ?>
        </div>
        <div class="text-light text-opacity-75">
            &copy; <?= date('Y') ?> Todos os direitos reservados.
        </div>
    </div>
</footer>
<?= $this->endSection() ?>