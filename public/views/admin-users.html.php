<?php
$stylesheets = ['/css/admin_users.css'];
$scripts = ['/js/admin-users.js'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$adminJsI18n = isset($jsI18n) && is_callable($jsI18n) ? (string) $jsI18n('js.admin_users') : '{}';

ob_start();
?>
<nav class="portal-nav" aria-label="<?= $escape($translate('nav.aria_main')) ?>">
    <a href="/campaigns" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.campaigns_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.campaigns_secondary')) ?></span>
    </a>
    <a href="/admin/users" class="portal-link active" aria-current="page">
        <span class="link-primary"><?= $escape($translate('nav.users_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.users_secondary')) ?></span>
    </a>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="admin-users-chamber" data-current-user-id="<?= $escape($currentUserId ?? '') ?>" data-i18n="<?= $escape($adminJsI18n) ?>">
    <div class="admin-users-shell">
        <header class="admin-users-header">
            <div class="admin-users-heading">
                <span class="admin-users-eyebrow"><?= $escape($translate('admin.eyebrow')) ?></span>
                <h1 class="admin-users-title"><?= $escape($translate('admin.heading')) ?></h1>
                <p class="admin-users-subtitle"><?= $escape($translate('admin.subtitle')) ?></p>
            </div>

            <button type="button" id="admin-users-refresh" class="admin-refresh-btn">
                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                <span><?= $escape($translate('admin.refresh_btn')) ?></span>
            </button>
        </header>

        <section class="admin-stats-grid" aria-label="<?= $escape($translate('admin.stats_aria')) ?>">
            <div class="admin-stat-card">
                <span class="admin-stat-label"><?= $escape($translate('admin.stat_total')) ?></span>
                <strong id="users-stat-total" class="admin-stat-value">—</strong>
            </div>
            <div class="admin-stat-card is-active">
                <span class="admin-stat-label"><?= $escape($translate('admin.stat_active')) ?></span>
                <strong id="users-stat-active" class="admin-stat-value">—</strong>
            </div>
            <div class="admin-stat-card is-blocked">
                <span class="admin-stat-label"><?= $escape($translate('admin.stat_blocked')) ?></span>
                <strong id="users-stat-blocked" class="admin-stat-value">—</strong>
            </div>
        </section>

        <div id="admin-users-flash" class="admin-flash" role="status" hidden></div>
        <div id="admin-users-error" class="admin-error" role="alert" hidden></div>

        <section class="admin-table-panel" aria-labelledby="admin-users-table-heading">
            <h2 id="admin-users-table-heading" class="sr-only"><?= $escape($translate('admin.table_heading_sr')) ?></h2>

            <div id="admin-users-loading" class="admin-state-box">
                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                <span><?= $escape($translate('admin.loading')) ?></span>
            </div>

            <div id="admin-users-empty" class="admin-state-box" hidden>
                <i class="fa-regular fa-user" aria-hidden="true"></i>
                <span><?= $escape($translate('admin.empty')) ?></span>
            </div>

            <div id="admin-users-table-wrap" class="admin-table-wrap" hidden>
                <table class="admin-users-table">
                    <thead>
                        <tr>
                            <th scope="col"><?= $escape($translate('admin.col_user')) ?></th>
                            <th scope="col"><?= $escape($translate('admin.col_email')) ?></th>
                            <th scope="col"><?= $escape($translate('admin.col_role')) ?></th>
                            <th scope="col"><?= $escape($translate('admin.col_campaigns')) ?></th>
                            <th scope="col"><?= $escape($translate('admin.col_status')) ?></th>
                            <th scope="col"><?= $escape($translate('admin.col_joined')) ?></th>
                            <th scope="col" class="col-actions"><?= $escape($translate('admin.col_actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody id="admin-users-tbody"></tbody>
                </table>
            </div>
        </section>

        <span id="admin-users-live" class="sr-only" aria-live="polite"></span>
    </div>
</main>

<dialog id="delete-user-dialog" class="admin-confirm-dialog" aria-labelledby="delete-user-dialog-title">
    <div class="admin-dialog-shell">
        <div class="admin-dialog-header">
            <h2 id="delete-user-dialog-title" class="admin-dialog-title"><?= $escape($translate('admin.delete_dialog_title')) ?></h2>
        </div>
        <div class="admin-dialog-body">
            <p id="delete-user-dialog-desc" class="admin-dialog-desc"></p>
            <p class="admin-dialog-note"><?= $escape($translate('admin.delete_dialog_note')) ?></p>
        </div>
        <div class="admin-dialog-actions">
            <button type="button" id="delete-user-cancel" class="admin-dialog-btn is-cancel"><?= $escape($translate('admin.delete_dialog_cancel')) ?></button>
            <button type="button" id="delete-user-confirm" class="admin-dialog-btn is-confirm-delete">
                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                <span><?= $escape($translate('admin.delete_dialog_confirm')) ?></span>
            </button>
        </div>
    </div>
</dialog>
