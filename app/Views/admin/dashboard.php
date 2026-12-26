<?= $this->extend('layouts/admin') ?>

<?= $this->section('styles') ?>
<style>
    .kpi-subtext {
        font-size: 0.82rem;
        opacity: 0.9;
    }
    .donut-ring {
        width: 124px;
        height: 124px;
        transform: rotate(-90deg);
    }
    .donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        line-height: 1.1;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$core       = $dashboard['core'] ?? [];
$comercial  = $dashboard['comercial'] ?? ['disponivel' => false];
$manutencao = $dashboard['manutencao'] ?? ['disponivel' => false];
$orcamentos = $comercial['orcamentos'] ?? [];
$manKpis    = $manutencao['kpis'] ?? [];
$maquinas   = $manutencao['maquinas'] ?? [];

$safeRoute = static function (string $name, ...$params): ?string {
    $path = route_to($name, ...$params);

    return $path !== false ? site_url($path) : null;
};

$fmtMoney = static fn (float $value): string => 'R$ ' . number_format($value, 2, ',', '.');
$fmtDate  = static function (?string $date): string {
    if ($date === null || trim($date) === '') {
        return '—';
    }
    $ts = strtotime($date);

    return $ts !== false ? date('d/m/Y', $ts) : $date;
};

$canComercialClientes   = ! empty($comercial['has_clientes']) && ! empty($permissions['clientes']);
$canComercialContratos  = ! empty($comercial['has_contratos']) && ! empty($permissions['contratos']);
$canComercialOrcamentos = ! empty($comercial['has_orcamentos']) && ! empty($permissions['orcamentos']);
$canManutencaoChamados  = ! empty($manutencao['disponivel']) && ! empty($permissions['chamados']);
$canManutencaoMaquinas  = ! empty($manutencao['disponivel']) && ! empty($permissions['maquinas']);
$canManutencaoEstoque   = ! empty($manutencao['disponivel']) && ! empty($permissions['estoque']);

$urlUsers       = $safeRoute('admin.users.index');
$urlEmpresas    = $safeRoute('admin.empresas.index');
$urlClientes    = $safeRoute('admin.clientes.index');
$urlClientesNew = $safeRoute('admin.clientes.new');
$urlOrcamentos  = $safeRoute('admin.orcamentos.index');
$urlOrcNew      = $safeRoute('admin.orcamentos.new');
$urlChamados    = $safeRoute('admin.manutencao.chamados.index');
$urlChamadosNew = $safeRoute('admin.manutencao.chamados.new');
$urlMaquinas    = $safeRoute('admin.manutencao.maquinas.index');
$urlEstoque     = $safeRoute('admin.manutencao.estoque.saldos');
$urlManPainel   = $safeRoute('admin.manutencao.painel');

$refreshQuery = array_filter([
    'empresa_id' => $empresaFilter,
    'refresh'    => '1',
]);
$refreshUrl = site_url('admin/dashboard') . '?' . http_build_query($refreshQuery);

$statusMeta = [
    'rascunho'      => ['label' => 'Rascunho', 'bar' => 'bg-secondary', 'badge' => 'text-bg-secondary'],
    'enviado'       => ['label' => 'Enviado', 'bar' => 'bg-info', 'badge' => 'text-bg-info'],
    'em_negociacao' => ['label' => 'Em Negociação', 'bar' => 'bg-warning', 'badge' => 'text-bg-warning'],
    'aprovado'      => ['label' => 'Aprovado', 'bar' => 'bg-success', 'badge' => 'text-bg-success'],
    'rejeitado'     => ['label' => 'Rejeitado', 'bar' => 'bg-danger', 'badge' => 'text-bg-danger'],
    'cancelado'     => ['label' => 'Cancelado', 'bar' => 'bg-dark', 'badge' => 'text-bg-dark'],
];
?>

