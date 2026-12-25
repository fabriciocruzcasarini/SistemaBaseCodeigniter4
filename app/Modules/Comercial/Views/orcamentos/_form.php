<?php
$errors = session('errors') ?? [];
$isEdit = isset($orcamento) && $orcamento->id !== null;

$defaultTipoCliente = 'cadastrado';
if ($isEdit) {
    $defaultTipoCliente = $orcamento->isClienteCadastrado() ? 'cadastrado' : 'avulso';
} elseif (isset($preselectedCliente) && $preselectedCliente !== null) {
    $defaultTipoCliente = 'cadastrado';
}
$tipoClienteAtual = (string) old('tipo_cliente', $defaultTipoCliente);

$clienteIdAtual = (int) old(
    'cliente_id',
    $isEdit
        ? (string) ($orcamento->cliente_id ?? '')
        : (isset($preselectedCliente) && $preselectedCliente !== null ? (string) $preselectedCliente->id : '')
);

$contatoIdAtual = (int) old('contato_id', $isEdit ? (string) ($orcamento->contato_id ?? '') : '');
$unidadeIdAtual = (int) old('unidade_id', $isEdit ? (string) ($orcamento->unidade_id ?? '') : '');

$defaultEmail = $isEdit
    ? (string) ($orcamento->cliente_email ?? '')
    : (isset($preselectedCliente) && $preselectedCliente !== null ? (string) ($preselectedCliente->email_principal ?? '') : '');

$defaultTelefone = $isEdit
    ? (string) ($orcamento->cliente_telefone ?? '')
    : (isset($preselectedCliente) && $preselectedCliente !== null
        ? (string) ($preselectedCliente->telefone_principal ?? $preselectedCliente->whatsapp ?? '')
        : '');

$descontoTipoAtual = (string) old('desconto_tipo', $isEdit ? $orcamento->desconto_tipo : 'valor');
$descontoValorVal  = (string) old(
    'desconto_valor',
    $isEdit ? number_format((float) $orcamento->desconto_valor, 2, ',', '.') : '0,00'
);
$freteVal = (string) old(
    'acrescimo_frete',
    $isEdit ? number_format((float) $orcamento->acrescimo_frete, 2, ',', '.') : '0,00'
);

$initialItems = [];
$oldItens     = old('itens');

if (is_array($oldItens) && $oldItens !== []) {
    foreach ($oldItens as $row) {
        if (! is_array($row)) {
            continue;
        }
        $initialItems[] = [
            'produto_id'             => (int) ($row['produto_id'] ?? 0),
            'descricao_complementar' => (string) ($row['descricao_complementar'] ?? ''),
            'quantidade'             => (string) ($row['quantidade'] ?? '1'),
            'valor_unitario'         => (string) ($row['valor_unitario'] ?? '0,00'),
            'desconto_tipo'          => (string) ($row['desconto_tipo'] ?? 'valor'),
            'desconto_valor'         => (string) ($row['desconto_valor'] ?? '0,00'),
        ];
    }
} elseif ($isEdit && ! empty($itens)) {
    foreach ($itens as $item) {
        $initialItems[] = [
            'produto_id'             => (int) $item->produto_id,
            'descricao_complementar' => (string) ($item->descricao_complementar ?? ''),
            'quantidade'             => $item->getQuantidadeFormatada(),
            'valor_unitario'         => number_format((float) $item->valor_unitario, 2, ',', '.'),
            'desconto_tipo'          => (string) $item->desconto_tipo,
            'desconto_valor'         => number_format((float) $item->desconto_valor, 2, ',', '.'),
        ];
    }
}

$jsConfig = [
    'clientes'        => $formDataJson['clientes'] ?? [],
    'produtos'        => $formDataJson['produtos'] ?? [],
    'initialItems'    => $initialItems,
    'contatosUrlBase' => site_url('admin/comercial/orcamentos/api/clientes/__ID__/contatos'),
    'recursosUrlBase' => site_url('admin/comercial/orcamentos/api/empresas/__ID__/recursos'),
    'selectedContato' => $contatoIdAtual,
];
?>

