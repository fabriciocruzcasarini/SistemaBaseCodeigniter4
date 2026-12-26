<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.users.index')) ?>">Usuários</a></li>
    <li class="breadcrumb-item active" aria-current="page">Editar</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];

$selectedGroups = old('username') !== null
    ? (array) old('groups', [])
    : $user->getGroups();

$selectedPermissions = old('username') !== null
    ? (array) old('permissions', [])
    : $user->getPermissions();

$selectedEmpresa = old('empresa_id') !== null
    ? (string) old('empresa_id')
    : ($user->empresa_id !== null ? (string) $user->empresa_id : '');

$isActive = old('active') !== null
    ? (bool) old('active')
    : $user->isActivated();

$isBanned = old('banned') !== null
    ? (bool) old('banned')
    : $user->isBanned();

$banReason = old('ban_reason') !== null
    ? (string) old('ban_reason')
    : (string) ($user->getBanMessage() ?? '');

$hasDirectPerms = ! empty($selectedPermissions);

$this->setVar('selectedPermissions', $selectedPermissions);
?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Editar Usuário: <?= esc($user->username) ?></h3>
    </div>

    <form action="<?= site_url(route_to('admin.users.update', $user->id)) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="card-body">
            <?php if (session('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= esc(session('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="username" class="form-label">Nome de Usuário</label>
                    <input type="text"
                           name="username"
                           id="username"
                           class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('username', $user->username), 'attr') ?>"
                           required>
                    <?php if (isset($errors['username'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['username']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email"
                           name="email"
                           id="email"
                           class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           value="<?= esc(old('email', $user->email), 'attr') ?>"
                           required>
                    <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label">
                        Nova Senha <small class="text-muted">(deixe em branco para manter a atual)</small>
                    </label>
                    <input type="password"
                           name="password"
                           id="password"
                           class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                           autocomplete="new-password">
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="password_confirm" class="form-label">Confirmar Nova Senha</label>
                    <input type="password"
                           name="password_confirm"
                           id="password_confirm"
                           class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                           autocomplete="new-password">
                    <?php if (isset($errors['password_confirm'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['password_confirm']) ?></div>
                    <?php endif; ?>
                </div>

                <?php if (! empty($isGlobalAdmin)): ?>
                    <div class="col-md-6">
                        <label for="empresa_id" class="form-label">Empresa Vinculada</label>
                        <select name="empresa_id"
                                id="empresa_id"
                                class="form-select <?= isset($errors['empresa_id']) ? 'is-invalid' : '' ?>">
                            <option value="">Sem vínculo (apenas Super Admin)</option>
                            <?php foreach ($empresas as $emp): ?>
                                <option value="<?= (int) $emp->id ?>" <?= $selectedEmpresa === (string) $emp->id ? 'selected' : '' ?>>
                                    <?= esc($emp->nome_fantasia) ?> (<?= esc($emp->getCnpjFormatado()) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['empresa_id'])): ?>
                            <div class="invalid-feedback"><?= esc($errors['empresa_id']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="col-md-6 d-flex flex-wrap align-items-center gap-4 pt-md-4">
                    <div class="form-check form-switch">
                        <input type="hidden" name="active" value="0">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               name="active"
                               id="active"
                               value="1"
                               <?= $isActive ? 'checked' : '' ?>>
                        <label class="form-check-label" for="active">Conta ativa</label>
                    </div>

                    <div class="form-check form-switch">
                        <input type="hidden" name="banned" value="0">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               name="banned"
                               id="banned"
                               value="1"
                               <?= $isBanned ? 'checked' : '' ?>>
                        <label class="form-check-label text-danger" for="banned">Conta banida</label>
                    </div>
                </div>

                <div class="col-12 <?= $isBanned ? '' : 'd-none' ?>" id="banReasonWrapper">
                    <label for="ban_reason" class="form-label">Motivo do Banimento</label>
                    <input type="text"
                           name="ban_reason"
                           id="ban_reason"
                           class="form-control"
                           value="<?= esc($banReason, 'attr') ?>"
                           placeholder="Ex: Conta suspensa pela administração.">
                </div>
            </div>

            <hr>

            <h5 class="mb-3">Grupos</h5>
            <div class="row g-2 mb-4">
                <?php foreach ($groups as $groupKey => $group): ?>
                    <div class="col-md-4 col-lg-3">
                        <div class="form-check border rounded p-2 ps-5 h-100">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="groups[]"
                                   value="<?= esc($groupKey, 'attr') ?>"
                                   id="grp_<?= esc($groupKey, 'attr') ?>"
                                   <?= in_array($groupKey, $selectedGroups, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="grp_<?= esc($groupKey, 'attr') ?>">
                                <span class="fw-semibold d-block"><?= esc($group['title']) ?></span>
                                <small class="text-muted"><?= esc($group['description']) ?></small>
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="accordion" id="directPermissionsAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button <?= $hasDirectPerms ? '' : 'collapsed' ?>"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseDirectPerms"
                                aria-expanded="<?= $hasDirectPerms ? 'true' : 'false' ?>"
                                aria-controls="collapseDirectPerms">
                            Permissões Diretas (Opcional — somadas às permissões dos grupos)
                        </button>
                    </h2>
                    <div id="collapseDirectPerms"
                         class="accordion-collapse collapse <?= $hasDirectPerms ? 'show' : '' ?>"
                         data-bs-parent="#directPermissionsAccordion">
                        <div class="accordion-body">
                            <?= $this->include('Modules\AccessControl\Views\partials\_permissions_cards') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.users.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Atualizar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const bannedSwitch = document.getElementById('banned');
    const banReasonWrapper = document.getElementById('banReasonWrapper');

    if (bannedSwitch && banReasonWrapper) {
        bannedSwitch.addEventListener('change', () => {
            banReasonWrapper.classList.toggle('d-none', !bannedSwitch.checked);
        });
    }
});
</script>
<?= $this->endSection() ?>