<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Catálogo de Peças</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Catálogo Corporativo de Peças</h3>
        <div class="d-flex gap-2">
            <?php if (auth()->user()?->can('estoque.entrada')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.estoque.entrada_form')) ?>" class="btn btn-success btn-sm">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Dar Entrada
                </a>
            <?php endif; ?>
            <?php if (auth()->user()?->can('pecas.create')): ?>
                <a href="<?= site_url(route_to('admin.manutencao.pecas.new')) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Nova Peça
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

        <form action="<?= site_url(route_to('admin.manutencao.pecas.index')) ?>" method="get" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text"
                       name="q"
                       class="form-control"
                       placeholder="Buscar por SKU, nome ou categoria..."
                       value="<?= esc($search, 'attr') ?>">
            </div>

            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-3">
                    <select name="empresa_id" class="form-select">
                        <option value="">Todas as empresas</option>
                        <?php foreach ($empresas as $emp): ?>
                            <option value="<?= (int) $emp->id ?>" <?= $empresaFilter === (int) $emp->id ? 'selected' : '' ?>>
                                <?= esc($emp->nome_fantasia) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-2">
                <select name="ativo" class="form-select">
                    <option value="">Todos os status</option>
                    <option value="1" <?= $ativoFilter === '1' ? 'selected' : '' ?>>Ativas</option>
                    <option value="0" <?= $ativoFilter === '0' ? 'selected' : '' ?>>Inativas</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-search me-1"></i> Filtrar
                </button>
                <a href="<?= site_url(route_to('admin.manutencao.pecas.index')) ?>" class="btn btn-outline-danger" title="Limpar">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Peça</th>
                        <th>Categoria</th>
                        <th class="text-center">UN</th>
                        <th class="text-end">Saldo Consolidado</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 170px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pecas)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Nenhuma peça cadastrada.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pecas as $peca): ?>
                            <tr>
                                <td><code><?= esc($peca->codigo_sku) ?></code></td>
                                <td class="fw-semibold"><?= esc($peca->nome) ?></td>
                                <td><?= esc($peca->categoria ?: '—') ?></td>
                                <td class="text-center"><span class="badge text-bg-light border"><?= esc(strtoupper((string) $peca->unidade_medida)) ?></span></td>
                                <td class="text-end fw-semibold">
                                    <?= esc(\Modules\Manutencao\Entities\EstoqueSaldo::formatarQuantidade((float) ($peca->estoque_total ?? 0))) ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($peca->ativo): ?>
                                        <span class="badge text-bg-success">Ativa</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Inativa</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if (auth()->user()?->can('pecas.view')): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.pecas.show', $peca->id)) ?>"
                                           class="btn btn-outline-secondary btn-sm"
                                           title="Ver Saldos por Unidade">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('pecas.edit')): ?>
                                        <a href="<?= site_url(route_to('admin.manutencao.pecas.edit', $peca->id)) ?>"
                                           class="btn btn-outline-primary btn-sm"
                                           title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('pecas.delete')): ?>
                                        <form action="<?= site_url(route_to('admin.manutencao.pecas.delete', $peca->id)) ?>"
                                              method="post"
                                              class="d-inline"
                                              onsubmit="return confirm('Deseja realmente excluir a peça <?= esc($peca->nome, 'js') ?>?');">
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

        <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
            <div class="mt-3">
                <?= $pager->links() ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>