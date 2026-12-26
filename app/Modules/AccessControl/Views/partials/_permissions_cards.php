<?php
/**
 * Partial reutilizável para seleção de permissões agrupadas por recurso.
 *
 * Variáveis esperadas:
 * @var array<string, array<string, string>> $groupedPermissions
 * @var list<string>                         $selectedPermissions
 * @var bool|null                            $showGlobalActions
 */
$selectedPermissions = $selectedPermissions ?? [];
$showGlobalActions   = $showGlobalActions ?? true;
?>

<?php if (empty($groupedPermissions)): ?>
    <div class="alert alert-light border text-muted mb-0">
        Nenhuma permissão cadastrada no sistema.
    </div>
<?php else: ?>
    <div data-permissions-grid>
        <?php if ($showGlobalActions): ?>
            <div class="d-flex justify-content-end gap-2 mb-3">
                <button type="button"
                        class="btn btn-outline-primary btn-sm"
                        data-action="select-all">
                    <i class="bi bi-check2-all me-1"></i> Marcar todas
                </button>
                <button type="button"
                        class="btn btn-outline-secondary btn-sm"
                        data-action="clear-all">
                    <i class="bi bi-x-lg me-1"></i> Limpar todas
                </button>
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <?php foreach ($groupedPermissions as $resource => $perms): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border" data-permission-card>
                        <div class="card-header py-2 bg-body-tertiary d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 text-truncate">
                                <span class="fw-semibold text-uppercase small text-truncate">
                                    <?= esc($resource) ?>
                                </span>
                                <span class="badge text-bg-secondary js-perm-counter">
                                    0/<?= count($perms) ?>
                                </span>
                            </div>

                            <button type="button"
                                    class="btn btn-outline-primary btn-sm py-0 px-2 flex-shrink-0 js-toggle-card-perms"
                                    data-all-selected="0"
                                    aria-label="Selecionar ou desmarcar todas as permissões de <?= esc($resource, 'attr') ?>">
                                <i class="bi bi-check2-all me-1"></i><span>Todas</span>
                            </button>
                        </div>

                        <div class="card-body py-2">
                            <?php foreach ($perms as $permKey => $permDesc): ?>
                                <?php
                                $inputId   = 'perm_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $permKey);
                                $isChecked = in_array($permKey, $selectedPermissions, true)
                                    || in_array($resource . '.*', $selectedPermissions, true)
                                    || in_array('*', $selectedPermissions, true);
                                ?>
                                <div class="form-check">
                                    <input class="form-check-input js-perm-checkbox"
                                           type="checkbox"
                                           name="permissions[]"
                                           value="<?= esc($permKey, 'attr') ?>"
                                           id="<?= esc($inputId, 'attr') ?>"
                                           <?= $isChecked ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="<?= esc($inputId, 'attr') ?>">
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

    <?= $this->section('scripts') ?>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const syncCardState = (card) => {
            const checkboxes = card.querySelectorAll('.js-perm-checkbox');
            const total = checkboxes.length;
            let checked = 0;

            checkboxes.forEach((cb) => {
                if (cb.checked) checked++;
            });

            const counter = card.querySelector('.js-perm-counter');
            if (counter) {
                counter.textContent = `${checked}/${total}`;
                counter.classList.remove('text-bg-secondary', 'text-bg-info', 'text-bg-primary');

                if (total > 0 && checked === total) {
                    counter.classList.add('text-bg-primary');
                } else if (checked > 0) {
                    counter.classList.add('text-bg-info');
                } else {
                    counter.classList.add('text-bg-secondary');
                }
            }

            const btn = card.querySelector('.js-toggle-card-perms');
            if (btn) {
                const allSelected = total > 0 && checked === total;
                btn.dataset.allSelected = allSelected ? '1' : '0';
                btn.classList.toggle('btn-outline-primary', !allSelected);
                btn.classList.toggle('btn-outline-secondary', allSelected);

                const icon = btn.querySelector('i');
                const label = btn.querySelector('span');

                if (icon) {
                    icon.className = allSelected ? 'bi bi-x-lg me-1' : 'bi bi-check2-all me-1';
                }
                if (label) {
                    label.textContent = allSelected ? 'Limpar' : 'Todas';
                }
            }
        };

        document.querySelectorAll('[data-permissions-grid]').forEach((grid) => {
            if (grid.dataset.initialized === '1') {
                return;
            }
            grid.dataset.initialized = '1';

            const cards = grid.querySelectorAll('[data-permission-card]');
            cards.forEach(syncCardState);

            grid.addEventListener('click', (event) => {
                const cardBtn = event.target.closest('.js-toggle-card-perms');
                if (cardBtn) {
                    const card = cardBtn.closest('[data-permission-card]');
                    if (!card) return;

                    const shouldCheck = cardBtn.dataset.allSelected !== '1';
                    card.querySelectorAll('.js-perm-checkbox').forEach((cb) => {
                        cb.checked = shouldCheck;
                    });
                    syncCardState(card);
                    return;
                }

                const globalBtn = event.target.closest('[data-action="select-all"], [data-action="clear-all"]');
                if (globalBtn) {
                    const shouldCheck = globalBtn.dataset.action === 'select-all';
                    cards.forEach((card) => {
                        card.querySelectorAll('.js-perm-checkbox').forEach((cb) => {
                            cb.checked = shouldCheck;
                        });
                        syncCardState(card);
                    });
                }
            });

            grid.addEventListener('change', (event) => {
                const checkbox = event.target.closest('.js-perm-checkbox');
                if (!checkbox) return;

                const card = checkbox.closest('[data-permission-card]');
                if (card) {
                    syncCardState(card);
                }
            });
        });
    });
    </script>
    <?= $this->endSection() ?>
<?php endif; ?>