<?= $this->extend('layouts/admin') ?>

<?= $this->section('breadcrumb') ?>
<ol class="breadcrumb float-sm-end">
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Admin</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url(route_to('admin.users.index')) ?>">Usuários</a></li>
    <li class="breadcrumb-item active" aria-current="page">Novo</li>
</ol>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$errors          = session('errors') ?? [];
$oldGroups       = (array) old('groups', []);
$oldPermissions  = (array) old('permissions', []);
$selectedEmpresa = (string) old('empresa_id', '');
?>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title mb-0">Novo Usuário</h3>
    </div>

    <form action="<?= site_url(route_to('admin.users.create')) ?>" method="post">
        <?= csrf_field() ?>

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
                    <input type="text" name="username" id="username"
                        class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                        value="<?= esc(old('username', ''), 'attr') ?>" required>
                    <?php if (isset($errors['username'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['username']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" name="email" id="email"
                        class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                        value="<?= esc(old('email', ''), 'attr') ?>" required>
                    <?php if (isset($errors['email'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label">Senha</label>
                    <input type="password" name="password" id="password"
                        class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                        autocomplete="new-password" required>
                    <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="password_confirm" class="form-label">Confirmar Senha</label>
                    <input type="password" name="password_confirm" id="password_confirm"
                        class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                        autocomplete="new-password" required>
                    <?php if (isset($errors['password_confirm'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['password_confirm']) ?></div>
                    <?php endif; ?>
                </div>

                <?php if (! empty($isGlobalAdmin)): ?>
                <div class="col-md-6">
                    <label for="empresa_id" class="form-label">Empresa Vinculada</label>
                    <select name="empresa_id" id="empresa_id"
                        class="form-select <?= isset($errors['empresa_id']) ? 'is-invalid' : '' ?>">
                        <option value="">Sem vínculo (apenas Super Admin)</option>
                        <?php foreach ($empresas as $emp): ?>
                        <option value="<?= (int) $emp->id ?>"
                            <?= $selectedEmpresa === (string) $emp->id ? 'selected' : '' ?>>
                            <?= esc($emp->nome_fantasia) ?> (<?= esc($emp->getCnpjFormatado()) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['empresa_id'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['empresa_id']) ?></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="col-md-6 d-flex align-items-center pt-md-4">
                    <div class="form-check form-switch">
                        <input type="hidden" name="active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="active" id="active"
                            value="1" <?= old('active', '1') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="active">Conta ativa (permite login imediato)</label>
                    </div>
                </div>
            </div>

            <hr>

            <h5 class="mb-3">Grupos</h5>
            <div class="row g-2 mb-4">
                <?php foreach ($groups as $groupKey => $group): ?>
                <div class="col-md-4 col-lg-3">
                    <div class="form-check border rounded p-2 ps-5 h-100">
                        <input class="form-check-input" type="checkbox" name="groups[]"
                            value="<?= esc($groupKey, 'attr') ?>" id="grp_<?= esc($groupKey, 'attr') ?>"
                            <?= in_array($groupKey, $oldGroups, true) ? 'checked' : '' ?>>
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
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                            data-bs-target="#collapseDirectPerms" aria-expanded="false"
                            aria-controls="collapseDirectPerms">
                            Permissões Diretas (Opcional — somadas às permissões dos grupos)
                        </button>
                    </h2>
                    <div id="collapseDirectPerms" class="accordion-collapse collapse"
                        data-bs-parent="#directPermissionsAccordion">
                        <div class="accordion-body">
                            <div class="row g-3">
                                <?php foreach ($groupedPermissions as $resource => $perms): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="card h-100 border">
                                        <div class="card-header py-2 bg-body-tertiary fw-semibold text-uppercase small">
                                            <?= esc($resource) ?>
                                        </div>
                                        <div class="card-body py-2">
                                            <?php foreach ($perms as $permKey => $permDesc): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissions[]"
                                                    value="<?= esc($permKey, 'attr') ?>"
                                                    id="perm_<?= esc(str_replace('.', '_', $permKey), 'attr') ?>"
                                                    <?= in_array($permKey, $oldPermissions, true) ? 'checked' : '' ?>>
                                                <label class="form-check-label"
                                                    for="perm_<?= esc(str_replace('.', '_', $permKey), 'attr') ?>">
                                                    <code><?= esc($permKey) ?></code>
                                                    <small class="d-block text-muted"><?= esc($permDesc) ?></small>
                                                </label>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= site_url(route_to('admin.users.index')) ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Salvar
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>