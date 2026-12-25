<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.clientes.index')) ?>">Clientes</a></li>
    <li class="breadcrumb-item">
        <a
            href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) . '#hub-contratos' ?>"><?= esc($cliente->getNomeExibicao()) ?></a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">Contrato <?= esc($contrato->numero_contrato) ?></li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $alerta = $contrato->getAlertaVigencia($resumo['data_fim_atual']); ?>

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

<div class="card card-outline card-primary mb-3">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h4 class="mb-1">
                Contrato <?= esc($contrato->numero_contrato) ?>
                <span class="badge <?= esc($contrato->getStatusBadgeClass(), 'attr') ?> ms-1">
                    <?= esc($contrato->getStatusLabel()) ?>
                </span>
                <?php if ($alerta !== null): ?>
                <span class="badge <?= esc($alerta['badge'], 'attr') ?> ms-1">
                    <?= esc($alerta['label']) ?>
                </span>
                <?php endif; ?>
            </h4>
            <div class="text-muted">
                <?= esc($contrato->titulo) ?> &bull; Cliente: <strong><?= esc($cliente->getNomeExibicao()) ?></strong>
            </div>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= site_url(route_to('admin.clientes.show', $cliente->id)) . '#hub-contratos' ?>"
                class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Voltar ao Cliente
            </a>

            <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.edit')): ?>
            <a href="<?= site_url(route_to('admin.clientes.contratos.edit', $cliente->id, $contrato->id)) ?>"
                class="btn btn-primary btn-sm">
                <i class="bi bi-pencil me-1"></i> Editar Contrato
            </a>
            <?php endif; ?>

            <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.create')): ?>
            <a href="<?= site_url(route_to('admin.clientes.contratos.aditivos.new', $cliente->id, $contrato->id)) ?>"
                class="btn btn-success btn-sm">
                <i class="bi bi-file-earmark-plus me-1"></i> Novo Aditivo
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card border h-100">
            <div class="card-body py-3">
                <div class="text-muted small text-uppercase fw-semibold">Valor Original</div>
                <div class="fs-5 fw-bold mt-1">
                    <?= esc($contrato->formatarMoeda($resumo['valor_global_original'])) ?>
                </div>
                <small class="text-muted">Mensal:
                    <?= esc($contrato->formatarMoeda($resumo['valor_mensal_original'])) ?></small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border h-100">
            <div class="card-body py-3">
                <div class="text-muted small text-uppercase fw-semibold">Soma dos Aditivos
                    (<?= (int) $resumo['total_aditivos'] ?>)</div>
                <div
                    class="fs-5 fw-bold mt-1 <?= $resumo['valor_global_aditivos'] < 0 ? 'text-danger' : 'text-primary' ?>">
                    <?= esc($contrato->formatarMoeda($resumo['valor_global_aditivos'])) ?>
                </div>
                <small class="text-muted">Mensal:
                    <?= esc($contrato->formatarMoeda($resumo['valor_mensal_aditivos'])) ?></small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border border-success h-100">
            <div class="card-body py-3">
                <div class="text-success small text-uppercase fw-semibold">Valor Atual Consolidado</div>
                <div class="fs-5 fw-bold text-success mt-1">
                    <?= esc($contrato->formatarMoeda($resumo['valor_global_atual'])) ?>
                </div>
                <small class="text-muted">Mensal:
                    <?= esc($contrato->formatarMoeda($resumo['valor_mensal_atual'])) ?></small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border h-100">
            <div class="card-body py-3">
                <div class="text-muted small text-uppercase fw-semibold">Vigência Atual</div>
                <div class="fs-6 fw-bold mt-1">
                    <?= esc($contrato->formatarData($contrato->data_inicio)) ?>
                    &rarr;
                    <?= esc($resumo['data_fim_atual'] ? $contrato->formatarData($resumo['data_fim_atual']) : 'Indeterminado') ?>
                </div>
                <?php if ($resumo['data_fim_atual'] !== $resumo['data_fim_original']): ?>
                <small class="text-muted">Original:
                    <?= esc($contrato->formatarData($resumo['data_fim_original'])) ?></small>
                <?php else: ?>
                <small class="text-muted">Assinado em:
                    <?= esc($contrato->formatarData($contrato->data_assinatura)) ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card card-outline card-primary h-100">
            <div class="card-header">
                <h3 class="card-title mb-0">Informações do Contrato</h3>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Assinatura</dt>
                    <dd class="col-sm-8"><?= esc($contrato->formatarData($contrato->data_assinatura)) ?></dd>

                    <dt class="col-sm-4">Renovação Automática</dt>
                    <dd class="col-sm-8"><?= $contrato->renovacao_automatica ? 'Sim' : 'Não' ?></dd>

                    <dt class="col-sm-4">Objeto</dt>
                    <dd class="col-sm-8">
                        <?= ! empty($contrato->objeto) ? nl2br(esc($contrato->objeto)) : '<span class="text-muted">-</span>' ?>
                    </dd>

                    <dt class="col-sm-4">Observações</dt>
                    <dd class="col-sm-8 mb-0">
                        <?= ! empty($contrato->observacoes) ? nl2br(esc($contrato->observacoes)) : '<span class="text-muted">-</span>' ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-outline card-secondary h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="bi bi-paperclip me-1"></i> Anexos do Contrato (<?= count($anexosContrato) ?>)
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($anexosContrato)): ?>
                <p class="text-muted small mb-3">Nenhum arquivo anexado diretamente a este contrato.</p>
                <?php else: ?>
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($anexosContrato as $anexo): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                        <div class="text-truncate">
                            <i class="bi <?= esc($anexo->getIconeBootstrap(), 'attr') ?> me-1"></i>
                            <span class="fw-medium" title="<?= esc($anexo->arquivo_nome_original, 'attr') ?>">
                                <?= esc($anexo->getNomeExibicao()) ?>
                            </span>
                            <small class="text-muted d-block"><?= esc($anexo->getTamanhoFormatado()) ?></small>
                        </div>
                        <div class="text-nowrap">
                            <?php if ($anexo->isVisualizavelNoNavegador()): ?>
                            <a href="<?= site_url(route_to('admin.clientes.contratos.anexos.download', $cliente->id, $contrato->id, $anexo->id)) . '?inline=1' ?>"
                                target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm"
                                title="Visualizar">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php endif; ?>
                            <a href="<?= site_url(route_to('admin.clientes.contratos.anexos.download', $cliente->id, $contrato->id, $anexo->id)) ?>"
                                class="btn btn-outline-primary btn-sm" title="Baixar">
                                <i class="bi bi-download"></i>
                            </a>
                            <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.delete')): ?>
                            <form
                                action="<?= site_url(route_to('admin.clientes.contratos.anexos.delete', $cliente->id, $contrato->id, $anexo->id)) ?>"
                                method="post" class="d-inline"
                                onsubmit="return confirm('Remover o anexo <?= esc($anexo->getNomeExibicao(), 'js') ?>?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Remover">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

                <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.edit')): ?>
                <form
                    action="<?= site_url(route_to('admin.clientes.contratos.anexos.upload', $cliente->id, $contrato->id)) ?>"
                    method="post" enctype="multipart/form-data" class="border-top pt-3">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <input type="text" name="titulo" class="form-control form-control-sm"
                            placeholder="Título opcional (ex: Contrato Assinado, Proposta)">
                    </div>
                    <div class="input-group input-group-sm">
                        <input type="file" name="anexos[]" class="form-control" multiple required
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload me-1"></i> Enviar
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-success">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">
            <i class="bi bi-file-earmark-plus me-1"></i> Termos Aditivos (<?= count($aditivos) ?>)
        </h3>
        <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.create')): ?>
        <a href="<?= site_url(route_to('admin.clientes.contratos.aditivos.new', $cliente->id, $contrato->id)) ?>"
            class="btn btn-success btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Adicionar Aditivo
        </a>
        <?php endif; ?>
    </div>

    <div class="card-body">
        <?php if (empty($aditivos)): ?>
        <div class="text-center text-muted py-4">
            Nenhum termo aditivo registrado para este contrato.
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Aditivo / Tipo</th>
                        <th>Assinatura</th>
                        <th>Nova Vigência</th>
                        <th class="text-end">Impacto Mensal</th>
                        <th class="text-end">Impacto Global</th>
                        <th>Anexos</th>
                        <th class="text-end" style="width: 110px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aditivos as $aditivo): ?>
                    <?php $anexosAditivo = $anexosPorAditivo[$aditivo->id] ?? []; ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= esc($aditivo->numero_aditivo) ?></div>
                            <span class="badge text-bg-light border"><?= esc($aditivo->getTipoLabel()) ?></span>
                            <small class="text-muted d-block mt-1"><?= esc($aditivo->descricao) ?></small>
                        </td>
                        <td class="small text-nowrap"><?= esc($aditivo->formatarData($aditivo->data_assinatura)) ?></td>
                        <td class="small text-nowrap"><?= esc($aditivo->formatarData($aditivo->nova_data_fim)) ?></td>
                        <td
                            class="text-end text-nowrap <?= ($aditivo->valor_mensal ?? 0) < 0 ? 'text-danger' : 'text-success' ?>">
                            <?= esc($aditivo->formatarMoedaComSinal($aditivo->valor_mensal)) ?>
                        </td>
                        <td
                            class="text-end text-nowrap <?= ($aditivo->valor_global ?? 0) < 0 ? 'text-danger' : 'text-success' ?>">
                            <?= esc($aditivo->formatarMoedaComSinal($aditivo->valor_global)) ?>
                        </td>
                        <td>
                            <?php if (empty($anexosAditivo)): ?>
                            <span class="text-muted small">-</span>
                            <?php else: ?>
                            <div class="d-flex flex-column gap-1">
                                <?php foreach ($anexosAditivo as $anexo): ?>
                                <div class="d-flex align-items-center gap-1 small">
                                    <i class="bi <?= esc($anexo->getIconeBootstrap(), 'attr') ?>"></i>
                                    <a href="<?= site_url(route_to('admin.clientes.contratos.anexos.download', $cliente->id, $contrato->id, $anexo->id)) ?>"
                                        class="text-decoration-none text-truncate" style="max-width: 180px;"
                                        title="<?= esc($anexo->arquivo_nome_original, 'attr') ?>">
                                        <?= esc($anexo->getNomeExibicao()) ?>
                                    </a>
                                    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.delete')): ?>
                                    <form
                                        action="<?= site_url(route_to('admin.clientes.contratos.anexos.delete', $cliente->id, $contrato->id, $anexo->id)) ?>"
                                        method="post" class="d-inline"
                                        onsubmit="return confirm('Remover o anexo <?= esc($anexo->getNomeExibicao(), 'js') ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="btn btn-link text-danger p-0 ms-1"
                                            title="Remover anexo">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.edit')): ?>
                            <a href="<?= site_url(route_to('admin.clientes.contratos.aditivos.edit', $cliente->id, $contrato->id, $aditivo->id)) ?>"
                                class="btn btn-outline-primary btn-sm" title="Editar Aditivo">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php endif; ?>

                            <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.delete')): ?>
                            <form
                                action="<?= site_url(route_to('admin.clientes.contratos.aditivos.delete', $cliente->id, $contrato->id, $aditivo->id)) ?>"
                                method="post" class="d-inline"
                                onsubmit="return confirm('Excluir o aditivo <?= esc($aditivo->numero_aditivo, 'js') ?>?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir Aditivo">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>