<?php
$currentUri = trim(uri_string(), '/');

$isActive = static fn(string $prefix): bool => $currentUri === $prefix || str_starts_with($currentUri, $prefix . '/');

$isDashboard   = $currentUri === 'admin/dashboard' || $currentUri === 'admin';
$isUsers       = $isActive('admin/users');
$isGroups      = $isActive('admin/groups');
$isPermissions = $isActive('admin/permissions');
$isAccessOpen  = $isUsers || $isGroups || $isPermissions;

$isEmpresa         = $isActive('empresa');
$isEnderecoEmpresa = $isActive('endereco-empresa');
$isContatoEmpresa  = $isActive('contato-empresa');
$isClientes        = $isActive('clientes');
$isEmpresaOpen     = $isEmpresa || $isEnderecoEmpresa || $isContatoEmpresa || $isClientes;

$currentUser    = function_exists('auth') ? auth()->user() : null;
$canListUsers   = $currentUser?->can('users.list') ?? false;
$canListGroups  = $currentUser?->can('groups.list') ?? false;
$canListPerms   = $currentUser?->can('permissions.list') ?? false;
$canSeeAccess   = $canListUsers || $canListGroups || $canListPerms;

$canCompanies = function_exists('auth') && auth()->user()?->can('companies.list');
$canBranches  = function_exists('auth') && auth()->user()?->can('branches.list');
$isEmpresaNav = str_starts_with($currentUri, 'admin/empresas')
    || str_starts_with($currentUri, 'admin/enderecos-empresa');
?>
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="<?= base_url('admin/dashboard') ?>" class="brand-link">
            <span class="brand-text fw-light">SGE Painel</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                <!-- Dashboard -->
                <li class="nav-item">
                    <a href="<?= base_url('admin/dashboard') ?>" class="nav-link <?= $isDashboard ? 'active' : '' ?>">
                        <i class="nav-icon bi bi-speedometer"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                <!-- Controle de Acesso -->
                <?php if ($canSeeAccess): ?>
                <li class="nav-item <?= $isAccessOpen ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isAccessOpen ? 'active' : '' ?>">
                        <i class="nav-icon bi bi-shield-lock"></i>
                        <p>
                            Controle de Acesso
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if ($canListUsers): ?>
                        <li class="nav-item">
                            <a href="<?= site_url(route_to('admin.users.index')) ?>"
                                class="nav-link <?= $isUsers ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-people"></i>
                                <p>Usuários</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ($canListGroups): ?>
                        <li class="nav-item">
                            <a href="<?= site_url(route_to('admin.groups.index')) ?>"
                                class="nav-link <?= $isGroups ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-collection"></i>
                                <p>Grupos</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ($canListPerms): ?>
                        <li class="nav-item">
                            <a href="<?= site_url(route_to('admin.permissions.index')) ?>"
                                class="nav-link <?= $isPermissions ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-key"></i>
                                <p>Permissões</p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($canCompanies || $canBranches): ?>
                <li class="nav-item <?= $isEmpresaNav ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $isEmpresaNav ? 'active' : '' ?>">
                        <i class="nav-icon bi bi-building"></i>
                        <p>
                            Empresa
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if ($canCompanies): ?>
                        <li class="nav-item">
                            <a href="<?= site_url(route_to('admin.empresas.index')) ?>"
                                class="nav-link <?= str_starts_with($currentUri, 'admin/empresas') ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Cadastro de Empresas</p>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if ($canBranches): ?>
                        <li class="nav-item">
                            <a href="<?= site_url(route_to('admin.enderecos.index')) ?>"
                                class="nav-link <?= str_starts_with($currentUri, 'admin/enderecos-empresa') ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Endereços e Filiais</p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <?php $clientesIndexUrl = route_to('admin.clientes.index'); ?>
                <?php if ($clientesIndexUrl !== false && function_exists('auth') && auth()->user()?->can('clientes.list')): ?>
                <li class="nav-item">
                    <a href="<?= site_url($clientesIndexUrl) ?>"
                        class="nav-link <?= str_starts_with($currentUri, 'admin/clientes') ? 'active' : '' ?>">
                        <i class="nav-icon bi bi-briefcase"></i>
                        <p>Clientes</p>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</aside>