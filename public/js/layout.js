(function () {
    const dictionaryCache = new WeakMap();

    const readDictionary = (element) => {
        if (!element) {
            return {};
        }

        if (dictionaryCache.has(element)) {
            return dictionaryCache.get(element);
        }

        let parsed = {};
        const raw = element.getAttribute('data-i18n');
        if (raw && raw.trim() !== '') {
            try {
                const candidate = JSON.parse(raw);
                if (candidate && typeof candidate === 'object' && !Array.isArray(candidate)) {
                    parsed = candidate;
                }
            } catch (error) {
                parsed = {};
            }
        }

        dictionaryCache.set(element, parsed);
        return parsed;
    };

    const lookupPath = (dictionary, key) => {
        if (!dictionary || typeof key !== 'string' || key === '') {
            return null;
        }

        const segments = key.split('.');
        let current = dictionary;
        for (const segment of segments) {
            if (!current || typeof current !== 'object' || !(segment in current)) {
                return null;
            }
            current = current[segment];
        }

        return typeof current === 'string' ? current : null;
    };

    const replaceParams = (template, params) => {
        if (!params || typeof params !== 'object') {
            return template;
        }

        return template.replace(/:([a-zA-Z0-9_]+)/g, (match, name) => {
            if (Object.prototype.hasOwnProperty.call(params, name) && params[name] !== undefined && params[name] !== null) {
                return String(params[name]);
            }
            return match;
        });
    };

    const getActiveLocale = () => {
        const lang = (document.documentElement.lang || 'en').toLowerCase().trim();
        return lang === 'pl' ? 'pl' : 'en';
    };

    const pluralForm = (locale, count) => {
        const abs = Math.abs(Number.isFinite(count) ? Math.trunc(count) : 0);

        if (locale === 'pl') {
            if (abs === 1) {
                return 'one';
            }

            const mod10 = abs % 10;
            const mod100 = abs % 100;
            if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) {
                return 'few';
            }

            return 'many';
        }

        return abs === 1 ? 'one' : 'other';
    };

    const resolveTemplate = (key, scopeEl) => {
        if (scopeEl) {
            const scopedValue = lookupPath(readDictionary(scopeEl), key);
            if (scopedValue !== null) {
                return scopedValue;
            }
        }

        return lookupPath(readDictionary(document.body), key);
    };

    const i18n = {
        locale: getActiveLocale,
        t(key, params = {}, scopeEl = null, fallback = null) {
            const template = resolveTemplate(key, scopeEl);
            const resolved = template !== null ? template : (fallback !== null ? fallback : key);
            return replaceParams(resolved, params);
        },
        choice(key, count, params = {}, scopeEl = null, fallback = null) {
            const locale = getActiveLocale();
            const mergedParams = Object.assign({ count }, params || {});
            const form = pluralForm(locale, count);
            const fallbackForms = locale === 'pl' ? ['many', 'other'] : ['other'];

            let template = resolveTemplate(`${key}.${form}`, scopeEl);
            if (template === null) {
                for (const fallbackForm of fallbackForms) {
                    template = resolveTemplate(`${key}.${fallbackForm}`, scopeEl);
                    if (template !== null) {
                        break;
                    }
                }
            }

            const resolved = template !== null ? template : (fallback !== null ? fallback : key);
            return replaceParams(resolved, mergedParams);
        },
    };

    window.HexTavernI18n = i18n;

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

        const label = enabled
            ? i18n.t('sound_mute', {}, null, 'Mute tavern sound')
            : i18n.t('sound_unmute', {}, null, 'Unmute tavern sound');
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
