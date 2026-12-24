<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token-name" content="<?= esc(csrf_token(), 'attr') ?>">
    <?= csrf_meta() ?>
    <title><?= esc($title ?? 'Painel Administrativo') ?> | SGE</title>

    <!-- OverlayScrollbars -->
    <link rel="stylesheet" href="<?= base_url('assets/vendor/overlayscrollbars/css/overlayscrollbars.min.css') ?>">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <!-- AdminLTE v4 (já inclui o CSS compilado do Bootstrap 5.3) -->
    <link rel="stylesheet" href="<?= base_url('assets/vendor/adminlte/css/adminlte.min.css') ?>">

    <?= $this->renderSection('styles') ?>
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        <?= $this->include('layouts/partials/navbar') ?>
        <?= $this->include('layouts/partials/sidebar') ?>

        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <h3 class="mb-0"><?= esc($pageTitle ?? $title ?? 'Dashboard') ?></h3>
                        </div>
                        <div class="col-sm-6 align-self-right text-end">
                            <?= $this->renderSection('breadcrumb') ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="app-content">
                <div class="container-fluid">
                    <?= $this->renderSection('content') ?>
                </div>
            </div>
        </main>

        <?= $this->include('layouts/partials/footer') ?>
    </div>

    <!-- Ordem obrigatória: OverlayScrollbars -> Bootstrap Bundle (inclui Popper) -> AdminLTE -->
    <script src="<?= base_url('assets/vendor/overlayscrollbars/js/overlayscrollbars.browser.es6.min.js') ?>"></script>
    <script src="<?= base_url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('assets/vendor/adminlte/js/adminlte.min.js') ?>"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarWrapper = document.querySelector('.sidebar-wrapper');
        if (sidebarWrapper && typeof OverlayScrollbarsGlobal?.OverlayScrollbars !== 'undefined') {
            OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                scrollbars: {
                    theme: 'os-theme-light',
                    autoHide: 'leave',
                    clickScroll: true
                }
            });
        }
    });
    </script>

    <?= $this->renderSection('scripts') ?>
</body>

</html>