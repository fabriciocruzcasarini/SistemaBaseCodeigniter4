<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>">Estoque</a></li>
    <li class="breadcrumb-item active" aria-current="page">Movimentações (Kardex)</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Extrato de Movimentações (Kardex por Unidade)</h3>
        <div class="d-flex gap-2">
            <?php if (auth()->user()?->can('estoque.entrada')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.entrada_form')) ?>" class="btn btn-success btn-sm">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Entrada
                </a>
            <?php endif; ?>
            <a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-boxes me-1"></i> Posição de Estoque
            </a>
        </div>
    </div>

    <div class="card-body">
        <?php if (session('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= esc(session('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endif; ?>

        <form action="<?= site_url(route_to('admin.manutencao.estoque.movimentacoes')) ?>" method="get" class="row g-2 mb-3">
            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-2">
                    <select name="empresa_id" class="form-select">
                        <option value="">Empresa</option>
                        <?php foreach ($empresas as $emp): ?>
                            <option value="<?= (int) $emp->id ?>" <?= $empresaFilter === (int) $emp->id ? 'selected' : '' ?>>
                                <?= esc($emp->nome_fantasia) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-2">
                <select name="unidade_id" class="form-select">
                    <option value="">Todas as unidades</option>
                    <?php foreach ($unidades as $un): ?>
                        <option value="<?= (int) $un->id ?>" <?= $unidadeFilter === (int) $un->id ? 'selected' : '' ?>>
                            <?= esc($un->nome_unidade) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <select name="peca_id" class="form-select">
                    <option value="">Todas as peças</option>
                    <?php foreach ($pecas as $peca): ?>
                        <option value="<?= (int) $peca->id ?>" <?= $pecaFilter === (int) $peca->id ? 'selected' : '' ?>>
                            <?= esc($peca->getIdentificacaoCompleta()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <select name="tipo" class="form-select">
                    <option value="">Todos os tipos</option>
                    <?php foreach ($tipoOptions as $key => $label): ?>
                        <option value="<?= esc($key, 'attr') ?>" <?= $tipoFilter === $key ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-1">
                <input type="date" name="data_inicio" class="form-control" title="Data inicial" value="<?= esc($dataInicio, 'attr') ?>">
            </div>

            <div class="col-md-1">
                <input type="date" name="data_fim" class="form-control" title="Data final" value="<?= esc($dataFim, 'attr') ?>">
            </div>

            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-outline-secondary w-100" title="Filtrar">
                    <i class="bi bi-search"></i>
                </button>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.movimentacoes')) ?>" class="btn btn-outline-danger" title="Limpar">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-sm">
                <thead>
                    <tr>
                        <th>Data / Hora</th>
                        <th>Unidade</th>
                        <th>Peça</th>
                        <th class="text-center">Tipo</th>
                        <th>Motivo / Origem</th>
                        <th class="text-end">Qtd</th>
                        <th class="text-end">Saldo Após</th>
                        <th>Doc. / OS</th>
                        <th>Responsável</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movimentacoes)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Nenhuma movimentação encontrada.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movimentacoes as $mov): ?>
                            <tr>
                                <td class="text-nowrap"><?= $mov->created_at ? esc($mov->created_at->format('d/m/Y H:i')) : '—' ?></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($mov->nome_unidade ?? '—') ?></div>
                                    <?php if (! empty($mov->unidade_destino_nome)): ?>
                                        <small class="text-muted">
                                            <?= $mov->tipo === 'transferencia_saida' ? 'Para: ' : 'De: ' ?><?= esc($mov->unidade_destino_nome) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code><?= esc($mov->codigo_sku ?? '') ?></code>
                                    <span class="ms-1"><?= esc($mov->peca_nome ?? '') ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= esc($mov->getTipoBadgeClass(), 'attr') ?>">
                                        <?= esc($mov->getTipoLabel()) ?>
                                    </span>
                                </td>
                                <td>
                                    <div><?= esc($mov->getMotivoLabel()) ?></div>
                                    <?php if (! empty($mov->observacao)): ?>
                                        <small class="text-muted"><?= esc($mov->observacao) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-semibold <?= $mov->isEntrada() ? 'text-success' : 'text-danger' ?>">
                                    <?= $mov->isEntrada() ? '+' : '-' ?><?= esc($mov->getQuantidadeFormatada()) ?>
                                    <small><?= esc(strtoupper((string) ($mov->unidade_medida ?? 'un'))) ?></small>
                                </td>
                                <td class="text-end fw-semibold"><?= esc($mov->getSaldoPosteriorFormatado()) ?></td>
                                <td>
                                    <?php if (! empty($mov->chamado_id) && ! empty($mov->chamado_protocolo)): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.chamados.show', $mov->chamado_id)) ?>" class="badge text-bg-light border text-decoration-none">
                                            <?= esc($mov->chamado_protocolo) ?>
                                        </a>
                                    <?php else: ?>
                                        <?= esc($mov->documento_ref ?: '—') ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($mov->autor_username ?? 'Sistema') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
            <div class="mt-3">
                <?= $pager->links() ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