<div class="card card-outline card-primary mb-3 shadow-sm">
    <div class="card-body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-lg-5">
                <h5 class="mb-1 fw-bold">
                    <i class="bi bi-speedometer2 text-primary me-1"></i>
                    Olá, <?= esc($currentUser->username ?? 'Administrador') ?>
                </h5>
                <div class="text-body-secondary small">
                    Indicadores consolidados em <strong><?= esc($dashboard['gerado_em'] ?? date('d/m/Y H:i')) ?></strong>
                    <?php if ($isGlobalAdmin): ?>
                        &bull; <span class="badge text-bg-dark">Visão <?= $empresaFilter ? 'Filtrada' : 'Global' ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="d-flex flex-wrap justify-content-lg-end align-items-center gap-2">
                    <?php if ($isGlobalAdmin && ! empty($empresas)): ?>
                        <form method="get" action="<?= site_url('admin/dashboard') ?>" class="d-flex align-items-center gap-2">
                            <select name="empresa_id" class="form-select form-select-sm" style="min-width: 210px;" onchange="this.form.submit()" aria-label="Filtrar por empresa">
                                <option value="">Todas as Empresas</option>
                                <?php foreach ($empresas as $emp): ?>
                                    <option value="<?= (int) $emp->id ?>" <?= (int) ($empresaFilter ?? 0) === (int) $emp->id ? 'selected' : '' ?>>
                                        <?= esc($emp->nome_fantasia ?: $emp->razao_social) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    <?php endif; ?>

                    <?php if (! empty($permissions['orcNew']) && $urlOrcNew !== null): ?>
                        <a href="<?= esc($urlOrcNew, 'attr') ?>" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>Novo Orçamento
                        </a>
                    <?php endif; ?>

                    <?php if (! empty($permissions['chamadosNew']) && $urlChamadosNew !== null): ?>
                        <a href="<?= esc($urlChamadosNew, 'attr') ?>" class="btn btn-sm btn-danger">
                            <i class="bi bi-wrench me-1"></i>Abrir OS
                        </a>
                    <?php endif; ?>

                    <?php if (! empty($permissions['clientesNew']) && $urlClientesNew !== null): ?>
                        <a href="<?= esc($urlClientesNew, 'attr') ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-building-add me-1"></i>Novo Cliente
                        </a>
                    <?php endif; ?>

                    <a href="<?= esc($refreshUrl, 'attr') ?>" class="btn btn-sm btn-outline-secondary" title="Atualizar indicadores agora">
                        <i class="bi bi-arrow-clockwise"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <?php if ($canComercialClientes): ?>
        <div class="col-xl-3 col-md-6">
            <div class="small-box text-bg-primary mb-0">
                <div class="inner">
                    <h3><?= esc((string) ($comercial['clientes_ativos'] ?? 0)) ?></h3>
                    <p class="mb-0">Clientes Ativos</p>
                    <span class="kpi-subtext">
                        <?= esc((string) ($comercial['clientes_total'] ?? 0)) ?> no total
                        <?php if ($canComercialContratos): ?>
                            &bull; <?= esc((string) ($comercial['contratos_ativos'] ?? 0)) ?> contrato(s) ativo(s)
                        <?php endif; ?>
                    </span>
                </div>
                <i class="small-box-icon bi bi-briefcase-fill"></i>
                <a href="<?= esc($urlClientes ?? '#', 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0">
                    Gerenciar clientes <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canComercialContratos): ?>
        <div class="col-xl-3 col-md-6">
            <div class="small-box text-bg-success mb-0">
                <div class="inner">
                    <h3 class="fs-2"><?= esc($fmtMoney((float) ($comercial['mrr_contratos'] ?? 0))) ?></h3>
                    <p class="mb-0">Receita Mensal (Contratos)</p>
                    <span class="kpi-subtext">
                        Global ativo: <?= esc($fmtMoney((float) ($comercial['valor_global_ativo'] ?? 0))) ?>
                    </span>
                </div>
                <i class="small-box-icon bi bi-cash-stack"></i>
                <a href="<?= esc($urlClientes ?? '#', 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0">
                    Ver carteira de contratos <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canComercialOrcamentos): ?>
        <div class="col-xl-3 col-md-6">
            <div class="small-box text-bg-warning mb-0">
                <div class="inner">
                    <h3><?= esc((string) ($orcamentos['em_aberto'] ?? 0)) ?></h3>
                    <p class="mb-0">Orçamentos em Aberto</p>
                    <span class="kpi-subtext">
                        <?= esc($fmtMoney((float) ($orcamentos['valor_negociacao'] ?? 0))) ?>
                        <?php if ((int) ($orcamentos['vencidos'] ?? 0) > 0): ?>
                            &bull; <strong><?= (int) $orcamentos['vencidos'] ?> vencido(s)</strong>
                        <?php endif; ?>
                    </span>
                </div>
                <i class="small-box-icon bi bi-receipt"></i>
                <a href="<?= esc($urlOrcamentos ?? '#', 'attr') ?>" class="small-box-footer link-dark link-underline-opacity-0">
                    Ver propostas <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canManutencaoChamados): ?>
        <div class="col-xl-3 col-md-6">
            <div class="small-box text-bg-danger mb-0">
                <div class="inner">
                    <h3><?= esc((string) ($manKpis['chamados_abertos'] ?? 0)) ?></h3>
                    <p class="mb-0">Chamados OS em Aberto</p>
                    <span class="kpi-subtext">
                        <?= esc((string) ($manKpis['chamados_urgentes'] ?? 0)) ?> urgente(s) / máquina parada
                    </span>
                </div>
                <i class="small-box-icon bi bi-wrench-adjustable-circle-fill"></i>
                <a href="<?= esc($urlChamados ?? '#', 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0">
                    Fila de manutenção <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (! $canComercialClientes && ! $canComercialContratos && ! $canComercialOrcamentos && ! $canManutencaoChamados): ?>
        <div class="col-lg-4 col-md-6">
            <div class="small-box text-bg-primary mb-0">
                <div class="inner">
                    <h3><?= esc((string) ($core['total_users'] ?? $totalUsers)) ?></h3>
                    <p class="mb-0">Usuários Cadastrados</p>
                    <span class="kpi-subtext"><?= esc((string) ($core['active_users'] ?? 0)) ?> ativo(s)</span>
                </div>
                <i class="small-box-icon bi bi-people-fill"></i>
                <a href="<?= esc($urlUsers ?? site_url('admin/users'), 'attr') ?>" class="small-box-footer link-light link-underline-opacity-0">
                    Ver detalhes <i class="bi bi-arrow-right-circle ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <?php if (! empty($permissions['users'])): ?>
        <div class="col-xl-3 col-sm-6">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-primary shadow-sm">
                    <i class="bi bi-people-fill"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Usuários Ativos</span>
                    <span class="info-box-number">
                        <?= esc((string) ($core['active_users'] ?? 0)) ?>
                        <small class="text-body-secondary fw-normal">/ <?= esc((string) ($core['total_users'] ?? 0)) ?></small>
                    </span>
                    <?php if ($urlUsers !== null): ?>
                        <a href="<?= esc($urlUsers, 'attr') ?>" class="small text-decoration-none">Gerenciar acessos</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (! empty($permissions['empresas']) && ((int) ($core['total_empresas'] ?? 0) > 0 || (int) ($core['total_unidades'] ?? 0) > 0)): ?>
        <div class="col-xl-3 col-sm-6">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-info shadow-sm">
                    <i class="bi bi-buildings-fill"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Estrutura Ativa</span>
                    <span class="info-box-number">
                        <?= esc((string) ($core['total_empresas'] ?? 0)) ?>
                        <small class="text-body-secondary fw-normal">emp. &bull; <?= esc((string) ($core['total_unidades'] ?? 0)) ?> unid.</small>
                    </span>
                    <?php if ($urlEmpresas !== null): ?>
                        <a href="<?= esc($urlEmpresas, 'attr') ?>" class="small text-decoration-none">Ver empresas</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canComercialOrcamentos): ?>
        <div class="col-xl-3 col-sm-6">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon text-bg-success shadow-sm">
                    <i class="bi bi-graph-up-arrow"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Aprovados no Mês</span>
                    <span class="info-box-number">
                        <?= esc((string) ($orcamentos['aprovados_mes'] ?? 0)) ?>
                        <small class="text-body-secondary fw-normal">
                            (<?= esc($fmtMoney((float) ($orcamentos['valor_aprovado_mes'] ?? 0))) ?>)
                        </small>
                    </span>
                    <span class="small text-body-secondary">
                        Conversão 30d:
                        <strong><?= $orcamentos['taxa_conversao_30d'] !== null ? esc((string) $orcamentos['taxa_conversao_30d']) . '%' : '—' ?></strong>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canManutencaoEstoque): ?>
        <?php $qtdMinimo = (int) ($manKpis['itens_abaixo_minimo'] ?? 0); ?>
        <div class="col-xl-3 col-sm-6">
            <div class="info-box shadow-sm mb-0">
                <span class="info-box-icon <?= $qtdMinimo > 0 ? 'text-bg-warning' : 'text-bg-secondary' ?> shadow-sm">
                    <i class="bi bi-boxes"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Estoque Abaixo Mínimo</span>
                    <span class="info-box-number">
                        <?= esc((string) $qtdMinimo) ?>
                        <small class="text-body-secondary fw-normal">item(ns)</small>
                    </span>
                    <?php if ($urlEstoque !== null): ?>
                        <a href="<?= esc($urlEstoque . '?abaixo_minimo=1', 'attr') ?>" class="small text-decoration-none">Ver reposição</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($canComercialOrcamentos || $canManutencaoMaquinas): ?>
