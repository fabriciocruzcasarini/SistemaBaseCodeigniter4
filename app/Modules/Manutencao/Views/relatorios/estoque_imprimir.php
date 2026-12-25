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
            font-size: 11.5px;
            color: #1f2937;
            margin: 0;
            padding: 20px;
            background: #f3f4f6;
        }
        .sheet {
            max-width: 980px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 28px;
            border: 1px solid #d1d5db;
        }
        .toolbar {
            max-width: 980px;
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
        table.summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.summary-grid td {
            width: 33.3%;
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            background: #f9fafb;
        }
        .summary-label { font-size: 10px; color: #6b7280; text-transform: uppercase; }
        .summary-value { font-size: 16px; font-weight: 700; margin-top: 2px; }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #d1d5db;
            padding: 5px 7px;
            text-align: left;
        }
        table.data-table th {
            background: #f3f4f6;
            font-size: 11px;
        }
        .row-alert { background: #fef2f2; }
        .text-danger { color: #b91c1c; font-weight: 700; }
        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .report-footer {
            margin-top: 18px;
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
            @page { margin: 10mm; size: landscape; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="<?= site_url(route_to('admin.manutencao.estoque.saldos')) ?>" class="btn">&larr; Voltar ao Estoque</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir / Salvar PDF</button>
    </div>

    <div class="sheet">
        <?= $this->include('Modules\Manutencao\Views\relatorios\_header_impressao', [
            'titulo'    => $title,
            'subtitulo' => $subtitulo,
            'empresa'   => $empresa,
            'unidade'   => $unidade,
        ]) ?>

        <table class="summary-grid">
            <tr>
                <td>
                    <div class="summary-label">Total de Itens Listados</div>
                    <div class="summary-value"><?= (int) $resumo['total_itens'] ?></div>
                </td>
                <td>
                    <div class="summary-label">Itens Abaixo / No Mínimo</div>
                    <div class="summary-value text-danger"><?= (int) $resumo['total_abaixo_minimo'] ?></div>
                </td>
                <td>
                    <div class="summary-label">Valor Estimado em Estoque</div>
                    <div class="summary-value">R$ <?= esc(number_format((float) $resumo['valor_total_estimado'], 2, ',', '.')) ?></div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Unidade</th>
                    <th>SKU</th>
                    <th>Peça</th>
                    <th>Localização</th>
                    <th class="text-end">Saldo Atual</th>
                    <th class="text-end">Est. Mínimo</th>
                    <th class="text-end">Sugestão Repor</th>
                    <th class="text-end">Últ. Custo</th>
                    <th class="text-end">Valor Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($saldos)): ?>
                    <tr>
                        <td colspan="9" class="text-center">Nenhum registro encontrado para os filtros aplicados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($saldos as $saldo): ?>
                        <?php
                        $alerta    = $saldo->isAbaixoDoMinimo();
                        $repor     = $alerta ? max(0.0, ((float) $saldo->estoque_minimo) - ((float) $saldo->estoque_atual)) : 0.0;
                        $valorItem = $saldo->ultimo_custo !== null
                            ? ((float) $saldo->estoque_atual) * ((float) $saldo->ultimo_custo)
                            : null;
                        ?>
                        <tr class="<?= $alerta ? 'row-alert' : '' ?>">
                            <td><?= esc($saldo->nome_unidade ?? '—') ?></td>
                            <td><?= esc($saldo->codigo_sku ?? '') ?></td>
                            <td><?= esc($saldo->peca_nome ?? '') ?></td>
                            <td><?= esc($saldo->localizacao ?: '—') ?></td>
                            <td class="text-end <?= $alerta ? 'text-danger' : '' ?>">
                                <?= esc($saldo->getEstoqueAtualFormatado()) ?>
                                <?= esc(strtoupper((string) ($saldo->unidade_medida ?? 'un'))) ?>
                            </td>
                            <td class="text-end"><?= esc($saldo->getEstoqueMinimoFormatado()) ?></td>
                            <td class="text-end <?= $repor > 0 ? 'text-danger' : '' ?>">
                                <?= $repor > 0 ? esc(\Modules\Manutencao\Entities\EstoqueSaldo::formatarQuantidade($repor)) : '—' ?>
                            </td>
                            <td class="text-end"><?= esc($saldo->getUltimoCustoFormatado()) ?></td>
                            <td class="text-end">
                                <?= $valorItem !== null ? 'R$ ' . esc(number_format($valorItem, 2, ',', '.')) : '—' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="report-footer">
            <span><?= esc($empresa?->nome_fantasia ?? '') ?></span>
            <span>Emitido por <?= esc(auth()->user()?->username ?? 'Sistema') ?> em <?= esc(date('d/m/Y H:i')) ?></span>
        </div>
    </div>
</body>
</html>