<script type="application/json" id="orcamento-form-config"><?= json_encode($jsConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>

<div class="card card-outline card-primary mb-3">
    <div class="card-header">
        <h3 class="card-title mb-0"><i class="bi bi-file-earmark-text me-1"></i> Identificação da Proposta</h3>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php if ($isGlobalAdmin): ?>
                <div class="col-md-4">
                    <label for="empresa_id" class="form-label">Empresa Emissora <span class="text-danger">*</span></label>
                    <?php if ($isEdit): ?>
                        <input type="text"
                               class="form-control"
                               value="<?= esc($orcamento->empresa_nome ?? ('Empresa #' . $orcamento->empresa_id), 'attr') ?>"
                               disabled>
                    <?php else: ?>
                        <?php $empAtual = (int) old('empresa_id', (string) ($selectedEmpresaId ?? '')); ?>
                        <select name="empresa_id"
                                id="empresa_id"
                                class="form-select <?= isset($errors['empresa_id']) ? 'is-invalid' : '' ?>"
                                required>
                            <option value="">Selecione a empresa...</option>
                            <?php foreach ($empresas as $emp): ?>
                                <option value="<?= (int) $emp->id ?>" <?= $empAtual === (int) $emp->id ? 'selected' : '' ?>>
                                    <?= esc($emp->nome_fantasia) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['empresa_id'])): ?>
                            <div class="invalid-feedback"><?= esc($errors['empresa_id']) ?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="col-md-<?= $isGlobalAdmin ? '4' : '5' ?>">
                <label for="unidade_id" class="form-label">Unidade / Filial Emissora</label>
                <select name="unidade_id"
                        id="unidade_id"
                        class="form-select <?= isset($errors['unidade_id']) ? 'is-invalid' : '' ?>">
                    <option value="">Usar sede/unidade principal</option>
                    <?php foreach ($unidades as $u): ?>
                        <option value="<?= (int) $u->id ?>" <?= $unidadeIdAtual === (int) $u->id ? 'selected' : '' ?>>
                            <?= esc($u->nome_unidade) ?> (<?= esc($u->getTipoLabel()) ?>)<?= $u->is_principal ? ' ★' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['unidade_id'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['unidade_id']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-<?= $isGlobalAdmin ? '4' : '3' ?>">
                <label for="numero_orcamento" class="form-label">Número do Orçamento</label>
                <input type="text"
                       name="numero_orcamento"
                       id="numero_orcamento"
                       maxlength="30"
                       class="form-control text-uppercase <?= isset($errors['numero_orcamento']) ? 'is-invalid' : '' ?>"
                       value="<?= esc(old('numero_orcamento', $isEdit ? $orcamento->numero_orcamento : ($numeroSugerido ?? '')), 'attr') ?>"
                       placeholder="Gerado automaticamente">
                <?php if (isset($errors['numero_orcamento'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['numero_orcamento']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="titulo" class="form-label">Título / Assunto da Proposta <span class="text-danger">*</span></label>
                <input type="text"
                       name="titulo"
                       id="titulo"
                       maxlength="180"
                       class="form-control <?= isset($errors['titulo']) ? 'is-invalid' : '' ?>"
                       value="<?= esc(old('titulo', $isEdit ? $orcamento->titulo : ''), 'attr') ?>"
                       placeholder="Ex.: Fornecimento de equipamentos e instalação"
                       required>
                <?php if (isset($errors['titulo'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['titulo']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-3">
                <label for="data_emissao" class="form-label">Data de Emissão <span class="text-danger">*</span></label>
                <input type="date"
                       name="data_emissao"
                       id="data_emissao"
                       class="form-control <?= isset($errors['data_emissao']) ? 'is-invalid' : '' ?>"
                       value="<?= esc(old('data_emissao', $dataEmissaoDefault), 'attr') ?>"
                       required>
                <?php if (isset($errors['data_emissao'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['data_emissao']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-3">
                <label for="data_validade" class="form-label">Validade da Proposta <span class="text-danger">*</span></label>
                <input type="date"
                       name="data_validade"
                       id="data_validade"
                       class="form-control <?= isset($errors['data_validade']) ? 'is-invalid' : '' ?>"
                       value="<?= esc(old('data_validade', $dataValidadeDefault), 'attr') ?>"
                       required>
                <?php if (isset($errors['data_validade'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['data_validade']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-info mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0"><i class="bi bi-person-vcard me-1"></i> Destinatário (Cliente)</h3>
        <div class="btn-group btn-group-sm" role="group" aria-label="Tipo de cliente">
            <input type="radio"
                   class="btn-check"
                   name="tipo_cliente"
                   id="tipo_cliente_cadastrado"
                   value="cadastrado"
                   autocomplete="off"
                   <?= $tipoClienteAtual === 'cadastrado' ? 'checked' : '' ?>>
            <label class="btn btn-outline-primary" for="tipo_cliente_cadastrado">
                <i class="bi bi-building-check me-1"></i> Cliente Cadastrado
            </label>

            <input type="radio"
                   class="btn-check"
                   name="tipo_cliente"
                   id="tipo_cliente_avulso"
                   value="avulso"
                   autocomplete="off"
                   <?= $tipoClienteAtual === 'avulso' ? 'checked' : '' ?>>
            <label class="btn btn-outline-primary" for="tipo_cliente_avulso">
                <i class="bi bi-person-plus me-1"></i> Cliente Não Cadastrado
            </label>
        </div>
    </div>

    <div class="card-body">
        <div id="bloco-cliente-cadastrado" class="<?= $tipoClienteAtual === 'cadastrado' ? '' : 'd-none' ?>">
            <div class="row g-3 mb-3">
                <div class="col-md-7">
                    <label for="cliente_id" class="form-label">Selecionar Cliente <span class="text-danger">*</span></label>
                    <select name="cliente_id"
                            id="cliente_id"
                            class="form-select <?= isset($errors['cliente_id']) ? 'is-invalid' : '' ?>">
                        <option value="">Selecione um cliente cadastrado...</option>
                        <?php foreach ($clientes as $cli): ?>
                            <option value="<?= (int) $cli->id ?>" <?= $clienteIdAtual === (int) $cli->id ? 'selected' : '' ?>>
                                <?= esc($cli->getNomeExibicao()) ?> — <?= esc($cli->getCnpjFormatado()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['cliente_id'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['cliente_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-5">
                    <label for="contato_id" class="form-label">Contato do Cliente (A/C)</label>
                    <select name="contato_id"
                            id="contato_id"
                            class="form-select <?= isset($errors['contato_id']) ? 'is-invalid' : '' ?>">
                        <option value="">Nenhum contato específico</option>
                        <?php foreach ($contatos as $cont): ?>
                            <option value="<?= (int) $cont->id ?>"
                                    data-email="<?= esc((string) ($cont->email ?? ''), 'attr') ?>"
                                    data-telefone="<?= esc((string) ($cont->celular ?? $cont->telefone ?? $cont->whatsapp ?? ''), 'attr') ?>"
                                    data-nome="<?= esc((string) $cont->nome, 'attr') ?>"
                                    <?= $contatoIdAtual === (int) $cont->id ? 'selected' : '' ?>>
                                <?= esc($cont->nome) ?><?= ! empty($cont->cargo) ? ' — ' . esc($cont->cargo) : '' ?><?= $cont->is_principal ? ' ★' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['contato_id'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['contato_id']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div id="bloco-cliente-avulso" class="<?= $tipoClienteAtual === 'avulso' ? '' : 'd-none' ?>">
            <div class="row g-3 mb-3">
                <div class="col-md-7">
                    <label for="cliente_nome" class="form-label">Nome / Razão Social <span class="text-danger">*</span></label>
                    <input type="text"
                           name="cliente_nome"
                           id="cliente_nome"
                           maxlength="180"
                           class="form-control <?= isset($errors['cliente_nome']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('cliente_nome', $isEdit ? $orcamento->cliente_nome : ''), 'attr') ?>"
                           placeholder="Nome completo ou razão social do prospecto">
                    <?php if (isset($errors['cliente_nome'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['cliente_nome']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-5">
                    <label for="cliente_documento" class="form-label">CPF ou CNPJ (Opcional)</label>
                    <input type="text"
                           name="cliente_documento"
                           id="cliente_documento"
                           maxlength="18"
                           class="form-control <?= isset($errors['cliente_documento']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('cliente_documento', $isEdit ? ($orcamento->cliente_documento ? $orcamento->getClienteDocumentoFormatado() : '') : ''), 'attr') ?>"
                           placeholder="000.000.000-00 ou 00.000.000/0000-00">
                    <?php if (isset($errors['cliente_documento'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['cliente_documento']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <label for="contato_nome" class="form-label">Aos Cuidados de (A/C)</label>
                <input type="text"
                       name="contato_nome"
                       id="contato_nome"
                       maxlength="150"
                       class="form-control <?= isset($errors['contato_nome']) ? 'is-invalid' : '' ?>"
                       value="<?= esc(old('contato_nome', $isEdit ? ($orcamento->contato_nome ?? '') : ''), 'attr') ?>"
                       placeholder="Nome do comprador / solicitante">
                <?php if (isset($errors['contato_nome'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['contato_nome']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <label for="cliente_email" class="form-label">E-mail para Envio</label>
                <input type="email"
                       name="cliente_email"
                       id="cliente_email"
                       maxlength="150"
                       class="form-control <?= isset($errors['cliente_email']) ? 'is-invalid' : '' ?>"
                       value="<?= esc(old('cliente_email', $defaultEmail), 'attr') ?>"
                       placeholder="contato@cliente.com.br">
                <?php if (isset($errors['cliente_email'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['cliente_email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <label for="cliente_telefone" class="form-label">Telefone / WhatsApp</label>
                <input type="text"
                       name="cliente_telefone"
                       id="cliente_telefone"
                       maxlength="20"
                       class="form-control <?= isset($errors['cliente_telefone']) ? 'is-invalid' : '' ?>"
                       value="<?= esc(old('cliente_telefone', $defaultTelefone), 'attr') ?>"
                       placeholder="(00) 00000-0000">
                <?php if (isset($errors['cliente_telefone'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['cliente_telefone']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-success mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0"><i class="bi bi-list-check me-1"></i> Itens do Orçamento (Produtos / Serviços)</h3>
        <button type="button" class="btn btn-success btn-sm" id="btn-adicionar-item">
            <i class="bi bi-plus-lg me-1"></i> Adicionar Item
        </button>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0" id="tabela-itens-orcamento">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 260px;">Produto / Serviço <span class="text-danger">*</span></th>
                        <th style="width: 75px;" class="text-center">UN</th>
                        <th style="width: 115px;">Qtd. <span class="text-danger">*</span></th>
                        <th style="width: 145px;">Vlr. Unitário (R$)</th>
                        <th style="width: 190px;">Desconto Item</th>
                        <th style="width: 140px;" class="text-end">Total Item</th>
                        <th style="width: 54px;" class="text-center"></th>
                    </tr>
                </thead>
                <tbody id="itens-tbody">
                </tbody>
            </table>
        </div>

        <div id="alerta-sem-produtos" class="alert alert-warning m-3 d-none mb-0">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Nenhum produto ou serviço ativo cadastrado para esta empresa. Cadastre itens no catálogo de Produtos antes de montar orçamentos.
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-card-text me-1"></i> Condições Comerciais e Observações</h3>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="condicao_pagamento" class="form-label">Condição de Pagamento</label>
                        <input type="text"
                               name="condicao_pagamento"
                               id="condicao_pagamento"
                               maxlength="180"
                               class="form-control <?= isset($errors['condicao_pagamento']) ? 'is-invalid' : '' ?>"
                               value="<?= esc(old('condicao_pagamento', $isEdit ? ($orcamento->condicao_pagamento ?? '') : ''), 'attr') ?>"
                               placeholder="Ex.: 50% entrada + 50% na entrega">
                    </div>

                    <div class="col-md-6">
                        <label for="prazo_entrega" class="form-label">Prazo de Entrega / Execução</label>
                        <input type="text"
                               name="prazo_entrega"
                               id="prazo_entrega"
                               maxlength="120"
                               class="form-control <?= isset($errors['prazo_entrega']) ? 'is-invalid' : '' ?>"
                               value="<?= esc(old('prazo_entrega', $isEdit ? ($orcamento->prazo_entrega ?? '') : ''), 'attr') ?>"
                               placeholder="Ex.: 10 dias úteis após aprovação">
                    </div>

                    <div class="col-12">
                        <label for="observacoes_cliente" class="form-label">Observações para o Cliente (Exibidas na Proposta)</label>
                        <textarea name="observacoes_cliente"
                                  id="observacoes_cliente"
                                  rows="3"
                                  class="form-control <?= isset($errors['observacoes_cliente']) ? 'is-invalid' : '' ?>"
                                  placeholder="Garantias, impostos inclusos, condições gerais..."><?= esc(old('observacoes_cliente', $isEdit ? ($orcamento->observacoes_cliente ?? '') : '')) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label for="observacoes_internas" class="form-label">Observações Internas (Não Impressas)</label>
                        <textarea name="observacoes_internas"
                                  id="observacoes_internas"
                                  rows="2"
                                  class="form-control <?= isset($errors['observacoes_internas']) ? 'is-invalid' : '' ?>"
                                  placeholder="Notas internas de negociação, custos extras, margem..."><?= esc(old('observacoes_internas', $isEdit ? ($orcamento->observacoes_internas ?? '') : '')) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-outline card-dark h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-calculator me-1"></i> Resumo Financeiro</h3>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <span class="text-muted">Subtotal dos Itens</span>
                    <span class="fw-semibold fs-6" id="resumo-subtotal">R$ 0,00</span>
                </div>

                <div class="mb-3">
                    <label class="form-label small text-muted mb-1">Desconto Global</label>
                    <div class="input-group input-group-sm">
                        <select name="desconto_tipo" id="desconto_tipo" class="form-select" style="max-width: 135px;">
                            <?php foreach ($descontoTipos as $key => $label): ?>
                                <option value="<?= esc($key, 'attr') ?>" <?= $descontoTipoAtual === $key ? 'selected' : '' ?>>
                                    <?= esc($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text"
                               name="desconto_valor"
                               id="desconto_valor"
                               inputmode="decimal"
                               class="form-control text-end <?= isset($errors['desconto_valor']) ? 'is-invalid' : '' ?>"
                               value="<?= esc($descontoValorVal, 'attr') ?>">
                    </div>
                    <div class="text-end small text-danger mt-1" id="resumo-desconto-efetivo">- R$ 0,00</div>
                </div>

                <div class="mb-3 pb-2 border-bottom">
                    <label for="acrescimo_frete" class="form-label small text-muted mb-1">Acréscimo / Frete (R$)</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">R$</span>
                        <input type="text"
                               name="acrescimo_frete"
                               id="acrescimo_frete"
                               inputmode="decimal"
                               class="form-control text-end <?= isset($errors['acrescimo_frete']) ? 'is-invalid' : '' ?>"
                               value="<?= esc($freteVal, 'attr') ?>">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-1">
                    <span class="fw-bold fs-5">Total do Orçamento</span>
                    <span class="fw-bold fs-4 text-success" id="resumo-total">R$ 0,00</span>
                </div>

                <div class="form-text mt-2">
                    <i class="bi bi-shield-check me-1"></i>
                    Todos os valores são validados e recalculados no servidor ao salvar.
                </div>
            </div>
        </div>
    </div>
</div>