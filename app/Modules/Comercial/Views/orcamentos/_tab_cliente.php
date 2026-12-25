<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h6 class="text-uppercase text-muted small fw-bold mb-0">
        Orçamentos e Propostas (<?= count($orcamentos ?? []) ?>)
    </h6>

    <?php if (! $cliente->isDeleted() && auth()->user()?->can('orcamentos.create')): ?>
        <a href="<?= site_url(route_to('admin.orcamentos.new')) . '?cliente_id=' . (int) $cliente->id ?>"
           class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Novo Orçamento
        </a>
    <?php endif; ?>
</div>

<?php if (! auth()->user()?->can('orcamentos.list')): ?>
    <div class="alert alert-light border text-muted mb-0">
        Você não possui permissão para visualizar os orçamentos deste cliente.
    </div>
<?php elseif (empty($orcamentos)): ?>
    <div class="text-center text-muted py-5">
        <i class="bi bi-receipt fs-1 d-block mb-2"></i>
        <p class="mb-2">Nenhum orçamento registrado para este cliente.</p>
        <?php if (! $cliente->isDeleted() && auth()->user()?->can('orcamentos.create')): ?>
            <a href="<?= site_url(route_to('admin.orcamentos.new')) . '?cliente_id=' . (int) $cliente->id ?>"
               class="btn btn-outline-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Criar Primeiro Orçamento
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Número</th>
                    <th>Título / Proposta</th>
                    <th class="text-center">Emissão / Validade</th>
                    <th class="text-end">Valor Total</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width: 145px;">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orcamentos as $orc): ?>
                    <tr>
                        <td class="text-nowrap">
                            <?php if (auth()->user()?->can('orcamentos.view')): ?>
                                <a href="<?= site_url(route_to('admin.orcamentos.show', $orc->id)) ?>" class="fw-semibold text-decoration-none">
                                    <code><?= esc($orc->numero_orcamento) ?></code>
                                </a>
                            <?php else: ?>
                                <code><?= esc($orc->numero_orcamento) ?></code>
                            <?php endif; ?>
                            <?php if ((int) $orc->revisao > 1): ?>
                                <span class="badge text-bg-light border ms-1">Rev. <?= (int) $orc->revisao ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= esc($orc->titulo) ?></div>
                            <?php if (! empty($orc->vendedor_username)): ?>
                                <small class="text-muted">Responsável: <?= esc($orc->vendedor_username) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-center text-nowrap small">
                            <div><?= esc($orc->getDataEmissaoFormatada()) ?></div>
                            <div class="<?= $orc->isVencido() ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                Val.: <?= esc($orc->getDataValidadeFormatada()) ?>
                            </div>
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

                            <?php if (! $cliente->isDeleted() && auth()->user()?->can('orcamentos.edit') && $orc->isEditavel()): ?>
                                <a href="<?= site_url(route_to('admin.orcamentos.edit', $orc->id)) ?>"
                                   class="btn btn-outline-primary btn-sm"
                                   title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>