<div class="row g-3 mb-4">
    <?php if ($canComercialOrcamentos): ?>
        <?php
        $porStatus      = $orcamentos['por_status'] ?? [];
        $totalOrcStatus = array_sum(array_map(static fn (array $s): int => (int) ($s['quantidade'] ?? 0), $porStatus));
        ?>
        <div class="<?= $canManutencaoMaquinas ? 'col-lg-7' : 'col-12' ?>">
            <div class="card card-outline card-warning h-100 shadow-sm mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">
                        <i class="bi bi-funnel-fill text-warning me-1"></i> Pipeline de Orçamentos
                    </h3>
                    <?php if ($urlOrcamentos !== null): ?>
                        <a href="<?= esc($urlOrcamentos, 'attr') ?>" class="btn btn-sm btn-outline-secondary">Ver todos</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($totalOrcStatus === 0): ?>
                        <div class="text-center text-body-secondary py-4">
                            <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                            Nenhum orçamento registrado para o filtro atual.
                        </div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($statusMeta as $key => $meta): ?>
                                <?php
                                $qty = (int) ($porStatus[$key]['quantidade'] ?? 0);
                                $val = (float) ($porStatus[$key]['valor'] ?? 0);
                                $pct = $totalOrcStatus > 0 ? round(($qty / $totalOrcStatus) * 100, 1) : 0;
                                ?>
                                <div>
                                    <div class="d-flex justify-content-between align-items-center small mb-1">
                                        <span class="fw-semibold">
                                            <span class="badge <?= esc($meta['badge'], 'attr') ?> me-1"><?= esc($meta['label']) ?></span>
                                            <?= esc((string) $qty) ?> proposta(s)
                                        </span>
                                        <span class="text-body-secondary">
                                            <strong><?= esc($fmtMoney($val)) ?></strong> (<?= esc((string) $pct) ?>%)
                                        </span>
                                    </div>
                                    <div class="progress" role="progressbar" aria-valuenow="<?= esc((string) $pct, 'attr') ?>" aria-valuemin="0" aria-valuemax="100" style="height: 8px;">
                                        <div class="progress-bar <?= esc($meta['bar'], 'attr') ?>" style="width: <?= esc((string) $pct, 'attr') ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canManutencaoMaquinas): ?>
        <?php
        $dispPct       = (float) ($maquinas['disponibilidade'] ?? 100.0);
        $radius        = 48;
        $circumference = 2 * M_PI * $radius;
        $dashOffset    = $circumference * (1 - ($dispPct / 100));
        $strokeColor   = $dispPct >= 90 ? '#198754' : ($dispPct >= 75 ? '#ffc107' : '#dc3545');
        ?>
        <div class="<?= $canComercialOrcamentos ? 'col-lg-5' : 'col-12' ?>">
            <div class="card card-outline card-info h-100 shadow-sm mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">
                        <i class="bi bi-gear-wide-connected text-info me-1"></i> Saúde da Manutenção
                    </h3>
                    <?php if ($urlManPainel !== null): ?>
                        <a href="<?= esc($urlManPainel, 'attr') ?>" class="btn btn-sm btn-outline-secondary">Painel completo</a>
                    <?php endif; ?>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="d-flex flex-wrap align-items-center justify-content-around gap-3 my-2">
                        <div class="position-relative" style="width: 124px; height: 124px;">
                            <svg class="donut-ring" viewBox="0 0 120 120" aria-label="Disponibilidade de máquinas">
                                <circle cx="60" cy="60" r="<?= $radius ?>" fill="none" stroke="var(--bs-border-color)" stroke-width="12" />
                                <circle cx="60" cy="60" r="<?= $radius ?>" fill="none"
                                    stroke="<?= esc($strokeColor, 'attr') ?>"
                                    stroke-width="12"
                                    stroke-linecap="round"
                                    stroke-dasharray="<?= esc(number_format($circumference, 2, '.', ''), 'attr') ?>"
                                    stroke-dashoffset="<?= esc(number_format($dashOffset, 2, '.', ''), 'attr') ?>" />
                            </svg>
                            <div class="donut-center">
                                <span class="fs-4 fw-bold"><?= esc(number_format($dispPct, 1, ',', '.')) ?>%</span>
                                <span class="small text-body-secondary">Operacional</span>
                            </div>
                        </div>

                        <div class="d-grid gap-2 small" style="min-width: 170px;">
                            <div class="d-flex justify-content-between gap-3">
                                <span><i class="bi bi-circle-fill text-success me-1"></i>Operacionais</span>
                                <strong><?= esc((string) ($maquinas['operacional'] ?? 0)) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between gap-3">
                                <span><i class="bi bi-circle-fill text-warning me-1"></i>Em Manutenção</span>
                                <strong><?= esc((string) ($maquinas['em_manutencao'] ?? 0)) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between gap-3">
                                <span><i class="bi bi-circle-fill text-danger me-1"></i>Paradas</span>
                                <strong><?= esc((string) ($maquinas['parada'] ?? 0)) ?></strong>
                            </div>
                            <div class="border-top pt-2 d-flex justify-content-between gap-3">
                                <span class="text-body-secondary">Total Ativo</span>
                                <strong><?= esc((string) ($maquinas['total'] ?? 0)) ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 pt-3 border-top text-center">
                        <div class="col-6">
                            <div class="small text-body-secondary">OS Concluídas (30d)</div>
                            <div class="fs-5 fw-bold text-success"><?= esc((string) ($manKpis['concluidos_30d'] ?? 0)) ?></div>
                        </div>
                        <div class="col-6 border-start">
                            <div class="small text-body-secondary">MTTR (Tempo Médio)</div>
                            <div class="fs-5 fw-bold text-primary">
                                <?= isset($manKpis['tempo_medio_horas']) && $manKpis['tempo_medio_horas'] !== null
                                    ? esc(number_format((float) $manKpis['tempo_medio_horas'], 1, ',', '.')) . ' h'
                                    : '—' ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <?php if ($canComercialContratos): ?>
        <?php $contratosVencendo = $comercial['contratos_vencendo'] ?? []; ?>
        <div class="col-lg-6">
            <div class="card card-outline card-success h-100 shadow-sm mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">
                        <i class="bi bi-calendar-event text-success me-1"></i> Contratos Vencendo (30 dias)
                    </h3>
                    <span class="badge text-bg-light border"><?= count($contratosVencendo) ?></span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($contratosVencendo)): ?>
                        <div class="text-center text-body-secondary py-4 small">
                            <i class="bi bi-check-circle text-success fs-4 d-block mb-1"></i>
                            Nenhum contrato ativo vencido ou vencendo nos próximos 30 dias.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Contrato / Cliente</th>
                                        <th class="text-end">Mensal</th>
                                        <th class="text-end">Vigência</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contratosVencendo as $ct): ?>
                                        <?php
                                        $dias     = (int) ($ct['dias_restantes'] ?? 0);
                                        $cliNome  = $ct['nome_fantasia'] ?: $ct['razao_social'];
                                        $ctUrl    = $safeRoute('admin.clientes.contratos.show', (int) $ct['cliente_id'], (int) $ct['id'])
                                            ?? ($safeRoute('admin.clientes.show', (int) $ct['cliente_id']) . '#hub-contratos');
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="<?= esc($ctUrl, 'attr') ?>" class="fw-semibold text-decoration-none">
                                                    <?= esc((string) $ct['numero_contrato']) ?>
                                                </a>
                                                <div class="small text-body-secondary text-truncate" style="max-width: 240px;">
                                                    <?= esc((string) $cliNome) ?>
                                                </div>
                                            </td>
                                            <td class="text-end small">
                                                <?= (float) ($ct['valor_mensal_atual'] ?? 0) > 0 ? esc($fmtMoney((float) $ct['valor_mensal_atual'])) : '—' ?>
                                            </td>
                                            <td class="text-end">
                                                <span class="badge <?= $dias < 0 ? 'text-bg-danger' : 'text-bg-warning' ?>">
                                                    <?= $dias < 0 ? 'Vencido (' . abs($dias) . 'd)' : ($dias === 0 ? 'Vence hoje' : 'Em ' . $dias . 'd') ?>
                                                </span>
                                                <div class="small text-body-secondary"><?= esc($fmtDate((string) ($ct['data_fim_vigente'] ?? ''))) ?></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canManutencaoChamados): ?>
        <?php $chamadosCriticos = $manutencao['chamados_criticos'] ?? []; ?>
        <div class="col-lg-6">
            <div class="card card-outline card-danger h-100 shadow-sm mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> Chamados OS Prioritários
                    </h3>
                    <?php if ($urlChamados !== null): ?>
                        <a href="<?= esc($urlChamados, 'attr') ?>" class="btn btn-sm btn-outline-secondary">Ver fila</a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($chamadosCriticos)): ?>
                        <div class="text-center text-body-secondary py-4 small">
                            <i class="bi bi-check-circle text-success fs-4 d-block mb-1"></i>
                            Nenhum chamado de manutenção em aberto no momento.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>OS / Máquina</th>
                                        <th>Unidade</th>
                                        <th class="text-end">Prioridade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($chamadosCriticos as $ch): ?>
                                        <?php
                                        $osUrl = $safeRoute('admin.manutencao.chamados.show', (int) $ch->id) ?? '#';
                                        $prio  = (string) ($ch->prioridade ?? 'media');
                                        $pBadge = match ($prio) {
                                            'urgente' => 'text-bg-danger',
                                            'alta'    => 'text-bg-warning',
                                            'media'   => 'text-bg-info',
                                            default   => 'text-bg-secondary',
                                        };
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="<?= esc($osUrl, 'attr') ?>" class="fw-semibold text-decoration-none">
                                                    <?= esc((string) ($ch->protocolo ?? '#' . $ch->id)) ?>
                                                </a>
                                                <?php if (! empty($ch->maquina_parada)): ?>
                                                    <span class="badge text-bg-danger ms-1">Parada</span>
                                                <?php endif; ?>
                                                <div class="small text-body-secondary text-truncate" style="max-width: 220px;">
                                                    <?= esc((string) ($ch->maquina_nome ?? $ch->titulo ?? '')) ?>
                                                </div>
                                            </td>
                                            <td class="small"><?= esc((string) ($ch->nome_unidade ?? '—')) ?></td>
                                            <td class="text-end">
                                                <span class="badge <?= esc($pBadge, 'attr') ?>"><?= esc(ucfirst($prio)) ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canComercialOrcamentos): ?>
        <?php $recentesOrc = $orcamentos['recentes_abertos'] ?? []; ?>
        <div class="col-lg-6">
            <div class="card card-outline card-primary h-100 shadow-sm mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">
                        <i class="bi bi-clock-history text-primary me-1"></i> Propostas em Negociação
                    </h3>
                    <?php if ($urlOrcamentos !== null): ?>
                        <a href="<?= esc($urlOrcamentos, 'attr') ?>" class="btn btn-sm btn-outline-secondary">Abrir lista</a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentesOrc)): ?>
                        <div class="text-center text-body-secondary py-4 small">
                            Nenhuma proposta comercial em aberto no momento.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Proposta / Cliente</th>
                                        <th class="text-end">Valor</th>
                                        <th class="text-end">Validade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentesOrc as $orc): ?>
                                        <?php
                                        $orcUrl   = $safeRoute('admin.orcamentos.show', (int) $orc['id']) ?? '#';
                                        $validade = (string) ($orc['data_validade'] ?? '');
                                        $vencido  = $validade !== '' && $validade < date('Y-m-d');
                                        $stInfo   = $statusMeta[(string) ($orc['status'] ?? '')] ?? ['label' => ucfirst((string) $orc['status']), 'badge' => 'text-bg-secondary'];
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="<?= esc($orcUrl, 'attr') ?>" class="fw-semibold text-decoration-none">
                                                    <?= esc((string) $orc['numero_orcamento']) ?>
                                                </a>
                                                <span class="badge <?= esc($stInfo['badge'], 'attr') ?> ms-1"><?= esc($stInfo['label']) ?></span>
                                                <div class="small text-body-secondary text-truncate" style="max-width: 240px;">
                                                    <?= esc((string) ($orc['cliente_nome'] ?: $orc['titulo'])) ?>
                                                </div>
                                            </td>
                                            <td class="text-end small fw-semibold">
                                                <?= esc($fmtMoney((float) ($orc['valor_total'] ?? 0))) ?>
                                            </td>
                                            <td class="text-end small <?= $vencido ? 'text-danger fw-bold' : 'text-body-secondary' ?>">
                                                <?= esc($fmtDate($validade)) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canManutencaoEstoque): ?>
        <?php $alertasEstoque = $manutencao['alertas_estoque'] ?? []; ?>
        <div class="col-lg-6">
            <div class="card card-outline card-warning h-100 shadow-sm mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">
                        <i class="bi bi-box-seam-fill text-warning me-1"></i> Alertas de Reposição de Estoque
                    </h3>
                    <?php if ($urlEstoque !== null): ?>
                        <a href="<?= esc($urlEstoque . '?abaixo_minimo=1', 'attr') ?>" class="btn btn-sm btn-outline-secondary">Ver estoque</a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($alertasEstoque)): ?>
                        <div class="text-center text-body-secondary py-4 small">
                            <i class="bi bi-check-circle text-success fs-4 d-block mb-1"></i>
                            Todos os itens estão acima do estoque mínimo configurado.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Peça / Unidade</th>
                                        <th class="text-end">Atual</th>
                                        <th class="text-end">Mínimo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alertasEstoque as $saldo): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold small"><?= esc((string) ($saldo->peca_nome ?? '')) ?></div>
                                                <div class="small text-body-secondary">
                                                    <?= esc((string) ($saldo->codigo_sku ?? '')) ?> &bull; <?= esc((string) ($saldo->nome_unidade ?? '—')) ?>
                                                </div>
                                            </td>
                                            <td class="text-end text-danger fw-bold small">
                                                <?= esc($saldo->getEstoqueAtualFormatado()) ?> <?= esc(strtoupper((string) ($saldo->unidade_medida ?? 'un'))) ?>
                                            </td>
                                            <td class="text-end small text-body-secondary">
                                                <?= esc($saldo->getEstoqueMinimoFormatado()) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>