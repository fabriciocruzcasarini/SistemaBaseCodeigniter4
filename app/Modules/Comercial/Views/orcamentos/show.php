<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.orcamentos.index')) ?>">Orçamentos</a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= esc($orcamento->numero_orcamento) ?></li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$descontoEfetivo = $orcamento->getDescontoGlobalCalculado();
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

<?php if ($orcamento->isVencido()): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>
            A validade desta proposta expirou em <strong><?= esc($orcamento->getDataValidadeFormatada()) ?></strong>.
            Você pode alterar o status para <strong>Expirado</strong> ou criar uma <strong>Nova Revisão</strong>.
        </div>
    </div>
<?php endif; ?>
<?php if ($orcamento->podeGerarContrato() && auth()->user()?->can('contratos.create')): ?>
    <div class="alert alert-primary d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="bi bi-file-earmark-plus-fill me-1"></i>
            Este orçamento está <strong>Aprovado</strong> e pronto para ser convertido em contrato para
            <strong><?= esc($orcamento->cliente_nome) ?></strong>.
        </div>
        <a href="<?= site_url(route_to('admin.clientes.contratos.new', $orcamento->cliente_id)) . '?orcamento_id=' . (int) $orcamento->id ?>"
           class="btn btn-primary btn-sm">
            <i class="bi bi-file-earmark-check me-1"></i> Gerar Contrato
        </a>
    </div>
