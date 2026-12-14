(function () {
    const langSwitchBtn = document.getElementById('lang-switch');
    if (langSwitchBtn) {
        langSwitchBtn.addEventListener('click', () => {
            const options = langSwitchBtn.querySelectorAll('.lang-option');
            options.forEach((opt) => opt.classList.toggle('active'));
        });
    }

    const soundStorageKey = 'hextavern_sound';
    const soundToggleBtn = document.getElementById('sound-toggle');

    const readSoundPreference = () => {
        try {
            const saved = localStorage.getItem(soundStorageKey);
            if (saved === 'off') {
                return false;
            }
            if (saved === 'on') {
                return true;
            }
        } catch (error) {
            return true;
        }

        return true;
    };

    const writeSoundPreference = (enabled) => {
        try {
            localStorage.setItem(soundStorageKey, enabled ? 'on' : 'off');
        } catch (error) {
            // Ignore storage errors when localStorage is unavailable.
        }
    };

    const applySoundState = (enabled, emitEvent) => {
        document.documentElement.dataset.sound = enabled ? 'on' : 'off';

        if (!soundToggleBtn) {
            return;
        }

        const label = enabled ? 'Mute tavern sound' : 'Unmute tavern sound';
        soundToggleBtn.setAttribute('aria-pressed', String(enabled));
        soundToggleBtn.setAttribute('aria-label', label);
        soundToggleBtn.setAttribute('title', label);

        const icon = soundToggleBtn.querySelector('i');
        if (icon) {
            icon.className = enabled ? 'fa-solid fa-volume-high' : 'fa-solid fa-volume-xmark';
        }

        if (emitEvent) {
            writeSoundPreference(enabled);
            window.dispatchEvent(new CustomEvent('hextavern:soundchange', { detail: { enabled } }));
        }
    };

    let soundEnabled = readSoundPreference();
    applySoundState(soundEnabled, false);

    if (soundToggleBtn) {
        soundToggleBtn.addEventListener('click', () => {
            soundEnabled = !soundEnabled;
            applySoundState(soundEnabled, true);
        });
    }

    const userMenu = document.getElementById('user-menu');
    const userMenuToggle = document.getElementById('user-menu-toggle');
    const userDropdown = document.getElementById('user-dropdown');

    if (userMenu && userMenuToggle && userDropdown) {
        const setMenuOpen = (isOpen) => {
            userDropdown.hidden = !isOpen;
            userMenuToggle.setAttribute('aria-expanded', String(isOpen));
            userMenu.classList.toggle('open', isOpen);
        };

        userMenuToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            setMenuOpen(userDropdown.hidden);
        });

        document.addEventListener('click', (event) => {
            if (!userMenu.contains(event.target)) {
                setMenuOpen(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !userDropdown.hidden) {
                setMenuOpen(false);
                userMenuToggle.focus();
            }
        });
    }
})();
