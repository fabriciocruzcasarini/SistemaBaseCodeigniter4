<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page">Produtos e Serviços</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Catálogo Comercial de Produtos e Serviços</h3>
        <div class="d-flex gap-2">
            <?php if (auth()->user()?->can('produtos.create')): ?>
                <a href="<?= site_url(route_to('admin.produtos.new')) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Novo Produto / Serviço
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

        <form action="<?= site_url(route_to('admin.produtos.index')) ?>" method="get" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="text"
                       name="q"
                       class="form-control"
                       placeholder="Código, nome, categoria ou NCM..."
                       value="<?= esc($search, 'attr') ?>">
            </div>

            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-2">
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
                <select name="tipo" class="form-select">
                    <option value="">Todos os tipos</option>
                    <?php foreach ($tiposOptions as $key => $label): ?>
                        <option value="<?= esc($key, 'attr') ?>" <?= $tipoFilter === $key ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <input type="text"
                       name="categoria"
                       list="lista-categorias-filtro"
                       class="form-control"
                       placeholder="Categoria..."
                       value="<?= esc($categoriaFilter, 'attr') ?>">
                <datalist id="lista-categorias-filtro">
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= esc($cat, 'attr') ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="col-md-1">
                <select name="ativo" class="form-select">
                    <option value="">Status</option>
                    <option value="1" <?= $ativoFilter === '1' ? 'selected' : '' ?>>Ativos</option>
                    <option value="0" <?= $ativoFilter === '0' ? 'selected' : '' ?>>Inativos</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-search me-1"></i> Filtrar
                </button>
                <a href="<?= site_url(route_to('admin.produtos.index')) ?>" class="btn btn-outline-danger" title="Limpar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 56px;"></th>
                        <th>Código</th>
                        <th>Produto / Serviço</th>
                        <?php if ($isGlobalAdmin): ?>
                            <th>Empresa</th>
                        <?php endif; ?>
                        <th>Tipo</th>
                        <th>Categoria</th>
                        <th class="text-center">UN</th>
                        <th class="text-end">Preço de Venda</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 150px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produtos)): ?>
                        <tr>
                            <td colspan="<?= $isGlobalAdmin ? 10 : 9 ?>" class="text-center text-muted py-4">
                                Nenhum produto ou serviço cadastrado.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $produto): ?>
                            <?php
                            $statusBadge = $produto->getStatusBadge();
                            $imagemUrl   = $produto->getImagemUrl();
                            ?>
                            <tr>
                                <td>
                                    <?php if ($imagemUrl !== null): ?>
                                        <img src="<?= esc($imagemUrl, 'attr') ?>"
                                             alt="<?= esc($produto->nome, 'attr') ?>"
                                             class="rounded border object-fit-cover"
                                             style="width: 40px; height: 40px;">
                                    <?php else: ?>
                                        <div class="rounded border bg-body-secondary d-flex align-items-center justify-content-center text-muted"
                                             style="width: 40px; height: 40px;">
                                            <i class="bi <?= $produto->tipo === 'servico' ? 'bi-tools' : 'bi-box-seam' ?>"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= esc($produto->codigo) ?></code></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($produto->nome) ?></div>
                                    <?php if ($produto->getMargemLucroPercentual() !== null): ?>
                                        <small class="text-muted">Margem: <?= esc($produto->getMargemLucroFormatada()) ?></small>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isGlobalAdmin): ?>
                                    <td><?= esc($produto->empresa_nome ?? '—') ?></td>
                                <?php endif; ?>
                                <td>
                                    <span class="badge <?= esc($produto->getTipoBadgeClass(), 'attr') ?>">
                                        <?= esc($produto->getTipoLabel()) ?>
                                    </span>
                                </td>
                                <td><?= esc($produto->categoria ?: '—') ?></td>
                                <td class="text-center">
                                    <span class="badge text-bg-light border"><?= esc(strtoupper((string) $produto->unidade_medida)) ?></span>
                                </td>
                                <td class="text-end fw-semibold text-nowrap">
                                    <?= esc($produto->getPrecoVendaFormatado()) ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= esc($statusBadge['badge'], 'attr') ?>">
                                        <?= esc($statusBadge['label']) ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if (auth()->user()?->can('produtos.view')): ?>
                                        <a href="<?= site_url(route_to('admin.produtos.show', $produto->id)) ?>"
                                           class="btn btn-outline-secondary btn-sm"
                                           title="Visualizar">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('produtos.edit')): ?>
                                        <a href="<?= site_url(route_to('admin.produtos.edit', $produto->id)) ?>"
                                           class="btn btn-outline-primary btn-sm"
                                           title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (auth()->user()?->can('produtos.delete')): ?>
                                        <form action="<?= site_url(route_to('admin.produtos.delete', $produto->id)) ?>"
                                              method="post"
                                              class="d-inline"
                                              onsubmit="return confirm('Deseja realmente excluir <?= esc($produto->nome, 'js') ?>?');">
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