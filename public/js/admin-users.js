(function () {
    const chamber = document.querySelector('.admin-users-chamber');
    const refreshBtn = document.getElementById('admin-users-refresh');
    const statTotal = document.getElementById('users-stat-total');
    const statActive = document.getElementById('users-stat-active');
    const statBlocked = document.getElementById('users-stat-blocked');
    const flashEl = document.getElementById('admin-users-flash');
    const errorEl = document.getElementById('admin-users-error');
    const loadingEl = document.getElementById('admin-users-loading');
    const emptyEl = document.getElementById('admin-users-empty');
    const tableWrap = document.getElementById('admin-users-table-wrap');
    const tbody = document.getElementById('admin-users-tbody');
    const liveEl = document.getElementById('admin-users-live');

    const deleteDialog = document.getElementById('delete-user-dialog');
    const deleteDesc = document.getElementById('delete-user-dialog-desc');
    const deleteCancelBtn = document.getElementById('delete-user-cancel');
    const deleteConfirmBtn = document.getElementById('delete-user-confirm');

    if (!chamber || !tbody || !tableWrap || !loadingEl || !emptyEl) {
        return;
    }

    let users = [];
    let currentUserId = Number.parseInt(chamber.getAttribute('data-current-user-id') || '', 10) || null;
    let pendingDeleteUser = null;
    let lastDeleteTrigger = null;
    let isLoading = false;
    let isDeleting = false;

    function tr(key, params = {}, fallback = null) {
        if (window.HexTavernI18n && typeof window.HexTavernI18n.t === 'function') {
            return window.HexTavernI18n.t(key, params, chamber, fallback);
        }

        return fallback !== null ? fallback : key;
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function resolveSafeRedirectUrl(rawUrl, fallback = '/login') {
        if (typeof rawUrl === 'string') {
            const trimmed = rawUrl.trim();
            if (trimmed.startsWith('/') && !trimmed.startsWith('//') && !trimmed.startsWith('/\\')) {
                return trimmed;
            }
        }

        return fallback;
    }

    function handleRevokedSession(response, data) {
        if (response.status === 401 || (data && data.session_revoked === true)) {
            window.location.assign(resolveSafeRedirectUrl(data ? data.redirect_url : null, '/login'));
            return true;
        }

        return false;
    }

    function announce(message) {
        if (liveEl) {
            liveEl.textContent = message;
        }
    }

    function setBanner(element, message) {
        if (!element) {
            return;
        }

        if (message && message.trim() !== '') {
            element.textContent = message;
            element.hidden = false;
            return;
        }

        element.textContent = '';
        element.hidden = true;
    }

    function showFlash(message) {
        setBanner(errorEl, '');
        setBanner(flashEl, message);
        announce(message);
    }

    function showError(message) {
        setBanner(flashEl, '');
        setBanner(errorEl, message);
        announce(message);
    }

    function updateStats() {
        const total = users.length;
        const blocked = users.filter((u) => Boolean(u.is_blocked)).length;
        const active = total - blocked;

        if (statTotal) {
            statTotal.textContent = String(total);
        }
        if (statActive) {
            statActive.textContent = String(active);
        }
        if (statBlocked) {
            statBlocked.textContent = String(blocked);
        }
    }

    function setRowButtonsDisabled(row, disabled) {
        if (!row) {
            return;
        }

        row.querySelectorAll('button.user-action-btn').forEach((btn) => {
            btn.disabled = disabled;
        });
    }

    function createCell(labelText, className) {
        const td = document.createElement('td');
        td.setAttribute('data-label', labelText);
        if (className) {
            td.className = className;
        }
        return td;
    }

    function buildUserRow(user) {
        const isSelf = currentUserId !== null && Number(user.id) === currentUserId;
        const isBlocked = Boolean(user.is_blocked);
        const isAdminRole = user.role === 'admin';

        const trEl = document.createElement('tr');
        trEl.setAttribute('data-user-id', String(user.id));
        if (isBlocked) {
            trEl.classList.add('is-suspended');
        }

        const userTd = createCell(tr('col_user', {}, 'User'));
        const nameWrap = document.createElement('div');
        nameWrap.className = 'user-name-cell';
        const usernameEl = document.createElement('span');
        usernameEl.className = 'user-username';
        usernameEl.textContent = user.username || tr('unknown_user', {}, 'Unknown');
        nameWrap.appendChild(usernameEl);
        if (isSelf) {
            const youBadge = document.createElement('span');
            youBadge.className = 'user-you-badge';
            youBadge.textContent = tr('you_badge', {}, 'You');
            nameWrap.appendChild(youBadge);
        }
        userTd.appendChild(nameWrap);

        const emailTd = createCell(tr('col_email', {}, 'Email'), 'user-email-cell');
        emailTd.textContent = user.email || '';

        const roleTd = createCell(tr('col_role', {}, 'Role'));
        const roleBadge = document.createElement('span');
        roleBadge.className = isAdminRole ? 'role-badge is-admin' : 'role-badge is-dm';
        roleBadge.textContent = isAdminRole ? tr('role_admin', {}, 'Admin') : tr('role_dm', {}, 'DM');
        roleTd.appendChild(roleBadge);

        const campaignsTd = createCell(tr('col_campaigns', {}, 'Campaigns'));
        campaignsTd.textContent = String(user.campaign_count ?? 0);

        const statusTd = createCell(tr('col_status', {}, 'Status'));
        const statusBadge = document.createElement('span');
        statusBadge.className = isBlocked ? 'status-badge is-blocked' : 'status-badge is-active';
        const statusIcon = document.createElement('i');
        statusIcon.className = isBlocked ? 'fa-solid fa-ban' : 'fa-solid fa-circle-check';
        statusIcon.setAttribute('aria-hidden', 'true');
        const statusText = document.createElement('span');
        statusText.textContent = isBlocked
            ? tr('status_suspended', {}, 'Suspended')
            : tr('status_active', {}, 'Active');
        statusBadge.append(statusIcon, statusText);
        statusTd.appendChild(statusBadge);

        const joinedTd = createCell(tr('col_joined', {}, 'Joined'));
        joinedTd.textContent = user.created_at || '';

        const actionsTd = createCell(tr('col_actions', {}, 'Actions'), 'user-actions-cell');
        const actionsGroup = document.createElement('div');
        actionsGroup.className = 'user-actions-group';

        const blockBtn = document.createElement('button');
        blockBtn.type = 'button';
        blockBtn.className = isBlocked ? 'user-action-btn is-activate' : 'user-action-btn is-suspend';
        const blockIcon = document.createElement('i');
        blockIcon.className = isBlocked ? 'fa-solid fa-unlock' : 'fa-solid fa-ban';
        blockIcon.setAttribute('aria-hidden', 'true');
        const blockLabel = document.createElement('span');
        blockLabel.textContent = isBlocked
            ? tr('action_reactivate', {}, 'Reactivate')
            : tr('action_suspend', {}, 'Suspend');
        blockBtn.append(blockIcon, blockLabel);
        if (isSelf) {
            blockBtn.disabled = true;
            blockBtn.title = tr('self_modify_title', {}, 'You cannot modify your own account.');
        } else {
            blockBtn.addEventListener('click', () => {
                toggleUserBlock(user, trEl);
            });
        }

        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'user-action-btn is-delete';
        const deleteIcon = document.createElement('i');
        deleteIcon.className = 'fa-regular fa-trash-can';
        deleteIcon.setAttribute('aria-hidden', 'true');
        const deleteLabel = document.createElement('span');
        deleteLabel.textContent = tr('action_delete', {}, 'Delete');
        deleteBtn.append(deleteIcon, deleteLabel);
        if (isSelf) {
            deleteBtn.disabled = true;
            deleteBtn.title = tr('self_modify_title', {}, 'You cannot modify your own account.');
        } else {
            deleteBtn.addEventListener('click', () => {
                openDeleteDialog(user, deleteBtn);
            });
        }

        actionsGroup.append(blockBtn, deleteBtn);
        actionsTd.appendChild(actionsGroup);

        trEl.append(userTd, emailTd, roleTd, campaignsTd, statusTd, joinedTd, actionsTd);
        return trEl;
    }

    function renderUsers() {
        updateStats();

        const hasUsers = users.length > 0;
        const fragment = document.createDocumentFragment();
        users.forEach((user) => {
            fragment.appendChild(buildUserRow(user));
        });

        tbody.replaceChildren(fragment);
        tableWrap.hidden = !hasUsers;
        emptyEl.hidden = hasUsers;
    }

    async function loadUsers() {
        if (isLoading) {
            return;
        }

        isLoading = true;
        if (refreshBtn) {
            refreshBtn.disabled = true;
        }

        loadingEl.hidden = false;
        tableWrap.hidden = true;
        emptyEl.hidden = true;
        setBanner(errorEl, '');

        try {
            const response = await fetch('/api/users', {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            let data = null;
            try {
                data = await response.json();
            } catch (parseError) {
                data = null;
            }

            if (handleRevokedSession(response, data)) {
                return;
            }

            if (!response.ok || !data || data.ok !== true || !Array.isArray(data.users)) {
                const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                    ? data.error
                    : tr('load_error', {}, 'Could not load user accounts.');
                showError(errMsg);
                return;
            }

            if (Number.isInteger(data.current_user_id)) {
                currentUserId = data.current_user_id;
            }

            users = data.users;
            renderUsers();
        } catch (networkError) {
            showError(tr('load_network_error', {}, 'Network error while loading user accounts.'));
        } finally {
            isLoading = false;
            loadingEl.hidden = true;
            if (refreshBtn) {
                refreshBtn.disabled = false;
            }
        }
    }

    async function toggleUserBlock(user, rowEl) {
        const nextBlocked = !Boolean(user.is_blocked);
        setRowButtonsDisabled(rowEl, true);

        try {
            const response = await fetch(`/api/users/${encodeURIComponent(String(user.id))}/block`, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': getCsrfToken(),
                },
                body: JSON.stringify({ is_blocked: nextBlocked }),
            });

            let data = null;
            try {
                data = await response.json();
            } catch (parseError) {
                data = null;
            }

            if (handleRevokedSession(response, data)) {
                return;
            }

            if (!response.ok || !data || data.ok !== true || !data.user) {
                const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                    ? data.error
                    : tr('update_error', {}, 'Could not update account status.');
                showError(errMsg);
                setRowButtonsDisabled(rowEl, false);
                return;
            }

            users = users.map((item) => (Number(item.id) === Number(data.user.id) ? data.user : item));
            renderUsers();
            showFlash(data.message || tr('status_updated', {}, 'Account status updated.'));
        } catch (networkError) {
            showError(tr('update_network_error', {}, 'Network error while updating account status.'));
            setRowButtonsDisabled(rowEl, false);
        }
    }

    function openDeleteDialog(user, triggerBtn) {
        if (!deleteDialog || !deleteDesc) {
            return;
        }

        pendingDeleteUser = user;
        lastDeleteTrigger = triggerBtn;
        deleteDesc.textContent = tr(
            'delete_confirm_desc',
            { username: user.username || '', email: user.email || '' },
            `Are you sure you want to permanently delete "${user.username}" (${user.email})?`,
        );

        if (!deleteDialog.open) {
            deleteDialog.showModal();
        }
    }

    function closeDeleteDialog() {
        if (deleteDialog && deleteDialog.open) {
            deleteDialog.close();
        }
    }

    async function confirmDeleteUser() {
        if (!pendingDeleteUser || isDeleting) {
            return;
        }

        const targetUser = pendingDeleteUser;
        isDeleting = true;
        if (deleteConfirmBtn) {
            deleteConfirmBtn.disabled = true;
        }
        if (deleteCancelBtn) {
            deleteCancelBtn.disabled = true;
        }

        try {
            const response = await fetch(`/api/users/${encodeURIComponent(String(targetUser.id))}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': getCsrfToken(),
                },
            });

            if (response.status === 204 || response.ok) {
                users = users.filter((item) => Number(item.id) !== Number(targetUser.id));
                renderUsers();
                closeDeleteDialog();
                showFlash(tr(
                    'deleted_flash',
                    { username: targetUser.username || '' },
                    `Account "${targetUser.username}" has been deleted.`,
                ));
                return;
            }

            let data = null;
            try {
                data = await response.json();
            } catch (parseError) {
                data = null;
            }

            if (handleRevokedSession(response, data)) {
                return;
            }

            const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                ? data.error
                : tr('delete_error', {}, 'Could not delete user account.');
            closeDeleteDialog();
            showError(errMsg);
        } catch (networkError) {
            closeDeleteDialog();
            showError(tr('delete_network_error', {}, 'Network error while deleting user account.'));
        } finally {
            isDeleting = false;
            if (deleteConfirmBtn) {
                deleteConfirmBtn.disabled = false;
            }
            if (deleteCancelBtn) {
                deleteCancelBtn.disabled = false;
            }
        }
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', () => {
            setBanner(flashEl, '');
            loadUsers();
        });
    }

    if (deleteCancelBtn) {
        deleteCancelBtn.addEventListener('click', () => {
            if (!isDeleting) {
                closeDeleteDialog();
            }
        });
    }

    if (deleteConfirmBtn) {
        deleteConfirmBtn.addEventListener('click', confirmDeleteUser);
    }

    if (deleteDialog) {
        deleteDialog.addEventListener('cancel', (event) => {
            if (isDeleting) {
                event.preventDefault();
            }
        });

        deleteDialog.addEventListener('click', (event) => {
            if (!isDeleting && event.target === deleteDialog) {
                closeDeleteDialog();
            }
        });

        deleteDialog.addEventListener('close', () => {
            pendingDeleteUser = null;
            if (lastDeleteTrigger && lastDeleteTrigger.isConnected) {
                lastDeleteTrigger.focus();
            }
            lastDeleteTrigger = null;
        });
    }

    loadUsers();
})();
