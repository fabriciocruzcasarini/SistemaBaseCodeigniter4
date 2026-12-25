<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= csrf_meta() ?>
    <title><?= esc($title ?? 'SGE Modular — Gestão Empresarial Multi-Empresa') ?></title>
    <meta name="description"
        content="<?= esc($metaDescription ?? 'Plataforma multi-empresa modular para gestão de filiais, clientes, contratos, manutenção industrial e estoque por unidade.', 'attr') ?>">

    <?php if (! empty($faviconUrl)): ?>
    <link rel="icon" href="<?= esc($faviconUrl, 'attr') ?>">
    <?php endif; ?>

    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/landing.css') ?>">

    <?= $this->renderSection('styles') ?>
</head>

<body>
    <?= $this->renderSection('content') ?>

    <script src="<?= base_url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>

</html>