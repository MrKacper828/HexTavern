<?php
$stylesheets = ['/css/admin_users.css'];
$scripts = ['/js/admin-users.js'];

ob_start();
?>
<nav class="portal-nav" aria-label="Main navigation">
    <a href="/campaigns" class="portal-link">
        <span class="link-primary">Campaigns</span>
        <span class="link-secondary">List</span>
    </a>
    <a href="/admin/users" class="portal-link active" aria-current="page">
        <span class="link-primary">Users</span>
        <span class="link-secondary">Admin</span>
    </a>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="admin-users-chamber" data-current-user-id="<?= htmlspecialchars((string) ($currentUserId ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <div class="admin-users-shell">
        <header class="admin-users-header">
            <div class="admin-users-heading">
                <span class="admin-users-eyebrow">Administrator Console</span>
                <h1 class="admin-users-title">User Management</h1>
                <p class="admin-users-subtitle">Review registered accounts, suspend access, or remove unused profiles.</p>
            </div>

            <button type="button" id="admin-users-refresh" class="admin-refresh-btn">
                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                <span>Refresh</span>
            </button>
        </header>

        <section class="admin-stats-grid" aria-label="Account summary">
            <div class="admin-stat-card">
                <span class="admin-stat-label">Total Accounts</span>
                <strong id="users-stat-total" class="admin-stat-value">—</strong>
            </div>
            <div class="admin-stat-card is-active">
                <span class="admin-stat-label">Active</span>
                <strong id="users-stat-active" class="admin-stat-value">—</strong>
            </div>
            <div class="admin-stat-card is-blocked">
                <span class="admin-stat-label">Suspended</span>
                <strong id="users-stat-blocked" class="admin-stat-value">—</strong>
            </div>
        </section>

        <div id="admin-users-flash" class="admin-flash" role="status" hidden></div>
        <div id="admin-users-error" class="admin-error" role="alert" hidden></div>

        <section class="admin-table-panel" aria-labelledby="admin-users-table-heading">
            <h2 id="admin-users-table-heading" class="sr-only">Registered user accounts</h2>

            <div id="admin-users-loading" class="admin-state-box">
                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                <span>Loading user accounts...</span>
            </div>

            <div id="admin-users-empty" class="admin-state-box" hidden>
                <i class="fa-regular fa-user" aria-hidden="true"></i>
                <span>No registered accounts found.</span>
            </div>

            <div id="admin-users-table-wrap" class="admin-table-wrap" hidden>
                <table class="admin-users-table">
                    <thead>
                        <tr>
                            <th scope="col">User</th>
                            <th scope="col">Email</th>
                            <th scope="col">Role</th>
                            <th scope="col">Campaigns</th>
                            <th scope="col">Status</th>
                            <th scope="col">Joined</th>
                            <th scope="col" class="col-actions">Actions</th>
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
            <h2 id="delete-user-dialog-title" class="admin-dialog-title">Delete User Account</h2>
        </div>
        <div class="admin-dialog-body">
            <p id="delete-user-dialog-desc" class="admin-dialog-desc"></p>
            <p class="admin-dialog-note">This action cannot be undone. Accounts that own campaigns cannot be deleted and should be suspended instead.</p>
        </div>
        <div class="admin-dialog-actions">
            <button type="button" id="delete-user-cancel" class="admin-dialog-btn is-cancel">Cancel</button>
            <button type="button" id="delete-user-confirm" class="admin-dialog-btn is-confirm-delete">
                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                <span>Delete Account</span>
            </button>
        </div>
    </div>
</dialog>