<?php endif; ?>
<div class="card card-outline card-primary mb-3">
    <div class="card-body d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <span class="badge text-bg-dark fs-6"><?= esc($orcamento->numero_orcamento) ?></span>
                <span class="badge text-bg-light border">Rev. <?= (int) $orcamento->revisao ?></span>
                <span class="badge <?= esc($orcamento->getStatusBadgeClass(), 'attr') ?>">
                    <?= esc($orcamento->getStatusLabel()) ?>
                </span>
                <?php if ($orcamento->isClienteCadastrado()): ?>
                    <span class="badge text-bg-info">Cliente Cadastrado</span>
                <?php else: ?>
                    <span class="badge text-bg-warning">Cliente Não Cadastrado</span>
                <?php endif; ?>
            </div>
            <h4 class="mb-1"><?= esc($orcamento->titulo) ?></h4>
            <div class="small text-muted">
                <?php if ($isGlobalAdmin && ! empty($orcamento->empresa_nome)): ?>
                    <span class="me-3"><i class="bi bi-building me-1"></i><?= esc($orcamento->empresa_nome) ?></span>
                <?php endif; ?>
                <?php if (! empty($orcamento->unidade_nome)): ?>
                    <span class="me-3"><i class="bi bi-geo-alt me-1"></i>Unidade: <?= esc($orcamento->unidade_nome) ?></span>
                <?php endif; ?>
                <?php if (! empty($orcamento->vendedor_username)): ?>
                    <span><i class="bi bi-person me-1"></i>Responsável: <?= esc($orcamento->vendedor_username) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url(route_to('admin.orcamentos.index')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Voltar
            </a>

            <?php if (auth()->user()?->can('orcamentos.view')): ?>
                <a href="<?= site_url(route_to('admin.orcamentos.print', $orcamento->id)) ?>"
                   target="_blank"
                   class="btn btn-dark btn-sm">
                    <i class="bi bi-printer me-1"></i> Imprimir / PDF
                </a>
            <?php endif; ?>

            <?php if (auth()->user()?->can('orcamentos.edit') && $orcamento->isEditavel()): ?>
                <a href="<?= site_url(route_to('admin.orcamentos.edit', $orcamento->id)) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Editar
                </a>
            <?php endif; ?>

            <?php if (auth()->user()?->can('orcamentos.create')): ?>
                <button type="button"
                        class="btn btn-outline-primary btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#modal-duplicar-orcamento">
                    <i class="bi bi-files me-1"></i> Nova Revisão / Duplicar
                </button>
            <?php endif; ?>

            <?php if (auth()->user()?->can('orcamentos.delete') && $orcamento->contrato_gerado_id === null): ?>
                <form action="<?= site_url(route_to('admin.orcamentos.delete', $orcamento->id)) ?>"
                      method="post"
                      class="d-inline"
                      onsubmit="return confirm('Deseja realmente excluir o orçamento <?= esc($orcamento->numero_orcamento, 'js') ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash me-1"></i> Excluir
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (auth()->user()?->can('orcamentos.status') && $orcamento->contrato_gerado_id === null): ?>
        <div class="card-footer bg-body-tertiary d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-muted">
                <?php if ($orcamento->isBloqueado()): ?>
                    <i class="bi bi-lock-fill me-1"></i>
                    Edição bloqueada neste status. Para renegociar, utilize <strong>Nova Revisão / Duplicar</strong> ou altere o status ao lado.
                <?php else: ?>
                    <i class="bi bi-arrow-repeat me-1"></i>
                    Atualize o estágio comercial desta proposta conforme o andamento da negociação.
                <?php endif; ?>
            </div>

            <form action="<?= site_url(route_to('admin.orcamentos.status', $orcamento->id)) ?>"
                  method="post"
                  class="d-flex align-items-center gap-2">
                <?= csrf_field() ?>
                <label for="status-select" class="form-label mb-0 small fw-semibold text-nowrap">Alterar status:</label>
                <select name="status" id="status-select" class="form-select form-select-sm" style="width: 175px;">
                    <?php foreach ($statusOptions as $key => $label): ?>
                        <option value="<?= esc($key, 'attr') ?>" <?= $orcamento->status === $key ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">
                    <i class="bi bi-check2 me-1"></i> Aplicar
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php if ($orcamento->contrato_gerado_id !== null && $orcamento->isClienteCadastrado()): ?>
    <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="bi bi-file-earmark-check-fill me-1"></i>
            Este orçamento originou o contrato
            <strong><?= esc($orcamento->contrato_gerado_numero ?? ('#' . $orcamento->contrato_gerado_id)) ?></strong>.
        </div>
        <?php if (auth()->user()?->can('contratos.view')): ?>
            <a href="<?= site_url(route_to('admin.clientes.contratos.show', $orcamento->cliente_id, $orcamento->contrato_gerado_id)) ?>"
               class="btn btn-success btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i> Abrir Contrato
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="bi bi-person-vcard me-1"></i> Dados do Destinatário</h3>
                <?php if ($orcamento->isClienteCadastrado() && auth()->user()?->can('clientes.view')): ?>
                    <a href="<?= site_url(route_to('admin.clientes.show', $orcamento->cliente_id)) ?>"
                       class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Ficha do Cliente
                    </a>
                <?php elseif (! $orcamento->isClienteCadastrado() && auth()->user()?->can('clientes.create')): ?>
                    <a href="<?= site_url(route_to('admin.clientes.new')) . '?orcamento_id=' . (int) $orcamento->id ?>"
                       class="btn btn-success btn-sm">
                        <i class="bi bi-building-add me-1"></i> Cadastrar como Cliente
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Cliente</dt>
                    <dd class="col-sm-8 fw-semibold"><?= esc($orcamento->cliente_nome) ?></dd>

                    <dt class="col-sm-4">CPF / CNPJ</dt>
                    <dd class="col-sm-8"><?= esc($orcamento->getClienteDocumentoFormatado()) ?></dd>

                    <dt class="col-sm-4">Contato (A/C)</dt>
                    <dd class="col-sm-8"><?= esc($orcamento->contato_nome ?: '—') ?></dd>

                    <dt class="col-sm-4">E-mail</dt>
                    <dd class="col-sm-8">
                        <?php if (! empty($orcamento->cliente_email)): ?>
                            <a href="mailto:<?= esc($orcamento->cliente_email, 'attr') ?>"><?= esc($orcamento->cliente_email) ?></a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4">Telefone</dt>
                    <dd class="col-sm-8 mb-0"><?= esc($orcamento->cliente_telefone ?: '—') ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-calendar-check me-1"></i> Datas e Condições Comerciais</h3>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Data de Emissão</dt>
                    <dd class="col-sm-7"><?= esc($orcamento->getDataEmissaoFormatada()) ?></dd>

                    <dt class="col-sm-5">Validade da Proposta</dt>
                    <dd class="col-sm-7 <?= $orcamento->isVencido() ? 'text-danger fw-semibold' : '' ?>">
                        <?= esc($orcamento->getDataValidadeFormatada()) ?>
                    </dd>

                    <dt class="col-sm-5">Condição de Pagamento</dt>
                    <dd class="col-sm-7"><?= esc($orcamento->condicao_pagamento ?: '—') ?></dd>

                    <dt class="col-sm-5">Prazo de Entrega</dt>
                    <dd class="col-sm-7"><?= esc($orcamento->prazo_entrega ?: '—') ?></dd>

                    <dt class="col-sm-5">Última Atualização</dt>
                    <dd class="col-sm-7 mb-0">
                        <?= $orcamento->updated_at ? esc($orcamento->updated_at->format('d/m/Y H:i')) : '—' ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-success mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><i class="bi bi-list-ul me-1"></i> Itens da Proposta</h3>
        <span class="badge text-bg-light border"><?= count($itens) ?> item(ns)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 45px;" class="text-center">#</th>
                        <th style="width: 120px;">Código</th>
                        <th>Produto / Serviço</th>
                        <th style="width: 65px;" class="text-center">UN</th>
                        <th style="width: 90px;" class="text-end">Qtd.</th>
                        <th style="width: 130px;" class="text-end">Vlr. Unitário</th>
                        <th style="width: 115px;" class="text-end">Desconto</th>
                        <th style="width: 135px;" class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($itens)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Nenhum item registrado neste orçamento.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($itens as $item): ?>
                            <tr>
                                <td class="text-center text-muted"><?= (int) $item->ordem ?></td>
                                <td><code><?= esc($item->codigo_produto) ?></code></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($item->nome_produto) ?></div>
                                    <?php if (! empty($item->descricao_complementar)): ?>
                                        <div class="small text-muted"><?= nl2br(esc($item->descricao_complementar)) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge text-bg-light border"><?= esc(strtoupper((string) $item->unidade_medida)) ?></span>
                                </td>
                                <td class="text-end text-nowrap"><?= esc($item->getQuantidadeFormatada()) ?></td>
                                <td class="text-end text-nowrap"><?= esc($item->getValorUnitarioFormatado()) ?></td>
                                <td class="text-end text-nowrap text-danger"><?= esc($item->getDescontoExibicao()) ?></td>
                                <td class="text-end fw-semibold text-nowrap"><?= esc($item->getValorTotalFormatado()) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-group-divider">
                    <tr>
                        <td colspan="7" class="text-end text-muted">Subtotal dos Itens</td>
                        <td class="text-end fw-semibold text-nowrap"><?= esc($orcamento->getSubtotalFormatado()) ?></td>
                    </tr>
                    <?php if ($descontoEfetivo > 0.0): ?>
                        <tr>
                            <td colspan="7" class="text-end text-danger">
                                Desconto Global
                                <?php if ($orcamento->desconto_tipo === 'percentual'): ?>
                                    (<?= number_format((float) $orcamento->desconto_valor, 2, ',', '.') ?>%)
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-danger fw-semibold text-nowrap">
                                - <?= esc($orcamento->getDescontoFormatado()) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ((float) $orcamento->acrescimo_frete > 0.0): ?>
                        <tr>
                            <td colspan="7" class="text-end text-muted">Acréscimo / Frete</td>
                            <td class="text-end fw-semibold text-nowrap">+ <?= esc($orcamento->getAcrescimoFreteFormatado()) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr class="table-success">
                        <td colspan="7" class="text-end fw-bold fs-6">VALOR TOTAL DO ORÇAMENTO</td>
                        <td class="text-end fw-bold fs-5 text-nowrap"><?= esc($orcamento->getValorTotalFormatado()) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-chat-left-text me-1"></i> Observações para o Cliente</h3>
            </div>
            <div class="card-body">
                <?php if (! empty($orcamento->observacoes_cliente)): ?>
                    <?= nl2br(esc($orcamento->observacoes_cliente)) ?>
                <?php else: ?>
                    <span class="text-muted">Nenhuma observação informada para constar na proposta.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100 border-warning-subtle">
            <div class="card-header bg-warning-subtle">
                <h3 class="card-title mb-0">
                    <i class="bi bi-shield-lock me-1"></i> Observações Internas
                    <small class="text-muted fw-normal">(não aparecem na impressão)</small>
                </h3>
            </div>
            <div class="card-body">
                <?php if (! empty($orcamento->observacoes_internas)): ?>
                    <?= nl2br(esc($orcamento->observacoes_internas)) ?>
                <?php else: ?>
                    <span class="text-muted">Nenhuma anotação interna registrada.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (auth()->user()?->can('orcamentos.create')): ?>
    <div class="modal fade" id="modal-duplicar-orcamento" tabindex="-1" aria-labelledby="modalDuplicarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form action="<?= site_url(route_to('admin.orcamentos.duplicar', $orcamento->id)) ?>" method="post" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="modalDuplicarLabel">
                        <i class="bi bi-files me-1"></i> Nova Revisão / Duplicar Orçamento
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Será criado um novo orçamento em <strong>Rascunho</strong> com numeração sequencial nova,
                        data de emissão de hoje e validade padrão de 15 dias.
                    </p>

                    <div class="form-check mb-2">
                        <input type="hidden" name="como_revisao" value="0">
                        <input class="form-check-input"
                               type="checkbox"
                               name="como_revisao"
                               id="como_revisao"
                               value="1"
                               checked>
                        <label class="form-check-label" for="como_revisao">
                            Incrementar número de revisão (gera <strong>Rev. <?= ((int) $orcamento->revisao) + 1 ?></strong>)
                        </label>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input"
                               type="checkbox"
                               name="atualizar_precos"
                               id="atualizar_precos"
                               value="1">
                        <label class="form-check-label" for="atualizar_precos">
                            Atualizar valores unitários usando o preço de venda atual do catálogo
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg me-1"></i> Criar Cópia em Rascunho
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>