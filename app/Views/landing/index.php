<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$errors      = session('errors') ?? [];
$isLoggedIn  = function_exists('auth') && auth()->loggedIn();
$loginError  = session('login_error');
$loginErrors = session('login_errors') ?? [];
$hasLoginErr = ! empty($loginError) || ! empty($loginErrors);
?>

<nav class="navbar navbar-expand-lg navbar-dark sge-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= site_url('/') ?>">
            <span class="brand-mark">
                <i class="bi bi-layers-fill"></i>
            </span>
            <span><?= esc($system['name']) ?></span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Abrir navegação">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item">
                    <a class="nav-link" href="#modulos">Módulos</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#multi-empresa">Multi-Empresa</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#seguranca">Segurança</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#como-funciona">Como Funciona</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#contato">Contato</a>
                </li>
                <li class="nav-item ms-lg-2 my-2 my-lg-0">
                    <a class="btn btn-sge btn-sm px-3" href="#contato">Solicitar Demonstração</a>
                </li>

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
                            <i class="bi bi-shield-lock-fill text-primary"></i>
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
                                    value="<?= esc(old('email', ''), 'attr') ?>" placeholder="usuario@empresa.com.br"
                                    autocomplete="email" required>
                                <?php if (isset($loginErrors['email'])): ?>
                                <div class="invalid-feedback"><?= esc($loginErrors['email']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-2">
                                <label for="login_password" class="form-label small fw-semibold mb-1">Senha</label>
                                <div class="input-group input-group-sm">
                                    <input type="password" name="password" id="login_password"
                                        class="form-control <?= isset($loginErrors['password']) ? 'is-invalid' : '' ?>"
                                        placeholder="••••••••" autocomplete="current-password" required>
                                    <button class="btn btn-outline-secondary" type="button" id="toggleLoginPassword"
                                        aria-label="Mostrar ou ocultar senha">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if (isset($loginErrors['password'])): ?>
                                    <div class="invalid-feedback"><?= esc($loginErrors['password']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (setting('Auth.sessionConfig')['allowRemembering'] ?? false): ?>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="remember" value="1"
                                    id="login_remember" <?= old('remember') ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="login_remember">
                                    Manter conectado
                                </label>
                            </div>
                            <?php endif; ?>

                            <button type="submit" class="btn btn-sge btn-sm w-100">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Entrar no Painel
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>

<header class="hero-sge py-5">
    <div class="container py-lg-5 position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="hero-badge mb-3">
                    <i class="bi bi-cpu-fill me-2"></i>Plataforma Multi-Empresa &amp; Modular
                </span>

                <h1 class="display-5 fw-bold text-white mb-3">
                    Gestão empresarial unificada para matriz, filiais e operações industriais.
                </h1>

                <p class="lead text-light text-opacity-75 mb-4">
                    Administre múltiplas empresas em um só ambiente seguro: centralize <strong>clientes e contratos</strong>,
                    controle <strong>manutenção de máquinas</strong>, monitore <strong>estoques por unidade</strong> e
                    gerencie permissões com isolamento total de dados.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="#contato" class="btn btn-sge btn-lg px-4">
                        <i class="bi bi-calendar-check me-2"></i>Solicitar Demonstração
                    </a>
                    <?php if ($isLoggedIn): ?>
                    <a href="<?= site_url(route_to('admin.dashboard')) ?>" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-speedometer2 me-2"></i>Ir para o Painel
                    </a>
                    <?php else: ?>
                    <a href="#modulos" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-grid me-2"></i>Conhecer Módulos
                    </a>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap gap-4 small text-light text-opacity-75">
                    <span><i class="bi bi-check-circle-fill text-info me-1"></i>Isolamento Multi-Tenant</span>
                    <span><i class="bi bi-check-circle-fill text-info me-1"></i>Kardex por Unidade</span>
                    <span><i class="bi bi-check-circle-fill text-info me-1"></i>Relatórios A4 Padronizados</span>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="preview-shell shadow-lg">
                    <div class="preview-header d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <span class="dot dot-red"></span>
                            <span class="dot dot-amber"></span>
                            <span class="dot dot-green"></span>
                            <span class="small text-light text-opacity-75 ms-2 fw-semibold">Painel Multi-Tenant</span>
                        </div>
                        <span class="badge text-bg-primary bg-opacity-75">Isolamento Ativo</span>
                    </div>

                    <div class="preview-body p-4">
                        <div class="small text-uppercase text-info fw-semibold mb-2">Contexto de Empresas</div>
                        <div class="d-grid gap-2 mb-4">
                            <div class="tenant-pill d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-building-fill text-info"></i>
                                    <div>
                                        <div class="fw-semibold small text-white">Indústria Alfa Ltda</div>
                                        <div class="text-light text-opacity-50" style="font-size: 0.75rem;">Matriz MG &bull; Planta SP</div>
                                    </div>
                                </div>
                                <span class="badge text-bg-success">Ativa</span>
                            </div>

                            <div class="tenant-pill d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-building-fill text-primary"></i>
                                    <div>
                                        <div class="fw-semibold small text-white">Serviços Beta S/A</div>
                                        <div class="text-light text-opacity-50" style="font-size: 0.75rem;">Sede RJ &bull; 3 Filiais</div>
                                    </div>
                                </div>
                                <span class="badge text-bg-success">Ativa</span>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="mini-kpi">
                                    <div class="small text-light text-opacity-50">Contratos Ativos</div>
                                    <div class="fw-bold text-white fs-5">Aditivos &amp; PDFs</div>
                                    <div class="text-info" style="font-size: 0.75rem;">Vigência consolidada</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="mini-kpi">
                                    <div class="small text-light text-opacity-50">Manutenção &amp; OS</div>
                                    <div class="fw-bold text-white fs-5">Ativos + Peças</div>
                                    <div class="text-success" style="font-size: 0.75rem;">Saldo por unidade</div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-2 border-top border-secondary border-opacity-25 small text-light text-opacity-75">
                            <span><i class="bi bi-shield-check text-success me-1"></i>Shield RBAC + Auditoria</span>
                            <span class="text-info">Módulos Plug-and-Play</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<section class="highlights-strip border-bottom py-4">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($highlights as $item): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="d-flex align-items-start gap-3">
                    <div class="strip-icon">
                        <i class="bi <?= esc($item['icon'], 'attr') ?>"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark"><?= esc($item['value']) ?></div>
                        <div class="small text-secondary"><?= esc($item['label']) ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="modulos" class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Ecossistema Integrado</span>
            <h2 class="fw-bold mt-2">Módulos prontos para a rotina da sua operação</h2>
            <p class="text-secondary mx-auto" style="max-width: 680px;">
                Cada módulo funciona de maneira integrada ao núcleo multi-empresa, compartilhando autenticação,
                permissões, auditoria e identidade visual das unidades.
            </p>
        </div>

        <div class="row g-4">
            <?php foreach ($modules as $module): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 module-card">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="module-icon">
                                <i class="bi <?= esc($module['icon'], 'attr') ?>"></i>
                            </div>
                            <span class="badge rounded-pill text-bg-light border text-primary fw-semibold">
                                <?= esc($module['badge']) ?>
                            </span>
                        </div>

                        <h3 class="h5 fw-bold mb-2"><?= esc($module['title']) ?></h3>
                        <p class="text-secondary small mb-3"><?= esc($module['description']) ?></p>

                        <ul class="list-unstyled mt-auto mb-0 d-grid gap-2 small">
                            <?php foreach ($module['items'] as $feature): ?>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-circle text-primary mt-1 flex-shrink-0"></i>
                                <span><?= esc($feature) ?></span>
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

<section id="multi-empresa" class="section-muted py-5 border-top border-bottom">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="section-eyebrow">Arquitetura Multi-Tenant</span>
                <h2 class="fw-bold mt-2 mb-3">Uma plataforma, múltiplas empresas e controle total por filial</h2>
                <p class="text-secondary mb-4">
                    Projetado desde a base para grupos econômicos, holdings e prestadores que gerenciam mais de um
                    CNPJ ou diversas plantas físicas, mantendo separação rigorosa no banco e na interface.
                </p>

                <div class="d-grid gap-3">
                    <div class="d-flex gap-3">
                        <span class="feature-dot"><i class="bi bi-lock-fill"></i></span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Isolamento Automático por Empresa</h3>
                            <p class="small text-secondary mb-0">
                                Usuários comuns enxergam e operam exclusivamente os registros da empresa à qual estão
                                vinculados, com validação no servidor em cada leitura e gravação.
                            </p>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <span class="feature-dot"><i class="bi bi-geo-alt-fill"></i></span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Estrutura Real de Unidades e Fábricas</h3>
                            <p class="small text-secondary mb-0">
                                Cada empresa pode manter sede, filiais, fábricas e centros de distribuição com CNPJ,
                                inscrição estadual, máquinas e saldo de peças próprios.
                            </p>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <span class="feature-dot"><i class="bi bi-eye-fill"></i></span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Visão Consolidada para Administradores Globais</h3>
                            <p class="small text-secondary mb-0">
                                Perfis de Super Admin acompanham todas as empresas, filtram indicadores por unidade e
                                gerenciam usuários e permissões sem alternar de sistema.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm architecture-card">
                    <div class="card-body p-4 p-md-5">
                        <h3 class="h6 text-uppercase fw-bold text-primary mb-4">
                            <i class="bi bi-diagram-3 me-2"></i>Hierarquia Operacional do Sistema
                        </h3>

                        <div class="arch-layer mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold">Nível Global (Administração do Sistema)</span>
                                <span class="badge text-bg-dark">Super Admin</span>
                            </div>
                            <p class="small text-secondary mb-0">
                                Gestão de empresas, matriz de permissões, grupos de acesso e visão consolidada de KPIs.
                            </p>
                        </div>

                        <div class="arch-connector"><i class="bi bi-arrow-down"></i></div>

                        <div class="arch-layer mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold">Nível Empresa (Tenant Isolado)</span>
                                <span class="badge text-bg-primary">empresa_id</span>
                            </div>
                            <p class="small text-secondary mb-0">
                                Clientes PJ, contratos, aditivos, catálogo de peças, identidade visual e equipe vinculada.
                            </p>
                        </div>

                        <div class="arch-connector"><i class="bi bi-arrow-down"></i></div>

                        <div class="arch-layer">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold">Nível Unidade (Sede / Filial / Fábrica)</span>
                                <span class="badge text-bg-info text-dark">unidade_id</span>
                            </div>
                            <p class="small text-secondary mb-0">
                                Máquinas industriais, ordens de serviço, saldo de estoque físico, Kardex e cabeçalho de relatórios.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="seguranca" class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Segurança &amp; Confiabilidade</span>
            <h2 class="fw-bold mt-2">Construído com foco em governança e integridade</h2>
        </div>

        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100 border-0 section-muted">
                    <div class="card-body p-4 text-center">
                        <i class="bi bi-shield-fill-check fs-1 text-primary"></i>
                        <h3 class="h6 fw-bold mt-3">Proteção Anti-IDOR</h3>
                        <p class="small text-secondary mb-0">
                            Camada dedicada valida o vínculo do usuário em todas as rotas, consultas e envios de formulário.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="card h-100 border-0 section-muted">
                    <div class="card-body p-4 text-center">
                        <i class="bi bi-person-badge-fill fs-1 text-primary"></i>
                        <h3 class="h6 fw-bold mt-3">Permissões Granulares</h3>
                        <p class="small text-secondary mb-0">
                            Controle fino por ação (listar, visualizar, criar, editar, excluir, aprovar e transferir estoque).
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="card h-100 border-0 section-muted">
                    <div class="card-body p-4 text-center">
                        <i class="bi bi-journal-check fs-1 text-primary"></i>
                        <h3 class="h6 fw-bold mt-3">Auditoria e Lixeira</h3>
                        <p class="small text-secondary mb-0">
                            Rastreamento automático de quem criou, alterou ou excluiu registros, com recuperação segura.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="card h-100 border-0 section-muted">
                    <div class="card-body p-4 text-center">
                        <i class="bi bi-database-fill-lock fs-1 text-primary"></i>
                        <h3 class="h6 fw-bold mt-3">Integridade Transacional</h3>
                        <p class="small text-secondary mb-0">
                            Movimentações de estoque e transferências entre unidades executadas em transações com trava de saldo.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="como-funciona" class="section-muted py-5 border-top border-bottom">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Implantação Ágil</span>
            <h2 class="fw-bold mt-2">Como sua equipe começa a operar</h2>
        </div>

        <div class="row g-4">
            <?php foreach ($workflowSteps as $step): ?>
            <div class="col-lg-4">
                <div class="card h-100 step-card">
                    <div class="card-body p-4">
                        <div class="step-number mb-3"><?= esc($step['step']) ?></div>
                        <h3 class="h5 fw-bold mb-2"><?= esc($step['title']) ?></h3>
                        <p class="text-secondary small mb-0"><?= esc($step['description']) ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="contato" class="py-5">
    <div class="container py-4">
        <div class="row g-5 align-items-start">
            <div class="col-lg-5">
                <span class="section-eyebrow">Fale com a Equipe</span>
                <h2 class="fw-bold mt-2 mb-3">Solicite uma Demonstração do Sistema</h2>
                <p class="text-secondary mb-4">
                    Conte quantas empresas ou unidades sua operação possui e quais módulos são prioritários.
                    Preparamos uma apresentação prática focada no seu cenário.
                </p>

                <ul class="list-unstyled d-grid gap-3">
                    <li class="d-flex align-items-center gap-3">
                        <span class="module-icon"><i class="bi bi-telephone-fill"></i></span>
                        <div>
                            <div class="small text-secondary">Telefone / WhatsApp</div>
                            <div class="fw-semibold"><?= esc($system['phone']) ?></div>
                        </div>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="module-icon"><i class="bi bi-envelope-fill"></i></span>
                        <div>
                            <div class="small text-secondary">E-mail Comercial</div>
                            <div class="fw-semibold">
                                <a href="mailto:<?= esc($system['email'], 'attr') ?>"
                                    class="text-decoration-none text-dark">
                                    <?= esc($system['email']) ?>
                                </a>
                            </div>
                        </div>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="module-icon"><i class="bi bi-clock-fill"></i></span>
                        <div>
                            <div class="small text-secondary">Horário de Atendimento</div>
                            <div class="fw-semibold"><?= esc($system['hours']) ?></div>
                        </div>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="module-icon"><i class="bi bi-globe-americas"></i></span>
                        <div>
                            <div class="small text-secondary">Abrangência</div>
                            <div class="fw-semibold"><?= esc($system['region']) ?></div>
                        </div>
                    </li>
                </ul>

                <?php if ($system['whatsappUrl'] !== ''): ?>
                <div class="mt-4">
                    <a href="<?= esc($system['whatsappUrl'], 'attr') ?>" target="_blank" rel="noopener noreferrer"
                        class="btn btn-success">
                        <i class="bi bi-whatsapp me-2"></i>Conversar no WhatsApp
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm border">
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
                                        value="<?= esc(old('name') ?? '', 'attr') ?>" placeholder="Seu nome completo"
                                        class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" required>
                                    <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['name']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label for="company" class="form-label fw-semibold">Empresa / Grupo *</label>
                                    <input type="text" id="company" name="company"
                                        value="<?= esc(old('company') ?? '', 'attr') ?>" placeholder="Nome da empresa"
                                        class="form-control <?= isset($errors['company']) ? 'is-invalid' : '' ?>"
                                        required>
                                    <?php if (isset($errors['company'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['company']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label fw-semibold">E-mail Corporativo *</label>
                                    <input type="email" id="email" name="email"
                                        value="<?= esc(old('email') ?? '', 'attr') ?>" placeholder="voce@empresa.com.br"
                                        class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                        required>
                                    <?php if (isset($errors['email'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['email']) ?></div>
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

                                <div class="col-12">
                                    <label for="interest" class="form-label fw-semibold">Principal Interesse *</label>
                                    <?php $selectedInterest = old('interest') ?? ''; ?>
                                    <select id="interest" name="interest"
                                        class="form-select <?= isset($errors['interest']) ? 'is-invalid' : '' ?>"
                                        required>
                                        <option value="">Selecione uma opção...</option>
                                        <?php foreach ($interestOptions as $key => $label): ?>
                                        <option value="<?= esc($key, 'attr') ?>"
                                            <?= $selectedInterest === $key ? 'selected' : '' ?>>
                                            <?= esc($label) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['interest'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['interest']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <label for="message" class="form-label fw-semibold">Detalhes da Operação *</label>
                                    <textarea id="message" name="message" rows="4"
                                        placeholder="Informe quantidade estimada de empresas, unidades/filiais, usuários e módulos desejados..."
                                        class="form-control <?= isset($errors['message']) ? 'is-invalid' : '' ?>"
                                        required><?= esc(old('message') ?? '') ?></textarea>
                                    <?php if (isset($errors['message'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['message']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-sge btn-lg w-100">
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

<footer class="sge-footer text-light py-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 small">
            <div>
                <div class="d-flex align-items-center gap-2 fw-bold">
                    <i class="bi bi-layers-fill text-info"></i>
                    <span><?= esc($system['name']) ?></span>
                </div>
                <div class="text-light text-opacity-75 mt-1"><?= esc($system['tagline']) ?></div>
            </div>

            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="#modulos" class="footer-link">Módulos</a>
                <a href="#multi-empresa" class="footer-link">Multi-Empresa</a>
                <a href="#seguranca" class="footer-link">Segurança</a>
                <a href="#contato" class="footer-link">Contato</a>
            </div>

            <div class="text-light text-opacity-75">
                &copy; <?= date('Y') ?> <?= esc($system['name']) ?>. Todos os direitos reservados.
            </div>
        </div>
    </div>
</footer>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const togglePassBtn = document.getElementById('toggleLoginPassword');
    const passInput = document.getElementById('login_password');

    if (togglePassBtn && passInput) {
        togglePassBtn.addEventListener('click', () => {
            const isPassword = passInput.type === 'password';
            passInput.type = isPassword ? 'text' : 'password';
            const icon = togglePassBtn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    }

    <?php if ($hasLoginErr): ?>
    const restrictedToggle = document.getElementById('restrictedDropdown');
    if (restrictedToggle && window.bootstrap) {
        bootstrap.Dropdown.getOrCreateInstance(restrictedToggle).show();
        document.getElementById('login_email')?.focus();
    }
    <?php endif; ?>
});
</script>
<?= $this->endSection() ?>