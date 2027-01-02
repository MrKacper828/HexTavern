(function () {
    const chambers = document.querySelector('.characters-chambers');
    const modal = document.getElementById('delete-character-modal');
    const modalCharacterName = document.getElementById('delete-modal-character-name');
    const modalError = document.getElementById('delete-modal-error');
    const cancelButton = document.querySelector('[data-modal-cancel]');
    const confirmButton = document.querySelector('[data-modal-confirm]');

    if (!chambers || !modal || !modalCharacterName || !cancelButton || !confirmButton) {
        return;
    }

    const campaignId = (chambers.getAttribute('data-campaign-id') || '').trim();
    const listHeading = document.getElementById('characters-list-heading');
    const charactersList = document.querySelector('.characters-list');
    const emptyState = document.getElementById('characters-empty');
    const feedback = document.getElementById('characters-feedback');
    const deleteTriggers = document.querySelectorAll('[data-delete-trigger]');

    const tr = (key, params = {}, fallback = null) => {
        if (window.HexTavernI18n && typeof window.HexTavernI18n.t === 'function') {
            return window.HexTavernI18n.t(key, params, chambers, fallback);
        }

        return fallback !== null ? fallback : key;
    };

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

    let pendingCard = null;
    let pendingCharacterId = null;
    let pendingCharacterName = '';
    let lastTriggerButton = null;
    let isDeleting = false;

    function setModalError(message) {
        if (!modalError) {
            return;
        }

        if (message && message.trim() !== '') {
            modalError.textContent = message;
            modalError.hidden = false;
            return;
        }

        modalError.textContent = '';
        modalError.hidden = true;
    }

    function setDeletingState(deleting) {
        isDeleting = deleting;
        confirmButton.disabled = deleting;
        cancelButton.disabled = deleting;
    }

    function updateCharacterCount() {
        const count = document.querySelectorAll('.characters-list .character-card').length;

        if (listHeading) {
            listHeading.textContent = tr('list_heading', { count }, `Character Scrolls (${count})`);
        }

        if (charactersList) {
            charactersList.hidden = count === 0;
        }

        if (emptyState) {
            emptyState.hidden = count > 0;
        }
    }

    function openDeleteModal(triggerButton) {
        pendingCard = triggerButton.closest('.character-card');
        lastTriggerButton = triggerButton;

        const rawId = triggerButton.getAttribute('data-character-id');
        pendingCharacterId = rawId && rawId.trim() !== '' ? rawId.trim() : null;

        const rawName = triggerButton.getAttribute('data-character-name');
        pendingCharacterName = rawName && rawName.trim() !== ''
            ? rawName.trim()
            : tr('default_target_name', {}, 'this character');

        setModalError('');
        setDeletingState(false);
        modalCharacterName.textContent = pendingCharacterName;
        modal.showModal();
    }

    function closeDeleteModal() {
        if (modal.open) {
            modal.close();
        }
    }

    function clearPendingState() {
        pendingCard = null;
        pendingCharacterId = null;
        pendingCharacterName = '';
        setModalError('');
        setDeletingState(false);
    }

    async function handleConfirmDelete() {
        if (isDeleting || !campaignId || !pendingCharacterId) {
            return;
        }

        const removedName = pendingCharacterName;
        const cardToRemove = pendingCard;

        setModalError('');
        setDeletingState(true);

        try {
            const response = await fetch(
                `/campaigns/${encodeURIComponent(campaignId)}/characters/${encodeURIComponent(pendingCharacterId)}/delete`,
                {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': getCsrfToken(),
                    },
                },
            );

            let data = null;
            try {
                data = await response.json();
            } catch (parseError) {
                data = null;
            }

            if (handleRevokedSession(response, data)) {
                return;
            }

            if (!response.ok || !data || data.ok !== true) {
                const errorMessage = data && typeof data.error === 'string' && data.error.trim() !== ''
                    ? data.error
                    : tr('delete_error', {}, 'Could not delete this character scroll. Please try again.');

                setModalError(errorMessage);
                setDeletingState(false);

                if (feedback) {
                    feedback.textContent = errorMessage;
                }

                return;
            }

            if (cardToRemove) {
                cardToRemove.remove();
            }

            clearPendingState();
            lastTriggerButton = null;
            updateCharacterCount();
            closeDeleteModal();

            if (feedback && removedName !== '') {
                feedback.textContent = tr('removed_feedback', { name: removedName }, `Removed character scroll: ${removedName}.`);
            }
        } catch (networkError) {
            const errorMessage = tr('delete_network_error', {}, 'Network error while deleting character scroll. Please try again.');
            setModalError(errorMessage);
            setDeletingState(false);

            if (feedback) {
                feedback.textContent = errorMessage;
            }
        }
    }

    deleteTriggers.forEach((button) => {
        button.addEventListener('click', () => {
            openDeleteModal(button);
        });
    });

    cancelButton.addEventListener('click', () => {
        if (!isDeleting) {
            closeDeleteModal();
        }
    });
    confirmButton.addEventListener('click', handleConfirmDelete);

    modal.addEventListener('click', (event) => {
        if (!isDeleting && event.target === modal) {
            closeDeleteModal();
        }
    });

    modal.addEventListener('cancel', (event) => {
        if (isDeleting) {
            event.preventDefault();
        }
    });

    modal.addEventListener('close', () => {
        clearPendingState();

        if (lastTriggerButton && lastTriggerButton.isConnected) {
            lastTriggerButton.focus();
        }

        lastTriggerButton = null;
    });
})();
