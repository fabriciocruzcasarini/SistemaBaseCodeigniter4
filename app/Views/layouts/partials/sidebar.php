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

$manutencaoChamadosUrl = route_to('admin.manutencao.chamados.index');
$manutencaoMaquinasUrl = route_to('admin.manutencao.maquinas.index');$manutencaoPecasUrl    = route_to('admin.manutencao.pecas.index');
$manutencaoSaldosUrl   = route_to('admin.manutencao.estoque.saldos');$manutencaoKardexUrl   = route_to('admin.manutencao.estoque.movimentacoes');

$podeVerChamados =$manutencaoChamadosUrl !== false && function_exists('auth') && auth()->user()?->can('chamados.list');
$podeVerMaquinas =$manutencaoMaquinasUrl !== false && function_exists('auth') && auth()->user()?->can('maquinas.list');
$podeVerPecas    =$manutencaoPecasUrl !== false && function_exists('auth') && auth()->user()?->can('pecas.list');
$podeVerEstoque  =$manutencaoSaldosUrl !== false && function_exists('auth') && auth()->user()?->can('estoque.list');

$manutencaoAtivo = str_starts_with($currentUri, 'admin/manutencao');

$comercialClientesUrl   = route_to('admin.clientes.index');
$comercialProdutosUrl   = route_to('admin.produtos.index');
$comercialOrcamentosUrl = route_to('admin.orcamentos.index');

$podeVerClientes   = $comercialClientesUrl !== false && function_exists('auth') && auth()->user()?->can('clientes.list');
$podeVerProdutos   = $comercialProdutosUrl !== false && function_exists('auth') && auth()->user()?->can('produtos.list');
$podeVerOrcamentos = $comercialOrcamentosUrl !== false && function_exists('auth') && auth()->user()?->can('orcamentos.list');

$comercialAtivo = str_starts_with($currentUri, 'admin/clientes')
    || str_starts_with($currentUri, 'admin/comercial');
?>
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="<?= base_url('admin/dashboard') ?>" class="brand-link">
            <span class="brand-text fw-light">SGE Painel</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="true">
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

                <?php if ($podeVerClientes || $podeVerProdutos || $podeVerOrcamentos): ?>
<li class="nav-item <?= $comercialAtivo ? 'menu-open' : '' ?>">
    <a href="#" class="nav-link <?= $comercialAtivo ? 'active' : '' ?>">
        <i class="nav-icon bi bi-shop"></i>
        <p>
            Comercial
            <i class="nav-arrow bi bi-chevron-right"></i>
        </p>
    </a>
    <ul class="nav nav-treeview">
        <?php if ($podeVerClientes): ?>
        <li class="nav-item">
            <a href="<?= site_url($comercialClientesUrl) ?>"
               class="nav-link <?= str_starts_with($currentUri, 'admin/clientes') ? 'active' : '' ?>">
                <i class="nav-icon bi bi-briefcase"></i>
                <p>Clientes</p>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($podeVerProdutos): ?>
        <li class="nav-item">
            <a href="<?= site_url($comercialProdutosUrl) ?>"
               class="nav-link <?= str_starts_with($currentUri, 'admin/comercial/produtos') ? 'active' : '' ?>">
                <i class="nav-icon bi bi-box-seam"></i>
                <p>Produtos e Serviços</p>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($podeVerOrcamentos): ?>
        <li class="nav-item">
            <a href="<?= site_url($comercialOrcamentosUrl) ?>"
               class="nav-link <?= str_starts_with($currentUri, 'admin/comercial/orcamentos') ? 'active' : '' ?>">
                <i class="nav-icon bi bi-receipt"></i>
                <p>Orçamentos</p>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</li>
<?php endif; ?>

                <!-- Menu de Manutenção -->
                 <?php if ($podeVerChamados || $podeVerMaquinas || $podeVerPecas || $podeVerEstoque): ?>
<li class="nav-item <?= $manutencaoAtivo ? 'menu-open' : '' ?>">
    <a href="#" class="nav-link <?= $manutencaoAtivo ? 'active' : '' ?>">
        <i class="nav-icon bi bi-wrench-adjustable-circle"></i>
        <p>
            Manutenção
            <i class="nav-arrow bi bi-chevron-right"></i>
        </p>
    </a>
    <ul class="nav nav-treeview">

	<?php $manutencaoPainelUrl = route_to('admin.manutencao.painel'); ?>
<?php if ($manutencaoPainelUrl !== false && function_exists('auth') && auth()->user()?->can('chamados.list')): ?>
<li class="nav-item">
    <a href="<?= site_url($manutencaoPainelUrl) ?>"
        class="nav-link <?= str_starts_with($currentUri, 'admin/manutencao/painel') ? 'active' : '' ?>">
        <i class="nav-icon bi bi-speedometer2"></i>
        <p>Painel / Indicadores</p>
    </a>
</li>
<?php endif; ?>

        <?php if ($podeVerChamados): ?>
        <li class="nav-item">
            <a href="<?= site_url($manutencaoChamadosUrl) ?>"
                class="nav-link <?= str_starts_with($currentUri, 'admin/manutencao/chamados') ? 'active' : '' ?>">
                <i class="nav-icon bi bi-clipboard2-pulse"></i>
                <p>Chamados (OS)</p>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($podeVerMaquinas): ?>
        <li class="nav-item">
            <a href="<?= site_url($manutencaoMaquinasUrl) ?>"
                class="nav-link <?= str_starts_with($currentUri, 'admin/manutencao/maquinas') ? 'active' : '' ?>">
                <i class="nav-icon bi bi-gear-wide-connected"></i>
                <p>Máquinas</p>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($podeVerPecas): ?>
        <li class="nav-item">
            <a href="<?= site_url($manutencaoPecasUrl) ?>"
                class="nav-link <?= str_starts_with($currentUri, 'admin/manutencao/pecas') ? 'active' : '' ?>">
                <i class="nav-icon bi bi-box-seam"></i>
                <p>Catálogo de Peças</p>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($podeVerEstoque): ?>
        <li class="nav-item">
            <a href="<?= site_url($manutencaoSaldosUrl) ?>"
                class="nav-link <?= $currentUri === 'admin/manutencao/estoque' ? 'active' : '' ?>">
                <i class="nav-icon bi bi-boxes"></i>
                <p>Estoque por Unidade</p>
            </a>
        </li>
        <?php if ($manutencaoKardexUrl !== false): ?>
        <li class="nav-item">
            <a href="<?= site_url($manutencaoKardexUrl) ?>"
                class="nav-link <?= str_starts_with($currentUri, 'admin/manutencao/estoque/movimentacoes') ? 'active' : '' ?>">
                <i class="nav-icon bi bi-arrow-left-right"></i>
                <p>Movimentações (Kardex)</p>
            </a>
        </li>
        <?php endif; ?>
        <?php endif; ?>
    </ul>
</li>
<?php endif; ?>
            </ul>
        </nav>
    </div>
</aside>
