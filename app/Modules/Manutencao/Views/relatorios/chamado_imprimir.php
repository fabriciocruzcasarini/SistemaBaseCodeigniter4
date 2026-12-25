<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 0;
            padding: 20px;
            background: #f3f4f6;
        }
        .sheet {
            max-width: 900px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 28px;
            border: 1px solid #d1d5db;
        }
        .toolbar {
            max-width: 900px;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-block;
            padding: 7px 14px;
            font-size: 13px;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
        }
        .btn-primary {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #ffffff;
        }
        .report-header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #333;
            margin-bottom: 16px;
            padding-bottom: 8px;
        }
        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            background: #f3f4f6;
            border-left: 3px solid #111827;
            padding: 5px 8px;
            margin: 14px 0 8px 0;
        }
        table.info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.info-grid td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            vertical-align: top;
        }
        .label {
            display: block;
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .value {
            font-weight: 600;
        }
        .box-text {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            min-height: 48px;
            white-space: pre-line;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #d1d5db;
            padding: 5px 7px;
            text-align: left;
        }
        table.data-table th {
            background: #f9fafb;
            font-size: 11px;
        }
        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 34px;
        }
        .signatures td {
            width: 33.3%;
            text-align: center;
            padding: 0 14px;
            vertical-align: bottom;
        }
        .sig-line {
            border-top: 1px solid #374151;
            padding-top: 4px;
            font-size: 11px;
            color: #4b5563;
        }
        .report-footer {
            margin-top: 22px;
            padding-top: 6px;
            border-top: 1px solid #d1d5db;
            font-size: 10px;
            color: #6b7280;
            display: flex;
            justify-content: space-between;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { border: none; padding: 0; max-width: 100%; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="<?= site_url(route_to('admin.manutencao.chamados.show', $chamado->id)) ?>" class="btn">&larr; Voltar ao Chamado</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir / Salvar PDF</button>
    </div>

    <div class="sheet">
        <?= $this->include('Modules\Manutencao\Views\relatorios\_header_impressao', [
            'titulo'    => 'ORDEM DE SERVIÇO — ' . $chamado->protocolo,
            'subtitulo' => 'Status: ' . $chamado->getStatusLabel() . ' | Prioridade: ' . $chamado->getPrioridadeLabel(),
            'empresa'   => $empresa,
            'unidade'   => $unidade,
        ]) ?>

        <div class="section-title">1. Dados da Ordem de Serviço e Equipamento</div>
        <table class="info-grid">
            <tr>
                <td style="width: 22%;">
                    <span class="label">Protocolo</span>
                    <span class="value"><?= esc($chamado->protocolo) ?></span>
                </td>
                <td style="width: 26%;">
                    <span class="label">Tipo / Prioridade</span>
                    <span class="value"><?= esc($chamado->getTipoLabel()) ?> / <?= esc($chamado->getPrioridadeLabel()) ?></span>
                </td>
                <td style="width: 26%;">
                    <span class="label">Status</span>
                    <span class="value"><?= esc($chamado->getStatusLabel()) ?></span>
                </td>
                <td style="width: 26%;">
                    <span class="label">Máquina Parada?</span>
                    <span class="value"><?= $chamado->maquina_parada ? 'SIM' : 'NÃO' ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="label">Máquina / Patrimônio</span>
                    <span class="value"><?= esc(($chamado->codigo_patrimonio ?? '') . ' — ' . ($chamado->maquina_nome ?? '')) ?></span>
                </td>
                <td>
                    <span class="label">Unidade / Planta</span>
                    <span class="value"><?= esc($chamado->nome_unidade ?? '—') ?></span>
                </td>
                <td>
                    <span class="label">Setor / Linha</span>
                    <span class="value"><?= esc($chamado->maquina_setor ?: '—') ?></span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label">Solicitante</span>
                    <span class="value"><?= esc($chamado->solicitante_username ?? '—') ?></span>
                </td>
                <td>
                    <span class="label">Técnico Responsável</span>
                    <span class="value"><?= esc($chamado->tecnico_username ?? 'Não atribuído') ?></span>
                </td>
                <td>
                    <span class="label">Abertura / Início</span>
                    <span class="value">
                        <?= $chamado->aberto_em ? esc($chamado->aberto_em->format('d/m/Y H:i')) : '—' ?>
                        <?= $chamado->iniciado_em ? ' → ' . esc($chamado->iniciado_em->format('d/m/Y H:i')) : '' ?>
                    </span>
                </td>
                <td>
                    <span class="label">Conclusão</span>
                    <span class="value"><?= $chamado->concluido_em ? esc($chamado->concluido_em->format('d/m/Y H:i')) : 'Em aberto' ?></span>
                </td>
            </tr>
        </table>

        <div class="section-title">2. Relato do Problema</div>
        <div class="box-text"><strong><?= esc($chamado->titulo) ?></strong><?= "\n" . esc($chamado->descricao_problema) ?></div>

        <div class="section-title">3. Diagnóstico Técnico e Solução Aplicada</div>
        <table class="info-grid">
            <tr>
                <td style="width: 50%; min-height: 70px;">
                    <span class="label">Diagnóstico</span>
                    <div style="white-space: pre-line; min-height: 55px;"><?= esc($chamado->diagnostico ?: '—') ?></div>
                </td>
                <td style="width: 50%; min-height: 70px;">
                    <span class="label">Solução Aplicada</span>
                    <div style="white-space: pre-line; min-height: 55px;"><?= esc($chamado->solucao_aplicada ?: '—') ?></div>
                </td>
            </tr>
        </table>

        <div class="section-title">4. Peças e Materiais Movimentados na OS</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Unidade</th>
                    <th>SKU / Peça</th>
                    <th class="text-center">Operação</th>
                    <th class="text-end">Qtd</th>
                    <th class="text-end">Custo Unit.</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($movimentacoesPecas)): ?>
                    <tr>
                        <td colspan="7" class="text-center">Nenhuma peça movimentada nesta Ordem de Serviço.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($movimentacoesPecas as $mov): ?>
                        <?php
                        $subtotal = $mov->custo_unitario !== null
                            ? ((float) $mov->quantidade) * ((float) $mov->custo_unitario)
                            : null;
                        $isDevolucao = $mov->tipo === 'entrada' && $mov->motivo === 'devolucao_chamado';
                        ?>
                        <tr>
                            <td><?= $mov->created_at ? esc($mov->created_at->format('d/m/Y H:i')) : '—' ?></td>
                            <td><?= esc($mov->nome_unidade ?? '—') ?></td>
                            <td><?= esc(($mov->codigo_sku ?? '') . ' — ' . ($mov->peca_nome ?? '')) ?></td>
                            <td class="text-center"><?= esc($mov->getMotivoLabel()) ?></td>
                            <td class="text-end">
                                <?= $isDevolucao ? '-' : '' ?><?= esc($mov->getQuantidadeFormatada()) ?>
                                <?= esc(strtoupper((string) ($mov->unidade_medida ?? 'un'))) ?>
                            </td>
                            <td class="text-end">
                                <?= $mov->custo_unitario !== null ? 'R$ ' . esc(number_format((float) $mov->custo_unitario, 2, ',', '.')) : '—' ?>
                            </td>
                            <td class="text-end">
                                <?php if ($subtotal !== null): ?>
                                    <?= $isDevolucao ? '- ' : '' ?>R$ <?= esc(number_format($subtotal, 2, ',', '.')) ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="6" class="text-end"><strong>Custo Líquido Estimado de Peças</strong></td>
                        <td class="text-end"><strong>R$ <?= esc(number_format((float) $custoTotalPecas, 2, ',', '.')) ?></strong></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <table class="signatures">
            <tr>
                <td><div class="sig-line">Solicitante / Operador</div></td>
                <td><div class="sig-line">Técnico Executante</div></td>
                <td><div class="sig-line">Supervisor / Aprovação</div></td>
            </tr>
        </table>

        <div class="report-footer">
            <span><?= esc($empresa?->nome_fantasia ?? '') ?> <?= $unidade ? '— ' . esc($unidade->nome_unidade) : '' ?></span>
            <span>Emitido por <?= esc(auth()->user()?->username ?? 'Sistema') ?> em <?= esc(date('d/m/Y H:i')) ?></span>
        </div>
    </div>
</body>
</html>
