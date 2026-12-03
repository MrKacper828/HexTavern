(function () {
    const form = document.getElementById('character-scroll-form');
    if (!form) {
        return;
    }

    const activeTabInput = document.getElementById('active-tab-input');
    const tabButtons = Array.from(document.querySelectorAll('.scroll-tab-btn[data-tab]'));
    const tabPanels = Array.from(document.querySelectorAll('.scroll-panel[data-tab-panel]'));
    const dirtyStatus = document.getElementById('scroll-dirty-status');
    const feedback = document.getElementById('character-feedback');
    const spellsTabCount = document.getElementById('spells-tab-count');
    const activePathDisplay = document.getElementById('header-active-path');
    const pathInputs = Array.from(document.querySelectorAll('[data-path-input]'));

    const weaponsList = document.getElementById('weapons-list');
    const weaponsEmpty = document.getElementById('weapons-empty');
    const addWeaponBtn = document.getElementById('add-weapon-btn');
    const weaponTemplate = document.getElementById('weapon-row-template');

    const featuresList = document.getElementById('features-list');
    const featuresEmpty = document.getElementById('features-empty');
    const addFeatureBtn = document.getElementById('add-feature-btn');
    const featureTemplate = document.getElementById('feature-row-template');

    const spellsList = document.getElementById('spells-list');
    const spellsEmpty = document.getElementById('spells-empty');
    const addSpellBtn = document.getElementById('add-spell-btn');
    const spellTemplate = document.getElementById('spell-row-template');

    function announce(message) {
        if (feedback && message) {
            feedback.textContent = message;
        }
    }

    function markDirty() {
        if (dirtyStatus) {
            dirtyStatus.hidden = false;
        }
    }

    function formatModifier(score) {
        const mod = score - 10;
        return mod >= 0 ? `+${mod}` : String(mod);
    }

    function activateTab(tabKey, updateUrl) {
        if (!tabKey) {
            return;
        }

        tabButtons.forEach((button) => {
            const isMatch = button.getAttribute('data-tab') === tabKey;
            button.classList.toggle('is-active', isMatch);
            button.setAttribute('aria-selected', String(isMatch));
        });

        tabPanels.forEach((panel) => {
            const isMatch = panel.getAttribute('data-tab-panel') === tabKey;
            panel.hidden = !isMatch;
        });

        if (activeTabInput) {
            activeTabInput.value = tabKey;
        }

        if (updateUrl && window.history && typeof window.history.replaceState === 'function') {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabKey);
            window.history.replaceState(null, '', url.toString());
        }
    }

    tabButtons.forEach((button, index) => {
        button.addEventListener('click', () => {
            const tabKey = button.getAttribute('data-tab');
            if (tabKey) {
                activateTab(tabKey, true);
            }
        });

        button.addEventListener('keydown', (event) => {
            let nextIndex = null;
            if (event.key === 'ArrowRight') {
                nextIndex = (index + 1) % tabButtons.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (index - 1 + tabButtons.length) % tabButtons.length;
            }

            if (nextIndex !== null) {
                event.preventDefault();
                const targetBtn = tabButtons[nextIndex];
                const tabKey = targetBtn.getAttribute('data-tab');
                targetBtn.focus();
                if (tabKey) {
                    activateTab(tabKey, true);
                }
            }
        });
    });

    const attributeInputs = Array.from(document.querySelectorAll('[data-attr-input]'));
    attributeInputs.forEach((input) => {
        const attrKey = input.getAttribute('data-attr-input');
        const modDisplay = attrKey
            ? document.querySelector(`[data-attr-mod="${attrKey}"]`)
            : null;

        const syncModifier = () => {
            if (!modDisplay) {
                return;
            }

            const parsed = Number.parseInt(input.value, 10);
            const score = Number.isNaN(parsed) ? 10 : Math.max(1, Math.min(30, parsed));
            modDisplay.textContent = formatModifier(score);
        };

        input.addEventListener('input', syncModifier);
        input.addEventListener('change', syncModifier);
    });

    function syncActivePathDisplay() {
        if (!activePathDisplay) {
            return;
        }

        const noviceInput = form.querySelector('input[name="novice_path"]');
        const expertInput = form.querySelector('input[name="expert_path"]');
        const masterInput = form.querySelector('input[name="master_path"]');

        const master = masterInput ? masterInput.value.trim() : '';
        const expert = expertInput ? expertInput.value.trim() : '';
        const novice = noviceInput ? noviceInput.value.trim() : '';

        activePathDisplay.textContent = master || expert || novice || 'Unaligned';
    }

    pathInputs.forEach((input) => {
        input.addEventListener('input', syncActivePathDisplay);
    });

    function syncRepeatableStates() {
        if (weaponsList && weaponsEmpty) {
            const count = weaponsList.querySelectorAll('[data-repeatable-item]').length;
            weaponsEmpty.hidden = count > 0;
        }

        if (featuresList && featuresEmpty) {
            const count = featuresList.querySelectorAll('[data-repeatable-item]').length;
            featuresEmpty.hidden = count > 0;
        }

        if (spellsList && spellsEmpty) {
            const count = spellsList.querySelectorAll('[data-repeatable-item]').length;
            spellsEmpty.hidden = count > 0;

            if (spellsTabCount) {
                spellsTabCount.textContent = `(${count})`;
            }
        }
    }

    function appendFromTemplate(template, listContainer, label) {
        if (!template || !listContainer) {
            return;
        }

        const fragment = template.content.cloneNode(true);
        listContainer.appendChild(fragment);
        syncRepeatableStates();
        markDirty();

        const addedItem = listContainer.lastElementChild;
        const firstInput = addedItem ? addedItem.querySelector('input[type="text"]') : null;
        if (firstInput) {
            firstInput.focus();
        }

        announce(`Added ${label} row.`);
    }

    if (addWeaponBtn) {
        addWeaponBtn.addEventListener('click', () => {
            appendFromTemplate(weaponTemplate, weaponsList, 'weapon');
        });
    }

    if (addFeatureBtn) {
        addFeatureBtn.addEventListener('click', () => {
            appendFromTemplate(featureTemplate, featuresList, 'feature');
        });
    }

    if (addSpellBtn) {
        addSpellBtn.addEventListener('click', () => {
            appendFromTemplate(spellTemplate, spellsList, 'spell');
        });
    }

    form.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('[data-remove-row]');
        if (removeBtn) {
            const item = removeBtn.closest('[data-repeatable-item]');
            if (item) {
                item.remove();
                syncRepeatableStates();
                markDirty();
                announce('Row removed.');
            }
            return;
        }

        const stepBtn = event.target.closest('[data-counter-step]');
        if (stepBtn) {
            const counterGroup = stepBtn.closest('[data-counter-group]');
            if (!counterGroup) {
                return;
            }

            const currentInput = counterGroup.querySelector('[data-counter-current]');
            const maxInput = counterGroup.querySelector('[data-counter-max]');
            if (!currentInput || !maxInput) {
                return;
            }

            const delta = Number.parseInt(stepBtn.getAttribute('data-counter-step') || '0', 10);
            const maxVal = Math.max(0, Number.parseInt(maxInput.value || '0', 10) || 0);
            const currVal = Math.max(0, Number.parseInt(currentInput.value || '0', 10) || 0);
            const nextVal = Math.max(0, Math.min(maxVal, currVal + delta));

            currentInput.value = String(nextVal);
            markDirty();
        }
    });

    form.addEventListener('input', (event) => {
        markDirty();

        const target = event.target;
        if (!(target instanceof HTMLInputElement)) {
            return;
        }

        if (target.hasAttribute('data-counter-max') || target.hasAttribute('data-counter-current')) {
            const counterGroup = target.closest('[data-counter-group]');
            if (!counterGroup) {
                return;
            }

            const currentInput = counterGroup.querySelector('[data-counter-current]');
            const maxInput = counterGroup.querySelector('[data-counter-max]');
            if (!currentInput || !maxInput) {
                return;
            }

            const maxVal = Math.max(0, Number.parseInt(maxInput.value || '0', 10) || 0);
            const currVal = Math.max(0, Number.parseInt(currentInput.value || '0', 10) || 0);
            if (currVal > maxVal) {
                currentInput.value = String(maxVal);
            }
        }
    });

    form.addEventListener('change', markDirty);

    syncRepeatableStates();
})();
