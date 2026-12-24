<?php
$contato = $contato ?? null;
$errors  = session('errors') ?? [];

$val = static function (string $field, mixed $default = '') use ($contato): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($contato !== null && isset($contato->{$field})) {
        return (string) $contato->{$field};
    }

    return (string) $default;
};

$isPrincipal = old('is_principal') !== null
    ? (bool) old('is_principal')
    : ($contato !== null ? (bool) $contato->is_principal : false);

$recebeNotificacoes = old('recebe_notificacoes') !== null
    ? (bool) old('recebe_notificacoes')
    : ($contato !== null ? (bool) $contato->recebe_notificacoes : true);

$isAtivo = old('ativo') !== null
    ? (bool) old('ativo')
    : ($contato !== null ? (bool) $contato->ativo : true);

$avatarUrl = $contato?->getAvatarUrl();
?>

<?php if (! empty($errors)): ?>
<div class="alert alert-danger">
    <strong>Verifique os campos abaixo:</strong>
    <ul class="mb-0 mt-1">
        <?php foreach ($errors as $msg): ?>
        <li><?= esc($msg) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-6">
        <label for="nome" class="form-label">Nome Completo *</label>
        <input type="text" name="nome" id="nome" class="form-control <?= isset($errors['nome']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('nome'), 'attr') ?>" required>
        <?php if (isset($errors['nome'])): ?>
        <div class="invalid-feedback"><?= esc($errors['nome']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-6">
        <label for="tipo" class="form-label">Tipo de Contato *</label>
        <select name="tipo" id="tipo" class="form-select <?= isset($errors['tipo']) ? 'is-invalid' : '' ?>" required>
            <?php foreach ($tipoOptions as $key => $label): ?>
            <option value="<?= esc($key, 'attr') ?>" <?= $val('tipo', 'comercial') === $key ? 'selected' : '' ?>>
                <?= esc($label) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['tipo'])): ?>
        <div class="invalid-feedback"><?= esc($errors['tipo']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-6">
        <label for="cargo" class="form-label">Cargo</label>
        <input type="text" name="cargo" id="cargo"
            class="form-control <?= isset($errors['cargo']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('cargo'), 'attr') ?>" placeholder="Ex: Engenheiro Responsável, Diretor Financeiro">
    </div>

    <div class="col-md-6">
        <label for="departamento" class="form-label">Departamento</label>
        <input type="text" name="departamento" id="departamento"
            class="form-control <?= isset($errors['departamento']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('departamento'), 'attr') ?>" placeholder="Ex: Compras, Licitações, Obras">
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label">E-mail</label>
        <input type="email" name="email" id="email"
            class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('email'), 'attr') ?>">
        <?php if (isset($errors['email'])): ?>
        <div class="invalid-feedback"><?= esc($errors['email']) ?></div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <label for="telefone" class="form-label">Telefone Fixo</label>
        <input type="text" name="telefone" id="telefone"
            class="form-control <?= isset($errors['telefone']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('telefone'), 'attr') ?>" placeholder="(35) 3421-0000">
    </div>

    <div class="col-md-2">
        <label for="ramal" class="form-label">Ramal</label>
        <input type="text" name="ramal" id="ramal"
            class="form-control <?= isset($errors['ramal']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('ramal'), 'attr') ?>" placeholder="Ex: 204">
    </div>

    <div class="col-md-6">
        <label for="celular" class="form-label">Celular</label>
        <input type="text" name="celular" id="celular"
            class="form-control <?= isset($errors['celular']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('celular'), 'attr') ?>" placeholder="(35) 99999-0000">
    </div>

    <div class="col-md-6">
        <label for="whatsapp" class="form-label">WhatsApp</label>
        <input type="text" name="whatsapp" id="whatsapp"
            class="form-control <?= isset($errors['whatsapp']) ? 'is-invalid' : '' ?>"
            value="<?= esc($val('whatsapp'), 'attr') ?>" placeholder="(35) 99999-0000">
    </div>

    <div class="col-12">
        <hr class="my-1">
    </div>

    <div class="col-md-6">
        <label for="avatar" class="form-label">Avatar / Foto do Contato</label>
        <input type="file" name="avatar" id="avatar"
            class="form-control <?= isset($errors['avatar']) ? 'is-invalid' : '' ?>"
            accept="image/png,image/jpeg,image/webp">
        <div class="form-text">PNG, JPG ou WEBP (máx. 2 MB).</div>
        <?php if (isset($errors['avatar'])): ?>
        <div class="invalid-feedback"><?= esc($errors['avatar']) ?></div>
        <?php endif; ?>

        <?php if ($avatarUrl !== null): ?>
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="remove_avatar" id="remove_avatar" value="1">
            <label class="form-check-label small text-danger" for="remove_avatar">
                Remover avatar atual
            </label>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-md-6 d-flex align-items-center">
        <?php if ($avatarUrl !== null): ?>
        <img src="<?= esc($avatarUrl, 'attr') ?>" alt="<?= esc($contato->nome, 'attr') ?>" class="rounded-circle border"
            style="width: 72px; height: 72px; object-fit: cover;">
        <?php else: ?>
        <div class="rounded-circle bg-body-secondary text-muted d-flex align-items-center justify-content-center"
            style="width: 72px; height: 72px;">
            <i class="bi bi-person fs-2"></i>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-12">
        <hr class="my-1">
    </div>

    <div class="col-md-4">
        <div class="form-check form-switch">
            <input type="hidden" name="is_principal" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="is_principal" id="is_principal"
                value="1" <?= $isPrincipal ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_principal">Contato Principal</label>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-check form-switch">
            <input type="hidden" name="recebe_notificacoes" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="recebe_notificacoes"
                id="recebe_notificacoes" value="1" <?= $recebeNotificacoes ? 'checked' : '' ?>>
            <label class="form-check-label" for="recebe_notificacoes">Recebe Notificações</label>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-check form-switch">
            <input type="hidden" name="ativo" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="ativo" id="ativo" value="1"
                <?= $isAtivo ? 'checked' : '' ?>>
            <label class="form-check-label" for="ativo">Contato Ativo</label>
        </div>
    </div>

    <div class="col-12">
        <label for="observacoes" class="form-label">Observações</label>
        <textarea name="observacoes" id="observacoes" rows="3"
            class="form-control <?= isset($errors['observacoes']) ? 'is-invalid' : '' ?>"><?= esc($val('observacoes')) ?></textarea>
    </div>
</div>