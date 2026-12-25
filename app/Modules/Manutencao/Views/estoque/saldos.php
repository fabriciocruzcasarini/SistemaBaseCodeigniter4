<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Estoque por Unidade</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Posição de Estoque por Unidade</h3>
        <div class="d-flex flex-wrap gap-2">
            <?php if (auth()->user()?->can('estoque.entrada')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.entrada_form')) . ($unidadeFilter ? '?unidade_id=' . (int) $unidadeFilter : '') ?>" class="btn btn-success btn-sm">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Entrada
                </a>
            <?php endif; ?>

            <?php if (auth()->user()?->can('estoque.saida')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.saida_form')) . ($unidadeFilter ? '?unidade_id=' . (int) $unidadeFilter : '') ?>" class="btn btn-danger btn-sm">
                    <i class="bi bi-box-arrow-up me-1"></i> Saída
                </a>
            <?php endif; ?>

            <?php if (auth()->user()?->can('estoque.transferir')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.transferir_form')) . ($unidadeFilter ? '?unidade_id=' . (int) $unidadeFilter : '') ?>" class="btn btn-info btn-sm text-white">
                    <i class="bi bi-arrow-left-right me-1"></i> Transferir
                </a>
            <?php endif; ?>

            <?php if (auth()->user()?->can('estoque.ajuste')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.ajuste_form')) . ($unidadeFilter ? '?unidade_id=' . (int) $unidadeFilter : '') ?>" class="btn btn-warning btn-sm">
                    <i class="bi bi-sliders me-1"></i> Ajuste
                </a>
            <?php endif; ?>

            <a href="<?= site_url(route_to('admin.manutencao.estoque.movimentacoes')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i> Kardex
            </a>
		<a href="<?= site_url(route_to('admin.manutencao.estoque.relatorio')) . '?' . http_build_query(array_filter([
    'empresa_id'    => $empresaFilter,
    'unidade_id'    => $unidadeFilter,
    'abaixo_minimo' => $abaixoMinimo ? '1' : null,
    'q'             => $search !== '' ? $search : null,
])) ?>"
   target="_blank"
   class="btn btn-outline-dark btn-sm">
    <i class="bi bi-printer me-1"></i> Imprimir Relatório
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

        <?php if (session('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= esc(session('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endif; ?>

        <form action="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>" method="get" class="row g-2 mb-3 align-items-center">
            <div class="col-md-3">
                <input type="text"
                       name="q"
                       class="form-control"
                       placeholder="SKU, peça ou localização..."
                       value="<?= esc($search, 'attr') ?>">
            </div>

            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-2">
                    <select name="empresa_id" class="form-select">
                        <option value="">Todas as empresas</option>
                        <?php foreach ($empresas as$emp): ?>
                            <option value="<?= (int) $emp->id ?>" <?= $empresaFilter === (int)$emp->id ? 'selected' : '' ?>>
                                <?= esc($emp->nome_fantasia) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-3">
                <select name="unidade_id" class="form-select">
                    <option value="">Todas as unidades</option>
                    <?php foreach ($unidades as$un): ?>
                        <option value="<?= (int) $un->id ?>" <?= $unidadeFilter === (int)$un->id ? 'selected' : '' ?>>
                            <?= esc($un->nome_unidade) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <div class="form-check">
                    <input class="form-check-input"
                           type="checkbox"
                           id="abaixo_minimo"
                           name="abaixo_minimo"
                           value="1"
                           <?= $abaixoMinimo ? 'checked' : '' ?>>
                    <label class="form-check-label" for="abaixo_minimo">Abaixo do mínimo</label>
                </div>
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-search me-1"></i> Filtrar
                </button>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>" class="btn btn-outline-danger" title="Limpar">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Unidade / Almoxarifado</th>
                        <th>SKU</th>
                        <th>Peça</th>
                        <th>Localização</th>
                        <th class="text-end">Saldo Atual</th>
                        <th class="text-end">Mínimo</th>
                        <th class="text-end">Último Custo</th>
                        <th class="text-center">Situação</th>
                        <th class="text-end" style="width: 150px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($saldos)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                Nenhum saldo encontrado para os filtros informados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($saldos as$saldo): ?>
                            <?php $modalId = 'modalParametrosSaldo' . (int)$saldo->id; ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($saldo->nome_unidade ?? '—') ?></td>
                                <td><code><?= esc($saldo->codigo_sku ?? '') ?></code></td>
                                <td>
                                    <a href="<?= site_url(route_to('admin.manutencao.pecas.show', $saldo->peca_id)) ?>" class="text-decoration-none fw-semibold">
                                        <?= esc($saldo->peca_nome ?? '') ?>
                                    </a>
                                    <?php if (! empty($saldo->categoria)): ?>
                                        <small class="text-muted d-block"><?= esc($saldo->categoria) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($saldo->localizacao ?: '—') ?></td>
                                <td class="text-end fw-bold">
                                    <?= esc($saldo->getEstoqueAtualFormatado()) ?>
                                    <small class="text-muted"><?= esc(strtoupper((string) ($saldo->unidade_medida ?? 'un'))) ?></small>
                                </td>
                                <td class="text-end"><?= esc($saldo->getEstoqueMinimoFormatado()) ?></td>
                                <td class="text-end"><?= esc($saldo->getUltimoCustoFormatado()) ?></td>
                                <td class="text-center">
                                    <?php if ($saldo->isAbaixoDoMinimo()): ?>
                                        <span class="badge text-bg-danger">Abaixo do Mínimo</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-success">Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= site_url(route_to('admin.manutencao.estoque.movimentacoes')) . '?unidade_id=' . (int) $saldo->unidade_id . '&peca_id=' . (int)$saldo->peca_id ?>"
                                       class="btn btn-outline-secondary btn-sm"
                                       title="Ver Kardex na Unidade">
                                        <i class="bi bi-clock-history"></i>
                                    </a>

                                    <?php if (auth()->user()?->can('estoque.entrada')): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.estoque.entrada_form')) . '?unidade_id=' . (int) $saldo->unidade_id . '&peca_id=' . (int)$saldo->peca_id ?>"
                                           class="btn btn-outline-success btn-sm"
                                           title="Dar Entrada">
                                            <i class="bi bi-plus-lg"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('estoque.ajuste')): ?>
                                        <button type="button"
                                                class="btn btn-outline-primary btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#<?= esc($modalId, 'attr') ?>"
                                                title="Configurar Mínimo e Localização">
                                            <i class="bi bi-geo-alt"></i>
                                        </button>

                                        <div class="modal fade text-start" id="<?= esc($modalId, 'attr') ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form action="<?= site_url(route_to('admin.manutencao.estoque.parametros', $saldo->id)) ?>" method="post">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="_method" value="PUT">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Parâmetros na Unidade</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p class="small text-muted mb-3">
                                                                <strong><?= esc($saldo->peca_nome ?? '') ?></strong> em <strong><?= esc($saldo->nome_unidade ?? '') ?></strong>
                                                            </p>
                                                            <div class="mb-3">
                                                                <label class="form-label">Estoque Mínimo</label>
                                                                <input type="text"
                                                                       name="estoque_minimo"
                                                                       class="form-control"
                                                                       value="<?= esc($saldo->getEstoqueMinimoFormatado(), 'attr') ?>"
                                                                       required>
                                                            </div>
                                                            <div class="mb-0">
                                                                <label class="form-label">Localização Física</label>
                                                                <input type="text"
                                                                       name="localizacao"
                                                                       class="form-control"
                                                                       placeholder="Ex.: Corredor A - Prateleira 3"
                                                                       value="<?= esc($saldo->localizacao ?? '', 'attr') ?>"
                                                                       maxlength="120">
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                            <button type="submit" class="btn btn-primary">Salvar</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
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
