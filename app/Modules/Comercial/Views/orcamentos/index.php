<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Orçamentos Comerciais</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="info-box mb-0">
            <span class="info-box-icon text-bg-primary shadow-sm">
                <i class="bi bi-file-earmark-text"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Em Aberto</span>
                <span class="info-box-number fs-5"><?= (int) ($kpis['em_aberto'] ?? 0) ?></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="info-box mb-0">
            <span class="info-box-icon text-bg-success shadow-sm">
                <i class="bi bi-check2-circle"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Aprovados no Mês</span>
                <span class="info-box-number fs-5"><?= (int) ($kpis['aprovados_mes'] ?? 0) ?></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="info-box mb-0">
            <span class="info-box-icon text-bg-info shadow-sm">
                <i class="bi bi-currency-dollar"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Valor em Negociação</span>
                <span class="info-box-number fs-5">
                    R$<?= number_format((float) ($kpis['valor_em_negociacao'] ?? 0.0), 2, ',', '.') ?>
                </span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="info-box mb-0">
            <span class="info-box-icon <?= ((int) ($kpis['vencidos'] ?? 0)) > 0 ? 'text-bg-danger' : 'text-bg-secondary' ?> shadow-sm">
                <i class="bi bi-exclamation-octagon"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Vencidos (Em Aberto)</span>
                <span class="info-box-number fs-5"><?= (int) ($kpis['vencidos'] ?? 0) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Orçamentos e Propostas Comerciais</h3>
        <div class="d-flex gap-2">
            <?php if (auth()->user()?->can('orcamentos.create')): ?>
                <a href="<?= site_url(route_to('admin.orcamentos.new')) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Novo Orçamento
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <?php if (session('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= esc(session('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endif; ?>

        <?php if (session('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= esc(session('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endif; ?>

        <form action="<?= site_url(route_to('admin.orcamentos.index')) ?>" method="get" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="text"
                       name="q"
                       class="form-control form-control-sm"
                       placeholder="Número, título, cliente ou CPF/CNPJ..."
                       value="<?= esc($search, 'attr') ?>">
            </div>

            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-2">
                    <select name="empresa_id" class="form-select form-select-sm">
                        <option value="">Todas as empresas</option>
                        <?php foreach ($empresas as$emp): ?>
                            <option value="<?= (int) $emp->id ?>" <?= $empresaFilter === (int)$emp->id ? 'selected' : '' ?>>
                                <?= esc($emp->nome_fantasia) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Todos os status</option>
                    <?php foreach ($statusOptions as $key =>$label): ?>
                        <option value="<?= esc($key, 'attr') ?>" <?= $statusFilter ===$key ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <select name="tipo_cliente" class="form-select form-select-sm">
                    <option value="">Todos os destinatários</option>
                    <option value="cadastrado" <?= $tipoClienteFilter === 'cadastrado' ? 'selected' : '' ?>>Clientes cadastrados</option>
                    <option value="avulso" <?= $tipoClienteFilter === 'avulso' ? 'selected' : '' ?>>Não cadastrados</option>
                </select>
            </div>

            <div class="col-md-<?= $isGlobalAdmin ? '1' : '2' ?>">
                <input type="date"
                       name="data_inicio"
                       class="form-control form-control-sm"
                       title="Emissão a partir de"
                       value="<?= esc($dataInicioFilter, 'attr') ?>">
            </div>

            <div class="col-md-<?= $isGlobalAdmin ? '1' : '2' ?>">
                <input type="date"
                       name="data_fim"
                       class="form-control form-control-sm"
                       title="Emissão até"
                       value="<?= esc($dataFimFilter, 'attr') ?>">
            </div>

            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-outline-secondary btn-sm w-100" title="Filtrar">
                    <i class="bi bi-search"></i>
                </button>
                <a href="<?= site_url(route_to('admin.orcamentos.index')) ?>" class="btn btn-outline-danger btn-sm" title="Limpar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Cliente / Proposta</th>
                        <?php if ($isGlobalAdmin): ?>
                            <th>Empresa</th>
                        <?php endif; ?>
                        <th class="text-center">Emissão / Validade</th>
                        <th class="text-center">Itens</th>
                        <th class="text-end">Valor Total</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 175px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orcamentos)): ?>
                        <tr>
                            <td colspan="<?= $isGlobalAdmin ? 8 : 7 ?>" class="text-center text-muted py-4">
                                Nenhum orçamento encontrado com os filtros informados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orcamentos as$orc): ?>
                            <tr>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">
                                        <code><?= esc($orc->numero_orcamento) ?></code>
                                    </div>
                                    <?php if ((int) $orc->revisao > 1): ?>
                                        <span class="badge text-bg-light border">Rev. <?= (int) $orc->revisao ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        <?= esc($orc->cliente_nome) ?>
                                        <?php if ($orc->isClienteCadastrado()): ?>
                                            <span class="badge text-bg-light border text-primary ms-1" title="Cliente cadastrado">
                                                <i class="bi bi-building-check"></i>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge text-bg-warning ms-1" title="Cliente não cadastrado (avulso)">
                                                Avulso
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted text-truncate" style="max-width: 340px;">
                                        <?= esc($orc->titulo) ?>
                                    </div>
                                </td>
                                <?php if ($isGlobalAdmin): ?>
                                    <td><?= esc($orc->empresa_nome ?? '—') ?></td>
                                <?php endif; ?>
                                <td class="text-center text-nowrap small">
                                    <div><?= esc($orc->getDataEmissaoFormatada()) ?></div>
                                    <div class="<?= $orc->isVencido() ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                        Val.: <?= esc($orc->getDataValidadeFormatada()) ?>
                                        <?php if ($orc->isVencido()): ?>
                                            <i class="bi bi-exclamation-circle ms-1" title="Validade expirada"></i>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge text-bg-light border"><?= (int) ($orc->total_itens ?? 0) ?></span>
                                </td>
                                <td class="text-end fw-semibold text-nowrap">
                                    <?= esc($orc->getValorTotalFormatado()) ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge <?= esc($orc->getStatusBadgeClass(), 'attr') ?>">
                                        <?= esc($orc->getStatusLabel()) ?>
                                    </span>
                                    <?php if ($orc->contrato_gerado_id !== null): ?>
                                        <div>
                                            <span class="badge text-bg-success-subtle text-success border border-success-subtle mt-1">
                                                <i class="bi bi-file-earmark-check me-1"></i>Contrato
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if (auth()->user()?->can('orcamentos.view')): ?>
                                        <a href="<?= site_url(route_to('admin.orcamentos.show', $orc->id)) ?>"
                                           class="btn btn-outline-secondary btn-sm"
                                           title="Visualizar">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?= site_url(route_to('admin.orcamentos.print', $orc->id)) ?>"
                                           target="_blank"
                                           class="btn btn-outline-dark btn-sm"
                                           title="Imprimir / PDF">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('orcamentos.edit') && $orc->isEditavel()): ?>
                                        <a href="<?= site_url(route_to('admin.orcamentos.edit', $orc->id)) ?>"
                                           class="btn btn-outline-primary btn-sm"
                                           title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('orcamentos.delete') && $orc->contrato_gerado_id === null): ?>
                                        <form action="<?= site_url(route_to('admin.orcamentos.delete', $orc->id)) ?>"
                                              method="post"
                                              class="d-inline"
                                              onsubmit="return confirm('Deseja realmente excluir o orçamento <?= esc($orc->numero_orcamento, 'js') ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (isset($pager) &&$pager->getPageCount() > 1): ?>
            <div class="mt-3">
                <?= $pager->links() ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>