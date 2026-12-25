<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h6 class="text-uppercase text-muted small fw-bold mb-0">
        Contatos Vinculados (<?= count($contatos ?? []) ?>)
    </h6>

    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contatos.create')): ?>
    <a href="<?= site_url(route_to('admin.clientes.contatos.new', $cliente->id)) ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i> Novo Contato
    </a>
    <?php endif; ?>
</div>

<?php if (! auth()->user()?->can('contatos.list')): ?>
<div class="alert alert-light border text-muted mb-0">
    Você não possui permissão para visualizar os contatos deste cliente.
</div>
<?php elseif (empty($contatos)): ?>
<div class="text-center text-muted py-5">
    <i class="bi bi-person-lines-fill fs-1 d-block mb-2"></i>
    <p class="mb-2">Nenhum contato cadastrado para este cliente.</p>
    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contatos.create')): ?>
    <a href="<?= site_url(route_to('admin.clientes.contatos.new', $cliente->id)) ?>"
        class="btn btn-outline-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i> Cadastrar Primeiro Contato
    </a>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th style="width: 56px;">Foto</th>
                <th>Nome / Cargo</th>
                <th>Tipo</th>
                <th>Canais de Contato</th>
                <th class="text-center">Status</th>
                <th class="text-end" style="width: 145px;">Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contatos as $contato): ?>
            <?php
                    $avatarUrl   = $contato->getAvatarUrl();
                    $whatsappUrl = $contato->getWhatsappUrl();
                    $cargoDept   = $contato->getCargoDepartamento();
                    ?>
            <tr class="<?= ! $contato->ativo ? 'table-light text-muted' : '' ?>">
                <td>
                    <?php if ($avatarUrl !== null): ?>
                    <img src="<?= esc($avatarUrl, 'attr') ?>" alt="<?= esc($contato->nome, 'attr') ?>"
                        class="rounded-circle border" style="width: 44px; height: 44px; object-fit: cover;">
                    <?php else: ?>
                    <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center"
                        style="width: 44px; height: 44px; font-size: 0.9rem;">
                        <?= esc($contato->getIniciais()) ?>
                    </div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="fw-semibold">
                        <?= esc($contato->nome) ?>
                        <?php if ($contato->is_principal): ?>
                        <span class="badge text-bg-warning ms-1" title="Contato Principal">
                            <i class="bi bi-star-fill me-1"></i>Principal
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($cargoDept !== ''): ?>
                    <small class="text-muted d-block"><?= esc($cargoDept) ?></small>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge <?= esc($contato->getTipoBadgeClass(), 'attr') ?>">
                        <?= esc($contato->getTipoLabel()) ?>
                    </span>
                    <?php if ($contato->recebe_notificacoes): ?>
                    <span class="d-block small text-muted mt-1" title="Recebe notificações do sistema">
                        <i class="bi bi-bell me-1"></i>Notificações
                    </span>
                    <?php endif; ?>
                </td>
                <td class="small">
                    <?php if (! empty($contato->email)): ?>
                    <div>
                        <i class="bi bi-envelope me-1 text-muted"></i>
                        <a href="mailto:<?= esc($contato->email, 'attr') ?>" class="text-decoration-none">
                            <?= esc($contato->email) ?>
                        </a>
                    </div>
                    <?php endif; ?>

                    <?php if (! empty($contato->telefone)): ?>
                    <div>
                        <i class="bi bi-telephone me-1 text-muted"></i>
                        <?= esc($contato->telefone) ?>
                        <?php if (! empty($contato->ramal)): ?>
                        <span class="text-muted">(Ramal <?= esc($contato->ramal) ?>)</span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (! empty($contato->celular)): ?>
                    <div>
                        <i class="bi bi-phone me-1 text-muted"></i><?= esc($contato->celular) ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($whatsappUrl !== null): ?>
                    <div>
                        <a href="<?= esc($whatsappUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer"
                            class="text-success text-decoration-none">
                            <i class="bi bi-whatsapp me-1"></i><?= esc($contato->whatsapp) ?>
                        </a>
                    </div>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <?php if ($contato->ativo): ?>
                    <span class="badge text-bg-success">Ativo</span>
                    <?php else: ?>
                    <span class="badge text-bg-secondary">Inativo</span>
                    <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                    <?php if (! $cliente->isDeleted() && ! $contato->is_principal && $contato->ativo && auth()->user()?->can('contatos.edit')): ?>
                    <form
                        action="<?= site_url(route_to('admin.clientes.contatos.principal', $cliente->id, $contato->id)) ?>"
                        method="post" class="d-inline"
                        onsubmit="return confirm('Definir <?= esc($contato->nome, 'js') ?> como contato principal?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-warning btn-sm" title="Definir como Principal">
                            <i class="bi bi-star"></i>
                        </button>
                    </form>
                    <?php endif; ?>

                    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contatos.edit')): ?>
                    <a href="<?= site_url(route_to('admin.clientes.contatos.edit', $cliente->id, $contato->id)) ?>"
                        class="btn btn-outline-primary btn-sm" title="Editar Contato">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <?php endif; ?>

                    <?php if (! $cliente->isDeleted() && auth()->user()?->can('contatos.delete')): ?>
                    <form
                        action="<?= site_url(route_to('admin.clientes.contatos.delete', $cliente->id, $contato->id)) ?>"
                        method="post" class="d-inline"
                        onsubmit="return confirm('Excluir o contato <?= esc($contato->nome, 'js') ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir Contato">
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