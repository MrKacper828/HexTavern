(function () {
    const chamber = document.querySelector('.table-chamber');
    const diceTiles = Array.from(document.querySelectorAll('.die-tile[data-dice-sides]'));
    const modifierInput = document.getElementById('dice-modifier');
    const formulaValue = document.getElementById('dice-formula-value');
    const resetDiceBtn = document.getElementById('reset-dice-btn');
    const rollTrayBtn = document.getElementById('roll-tray-btn');
    const rollLogList = document.getElementById('roll-log-list');
    const rollLogEmpty = document.getElementById('roll-log-empty');
    const rollLogError = document.getElementById('roll-log-error');
    const refreshLogBtn = document.getElementById('refresh-log-btn');
    const clearLogBtn = document.getElementById('clear-log-btn');
    const playersListEl = document.getElementById('players-list');
    const playersEmptyEl = document.getElementById('players-empty');
    const playersCountEl = document.getElementById('players-active-count');
    const feedback = document.getElementById('table-feedback');
    const copyButton = document.querySelector('[data-copy-code]');
    const lobbyLockBtn = document.getElementById('lobby-lock-btn');
    const lobbyLockedBadge = document.getElementById('lobby-locked-badge');
    const partyTabBtns = Array.from(document.querySelectorAll('.party-tab-btn[data-party-tab]'));
    const partyTabPanel = document.getElementById('party-tab-panel');
    const guestsTabPanel = document.getElementById('guests-tab-panel');
    const partyTabCountEl = document.getElementById('party-tab-count');
    const guestsTabCountEl = document.getElementById('guests-tab-count');
    const guestsListEl = document.getElementById('guests-list');
    const guestsEmptyEl = document.getElementById('guests-empty');
    const guestsErrorEl = document.getElementById('guests-panel-error');
    const kickDialog = document.getElementById('kick-guest-dialog');
    const kickDescEl = document.getElementById('kick-guest-dialog-desc');
    const kickCancelBtn = document.getElementById('kick-guest-cancel');
    const kickConfirmBtn = document.getElementById('kick-guest-confirm');

    const campaignId = chamber?.getAttribute('data-campaign-id')?.trim() || '';
    const MAX_DICE_PER_TYPE = 20;
    const MIN_MODIFIER = -999;
    const MAX_MODIFIER = 999;
    const TABLE_SYNC_INTERVAL_MS = 5000;

    function tr(key, params = {}, fallback = null) {
        if (window.HexTavernI18n && typeof window.HexTavernI18n.t === 'function') {
            return window.HexTavernI18n.t(key, params, chamber, fallback);
        }

        return fallback !== null ? fallback : key;
    }

    function trChoice(key, count, params = {}, fallback = null) {
        if (window.HexTavernI18n && typeof window.HexTavernI18n.choice === 'function') {
            return window.HexTavernI18n.choice(key, count, params, chamber, fallback);
        }

        return fallback !== null ? fallback : key;
    }

    let isRolling = false;
    let isClearing = false;
    let isRefreshing = false;
    let isTogglingLock = false;
    let lastPlayersSignature = null;
    let lastRollsSignature = null;
    let lastGuestsSignature = null;
    let activePartyTab = 'party';
    let latestPlayersCount = playersListEl ? playersListEl.querySelectorAll('.player-item').length : 0;
    let latestGuestsCount = guestsListEl ? guestsListEl.querySelectorAll('.guest-session-item').length : 0;
    let tableSyncTimerId = null;

    function announce(message) {
        if (feedback) {
            feedback.textContent = message;
        }
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function parseModifier() {
        if (!modifierInput) {
            return 0;
        }

        const parsed = Number.parseInt(modifierInput.value, 10);
        if (Number.isNaN(parsed)) {
            return 0;
        }

        return Math.max(MIN_MODIFIER, Math.min(MAX_MODIFIER, parsed));
    }

    function formatTime(date) {
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        return `${hours}:${minutes}`;
    }

    function formatLocalTimeFromIso(isoString, fallbackTime) {
        if (typeof isoString === 'string' && isoString.trim() !== '') {
            const parsed = new Date(isoString);
            if (!Number.isNaN(parsed.getTime())) {
                return formatTime(parsed);
            }
        }

        return fallbackTime || '';
    }

    function localizeServerRollTimes() {
        if (!rollLogList) {
            return;
        }

        rollLogList.querySelectorAll('time.roll-time[datetime]').forEach((timeEl) => {
            const iso = timeEl.getAttribute('datetime');
            timeEl.textContent = formatLocalTimeFromIso(iso, timeEl.textContent || '');
        });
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
            if (tableSyncTimerId !== null) {
                window.clearInterval(tableSyncTimerId);
                tableSyncTimerId = null;
            }
            const targetUrl = resolveSafeRedirectUrl(data ? data.redirect_url : null, '/login');
            window.location.assign(targetUrl);
            return true;
        }

        return false;
    }

    function formatSignedModifier(modifier) {
        if (modifier > 0) {
            return `+ ${modifier}`;
        }
        if (modifier < 0) {
            return `- ${Math.abs(modifier)}`;
        }
        return '0';
    }

    function setRollError(message) {
        if (!rollLogError) {
            return;
        }

        if (message && message.trim() !== '') {
            rollLogError.textContent = message;
            rollLogError.hidden = false;
            return;
        }

        rollLogError.textContent = '';
        rollLogError.hidden = true;
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        const helper = document.createElement('textarea');
        helper.value = text;
        helper.setAttribute('readonly', '');
        helper.className = 'sr-only';
        document.body.appendChild(helper);
        helper.select();
        document.execCommand('copy');
        document.body.removeChild(helper);

        return Promise.resolve();
    }

    function applyLobbyLockState(isLocked) {
        const locked = Boolean(isLocked);

        if (lobbyLockBtn) {
            lobbyLockBtn.dataset.locked = String(locked);
            lobbyLockBtn.setAttribute('aria-pressed', String(locked));
            lobbyLockBtn.classList.toggle('is-locked', locked);
            lobbyLockBtn.setAttribute(
                'title',
                locked
                    ? tr('lobby_unlock_title', {}, 'Unlock lobby to allow new guests to join')
                    : tr('lobby_lock_title', {}, 'Lock lobby to block new guests from joining'),
            );

            const icon = lobbyLockBtn.querySelector('i');
            if (icon) {
                icon.className = locked ? 'fa-solid fa-lock' : 'fa-solid fa-lock-open';
            }

            const textEl = lobbyLockBtn.querySelector('.lobby-lock-text');
            if (textEl) {
                textEl.textContent = locked
                    ? tr('lobby_locked_label', {}, 'Lobby Locked')
                    : tr('lobby_open_label', {}, 'Lobby Open');
            }
        }

        if (lobbyLockedBadge) {
            lobbyLockedBadge.hidden = !locked;
        }
    }

    async function handleLobbyLockToggle() {
        if (!lobbyLockBtn || !campaignId || isTogglingLock) {
            return;
        }

        const nextLocked = lobbyLockBtn.dataset.locked !== 'true';
        isTogglingLock = true;
        lobbyLockBtn.disabled = true;

        try {
            const response = await fetch(
                `/campaigns/${encodeURIComponent(campaignId)}/lock`,
                {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': getCsrfToken(),
                    },
                    body: JSON.stringify({ is_locked: nextLocked }),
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
                const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                    ? data.error
                    : tr('lobby_lock_error', {}, 'Could not update lobby lock status.');
                setRollError(errMsg);
                announce(errMsg);
                return;
            }

            setRollError('');
            applyLobbyLockState(Boolean(data.is_locked));
            const statusMessage = typeof data.message === 'string' && data.message.trim() !== ''
                ? data.message
                : (data.is_locked
                    ? tr('lobby_locked_feedback', {}, 'Lobby locked. New guests cannot join.')
                    : tr('lobby_unlocked_feedback', {}, 'Lobby unlocked. New guests can join.'));
            announce(statusMessage);
        } catch (networkError) {
            const errMsg = tr('lobby_lock_network_error', {}, 'Network error while updating lobby lock status.');
            setRollError(errMsg);
            announce(errMsg);
        } finally {
            isTogglingLock = false;
            lobbyLockBtn.disabled = false;
        }
    }

    function initLobbyLock() {
        if (!lobbyLockBtn) {
            return;
        }

        lobbyLockBtn.addEventListener('click', handleLobbyLockToggle);
    }

    function initRoomCodeCopy() {
        if (!copyButton) {
            return;
        }

        let copyTimer = null;

        copyButton.addEventListener('click', () => {
            const code = copyButton.getAttribute('data-copy-code');
            if (!code) {
                return;
            }

            copyText(code).then(() => {
                const icon = copyButton.querySelector('i');
                if (copyTimer !== null) {
                    window.clearTimeout(copyTimer);
                }

                copyButton.classList.add('is-copied');
                copyButton.setAttribute('aria-label', tr('copied_code_aria', { code }, `Copied room code ${code}`));
                if (icon) {
                    icon.className = 'fa-solid fa-check';
                }
                announce(tr('copied_code_feedback', { code }, `Room code ${code} copied to clipboard.`));

                copyTimer = window.setTimeout(() => {
                    copyButton.classList.remove('is-copied');
                    copyButton.setAttribute('aria-label', tr('copy_code_aria', { code }, `Copy room code ${code}`));
                    if (icon) {
                        icon.className = 'fa-regular fa-copy';
                    }
                    copyTimer = null;
                }, 1800);
            }).catch(() => {
                announce(tr('copy_code_error', {}, 'Could not copy room code.'));
            });
        });
    }

    function getTileQuantity(tile) {
        const qtyEl = tile.querySelector('.die-qty');
        if (!qtyEl) {
            return 0;
        }

        const parsed = Number.parseInt(qtyEl.textContent || '0', 10);
        return Number.isNaN(parsed) || parsed < 0 ? 0 : parsed;
    }

    function setTileQuantity(tile, nextQty) {
        const clamped = Math.max(0, Math.min(MAX_DICE_PER_TYPE, nextQty));
        const qtyEl = tile.querySelector('.die-qty');

        if (qtyEl) {
            qtyEl.textContent = String(clamped);
        }

        tile.classList.toggle('is-selected', clamped >= 1);
    }

    function getSelectedDice() {
        return diceTiles
            .map((tile) => ({
                sides: Number.parseInt(tile.getAttribute('data-dice-sides') || '0', 10),
                label: (tile.querySelector('.die-label')?.textContent || '').trim(),
                qty: getTileQuantity(tile),
            }))
            .filter((die) => die.sides > 0 && die.qty > 0);
    }

    function buildFormula(selectedDice, modifier) {
        if (selectedDice.length === 0) {
            return tr('select_dice_prompt', {}, 'Select dice to roll');
        }

        const diceTerms = selectedDice.map((die) => `${die.qty}d${die.sides}`);
        let formula = diceTerms.join(' + ');

        if (modifier > 0) {
            formula += ` + ${modifier}`;
        } else if (modifier < 0) {
            formula += ` - ${Math.abs(modifier)}`;
        }

        return formula;
    }

    function updateFormula() {
        const selectedDice = getSelectedDice();
        const modifier = parseModifier();

        if (formulaValue) {
            formulaValue.textContent = buildFormula(selectedDice, modifier);
        }

        if (rollTrayBtn) {
            rollTrayBtn.disabled = isRolling || selectedDice.length === 0;
        }
    }

    function resetDice() {
        diceTiles.forEach((tile) => setTileQuantity(tile, 0));

        if (modifierInput) {
            modifierInput.value = '0';
        }

        updateFormula();
        announce(tr('dice_reset_feedback', {}, 'Dice quantities reset.'));
    }

    function createRollEntryElement(entryData) {
        const item = document.createElement('li');
        item.className = 'roll-entry';

        const header = document.createElement('div');
        header.className = 'roll-entry-header';

        const rollerHeading = document.createElement('h3');
        rollerHeading.className = 'roll-roller';
        rollerHeading.textContent = entryData.roller;

        const meta = document.createElement('div');
        meta.className = 'roll-entry-meta';

        const formulaPill = document.createElement('code');
        formulaPill.className = 'roll-formula-pill';
        formulaPill.textContent = entryData.formula;

        const timeEl = document.createElement('time');
        timeEl.className = 'roll-time';
        if (typeof entryData.created_at === 'string' && entryData.created_at.trim() !== '') {
            timeEl.setAttribute('datetime', entryData.created_at);
        }
        timeEl.textContent = formatLocalTimeFromIso(entryData.created_at, entryData.time || '');

        meta.append(formulaPill, timeEl);
        header.append(rollerHeading, meta);

        const groupsContainer = document.createElement('div');
        groupsContainer.className = 'roll-groups';

        entryData.groups.forEach((group) => {
            const row = document.createElement('div');
            row.className = 'roll-group-row';

            const left = document.createElement('div');
            left.className = 'roll-group-left';

            const tag = document.createElement('span');
            tag.className = 'roll-die-tag';
            tag.textContent = group.type || group.label || `D${group.sides}`;

            const valuesWrap = document.createElement('div');
            valuesWrap.className = 'roll-dice-values';

            const groupValues = Array.isArray(group.values) ? group.values : [];
            groupValues.forEach((value, index) => {
                if (index > 0) {
                    const plus = document.createElement('span');
                    plus.className = 'roll-plus';
                    plus.setAttribute('aria-hidden', 'true');
                    plus.textContent = '+';
                    valuesWrap.appendChild(plus);
                }

                const valueChip = document.createElement('span');
                valueChip.className = 'roll-die-value';
                valueChip.textContent = String(value);
                valuesWrap.appendChild(valueChip);
            });

            left.append(tag, valuesWrap);

            const subtotal = document.createElement('span');
            subtotal.className = 'roll-group-subtotal';
            subtotal.textContent = group.summary || `${groupValues.length}d${group.sides}: ${group.sum}`;

            row.append(left, subtotal);
            groupsContainer.appendChild(row);
        });

        const footer = document.createElement('div');
        footer.className = 'roll-entry-footer';

        const modifierPill = document.createElement('span');
        modifierPill.className = 'roll-modifier-pill';
        const modifierText = typeof entryData.formatted_modifier === 'string'
            ? entryData.formatted_modifier
            : formatSignedModifier(Number(entryData.modifier) || 0);
        modifierPill.textContent = tr('modifier_entry', { value: modifierText }, `Modifier: ${modifierText}`);

        const totalBadge = document.createElement('span');
        totalBadge.className = 'roll-total-badge';

        const totalLabel = document.createElement('span');
        totalLabel.className = 'roll-total-label';
        totalLabel.textContent = tr('total_label', {}, 'Total');

        const totalStrong = document.createElement('strong');
        totalStrong.className = 'roll-total-value';
        totalStrong.textContent = String(entryData.total);

        totalBadge.append(totalLabel, totalStrong);
        footer.append(modifierPill, totalBadge);

        item.append(header, groupsContainer, footer);
        return item;
    }

    function syncLogVisibility() {
        if (!rollLogList || !rollLogEmpty) {
            return;
        }

        const hasEntries = rollLogList.children.length > 0;
        rollLogList.hidden = !hasEntries;
        rollLogEmpty.hidden = hasEntries;
    }

    function createPlayerItemElement(player) {
        const item = document.createElement('li');
        item.className = 'player-item';

        const playerId = String(player.id ?? '');
        const playerName = (typeof player.name === 'string' && player.name.trim() !== '')
            ? player.name
            : tr('unnamed_adventurer', {}, 'Unnamed Adventurer');
        const playerSubtitle = (typeof player.subtitle === 'string' && player.subtitle.trim() !== '')
            ? player.subtitle
            : tr('default_subtitle', {}, 'Adventurer');
        const avatarPath = (typeof player.avatar_path === 'string' && player.avatar_path.trim() !== '')
            ? player.avatar_path.trim()
            : '';
        const isOwnCharacter = Boolean(player.is_own_character);
        const canEdit = Boolean(player.can_edit);
        const defense = Number(player.defense ?? 10);
        const hpMax = Math.max(1, Number(player.hp_max) || 1);
        const hpCurrent = Math.max(0, Number(player.hp_current) || 0);

        const cardBtn = document.createElement('button');
        cardBtn.type = 'button';
        cardBtn.className = isOwnCharacter ? 'player-card is-own-character' : 'player-card';
        cardBtn.setAttribute('data-character-id', playerId);
        cardBtn.setAttribute('data-character-name', playerName);
        cardBtn.setAttribute('data-can-edit', canEdit ? 'true' : 'false');

        const top = document.createElement('div');
        top.className = 'player-card-top';

        const identity = document.createElement('div');
        identity.className = 'player-identity';

        const avatarWrap = document.createElement('div');
        if (avatarPath !== '') {
            avatarWrap.className = 'player-avatar';
            const img = document.createElement('img');
            img.src = avatarPath;
            img.alt = tr('portrait_alt', { name: playerName }, `Portrait of ${playerName}`);
            avatarWrap.appendChild(img);
        } else {
            avatarWrap.className = 'player-avatar player-avatar-placeholder';
            avatarWrap.setAttribute('aria-hidden', 'true');
            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-user';
            avatarWrap.appendChild(icon);
        }

        const meta = document.createElement('div');
        meta.className = 'player-meta';

        const nameRow = document.createElement('div');
        nameRow.className = 'player-name-row';

        const nameHeading = document.createElement('h3');
        nameHeading.className = 'player-name';
        nameHeading.textContent = playerName;
        nameRow.appendChild(nameHeading);

        if (isOwnCharacter) {
            const youBadge = document.createElement('span');
            youBadge.className = 'player-you-badge';
            youBadge.textContent = tr('you_badge', {}, 'You');
            nameRow.appendChild(youBadge);
        }

        const subtitleEl = document.createElement('p');
        subtitleEl.className = 'player-class';
        subtitleEl.textContent = playerSubtitle;

        meta.append(nameRow, subtitleEl);
        identity.append(avatarWrap, meta);

        const acWrap = document.createElement('div');
        acWrap.className = 'player-ac';

        const acLabel = document.createElement('span');
        acLabel.className = 'ac-label';
        acLabel.textContent = tr('def_short', {}, 'DEF');

        const acValue = document.createElement('strong');
        acValue.className = 'ac-value';
        acValue.textContent = String(defense);

        acWrap.append(acLabel, acValue);
        top.append(identity, acWrap);

        const hpBlock = document.createElement('div');
        hpBlock.className = 'player-hp-block';

        const hpRow = document.createElement('div');
        hpRow.className = 'player-hp-row';

        const hpLabel = document.createElement('span');
        hpLabel.className = 'hp-label';
        hpLabel.textContent = tr('hp_short', {}, 'HP');

        const hpNumbers = document.createElement('span');
        hpNumbers.className = 'hp-numbers';
        const hpStrong = document.createElement('strong');
        hpStrong.textContent = String(hpCurrent);
        hpNumbers.append(hpStrong, document.createTextNode(` / ${hpMax}`));

        hpRow.append(hpLabel, hpNumbers);

        const hpProgress = document.createElement('progress');
        hpProgress.className = 'hp-bar';
        hpProgress.value = hpCurrent;
        hpProgress.max = hpMax;
        hpProgress.setAttribute(
            'aria-label',
            tr('hp_aria', { name: playerName, current: hpCurrent, max: hpMax }, `Hit points for ${playerName}: ${hpCurrent} of ${hpMax}`),
        );

        hpBlock.append(hpRow, hpProgress);
        cardBtn.append(top, hpBlock);
        item.appendChild(cardBtn);

        return item;
    }

    function updatePartyHeaderBadge() {
        if (!playersCountEl) {
            return;
        }

        if (activePartyTab === 'guests') {
            playersCountEl.textContent = trChoice('guests_count', latestGuestsCount, {}, `${latestGuestsCount} Active Guests`);
            return;
        }

        playersCountEl.textContent = trChoice('players_count', latestPlayersCount, {}, `${latestPlayersCount} Characters`);
    }

    function setGuestsError(message) {
        if (!guestsErrorEl) {
            return;
        }

        if (message && message.trim() !== '') {
            guestsErrorEl.textContent = message;
            guestsErrorEl.hidden = false;
            return;
        }

        guestsErrorEl.textContent = '';
        guestsErrorEl.hidden = true;
    }

    function createGuestSessionItemElement(guest) {
        const item = document.createElement('li');
        item.className = 'guest-session-item';
        const guestId = String(guest.id ?? '');
        item.setAttribute('data-guest-session-id', guestId);

        const guestName = typeof guest.guest_name === 'string' ? guest.guest_name : '';
        const characterName = typeof guest.character_name === 'string' ? guest.character_name.trim() : '';
        const isOnline = Boolean(guest.is_online);

        const info = document.createElement('div');
        info.className = 'guest-session-info';

        const nameRow = document.createElement('div');
        nameRow.className = 'guest-session-name-row';

        const dot = document.createElement('span');
        dot.className = `guest-presence-dot ${isOnline ? 'is-online' : 'is-idle'}`;
        dot.setAttribute('aria-hidden', 'true');

        const nameStrong = document.createElement('strong');
        nameStrong.className = 'guest-session-name';
        nameStrong.textContent = guestName;

        const statusLabel = document.createElement('span');
        statusLabel.className = `guest-presence-label ${isOnline ? 'is-online' : 'is-idle'}`;
        statusLabel.textContent = isOnline
            ? tr('guest_status_online', {}, 'At table')
            : tr('guest_status_idle', {}, 'Idle');

        nameRow.append(dot, nameStrong, statusLabel);

        const charLine = document.createElement('p');
        charLine.className = 'guest-session-character';
        charLine.textContent = characterName !== ''
            ? tr('guest_linked_character', { name: characterName }, `Character: ${characterName}`)
            : tr('guest_no_character', {}, 'No linked character');

        info.append(nameRow, charLine);

        const kickBtn = document.createElement('button');
        kickBtn.type = 'button';
        kickBtn.className = 'guest-kick-btn';
        kickBtn.setAttribute('data-kick-guest-id', guestId);
        kickBtn.setAttribute('data-kick-guest-name', guestName);
        kickBtn.setAttribute('data-kick-character-name', characterName);
        kickBtn.setAttribute(
            'aria-label',
            tr('guest_kick_aria', { name: guestName }, `Remove guest ${guestName} from the table`),
        );

        const kickIcon = document.createElement('i');
        kickIcon.className = 'fa-solid fa-user-xmark';
        kickIcon.setAttribute('aria-hidden', 'true');

        const kickText = document.createElement('span');
        kickText.textContent = tr('guest_kick_btn', {}, 'Kick');

        kickBtn.append(kickIcon, kickText);
        item.append(info, kickBtn);

        return item;
    }

    function renderGuests(guests) {
        if (!guestsListEl) {
            return;
        }

        const nextSignature = JSON.stringify(
            guests.map((guest) => [
                guest.id ?? null,
                typeof guest.guest_name === 'string' ? guest.guest_name : '',
                typeof guest.character_name === 'string' ? guest.character_name.trim() : '',
                Boolean(guest.is_online),
            ]),
        );
        if (nextSignature === lastGuestsSignature) {
            return;
        }

        lastGuestsSignature = nextSignature;
        latestGuestsCount = guests.length;

        if (guestsTabCountEl) {
            guestsTabCountEl.textContent = String(guests.length);
        }
        updatePartyHeaderBadge();

        const hasGuests = guests.length > 0;
        const fragment = document.createDocumentFragment();
        guests.forEach((guest) => {
            fragment.appendChild(createGuestSessionItemElement(guest));
        });

        guestsListEl.replaceChildren(fragment);
        guestsListEl.hidden = !hasGuests;
        if (guestsEmptyEl) {
            guestsEmptyEl.hidden = hasGuests;
        }
    }

    function initGuestsPanel() {
        if (partyTabBtns.length === 0 || !partyTabPanel || !guestsTabPanel) {
            return;
        }

        const guestsTabBtn = document.getElementById('guests-tab-btn');
        let pendingKickGuest = null;
        let lastKickTrigger = null;
        let isKicking = false;

        function setActivePartyTab(tabKey) {
            activePartyTab = tabKey === 'guests' ? 'guests' : 'party';

            partyTabBtns.forEach((btn) => {
                const isSelected = btn.getAttribute('data-party-tab') === activePartyTab;
                btn.classList.toggle('is-active', isSelected);
                btn.setAttribute('aria-selected', String(isSelected));
            });

            partyTabPanel.hidden = activePartyTab !== 'party';
            guestsTabPanel.hidden = activePartyTab !== 'guests';
            updatePartyHeaderBadge();
        }

        partyTabBtns.forEach((btn, index) => {
            btn.addEventListener('click', () => {
                const nextTab = btn.getAttribute('data-party-tab') || 'party';
                setActivePartyTab(nextTab);
            });

            btn.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
                    return;
                }
                event.preventDefault();
                const direction = event.key === 'ArrowRight' ? 1 : -1;
                const nextBtn = partyTabBtns[(index + direction + partyTabBtns.length) % partyTabBtns.length];
                if (nextBtn) {
                    setActivePartyTab(nextBtn.getAttribute('data-party-tab') || 'party');
                    nextBtn.focus();
                }
            });
        });

        if (!guestsListEl || !kickDialog) {
            return;
        }

        function closeKickDialog() {
            if (kickDialog.open) {
                kickDialog.close();
            }
        }

        function openKickDialog(triggerBtn) {
            const guestId = (triggerBtn.getAttribute('data-kick-guest-id') || '').trim();
            if (!guestId) {
                return;
            }

            const guestName = triggerBtn.getAttribute('data-kick-guest-name') || '';
            const characterName = (triggerBtn.getAttribute('data-kick-character-name') || '').trim();

            pendingKickGuest = { id: guestId, name: guestName, characterName };
            lastKickTrigger = triggerBtn;

            if (kickDescEl) {
                kickDescEl.textContent = characterName !== ''
                    ? tr(
                        'kick_dialog_desc_with_char',
                        { name: guestName, character: characterName },
                        `Are you sure you want to remove guest "${guestName}" (character: ${characterName}) from the table?`,
                    )
                    : tr(
                        'kick_dialog_desc',
                        { name: guestName },
                        `Are you sure you want to remove guest "${guestName}" from the table?`,
                    );
            }

            if (kickConfirmBtn) {
                kickConfirmBtn.disabled = false;
            }
            if (kickCancelBtn) {
                kickCancelBtn.disabled = false;
            }

            if (!kickDialog.open) {
                kickDialog.showModal();
            }
        }

        async function confirmKickGuest() {
            if (!pendingKickGuest || !campaignId || isKicking) {
                return;
            }

            const target = pendingKickGuest;
            isKicking = true;
            if (kickConfirmBtn) {
                kickConfirmBtn.disabled = true;
            }
            if (kickCancelBtn) {
                kickCancelBtn.disabled = true;
            }

            try {
                const response = await fetch(
                    `/campaigns/${encodeURIComponent(campaignId)}/guests/${encodeURIComponent(target.id)}/kick`,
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
                    const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                        ? data.error
                        : tr('kick_error', {}, 'Could not remove this guest from the table.');
                    setGuestsError(errMsg);
                    announce(errMsg);
                    closeKickDialog();
                    return;
                }

                setGuestsError('');

                if (Array.isArray(data.guests)) {
                    lastGuestsSignature = null;
                    renderGuests(data.guests);
                }

                closeKickDialog();

                const message = typeof data.message === 'string' && data.message.trim() !== ''
                    ? data.message
                    : tr('kick_success_fallback', {}, 'Guest removed from the table.');
                announce(message);
            } catch (networkError) {
                const errMsg = tr('kick_network_error', {}, 'Network error while removing guest from the table.');
                setGuestsError(errMsg);
                announce(errMsg);
                closeKickDialog();
            } finally {
                isKicking = false;
                if (kickConfirmBtn) {
                    kickConfirmBtn.disabled = false;
                }
                if (kickCancelBtn) {
                    kickCancelBtn.disabled = false;
                }
            }
        }

        guestsListEl.addEventListener('click', (event) => {
            const btn = event.target instanceof Element
                ? event.target.closest('.guest-kick-btn[data-kick-guest-id]')
                : null;
            if (!btn) {
                return;
            }

            openKickDialog(btn);
        });

        if (kickCancelBtn) {
            kickCancelBtn.addEventListener('click', closeKickDialog);
        }

        if (kickConfirmBtn) {
            kickConfirmBtn.addEventListener('click', confirmKickGuest);
        }

        kickDialog.addEventListener('cancel', (event) => {
            if (isKicking) {
                event.preventDefault();
            }
        });

        kickDialog.addEventListener('click', (event) => {
            if (event.target === kickDialog && !isKicking) {
                closeKickDialog();
            }
        });

        kickDialog.addEventListener('close', () => {
            pendingKickGuest = null;
            if (lastKickTrigger && lastKickTrigger.isConnected) {
                lastKickTrigger.focus();
            } else if (guestsTabBtn && guestsTabBtn.isConnected && activePartyTab === 'guests') {
                guestsTabBtn.focus();
            }
            lastKickTrigger = null;
        });
    }

    function renderPlayers(players) {
        if (!playersListEl) {
            return;
        }

        const nextSignature = JSON.stringify(players);
        if (nextSignature === lastPlayersSignature) {
            return;
        }

        lastPlayersSignature = nextSignature;
        latestPlayersCount = players.length;

        if (partyTabCountEl) {
            partyTabCountEl.textContent = String(players.length);
        }
        updatePartyHeaderBadge();

        const hasPlayers = players.length > 0;
        const fragment = document.createDocumentFragment();
        players.forEach((player) => {
            fragment.appendChild(createPlayerItemElement(player));
        });

        playersListEl.replaceChildren(fragment);
        playersListEl.hidden = !hasPlayers;
        if (playersEmptyEl) {
            playersEmptyEl.hidden = hasPlayers;
        }
    }

    function renderRollLog(rolls) {
        if (!rollLogList) {
            return;
        }

        const nextSignature = JSON.stringify(rolls);
        if (nextSignature === lastRollsSignature) {
            return;
        }

        lastRollsSignature = nextSignature;

        const fragment = document.createDocumentFragment();
        rolls.forEach((entry) => {
            fragment.appendChild(createRollEntryElement(entry));
        });

        rollLogList.replaceChildren(fragment);
        syncLogVisibility();
    }

    async function handleRoll() {
        const selectedDice = getSelectedDice();
        if (selectedDice.length === 0 || !rollLogList || !campaignId || isRolling) {
            return;
        }

        const modifier = parseModifier();
        const dicePayload = {};
        selectedDice.forEach((die) => {
            dicePayload[`d${die.sides}`] = die.qty;
        });

        isRolling = true;
        setRollError('');
        updateFormula();

        try {
            const response = await fetch(
                `/campaigns/${encodeURIComponent(campaignId)}/rolls`,
                {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        dice: dicePayload,
                        modifier,
                    }),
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

            if (!response.ok || !data || data.ok !== true || !data.roll) {
                const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                    ? data.error
                    : tr('roll_error', {}, 'Could not record dice roll. Please try again.');
                setRollError(errMsg);
                announce(errMsg);
                return;
            }

            const entryElement = createRollEntryElement(data.roll);
            lastRollsSignature = null;
            rollLogList.prepend(entryElement);
            rollLogList.scrollTop = 0;
            syncLogVisibility();
            announce(tr('roll_announced', { formula: data.roll.formula, total: data.roll.total }, `Rolled ${data.roll.formula}. Total: ${data.roll.total}.`));
        } catch (networkError) {
            const errMsg = tr('roll_network_error', {}, 'Network error while recording dice roll.');
            setRollError(errMsg);
            announce(errMsg);
        } finally {
            isRolling = false;
            updateFormula();
        }
    }

    async function syncTableState(options = {}) {
        const silent = Boolean(options.silent);
        if (!campaignId || isRefreshing) {
            return;
        }

        isRefreshing = true;
        if (!silent && refreshLogBtn) {
            refreshLogBtn.disabled = true;
        }

        try {
            const response = await fetch(
                `/campaigns/${encodeURIComponent(campaignId)}/state`,
                {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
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
                if (!silent) {
                    const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                        ? data.error
                        : tr('refresh_error', {}, 'Could not refresh table state.');
                    setRollError(errMsg);
                    announce(errMsg);
                }
                return;
            }

            if (Array.isArray(data.players)) {
                renderPlayers(data.players);
            }
            if (Array.isArray(data.rolls)) {
                renderRollLog(data.rolls);
            }
            if (typeof data.is_locked === 'boolean') {
                applyLobbyLockState(data.is_locked);
            }
            if (Array.isArray(data.guests)) {
                renderGuests(data.guests);
            }

            if (!silent) {
                setRollError('');
                announce(tr('table_refreshed', {}, 'Game table refreshed.'));
            }
        } catch (networkError) {
            if (!silent) {
                const errMsg = tr('refresh_network_error', {}, 'Network error while refreshing game table.');
                setRollError(errMsg);
                announce(errMsg);
            }
        } finally {
            isRefreshing = false;
            if (!silent && refreshLogBtn) {
                refreshLogBtn.disabled = false;
            }
        }
    }

    async function handleClearLogs() {
        if (!rollLogList || !campaignId || isClearing) {
            return;
        }

        isClearing = true;
        if (clearLogBtn) {
            clearLogBtn.disabled = true;
        }

        try {
            const response = await fetch(
                `/campaigns/${encodeURIComponent(campaignId)}/rolls`,
                {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': getCsrfToken(),
                    },
                },
            );

            if (response.status === 204 || response.ok) {
                lastRollsSignature = null;
                rollLogList.replaceChildren();
                syncLogVisibility();
                setRollError('');
                announce(tr('clear_log_feedback', {}, 'Dice roll log cleared.'));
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
                : tr('clear_log_error', {}, 'Could not clear dice roll log.');
            setRollError(errMsg);
            announce(errMsg);
        } catch (networkError) {
            const errMsg = tr('clear_log_network_error', {}, 'Network error while clearing dice roll log.');
            setRollError(errMsg);
            announce(errMsg);
        } finally {
            isClearing = false;
            if (clearLogBtn) {
                clearLogBtn.disabled = false;
            }
        }
    }

    function initDmNotes() {
        const notesToggleBtn = document.getElementById('dm-notes-toggle');
        const notesWindow = document.getElementById('dm-notes-window');
        const notesTextarea = document.getElementById('dm-notes-textarea');
        const resizeBtn = document.getElementById('dm-notes-resize-btn');
        const closeBtn = document.getElementById('dm-notes-close-btn');
        const statusEl = document.getElementById('dm-notes-status');
        const noteTabs = Array.from(document.querySelectorAll('.dm-notes-tab[data-note-tab]'));

        if (!notesToggleBtn || !notesWindow || !notesTextarea || noteTabs.length === 0 || !campaignId) {
            return;
        }

        const SAVE_DELAY_MS = 600;
        const MAX_KEEPALIVE_BYTES = 60000;

        const notesData = {};
        const savedNotes = {};
        const saveTimers = {};
        const saveSequence = {};

        noteTabs.forEach((tab) => {
            const key = tab.getAttribute('data-note-tab');
            if (key) {
                const initialContent = tab.getAttribute('data-note-content') || '';
                notesData[key] = initialContent;
                savedNotes[key] = initialContent;
                saveTimers[key] = null;
                saveSequence[key] = 0;
            }
        });

        let activeTab = noteTabs[0].getAttribute('data-note-tab') || 'story';

        function setStatus(state, text) {
            if (!statusEl) {
                return;
            }

            statusEl.classList.toggle('is-saving', state === 'saving');
            statusEl.classList.toggle('is-error', state === 'error');

            const icon = statusEl.querySelector('i');
            if (icon) {
                if (state === 'saving') {
                    icon.className = 'fa-regular fa-clock';
                } else if (state === 'error') {
                    icon.className = 'fa-solid fa-triangle-exclamation';
                } else {
                    icon.className = 'fa-solid fa-check';
                }
            }

            const label = statusEl.querySelector('span');
            if (label) {
                label.textContent = text;
            }
        }

        function clearTabTimer(tabKey) {
            if (saveTimers[tabKey] !== null && saveTimers[tabKey] !== undefined) {
                window.clearTimeout(saveTimers[tabKey]);
                saveTimers[tabKey] = null;
            }
        }

        async function persistTab(tabKey, options = {}) {
            if (!Object.prototype.hasOwnProperty.call(notesData, tabKey)) {
                return;
            }

            clearTabTimer(tabKey);

            const contentToSave = notesData[tabKey];
            if (contentToSave === savedNotes[tabKey]) {
                return;
            }

            saveSequence[tabKey] += 1;
            const currentSeq = saveSequence[tabKey];

            if (tabKey === activeTab) {
                setStatus('saving', tr('notes_saving', {}, 'Saving...'));
            }

            const bodyString = JSON.stringify({
                tab: tabKey,
                content: contentToSave,
            });

            const fetchOptions = {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': getCsrfToken(),
                },
                body: bodyString,
            };

            if (options.keepalive && bodyString.length < MAX_KEEPALIVE_BYTES) {
                fetchOptions.keepalive = true;
            }

            try {
                const response = await fetch(
                    `/campaigns/${encodeURIComponent(campaignId)}/notes`,
                    fetchOptions,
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
                    if (tabKey === activeTab && currentSeq === saveSequence[tabKey]) {
                        const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                            ? data.error
                            : tr('notes_save_error', {}, 'Could not save note.');
                        setStatus('error', errMsg);
                    }
                    return;
                }

                savedNotes[tabKey] = contentToSave;

                if (
                    tabKey === activeTab
                    && currentSeq === saveSequence[tabKey]
                    && notesData[activeTab] === savedNotes[activeTab]
                ) {
                    const updatedTime = formatLocalTimeFromIso(
                        data.note ? data.note.updated_at : null,
                        data.note && typeof data.note.updated_time === 'string'
                            ? data.note.updated_time
                            : formatTime(new Date()),
                    );
                    setStatus('saved', tr('notes_saved_at', { time: updatedTime }, `Saved at ${updatedTime}`));
                }
            } catch (networkError) {
                if (tabKey === activeTab && currentSeq === saveSequence[tabKey]) {
                    setStatus('error', tr('notes_network_error', {}, 'Could not save note. Check your connection.'));
                }
            }
        }

        function flushPendingSave(tabKey, options = {}) {
            if (notesData[tabKey] !== savedNotes[tabKey] || saveTimers[tabKey] !== null) {
                persistTab(tabKey, options);
            }
        }

        function setActiveTab(tabKey) {
            if (!Object.prototype.hasOwnProperty.call(notesData, tabKey)) {
                return;
            }

            if (tabKey !== activeTab) {
                flushPendingSave(activeTab);
            }

            activeTab = tabKey;

            noteTabs.forEach((tab) => {
                const isSelected = tab.getAttribute('data-note-tab') === tabKey;
                tab.classList.toggle('is-active', isSelected);
                tab.setAttribute('aria-selected', String(isSelected));
            });

            notesTextarea.value = notesData[activeTab];

            if (notesData[activeTab] !== savedNotes[activeTab]) {
                setStatus('saving', tr('notes_unsaved', {}, 'Unsaved changes'));
            } else {
                setStatus('saved', tr('notes_all_saved', {}, 'All changes saved'));
            }
        }

        function setWindowOpen(isOpen) {
            if (!isOpen) {
                flushPendingSave(activeTab);
            }

            notesWindow.hidden = !isOpen;
            notesToggleBtn.setAttribute('aria-expanded', String(isOpen));
            notesToggleBtn.classList.toggle('is-active', isOpen);

            if (isOpen) {
                notesTextarea.focus();
            }
        }

        function toggleExpanded() {
            const isExpanded = notesWindow.classList.toggle('is-expanded');

            if (resizeBtn) {
                const label = isExpanded
                    ? tr('notes_shrink', {}, 'Shrink DM notes')
                    : tr('notes_expand', {}, 'Expand DM notes');
                resizeBtn.setAttribute('aria-pressed', String(isExpanded));
                resizeBtn.setAttribute('aria-label', label);
                resizeBtn.setAttribute('title', label);

                const icon = resizeBtn.querySelector('i');
                if (icon) {
                    icon.className = isExpanded
                        ? 'fa-solid fa-down-left-and-up-right-to-center'
                        : 'fa-solid fa-up-right-and-down-left-from-center';
                }
            }
        }

        setActiveTab(activeTab);

        notesToggleBtn.addEventListener('click', () => {
            setWindowOpen(notesWindow.hidden);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                setWindowOpen(false);
                notesToggleBtn.focus();
            });
        }

        if (resizeBtn) {
            resizeBtn.addEventListener('click', toggleExpanded);
        }

        noteTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const nextTab = tab.getAttribute('data-note-tab');
                if (nextTab) {
                    setActiveTab(nextTab);
                    notesTextarea.focus();
                }
            });
        });

        notesTextarea.addEventListener('input', () => {
            const tabKey = activeTab;
            notesData[tabKey] = notesTextarea.value;
            setStatus('saving', tr('notes_saving', {}, 'Saving...'));

            clearTabTimer(tabKey);
            saveTimers[tabKey] = window.setTimeout(() => {
                persistTab(tabKey);
            }, SAVE_DELAY_MS);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !notesWindow.hidden) {
                setWindowOpen(false);
                notesToggleBtn.focus();
            }
        });

        window.addEventListener('pagehide', () => {
            Object.keys(notesData).forEach((tabKey) => {
                flushPendingSave(tabKey, { keepalive: true });
            });
        });
    }

    diceTiles.forEach((tile) => {
        const stepButtons = tile.querySelectorAll('.die-step-btn[data-step]');
        stepButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const delta = Number.parseInt(button.getAttribute('data-step') || '0', 10);
                if (Number.isNaN(delta) || delta === 0) {
                    return;
                }

                setTileQuantity(tile, getTileQuantity(tile) + delta);
                updateFormula();
            });
        });
    });

    if (modifierInput) {
        modifierInput.addEventListener('input', updateFormula);
        modifierInput.addEventListener('change', updateFormula);
    }

    if (resetDiceBtn) {
        resetDiceBtn.addEventListener('click', resetDice);
    }

    if (rollTrayBtn) {
        rollTrayBtn.addEventListener('click', handleRoll);
    }

    if (refreshLogBtn) {
        refreshLogBtn.addEventListener('click', () => {
            syncTableState({ silent: false });
        });
    }

    if (clearLogBtn) {
        clearLogBtn.addEventListener('click', handleClearLogs);
    }

    if (campaignId && (rollLogList || playersListEl)) {
        tableSyncTimerId = window.setInterval(() => {
            if (!document.hidden && !isRolling && !isClearing && !isRefreshing) {
                syncTableState({ silent: true });
            }
        }, TABLE_SYNC_INTERVAL_MS);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !isRolling && !isClearing && !isRefreshing) {
                syncTableState({ silent: true });
            }
        });
    }

    function initQuickCharacterOverlay() {
        const playersPanel = document.querySelector('.players-panel');
        const modal = document.getElementById('quick-scroll-modal');
        const closeBtn = document.getElementById('quick-scroll-close');
        const avatarEl = document.getElementById('quick-scroll-avatar');
        const titleEl = document.getElementById('quick-scroll-title');
        const subtitleEl = document.getElementById('quick-scroll-subtitle');
        const modeBadgeEl = document.getElementById('quick-scroll-mode-badge');
        const loadingEl = document.getElementById('quick-scroll-loading');
        const errorEl = document.getElementById('quick-scroll-error');
        const bodyEl = document.getElementById('quick-scroll-body');
        const footerEl = document.getElementById('quick-scroll-footer');
        const statusEl = document.getElementById('quick-scroll-status');
        const fullLinkEl = document.getElementById('quick-open-full-link');
        const saveBtnEl = document.getElementById('quick-save-btn');

        if (!playersPanel || !modal || !bodyEl || !campaignId) {
            return;
        }

        let activeCharacter = null;
        let requestToken = 0;
        let lastTrigger = null;
        let isSaving = false;

        function setStatus(text, stateClass) {
            if (!statusEl) {
                return;
            }

            statusEl.textContent = text;
            statusEl.classList.remove('is-dirty', 'is-saved');
            if (stateClass) {
                statusEl.classList.add(stateClass);
            }
        }

        function setError(message) {
            if (!errorEl) {
                return;
            }

            if (message && message.trim() !== '') {
                errorEl.textContent = message;
                errorEl.hidden = false;
                return;
            }

            errorEl.textContent = '';
            errorEl.hidden = true;
        }

        function renderAvatar(avatarPath, name) {
            if (!avatarEl) {
                return;
            }

            avatarEl.replaceChildren();
            if (avatarPath && avatarPath.trim() !== '') {
                avatarEl.classList.remove('quick-scroll-avatar-placeholder');
                const img = document.createElement('img');
                img.src = avatarPath;
                img.alt = tr('portrait_alt', { name }, `Portrait of ${name}`);
                avatarEl.appendChild(img);
                return;
            }

            avatarEl.classList.add('quick-scroll-avatar-placeholder');
            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-user';
            icon.setAttribute('aria-hidden', 'true');
            avatarEl.appendChild(icon);
        }

        function makeSection(titleText) {
            const section = document.createElement('section');
            section.className = 'quick-section';

            const heading = document.createElement('h3');
            heading.className = 'quick-section-title';
            heading.textContent = titleText;
            section.appendChild(heading);

            return section;
        }

        function makeStatTile(labelText, valueText, extraNode) {
            const card = document.createElement('div');
            card.className = 'quick-stat-card';

            const label = document.createElement('span');
            label.className = 'quick-stat-label';
            label.textContent = labelText;

            const value = document.createElement('strong');
            value.className = 'quick-stat-value';
            value.textContent = valueText;

            card.append(label, value);
            if (extraNode) {
                card.appendChild(extraNode);
            }

            return card;
        }

        function makeInfoBox(labelText, bodyText, fullWidth) {
            const box = document.createElement('div');
            box.className = fullWidth ? 'quick-info-box quick-info-box-full' : 'quick-info-box';

            const label = document.createElement('span');
            label.className = 'quick-stat-label';
            label.textContent = labelText;

            const text = document.createElement('p');
            text.className = 'quick-info-text';
            text.textContent = bodyText && bodyText.trim() !== ''
                ? bodyText
                : tr('quick_not_specified', {}, 'Not specified');

            box.append(label, text);
            return box;
        }

        function makeNumberInputCard(labelText, fieldName, value, min, max, options) {
            const card = document.createElement('label');
            card.className = options?.isTaint ? 'quick-input-card is-taint' : 'quick-input-card';

            const label = document.createElement('span');
            label.className = 'quick-stat-label';
            label.textContent = labelText;

            const input = document.createElement('input');
            input.type = 'number';
            input.name = fieldName;
            input.min = String(min);
            input.max = String(max);
            input.value = String(value);
            input.className = 'quick-number-input';
            if (options?.inputId) {
                input.id = options.inputId;
            }

            card.append(label, input);
            return card;
        }

        function buildReadOnlyBody(character) {
            const combatSection = makeSection(tr('quick_combat_status', {}, 'Combat Status'));
            const combatGrid = document.createElement('div');
            combatGrid.className = 'quick-combat-grid';

            const hpMax = Math.max(1, Number(character.hp_max) || 1);
            const hpCurrent = Math.max(0, Number(character.hp_current) || 0);
            const hpProgress = document.createElement('progress');
            hpProgress.className = 'quick-hp-bar';
            hpProgress.value = hpCurrent;
            hpProgress.max = hpMax;
            hpProgress.setAttribute(
                'aria-label',
                tr('quick_hp_aria_short', { current: hpCurrent, max: hpMax }, `Hit points: ${hpCurrent} of ${hpMax}`),
            );

            combatGrid.append(
                makeStatTile(tr('quick_hit_points', {}, 'Hit Points'), `${hpCurrent} / ${hpMax}`, hpProgress),
                makeStatTile(tr('quick_defense', {}, 'Defense'), String(character.defense ?? 10)),
                makeStatTile(tr('quick_speed', {}, 'Speed'), String(character.speed ?? 10)),
                makeStatTile(tr('quick_size', {}, 'Size'), String(character.size || '1')),
            );
            combatSection.appendChild(combatGrid);

            const gearSection = makeSection(tr('quick_visible_equipment', {}, 'Visible Equipment'));
            const gearGrid = document.createElement('div');
            gearGrid.className = 'quick-info-grid';
            const visibleWeapons = Array.isArray(character.visible_weapons) ? character.visible_weapons : [];
            const noneVisible = tr('quick_none_visible', {}, 'None visible');
            gearGrid.append(
                makeInfoBox(tr('quick_armor', {}, 'Armor'), character.armor_name || noneVisible, false),
                makeInfoBox(tr('quick_shield', {}, 'Shield'), character.shield_name || noneVisible, false),
                makeInfoBox(tr('quick_carried_weapons', {}, 'Carried Weapons'), visibleWeapons.length > 0 ? visibleWeapons.join(', ') : noneVisible, true),
            );
            gearSection.appendChild(gearGrid);

            const identitySection = makeSection(tr('quick_appearance_languages', {}, 'Appearance & Languages'));
            const identityGrid = document.createElement('div');
            identityGrid.className = 'quick-info-grid';
            identityGrid.append(
                makeInfoBox(tr('quick_appearance', {}, 'Appearance'), character.appearance || tr('quick_no_appearance', {}, 'No visible description recorded.'), true),
                makeInfoBox(tr('quick_languages', {}, 'Languages'), character.languages || tr('quick_default_language', {}, 'Common'), true),
            );
            identitySection.appendChild(identityGrid);

            bodyEl.replaceChildren(combatSection, gearSection, identitySection);
        }

        function buildResourceCounterRow(item, typeKey) {
            const row = document.createElement('div');
            row.className = 'quick-ref-item';

            const main = document.createElement('div');
            main.className = 'quick-ref-main';

            const name = document.createElement('span');
            name.className = 'quick-ref-name';
            name.textContent = item.name || '';
            main.appendChild(name);

            const metaParts = [];
            if (typeKey === 'spell') {
                const rankNumber = Number(item.spell_rank ?? 0);
                metaParts.push(tr('quick_spell_rank', { rank: rankNumber }, `Rank ${rankNumber}`));
                if (item.tradition) {
                    metaParts.push(item.tradition);
                }
                if (item.spell_type) {
                    metaParts.push(item.spell_type);
                }
                if (item.target_area) {
                    metaParts.push(item.target_area);
                }
                if (item.duration) {
                    metaParts.push(item.duration);
                }
            }
            if (item.description) {
                metaParts.push(item.description);
            }

            if (metaParts.length > 0) {
                const meta = document.createElement('span');
                meta.className = 'quick-ref-meta';
                meta.textContent = metaParts.join(' · ');
                main.appendChild(meta);
            }

            row.appendChild(main);

            const usesMax = Math.max(0, Number(item.uses_max ?? 0));
            const usesCurrent = Math.max(0, Math.min(usesMax, Number(item.uses_current ?? 0)));

            if (usesMax > 0) {
                const controls = document.createElement('div');
                controls.className = 'quick-counter-controls';
                controls.setAttribute('data-quick-counter', typeKey);
                controls.setAttribute('data-item-id', String(item.id));
                controls.setAttribute('data-uses-max', String(usesMax));
                controls.setAttribute('data-uses-current', String(usesCurrent));

                const decBtn = document.createElement('button');
                decBtn.type = 'button';
                decBtn.className = 'quick-step-btn';
                decBtn.setAttribute('data-quick-step', '-1');
                decBtn.setAttribute('aria-label', tr('quick_decrease_uses_aria', { name: item.name || '' }, `Decrease ${item.name} uses`));
                decBtn.textContent = '-';

                const readout = document.createElement('span');
                readout.className = 'quick-counter-readout';
                readout.textContent = `${usesCurrent} / ${usesMax}`;

                const incBtn = document.createElement('button');
                incBtn.type = 'button';
                incBtn.className = 'quick-step-btn';
                incBtn.setAttribute('data-quick-step', '1');
                incBtn.setAttribute('aria-label', tr('quick_increase_uses_aria', { name: item.name || '' }, `Increase ${item.name} uses`));
                incBtn.textContent = '+';

                controls.append(decBtn, readout, incBtn);
                row.appendChild(controls);
            } else {
                const passiveBadge = document.createElement('span');
                passiveBadge.className = 'quick-ref-badge';
                passiveBadge.textContent = tr('quick_at_will', {}, 'At Will');
                row.appendChild(passiveBadge);
            }

            return row;
        }

        function buildQuickEditBody(character) {
            const form = document.createElement('form');
            form.id = 'quick-scroll-form';
            form.className = 'quick-scroll-form';
            form.noValidate = true;

            const vitalsSection = makeSection(tr('quick_vitals_section', {}, 'Quick Vitals & Taint'));
            const vitalsTop = document.createElement('div');
            vitalsTop.className = 'quick-edit-vitals';

            const hpCard = document.createElement('div');
            hpCard.className = 'quick-input-card';

            const hpLabel = document.createElement('span');
            hpLabel.className = 'quick-stat-label';
            hpLabel.textContent = tr('quick_hp_current_max', {}, 'Hit Points (Current / Max)');

            const hpControls = document.createElement('div');
            hpControls.className = 'quick-hp-controls';

            const hpDec = document.createElement('button');
            hpDec.type = 'button';
            hpDec.className = 'quick-step-btn';
            hpDec.setAttribute('data-hp-step', '-1');
            hpDec.setAttribute('aria-label', tr('quick_hp_dec_aria', {}, 'Decrease current HP by 1'));
            hpDec.textContent = '-1';

            const hpCurrentInput = document.createElement('input');
            hpCurrentInput.type = 'number';
            hpCurrentInput.name = 'hp_current';
            hpCurrentInput.id = 'quick-hp-current';
            hpCurrentInput.min = '0';
            hpCurrentInput.max = '9999';
            hpCurrentInput.value = String(character.hp_current ?? 0);
            hpCurrentInput.className = 'quick-number-input is-hp-current';
            hpCurrentInput.setAttribute('aria-label', tr('quick_hp_current_aria', {}, 'Current HP'));

            const slash = document.createElement('span');
            slash.className = 'counter-slash';
            slash.setAttribute('aria-hidden', 'true');
            slash.textContent = '/';

            const hpMaxInput = document.createElement('input');
            hpMaxInput.type = 'number';
            hpMaxInput.name = 'hp_max';
            hpMaxInput.id = 'quick-hp-max';
            hpMaxInput.min = '1';
            hpMaxInput.max = '9999';
            hpMaxInput.value = String(character.hp_max ?? 1);
            hpMaxInput.className = 'quick-number-input';
            hpMaxInput.setAttribute('aria-label', tr('quick_hp_max_aria', {}, 'Max HP'));

            const hpInc = document.createElement('button');
            hpInc.type = 'button';
            hpInc.className = 'quick-step-btn';
            hpInc.setAttribute('data-hp-step', '1');
            hpInc.setAttribute('aria-label', tr('quick_hp_inc_aria', {}, 'Increase current HP by 1'));
            hpInc.textContent = '+1';

            hpControls.append(hpDec, hpCurrentInput, slash, hpMaxInput, hpInc);
            hpCard.append(hpLabel, hpControls);

            vitalsTop.append(
                hpCard,
                makeNumberInputCard(tr('quick_defense', {}, 'Defense'), 'defense', character.defense ?? 10, 0, 999),
                makeNumberInputCard(tr('quick_speed', {}, 'Speed'), 'speed', character.speed ?? 10, 0, 999),
                makeNumberInputCard(tr('quick_healing_rate', {}, 'Healing Rate'), 'healing_rate', character.healing_rate ?? 0, 0, 999),
            );

            const vitalsBottom = document.createElement('div');
            vitalsBottom.className = 'quick-edit-secondary';
            vitalsBottom.append(
                makeNumberInputCard(tr('quick_insanity', {}, 'Insanity'), 'insanity', character.insanity ?? 0, 0, 99, { isTaint: true }),
                makeNumberInputCard(tr('quick_corruption', {}, 'Corruption'), 'corruption', character.corruption ?? 0, 0, 99, { isTaint: true }),
                makeStatTile(tr('quick_size', {}, 'Size'), String(character.size || '1')),
            );

            vitalsSection.append(vitalsTop, vitalsBottom);
            form.appendChild(vitalsSection);

            const attrsSection = makeSection(tr('quick_attrs_section', {}, 'Attributes & Combat Reference'));
            const attrsRow = document.createElement('div');
            attrsRow.className = 'quick-attrs-row';

            const attributes = Array.isArray(character.attributes) ? character.attributes : [];
            attributes.forEach((attr) => {
                const chip = document.createElement('div');
                chip.className = 'quick-attr-chip';

                const lbl = document.createElement('span');
                lbl.className = 'quick-stat-label';
                lbl.textContent = attr.short || attr.label || '';

                const mod = document.createElement('strong');
                mod.className = 'quick-attr-mod';
                mod.textContent = attr.modifier || '+0';

                const score = document.createElement('span');
                score.className = 'quick-attr-score';
                score.textContent = tr('quick_score_label', { score: attr.score ?? 10 }, `Score ${attr.score ?? 10}`);

                chip.append(lbl, mod, score);
                attrsRow.appendChild(chip);
            });

            const percChip = document.createElement('div');
            percChip.className = 'quick-attr-chip';
            const percLbl = document.createElement('span');
            percLbl.className = 'quick-stat-label';
            percLbl.textContent = tr('quick_per_short', {}, 'PER');
            const percVal = document.createElement('strong');
            percVal.className = 'quick-attr-mod';
            percVal.textContent = String(character.perception ?? 10);
            const percSub = document.createElement('span');
            percSub.className = 'quick-attr-score';
            percSub.textContent = tr('quick_perception', {}, 'Perception');
            percChip.append(percLbl, percVal, percSub);

            const powerChip = document.createElement('div');
            powerChip.className = 'quick-attr-chip';
            const powerLbl = document.createElement('span');
            powerLbl.className = 'quick-stat-label';
            powerLbl.textContent = tr('quick_pwr_short', {}, 'PWR');
            const powerVal = document.createElement('strong');
            powerVal.className = 'quick-attr-mod';
            powerVal.textContent = String(character.power ?? 0);
            const powerSub = document.createElement('span');
            powerSub.className = 'quick-attr-score';
            powerSub.textContent = tr('quick_power', {}, 'Power');
            powerChip.append(powerLbl, powerVal, powerSub);

            attrsRow.append(percChip, powerChip);
            attrsSection.appendChild(attrsRow);
            form.appendChild(attrsSection);

            const weaponsSection = makeSection(tr('quick_weapons_section', {}, 'Weapons & Attacks'));
            const weaponsList = document.createElement('div');
            weaponsList.className = 'quick-ref-list';
            const weapons = Array.isArray(character.weapons) ? character.weapons : [];
            if (weapons.length === 0) {
                weaponsList.appendChild(makeInfoBox(
                    tr('quick_equipped_weapons', {}, 'Equipped Weapons'),
                    tr('quick_no_weapons', {}, 'No weapons recorded yet. Add them in Full Scroll.'),
                    true,
                ));
            } else {
                weapons.forEach((weapon) => {
                    const row = document.createElement('div');
                    row.className = 'quick-ref-item';

                    const main = document.createElement('div');
                    main.className = 'quick-ref-main';

                    const wName = document.createElement('span');
                    wName.className = 'quick-ref-name';
                    wName.textContent = weapon.name || '';
                    main.appendChild(wName);

                    const metaBits = [
                        weapon.grip,
                        weapon.damage ? tr('quick_dmg_label', { damage: weapon.damage }, `Dmg ${weapon.damage}`) : '',
                        weapon.properties,
                    ].filter((part) => part && part.trim() !== '');
                    if (metaBits.length > 0) {
                        const wMeta = document.createElement('span');
                        wMeta.className = 'quick-ref-meta';
                        wMeta.textContent = metaBits.join(' · ');
                        main.appendChild(wMeta);
                    }

                    row.appendChild(main);

                    if (weapon.attack_bonus && weapon.attack_bonus.trim() !== '') {
                        const hitBadge = document.createElement('span');
                        hitBadge.className = 'quick-ref-badge';
                        hitBadge.textContent = tr('quick_to_hit', { bonus: weapon.attack_bonus }, `${weapon.attack_bonus} to hit`);
                        row.appendChild(hitBadge);
                    }

                    weaponsList.appendChild(row);
                });
            }
            weaponsSection.appendChild(weaponsList);
            form.appendChild(weaponsSection);

            const features = Array.isArray(character.features) ? character.features : [];
            if (features.length > 0) {
                const featuresSection = makeSection(tr('quick_features_section', {}, 'Trackable Features'));
                const featuresList = document.createElement('div');
                featuresList.className = 'quick-ref-list';
                features.forEach((feature) => {
                    featuresList.appendChild(buildResourceCounterRow(feature, 'feature'));
                });
                featuresSection.appendChild(featuresList);
                form.appendChild(featuresSection);
            }

            const spells = Array.isArray(character.spells) ? character.spells : [];
            if (spells.length > 0) {
                const spellsSection = makeSection(tr('quick_spells_section', {}, 'Spells & Castings'));
                const spellsList = document.createElement('div');
                spellsList.className = 'quick-ref-list';
                spells.forEach((spell) => {
                    spellsList.appendChild(buildResourceCounterRow(spell, 'spell'));
                });
                spellsSection.appendChild(spellsList);
                form.appendChild(spellsSection);
            }

            form.addEventListener('input', () => {
                setStatus(tr('quick_unsaved', {}, 'Unsaved changes'), 'is-dirty');
            });

            form.addEventListener('click', (event) => {
                const hpStepBtn = event.target instanceof Element ? event.target.closest('[data-hp-step]') : null;
                if (hpStepBtn) {
                    const delta = Number.parseInt(hpStepBtn.getAttribute('data-hp-step') || '0', 10);
                    const maxVal = Math.max(1, Number.parseInt(hpMaxInput.value || '1', 10) || 1);
                    const currVal = Math.max(0, Number.parseInt(hpCurrentInput.value || '0', 10) || 0);
                    const nextVal = Math.max(0, Math.min(maxVal, currVal + delta));
                    hpCurrentInput.value = String(nextVal);
                    setStatus(tr('quick_unsaved', {}, 'Unsaved changes'), 'is-dirty');
                    return;
                }

                const counterStepBtn = event.target instanceof Element ? event.target.closest('[data-quick-step]') : null;
                if (counterStepBtn) {
                    const container = counterStepBtn.closest('[data-quick-counter]');
                    if (!container) {
                        return;
                    }

                    const delta = Number.parseInt(counterStepBtn.getAttribute('data-quick-step') || '0', 10);
                    const usesMax = Math.max(0, Number.parseInt(container.getAttribute('data-uses-max') || '0', 10) || 0);
                    const usesCurrent = Math.max(0, Number.parseInt(container.getAttribute('data-uses-current') || '0', 10) || 0);
                    const nextVal = Math.max(0, Math.min(usesMax, usesCurrent + delta));

                    container.setAttribute('data-uses-current', String(nextVal));
                    const readout = container.querySelector('.quick-counter-readout');
                    if (readout) {
                        readout.textContent = `${nextVal} / ${usesMax}`;
                    }
                    setStatus(tr('quick_unsaved', {}, 'Unsaved changes'), 'is-dirty');
                }
            });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (isSaving || !activeCharacter) {
                    return;
                }

                await saveQuickForm(form);
            });

            bodyEl.replaceChildren(form);
        }

        function syncPlayerCardInTable(character) {
            lastPlayersSignature = null;
            const card = playersPanel.querySelector(`.player-card[data-character-id="${character.id}"]`);
            if (!card) {
                return;
            }

            const defValueEl = card.querySelector('.ac-value');
            if (defValueEl) {
                defValueEl.textContent = String(character.defense ?? 10);
            }

            const hpCurrent = Math.max(0, Number(character.hp_current) || 0);
            const hpMax = Math.max(1, Number(character.hp_max) || 1);

            const hpNumbersEl = card.querySelector('.hp-numbers');
            if (hpNumbersEl) {
                const strong = document.createElement('strong');
                strong.textContent = String(hpCurrent);
                hpNumbersEl.replaceChildren(strong, document.createTextNode(` / ${hpMax}`));
            }

            const hpProgressEl = card.querySelector('progress.hp-bar');
            if (hpProgressEl) {
                hpProgressEl.value = hpCurrent;
                hpProgressEl.max = hpMax;
                hpProgressEl.setAttribute(
                    'aria-label',
                    tr('hp_aria', { name: character.name || '', current: hpCurrent, max: hpMax }, `Hit points for ${character.name}: ${hpCurrent} of ${hpMax}`),
                );
            }
        }

        async function saveQuickForm(form) {
            if (!activeCharacter) {
                return;
            }

            isSaving = true;
            if (saveBtnEl) {
                saveBtnEl.disabled = true;
            }
            setError('');
            setStatus(tr('quick_saving', {}, 'Saving...'), 'is-dirty');

            const readIntField = (fieldName, fallback) => {
                const input = form.elements.namedItem(fieldName);
                if (!(input instanceof HTMLInputElement)) {
                    return fallback;
                }
                const parsed = Number.parseInt(input.value, 10);
                return Number.isNaN(parsed) ? input.value : parsed;
            };

            const collectCounters = (typeKey) => {
                const map = {};
                form.querySelectorAll(`[data-quick-counter="${typeKey}"]`).forEach((el) => {
                    const itemId = el.getAttribute('data-item-id');
                    const usesCurrent = Number.parseInt(el.getAttribute('data-uses-current') || '0', 10);
                    if (itemId && !Number.isNaN(usesCurrent)) {
                        map[itemId] = usesCurrent;
                    }
                });
                return map;
            };

            const payload = {
                hp_current: readIntField('hp_current', activeCharacter.hp_current),
                hp_max: readIntField('hp_max', activeCharacter.hp_max),
                defense: readIntField('defense', activeCharacter.defense),
                speed: readIntField('speed', activeCharacter.speed),
                healing_rate: readIntField('healing_rate', activeCharacter.healing_rate),
                insanity: readIntField('insanity', activeCharacter.insanity),
                corruption: readIntField('corruption', activeCharacter.corruption),
                feature_uses: collectCounters('feature'),
                spell_uses: collectCounters('spell'),
            };

            try {
                const response = await fetch(
                    `/campaigns/${encodeURIComponent(campaignId)}/characters/${encodeURIComponent(String(activeCharacter.id))}/quick`,
                    {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-Token': getCsrfToken(),
                        },
                        body: JSON.stringify(payload),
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

                if (!response.ok || !data || data.ok !== true || !data.character) {
                    const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                        ? data.error
                        : tr('quick_save_error', {}, 'Could not save changes to character scroll.');
                    setError(errMsg);
                    setStatus(tr('quick_save_failed', {}, 'Save failed'), 'is-dirty');
                    return;
                }

                activeCharacter = data.character;
                buildQuickEditBody(activeCharacter);
                syncPlayerCardInTable(activeCharacter);
                const savedTime = formatTime(new Date());
                setStatus(tr('quick_saved_at', { time: savedTime }, `Saved to scroll at ${savedTime}`), 'is-saved');
                announce(tr('quick_updated_feedback', { name: activeCharacter.name || '' }, `Updated ${activeCharacter.name} on character scroll.`));
            } catch (networkError) {
                setError(tr('quick_save_network_error', {}, 'Network error while saving character scroll.'));
                setStatus(tr('quick_save_failed', {}, 'Save failed'), 'is-dirty');
            } finally {
                isSaving = false;
                if (saveBtnEl) {
                    saveBtnEl.disabled = false;
                }
            }
        }

        function renderCharacter(character) {
            activeCharacter = character;

            const defaultTitle = tr('quick_default_title', {}, 'Character Scroll');
            const defaultCharName = tr('quick_default_character', {}, 'Character');

            if (titleEl) {
                titleEl.textContent = character.name || defaultTitle;
            }
            if (subtitleEl) {
                subtitleEl.textContent = character.subtitle || '';
            }
            renderAvatar(character.avatar_path, character.name || defaultCharName);

            const isEditable = Boolean(character.can_edit);
            if (modeBadgeEl) {
                modeBadgeEl.textContent = isEditable
                    ? tr('quick_mode_edit', {}, 'Quick Edit')
                    : tr('quick_mode_view', {}, 'View Only');
                modeBadgeEl.classList.toggle('is-editable', isEditable);
                modeBadgeEl.classList.toggle('is-readonly', !isEditable);
                modeBadgeEl.hidden = false;
            }

            if (isEditable) {
                buildQuickEditBody(character);
                setStatus(tr('quick_sync_hint', {}, 'Changes sync to full character scroll on save.'), null);
                if (fullLinkEl && character.full_scroll_url) {
                    fullLinkEl.href = character.full_scroll_url;
                    fullLinkEl.hidden = false;
                }
                if (saveBtnEl) {
                    saveBtnEl.hidden = false;
                    saveBtnEl.disabled = false;
                }
            } else {
                buildReadOnlyBody(character);
                setStatus(tr('quick_companion_hint', {}, 'Companion view — private history, inventory & taint are hidden.'), null);
                if (fullLinkEl) {
                    fullLinkEl.hidden = true;
                }
                if (saveBtnEl) {
                    saveBtnEl.hidden = true;
                }
            }

            if (bodyEl) {
                bodyEl.hidden = false;
            }
            if (footerEl) {
                footerEl.hidden = false;
            }
        }

        async function openQuickScroll(triggerButton) {
            const characterId = (triggerButton.getAttribute('data-character-id') || '').trim();
            if (!characterId) {
                return;
            }

            lastTrigger = triggerButton;
            requestToken += 1;
            const currentToken = requestToken;
            activeCharacter = null;

            if (titleEl) {
                titleEl.textContent = triggerButton.getAttribute('data-character-name')
                    || tr('quick_default_title', {}, 'Character Scroll');
            }
            if (subtitleEl) {
                subtitleEl.textContent = '';
            }
            if (modeBadgeEl) {
                modeBadgeEl.hidden = true;
            }
            renderAvatar(null, tr('quick_default_character', {}, 'Character'));
            setError('');
            if (loadingEl) {
                loadingEl.hidden = false;
            }
            if (bodyEl) {
                bodyEl.hidden = true;
                bodyEl.replaceChildren();
            }
            if (footerEl) {
                footerEl.hidden = true;
            }

            if (!modal.open) {
                modal.showModal();
            }

            try {
                const response = await fetch(
                    `/campaigns/${encodeURIComponent(campaignId)}/characters/${encodeURIComponent(characterId)}/quick`,
                    {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    },
                );

                if (currentToken !== requestToken) {
                    return;
                }

                let data = null;
                try {
                    data = await response.json();
                } catch (parseError) {
                    data = null;
                }

                if (loadingEl) {
                    loadingEl.hidden = true;
                }

                if (handleRevokedSession(response, data)) {
                    return;
                }

                if (!response.ok || !data || data.ok !== true || !data.character) {
                    const errMsg = data && typeof data.error === 'string' && data.error.trim() !== ''
                        ? data.error
                        : tr('quick_load_error', {}, 'Could not load this character scroll.');
                    setError(errMsg);
                    return;
                }

                renderCharacter(data.character);
            } catch (networkError) {
                if (currentToken !== requestToken) {
                    return;
                }
                if (loadingEl) {
                    loadingEl.hidden = true;
                }
                setError(tr('quick_load_network_error', {}, 'Network error while loading character scroll.'));
            }
        }

        function closeModal() {
            if (modal.open) {
                modal.close();
            }
        }

        playersPanel.addEventListener('click', (event) => {
            const card = event.target instanceof Element
                ? event.target.closest('.player-card[data-character-id]')
                : null;
            if (!card) {
                return;
            }

            openQuickScroll(card);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal();
            }
        });

        modal.addEventListener('close', () => {
            requestToken += 1;
            activeCharacter = null;
            if (lastTrigger && lastTrigger.isConnected) {
                lastTrigger.focus();
            }
            lastTrigger = null;
        });
    }

    initRoomCodeCopy();
    initLobbyLock();
    initGuestsPanel();
    initDmNotes();
    initQuickCharacterOverlay();
    localizeServerRollTimes();
    updateFormula();
    syncLogVisibility();
})();
