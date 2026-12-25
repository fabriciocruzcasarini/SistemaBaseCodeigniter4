<?php
$titulo    = $titulo ?? '';
$subtitulo = $subtitulo ?? '';
$empresa   = $empresa ?? null;
$unidade   = $unidade ?? null;

$cellClass = null;
if (class_exists(\Modules\Empresa\Cells\ReportCompanyCell::class)) {
    $cellClass = \Modules\Empresa\Cells\ReportCompanyCell::class;
} elseif (class_exists(\App\Cells\ReportCompanyCell::class)) {
    $cellClass = \App\Cells\ReportCompanyCell::class;
}
?>

<?php if ($cellClass !== null): ?>
    <?= view_cell($cellClass . '::header', [
        'titulo'    => $titulo,
        'subtitulo' => $subtitulo,
        'empresaId' => $empresa?->id,
        'unidadeId' => $unidade?->id,
        'embedLogo' => false,
    ]) ?>
<?php else: ?>
    <?php
    $logoSrc = $empresa?->getMediaUrl('logo_clara');
    $cnpj    = $unidade?->getCnpjFormatado() ?: ($empresa?->getCnpjFormatado() ?? '');
    $ie      = $unidade?->inscricao_estadual ?: ($empresa?->inscricao_estadual ?? '');
    $contato = array_filter([
        $unidade?->telefone ?: $empresa?->telefone_principal,
        $unidade?->email ?: $empresa?->email_principal,
    ]);
    ?>
    <table class="report-header-table">
        <tr>
            <?php if (! empty($logoSrc)): ?>
                <td style="width: 90px; vertical-align: middle; padding-right: 12px;">
                    <img src="<?= esc($logoSrc, 'attr') ?>"
                         alt="<?= esc($empresa?->nome_fantasia ?? 'Logo', 'attr') ?>"
                         style="max-width: 85px; max-height: 60px; object-fit: contain;">
                </td>
            <?php endif; ?>

            <td style="vertical-align: middle;">
                <div style="font-size: 16px; font-weight: 700;">
                    <?= esc($empresa?->razao_social ?? 'Empresa') ?>
                </div>
                <?php if (! empty($unidade?->nome_unidade)): ?>
                    <div style="font-size: 11px; color: #444;">
                        <?= esc($unidade->nome_unidade) ?> (<?= esc($unidade->getTipoLabel()) ?>)
                    </div>
                <?php endif; ?>
                <div style="font-size: 11px; color: #555;">
                    <?php if ($cnpj !== ''): ?>
                        CNPJ: <?= esc($cnpj) ?>
                    <?php endif; ?>
                    <?php if ($ie !== ''): ?>
                        &nbsp;|&nbsp; IE: <?= esc($ie) ?>
                    <?php endif; ?>
                </div>
                <?php if ($unidade !== null): ?>
                    <div style="font-size: 11px; color: #555;">
                        <?= esc($unidade->getEnderecoCompleto()) ?>
                    </div>
                <?php endif; ?>
                <?php if ($contato !== []): ?>
                    <div style="font-size: 11px; color: #555;">
                        <?= esc(implode(' • ', $contato)) ?>
                    </div>
                <?php endif; ?>
            </td>

            <td style="text-align: right; vertical-align: middle; width: 34%;">
                <?php if ($titulo !== ''): ?>
                    <div style="font-size: 14px; font-weight: 700;"><?= esc($titulo) ?></div>
                <?php endif; ?>
                <?php if ($subtitulo !== ''): ?>
                    <div style="font-size: 11px; color: #555;"><?= esc($subtitulo) ?></div>
                <?php endif; ?>
                <div style="font-size: 10px; color: #777; margin-top: 4px;">
                    Emitido em: <?= esc(date('d/m/Y H:i')) ?>
                </div>
            </td>
        </tr>
    </table>
<?php endif; ?>
