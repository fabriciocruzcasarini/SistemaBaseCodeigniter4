<?php
$logoPath = null;
if ($empresa !== null) {
    $candidato = ! empty($empresa->logo_escura) ? (string) $empresa->logo_escura : (string) ($empresa->logo_clara ?? '');
    if ($candidato !== '') {
        $rel  = ltrim($candidato, '/\\');
        $full = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $rel;
        if (is_file($full)) {
            $logoPath = base_url($rel);
        }
    }
}

$cnpjEmissor = null;
if ($unidade !== null && $unidade->getCnpjFormatado() !== null) {
    $cnpjEmissor = $unidade->getCnpjFormatado();
} elseif ($empresa !== null && ! empty($empresa->cnpj)) {
    $digits = preg_replace('/\D/', '', (string) $empresa->cnpj) ?? '';
    $cnpjEmissor = strlen($digits) === 14
        ? sprintf(
            '%s.%s.%s/%s-%s',
            substr($digits, 0, 2),
            substr($digits, 2, 3),
            substr($digits, 5, 3),
            substr($digits, 8, 4),
            substr($digits, 12, 2)
        )
        : (string) $empresa->cnpj;
}

$descontoEfetivo = $orcamento->getDescontoGlobalCalculado();
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? ('Proposta ' . $orcamento->numero_orcamento)) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <style>
        body {
            background-color: #f1f3f5;
            color: #212529;
            font-size: 0.92rem;
        }

        .proposal-sheet {
            max-width: 210mm;
            min-height: 297mm;
            margin: 1.5rem auto;
            padding: 18mm 16mm;
            background: #ffffff;
            box-shadow: 0 0.25rem 1rem rgba(0, 0, 0, 0.12);
        }

        .proposal-logo {
            max-height: 64px;
            max-width: 210px;
            object-fit: contain;
        }

        .section-title {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
            padding-bottom: 0.25rem;
            margin-bottom: 0.75rem;
        }

        .signature-line {
            border-top: 1px solid #495057;
            margin-top: 3rem;
            padding-top: 0.35rem;
        }

        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        @media print {
            body {
                background: #ffffff !important;
                font-size: 0.85rem;
            }

            .no-print {
                display: none !important;
            }

            .proposal-sheet {
                margin: 0;
                padding: 0;
                max-width: 100%;
                min-height: auto;
                box-shadow: none;
            }

            .table {
                font-size: 0.82rem;
            }

            tr, .avoid-break {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>
    <div class="no-print bg-dark text-white py-2 px-3 sticky-top shadow-sm">
        <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2" style="max-width: 210mm;">
            <div class="small">
                <i class="bi bi-file-earmark-pdf me-1"></i>
                Proposta Comercial <strong><?= esc($orcamento->numero_orcamento) ?></strong>
                (Rev. <?= (int) $orcamento->revisao ?>)
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url(route_to('admin.orcamentos.show', $orcamento->id)) ?>" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Voltar
                </a>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Imprimir / Salvar PDF
                </button>
            </div>
        </div>
    </div>

    <main class="proposal-sheet">
        <header class="d-flex justify-content-between align-items-start gap-3 pb-3 mb-4 border-bottom border-2">
            <div class="d-flex align-items-start gap-3">
                <?php if ($logoPath !== null): ?>
                    <img src="<?= esc($logoPath, 'attr') ?>"
                         alt="<?= esc($empresa->nome_fantasia ?? 'Logo', 'attr') ?>"
                         class="proposal-logo">
                <?php endif; ?>

                <div>
                    <h5 class="fw-bold mb-1">
                        <?= esc($empresa->razao_social ?? ($orcamento->empresa_nome ?? 'Empresa Emissora')) ?>
                    </h5>
                    <?php if ($empresa !== null && ! empty($empresa->nome_fantasia) && $empresa->nome_fantasia !== $empresa->razao_social): ?>
                        <div class="small fw-semibold text-secondary mb-1"><?= esc($empresa->nome_fantasia) ?></div>
                    <?php endif; ?>
                    <div class="small text-muted">
                        <?php if ($cnpjEmissor !== null): ?>
                            <div>CNPJ: <?= esc($cnpjEmissor) ?></div>
                        <?php endif; ?>
                        <?php if ($unidade !== null): ?>
                            <div><?= esc($unidade->getEnderecoCompleto()) ?></div>
                        <?php endif; ?>
                        <?php
                        $contatosEmissor = array_filter([
                            $empresa->telefone_principal ?? null,
                            $empresa->whatsapp ?? null,
                            $empresa->email_principal ?? null,
                            $empresa->site ?? null,
                        ]);
                        ?>
                        <?php if ($contatosEmissor !== []): ?>
                            <div><?= esc(implode(' | ', $contatosEmissor)) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="text-end text-nowrap">
                <div class="text-uppercase small text-muted fw-semibold">Proposta Comercial</div>
                <div class="fs-5 fw-bold text-primary"><?= esc($orcamento->numero_orcamento) ?></div>
                <div class="small text-muted">Revisão <?= (int) $orcamento->revisao ?></div>
                <div class="small mt-1">
                    <strong>Emissão:</strong> <?= esc($orcamento->getDataEmissaoFormatada()) ?><br>
                    <strong>Validade:</strong> <?= esc($orcamento->getDataValidadeFormatada()) ?>
                </div>
            </div>
        </header>

        <section class="mb-4">
            <div class="section-title">Dados do Cliente</div>
            <div class="row g-2 small">
                <div class="col-md-7">
                    <strong>Cliente:</strong> <?= esc($orcamento->cliente_nome) ?>
                </div>
                <div class="col-md-5">
                    <strong>CPF / CNPJ:</strong> <?= esc($orcamento->getClienteDocumentoFormatado()) ?>
                </div>
                <div class="col-md-4">
                    <strong>A/C:</strong> <?= esc($orcamento->contato_nome ?: '—') ?>
                </div>
                <div class="col-md-4">
                    <strong>E-mail:</strong> <?= esc($orcamento->cliente_email ?: '—') ?>
                </div>
                <div class="col-md-4">
                    <strong>Telefone:</strong> <?= esc($orcamento->cliente_telefone ?: '—') ?>
                </div>
                <div class="col-12 mt-2">
                    <strong>Objeto / Assunto:</strong> <?= esc($orcamento->titulo) ?>
                </div>
            </div>
        </section>

        <section class="mb-4">
            <div class="section-title">Itens Propostos</div>
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 36px;">#</th>
                        <th style="width: 95px;">Código</th>
                        <th>Descrição</th>
                        <th class="text-center" style="width: 50px;">UN</th>
                        <th class="text-end" style="width: 72px;">Qtd.</th>
                        <th class="text-end" style="width: 105px;">Vlr. Unit.</th>
                        <th class="text-end" style="width: 85px;">Desc.</th>
                        <th class="text-end" style="width: 112px;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($itens as $item): ?>
                        <tr>
                            <td class="text-center"><?= (int) $item->ordem ?></td>
                            <td><?= esc($item->codigo_produto) ?></td>
                            <td>
                                <div class="fw-semibold"><?= esc($item->nome_produto) ?></div>
                                <?php if (! empty($item->descricao_complementar)): ?>
                                    <div class="small text-muted"><?= nl2br(esc($item->descricao_complementar)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= esc(strtoupper((string) $item->unidade_medida)) ?></td>
                            <td class="text-end text-nowrap"><?= esc($item->getQuantidadeFormatada()) ?></td>
                            <td class="text-end text-nowrap"><?= esc($item->getValorUnitarioFormatado()) ?></td>
                            <td class="text-end text-nowrap"><?= esc($item->getDescontoExibicao()) ?></td>
                            <td class="text-end fw-semibold text-nowrap"><?= esc($item->getValorTotalFormatado()) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="row justify-content-end mt-3 avoid-break">
                <div class="col-sm-6 col-md-5">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted">Subtotal dos Itens:</td>
                            <td class="text-end fw-semibold text-nowrap"><?= esc($orcamento->getSubtotalFormatado()) ?></td>
                        </tr>
                        <?php if ($descontoEfetivo > 0.0): ?>
                            <tr>
                                <td class="text-danger">
                                    Desconto<?php if ($orcamento->desconto_tipo === 'percentual'): ?> (<?= number_format((float) $orcamento->desconto_valor, 2, ',', '.') ?>%)<?php endif; ?>:
                                </td>
                                <td class="text-end text-danger fw-semibold text-nowrap">- <?= esc($orcamento->getDescontoFormatado()) ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if ((float) $orcamento->acrescimo_frete > 0.0): ?>
                            <tr>
                                <td class="text-muted">Acréscimo / Frete:</td>
                                <td class="text-end fw-semibold text-nowrap">+ <?= esc($orcamento->getAcrescimoFreteFormatado()) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="border-top border-2">
                            <td class="fw-bold fs-6 pt-2">VALOR TOTAL:</td>
                            <td class="text-end fw-bold fs-5 text-primary pt-2 text-nowrap"><?= esc($orcamento->getValorTotalFormatado()) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </section>

        <?php if (! empty($orcamento->condicao_pagamento) || ! empty($orcamento->prazo_entrega) || ! empty($orcamento->observacoes_cliente)): ?>
            <section class="mb-4 avoid-break">
                <div class="section-title">Condições Comerciais e Observações</div>
                <div class="small">
                    <?php if (! empty($orcamento->condicao_pagamento)): ?>
                        <p class="mb-1"><strong>Condição de Pagamento:</strong> <?= esc($orcamento->condicao_pagamento) ?></p>
                    <?php endif; ?>
                    <?php if (! empty($orcamento->prazo_entrega)): ?>
                        <p class="mb-1"><strong>Prazo de Entrega / Execução:</strong> <?= esc($orcamento->prazo_entrega) ?></p>
                    <?php endif; ?>
                    <?php if (! empty($orcamento->observacoes_cliente)): ?>
                        <div class="mt-2">
                            <strong>Observações:</strong><br>
                            <?= nl2br(esc($orcamento->observacoes_cliente)) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="row g-4 mt-4 avoid-break">
            <div class="col-6 text-center">
                <div class="signature-line small">
                    <strong><?= esc($empresa->nome_fantasia ?? ($empresa->razao_social ?? 'Emissor')) ?></strong><br>
                    <span class="text-muted">
                        <?= ! empty($orcamento->vendedor_username) ? 'Responsável: ' . esc($orcamento->vendedor_username) : 'Departamento Comercial' ?>
                    </span>
                </div>
            </div>
            <div class="col-6 text-center">
                <div class="signature-line small">
                    <strong>De Acordo — <?= esc($orcamento->cliente_nome) ?></strong><br>
                    <span class="text-muted">Data de Aprovação: ____/____/________</span>
                </div>
            </div>
        </section>

        <footer class="mt-5 pt-2 border-top small text-muted d-flex justify-content-between">
            <span>Proposta <?= esc($orcamento->numero_orcamento) ?> (Rev. <?= (int) $orcamento->revisao ?>)</span>
            <span>Válida até <?= esc($orcamento->getDataValidadeFormatada()) ?></span>
        </footer>
    </main>
</body>

</html>