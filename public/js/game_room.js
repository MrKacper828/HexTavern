(function () {
    const chamber = document.querySelector('.table-chamber');
    const diceTiles = Array.from(document.querySelectorAll('.die-tile[data-dice-sides]'));
    const modifierInput = document.getElementById('dice-modifier');
    const formulaValue = document.getElementById('dice-formula-value');
    const resetDiceBtn = document.getElementById('reset-dice-btn');
    const rollTrayBtn = document.getElementById('roll-tray-btn');
    const rollLogList = document.getElementById('roll-log-list');
    const rollLogEmpty = document.getElementById('roll-log-empty');
    const clearLogBtn = document.getElementById('clear-log-btn');
    const feedback = document.getElementById('table-feedback');
    const copyButton = document.querySelector('[data-copy-code]');

    const MAX_DICE_PER_TYPE = 20;

    function announce(message) {
        if (feedback) {
            feedback.textContent = message;
        }
    }

    function parseModifier() {
        if (!modifierInput) {
            return 0;
        }

        const parsed = Number.parseInt(modifierInput.value, 10);
        return Number.isNaN(parsed) ? 0 : parsed;
    }

    function formatTime(date) {
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        return `${hours}:${minutes}`;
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

    function rollSingleDie(sides) {
        return Math.floor(Math.random() * sides) + 1;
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
                copyButton.setAttribute('aria-label', `Copied room code ${code}`);
                if (icon) {
                    icon.className = 'fa-solid fa-check';
                }
                announce(`Room code ${code} copied to clipboard.`);

                copyTimer = window.setTimeout(() => {
                    copyButton.classList.remove('is-copied');
                    copyButton.setAttribute('aria-label', `Copy room code ${code}`);
                    if (icon) {
                        icon.className = 'fa-regular fa-copy';
                    }
                    copyTimer = null;
                }, 1800);
            }).catch(() => {
                announce('Could not copy room code.');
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
            return 'Select dice to roll';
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
            rollTrayBtn.disabled = selectedDice.length === 0;
        }
    }

    function resetDice() {
        diceTiles.forEach((tile) => setTileQuantity(tile, 0));

        if (modifierInput) {
            modifierInput.value = '0';
        }

        updateFormula();
        announce('Dice quantities reset.');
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
        timeEl.textContent = entryData.time;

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
            tag.textContent = group.label;

            const valuesWrap = document.createElement('div');
            valuesWrap.className = 'roll-dice-values';

            group.values.forEach((value, index) => {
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
            subtotal.textContent = `${group.values.length}d${group.sides}: ${group.sum}`;

            row.append(left, subtotal);
            groupsContainer.appendChild(row);
        });

        const footer = document.createElement('div');
        footer.className = 'roll-entry-footer';

        const modifierPill = document.createElement('span');
        modifierPill.className = 'roll-modifier-pill';
        modifierPill.textContent = `Modifier: ${formatSignedModifier(entryData.modifier)}`;

        const totalBadge = document.createElement('span');
        totalBadge.className = 'roll-total-badge';

        const totalLabel = document.createElement('span');
        totalLabel.className = 'roll-total-label';
        totalLabel.textContent = 'Total';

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

    function handleRoll() {
        const selectedDice = getSelectedDice();
        if (selectedDice.length === 0 || !rollLogList) {
            return;
        }

        const modifier = parseModifier();
        let diceSum = 0;

        const groups = selectedDice.map((die) => {
            const values = [];
            let groupSum = 0;

            for (let i = 0; i < die.qty; i += 1) {
                const rolled = rollSingleDie(die.sides);
                values.push(rolled);
                groupSum += rolled;
            }

            diceSum += groupSum;

            return {
                label: die.label || `D${die.sides}`,
                sides: die.sides,
                values,
                sum: groupSum,
            };
        });

        const total = diceSum + modifier;
        const formula = buildFormula(selectedDice, modifier);
        const rollerName = chamber?.getAttribute('data-roller-name')?.trim() || 'Adventurer';

        const entryElement = createRollEntryElement({
            roller: rollerName,
            formula,
            time: formatTime(new Date()),
            groups,
            modifier,
            total,
        });

        rollLogList.prepend(entryElement);
        rollLogList.scrollTop = 0;
        syncLogVisibility();
        announce(`Rolled ${formula}. Total: ${total}.`);
    }

    function handleClearLogs() {
        if (!rollLogList) {
            return;
        }

        rollLogList.replaceChildren();
        syncLogVisibility();
        announce('Dice roll log cleared.');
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

    if (clearLogBtn) {
        clearLogBtn.addEventListener('click', handleClearLogs);
    }

    initRoomCodeCopy();
    updateFormula();
    syncLogVisibility();
})();
