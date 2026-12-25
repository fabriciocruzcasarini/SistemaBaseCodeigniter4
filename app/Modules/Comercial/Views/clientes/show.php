<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.clientes.index')) ?>">Clientes</a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= esc($cliente->getNomeExibicao()) ?></li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$logoUrl     = $cliente->getLogoUrl();
$whatsappUrl = $cliente->getWhatsappUrl();
?>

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

<?php if ($cliente->isDeleted()): ?>
<div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <i class="bi bi-exclamation-triangle me-1"></i>
        Este cliente está na <strong>lixeira</strong>. Reative-o para voltar a editar dados, contratos e contatos.
    </div>
    <?php if (auth()->user()?->can('clientes.restore')): ?>
    <form action="<?= site_url(route_to('admin.clientes.restore', $cliente->id)) ?>" method="post" class="d-inline"
        onsubmit="return confirm('Reativar este cliente?');">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-success btn-sm">
            <i class="bi bi-arrow-counterclockwise me-1"></i> Reativar Cliente
        </button>
    </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card card-outline card-primary mb-3">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <?php if ($logoUrl !== null): ?>
            <img src="<?= esc($logoUrl, 'attr') ?>" alt="<?= esc($cliente->getNomeExibicao(), 'attr') ?>"
                class="img-thumbnail" style="width: 72px; height: 72px; object-fit: contain;">
            <?php else: ?>
            <div class="bg-body-secondary rounded d-flex align-items-center justify-content-center text-muted"
                style="width: 72px; height: 72px;">
                <i class="bi bi-briefcase fs-2"></i>
            </div>
            <?php endif; ?>

            <div>
                <h4 class="mb-1">
                    <?= esc($cliente->getNomeExibicao()) ?>
                    <?php if ($cliente->isDeleted()): ?>
                    <span class="badge text-bg-dark ms-1">Excluído</span>
                    <?php else: ?>
                    <span class="badge <?= esc($cliente->getStatusBadgeClass(), 'attr') ?> ms-1">
                        <?= esc($cliente->getStatusLabel()) ?>
                    </span>
                    <?php endif; ?>
                    <?php if ($cliente->is_orgao_publico): ?>
                    <span class="badge text-bg-warning ms-1">Órgão Público</span>
                    <?php endif; ?>
                </h4>
                <div class="text-muted small">
                    <?= esc($cliente->razao_social) ?> &bull; CNPJ:
                    <code><?= esc($cliente->getCnpjFormatado()) ?></code>
                    <?php if ($isGlobalAdmin && ! empty($cliente->empresa_nome)): ?>
                    &bull; Empresa: <strong><?= esc((string) $cliente->empresa_nome) ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="<?= site_url(route_to('admin.clientes.index')) . ($cliente->isDeleted() ? '?lixeira=1' : '') ?>"
                class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Voltar
            </a>

            <?php if (! $cliente->isDeleted() && auth()->user()?->can('clientes.edit')): ?>
            <a href="<?= site_url(route_to('admin.clientes.edit', $cliente->id)) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-pencil me-1"></i> Editar
            </a>
            <?php endif; ?>

            <?php if (! $cliente->isDeleted() && auth()->user()?->can('clientes.delete')): ?>
            <form action="<?= site_url(route_to('admin.clientes.delete', $cliente->id)) ?>" method="post"
                class="d-inline"
                onsubmit="return confirm('Mover o cliente <?= esc($cliente->getNomeExibicao(), 'js') ?> para a lixeira?');">
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="DELETE">
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i> Excluir
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header p-0 border-bottom-0">
        <ul class="nav nav-tabs px-3 pt-2" id="clienteHubTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="hub-dados-btn" data-bs-toggle="tab" data-bs-target="#hub-dados"
                    type="button" role="tab">
                    <i class="bi bi-info-circle me-1"></i> Dados Gerais
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="hub-contratos-btn" data-bs-toggle="tab" data-bs-target="#hub-contratos"
                    type="button" role="tab">
                    <i class="bi bi-file-earmark-text me-1"></i> Contratos e Aditivos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="hub-contatos-btn" data-bs-toggle="tab" data-bs-target="#hub-contatos"
                    type="button" role="tab">
                    <i class="bi bi-person-lines-fill me-1"></i> Contatos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="hub-orcamentos-btn" data-bs-toggle="tab" data-bs-target="#hub-orcamentos" type="button" role="tab">
                    <i class="bi bi-receipt me-1"></i> Orçamentos
                    <?php if (! empty($orcamentos)): ?>
                        <span class="badge text-bg-secondary ms-1"><?= count($orcamentos) ?></span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body">
        <div class="tab-content" id="clienteHubTabsContent">
            <div class="tab-pane fade show active" id="hub-dados" role="tabpanel" aria-labelledby="hub-dados-btn">
                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-3">Dados Fiscais</h6>
                        <dl class="row mb-0">
                            <dt class="col-sm-5">Razão Social</dt>
                            <dd class="col-sm-7"><?= esc($cliente->razao_social) ?></dd>

                            <dt class="col-sm-5">Nome Fantasia</dt>
                            <dd class="col-sm-7"><?= esc($cliente->nome_fantasia ?: '-') ?></dd>

                            <dt class="col-sm-5">CNPJ</dt>
                            <dd class="col-sm-7"><code><?= esc($cliente->getCnpjFormatado()) ?></code></dd>

                            <dt class="col-sm-5">Inscrição Estadual</dt>
                            <dd class="col-sm-7"><?= esc($cliente->inscricao_estadual ?: '-') ?></dd>

                            <dt class="col-sm-5">Inscrição Municipal</dt>
                            <dd class="col-sm-7"><?= esc($cliente->inscricao_municipal ?: '-') ?></dd>
                        </dl>
                    </div>

                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-3">Contato Institucional</h6>
                        <dl class="row mb-0">
                            <dt class="col-sm-4">E-mail</dt>
                            <dd class="col-sm-8">
                                <?php if (! empty($cliente->email_principal)): ?>
                                <a
                                    href="mailto:<?= esc($cliente->email_principal, 'attr') ?>"><?= esc($cliente->email_principal) ?></a>
                                <?php else: ?>
                                -
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-4">Telefone</dt>
                            <dd class="col-sm-8"><?= esc($cliente->telefone_principal ?: '-') ?></dd>

                            <dt class="col-sm-4">WhatsApp</dt>
                            <dd class="col-sm-8">
                                <?php if ($whatsappUrl !== null): ?>
                                <a href="<?= esc($whatsappUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer"
                                    class="text-success text-decoration-none">
                                    <i class="bi bi-whatsapp me-1"></i><?= esc($cliente->whatsapp) ?>
                                </a>
                                <?php else: ?>
                                -
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-4">Site</dt>
                            <dd class="col-sm-8">
                                <?php if (! empty($cliente->site)): ?>
                                <a href="<?= esc($cliente->site, 'attr') ?>" target="_blank"
                                    rel="noopener noreferrer"><?= esc($cliente->site) ?></a>
                                <?php else: ?>
                                -
                                <?php endif; ?>
                            </dd>
                        </dl>
                    </div>

                    <div class="col-12">
                        <hr class="my-0">
                    </div>

                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Endereço</h6>
                        <p class="mb-0"><?= esc($cliente->getEnderecoCompleto()) ?></p>
                    </div>

                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Observações</h6>
                        <p class="mb-0 text-break">
                            <?= ! empty($cliente->observacoes) ? nl2br(esc($cliente->observacoes)) : '<span class="text-muted">Nenhuma observação registrada.</span>' ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="hub-contratos" role="tabpanel" aria-labelledby="hub-contratos-btn">
                <?= $this->include('Modules\Comercial\Views\contratos\_tab_list') ?>
            </div>

            <div class="tab-pane fade" id="hub-contatos" role="tabpanel" aria-labelledby="hub-contatos-btn">
                <?= $this->include('Modules\Comercial\Views\contatos\_tab_list') ?>
            </div>

            <div class="tab-pane fade" id="hub-orcamentos" role="tabpanel" aria-labelledby="hub-orcamentos-btn">
                <?= $this->include('Modules\Comercial\Views\orcamentos\_tab_cliente') ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const hash = window.location.hash;
    if (hash) {
        const tabTrigger = document.querySelector(`#clienteHubTabs button[data-bs-target="${hash}"]`);
        if (tabTrigger && window.bootstrap?.Tab) {
            window.bootstrap.Tab.getOrCreateInstance(tabTrigger).show();
        }
    }
});
</script>
<?= $this->endSection() ?>
