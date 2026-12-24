<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= csrf_meta() ?>
    <title><?= esc($title ?? 'Sinalização Viária') ?></title>
    <meta name="description"
        content="<?= esc($metaDescription ?? 'Empresa especializada em sinalização viária vertical (placas) e horizontal (pintura viária) conforme normas ABNT e CONTRAN.', 'attr') ?>">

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