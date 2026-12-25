<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h6 class="text-uppercase text-muted small fw-bold mb-0">
        Contratos Vinculados (<?= count($contratos ?? []) ?>)
    </h6>

    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.create')): ?>
    <a href="<?= site_url(route_to('admin.clientes.contratos.new', $cliente->id)) ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Novo Contrato
    </a>
    <?php endif; ?>
</div>

<?php if (! auth()->user()?->can('contratos.list')): ?>
<div class="alert alert-light border text-muted mb-0">
    Você não possui permissão para visualizar os contratos deste cliente.
</div>
<?php elseif (empty($contratos)): ?>
<div class="text-center text-muted py-5">
    <i class="bi bi-file-earmark-text fs-1 d-block mb-2"></i>
    <p class="mb-2">Nenhum contrato cadastrado para este cliente.</p>
    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.create')): ?>
    <a href="<?= site_url(route_to('admin.clientes.contratos.new', $cliente->id)) ?>"
        class="btn btn-outline-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Cadastrar Primeiro Contrato
    </a>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th>Número / Título</th>
                <th>Vigência Atual</th>
                <th class="text-end">Valor Mensal Atual</th>
                <th class="text-end">Valor Global Atual</th>
                <th class="text-center">Aditivos / Anexos</th>
                <th class="text-center">Status</th>
                <th class="text-end" style="width: 140px;">Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contratos as $item): ?>
            <?php
                    $contrato = $item['contrato'];
                    $alerta   = $contrato->getAlertaVigencia($item['data_fim_atual']);
                    ?>
            <tr>
                <td>
                    <div class="fw-semibold">
                        <?php if (auth()->user()?->can('contratos.view')): ?>
                        <a href="<?= site_url(route_to('admin.clientes.contratos.show', $cliente->id, $contrato->id)) ?>"
                            class="text-decoration-none">
                            <?= esc($contrato->numero_contrato) ?>
                        </a>
                        <?php else: ?>
                        <?= esc($contrato->numero_contrato) ?>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted d-block"><?= esc($contrato->titulo) ?></small>
                </td>
                <td class="small">
                    <div>
                        <?= esc($contrato->formatarData($contrato->data_inicio)) ?>
                        até
                        <?= esc($item['data_fim_atual'] ? $contrato->formatarData($item['data_fim_atual']) : 'Indeterminado') ?>
                    </div>
                    <?php if ($alerta !== null): ?>
                    <span class="badge <?= esc($alerta['badge'], 'attr') ?> mt-1">
                        <?= esc($alerta['label']) ?>
                    </span>
                    <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                    <div class="fw-semibold"><?= esc($contrato->formatarMoeda($item['valor_mensal_atual'])) ?></div>
                    <?php if ($item['valor_mensal_aditivos'] != 0.0): ?>
                    <small class="text-muted">Original:
                        <?= esc($contrato->formatarMoeda($contrato->valor_mensal)) ?></small>
                    <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                    <div class="fw-semibold"><?= esc($contrato->formatarMoeda($item['valor_global_atual'])) ?></div>
                    <?php if ($item['valor_global_aditivos'] != 0.0): ?>
                    <small class="text-muted">Original:
                        <?= esc($contrato->formatarMoeda($contrato->valor_global)) ?></small>
                    <?php endif; ?>
                </td>
                <td class="text-center text-nowrap">
                    <span class="badge text-bg-light border" title="Aditivos">
                        <i class="bi bi-file-earmark-plus me-1"></i><?= (int) $item['total_aditivos'] ?>
                    </span>
                    <span class="badge text-bg-light border ms-1" title="Anexos">
                        <i class="bi bi-paperclip me-1"></i><?= (int) $item['total_anexos'] ?>
                    </span>
                </td>
                <td class="text-center">
                    <span class="badge <?= esc($contrato->getStatusBadgeClass(), 'attr') ?>">
                        <?= esc($contrato->getStatusLabel()) ?>
                    </span>
                </td>
                <td class="text-end text-nowrap">
                    <?php if (auth()->user()?->can('contratos.view')): ?>
                    <a href="<?= site_url(route_to('admin.clientes.contratos.show', $cliente->id, $contrato->id)) ?>"
                        class="btn btn-outline-secondary btn-sm" title="Detalhes, Aditivos e Anexos">
                        <i class="bi bi-eye"></i>
                    </a>
                    <?php endif; ?>

                    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.edit')): ?>
                    <a href="<?= site_url(route_to('admin.clientes.contratos.edit', $cliente->id, $contrato->id)) ?>"
                        class="btn btn-outline-primary btn-sm" title="Editar Contrato">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <?php endif; ?>

                    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contratos.delete')): ?>
                    <form
                        action="<?= site_url(route_to('admin.clientes.contratos.delete', $cliente->id, $contrato->id)) ?>"
                        method="post" class="d-inline"
                        onsubmit="return confirm('Excluir o contrato <?= esc($contrato->numero_contrato, 'js') ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir Contrato">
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