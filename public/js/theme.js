(function () {
    const storageKey = 'theme';

    const translate = (key, fallback) => {
        if (window.HexTavernI18n && typeof window.HexTavernI18n.t === 'function') {
            return window.HexTavernI18n.t(key, {}, null, fallback);
        }

        return fallback;
    };

    const updateThemeUI = (btn, theme) => {
        if (!btn) return;
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = theme === 'light' ? 'fa-regular fa-sun' : 'fa-regular fa-moon';
        }
        const isLight = theme === 'light';
        btn.setAttribute(
            'title',
            isLight
                ? translate('theme_to_dark_title', 'Switch to dark theme')
                : translate('theme_to_light_title', 'Switch to light theme'),
        );
        btn.setAttribute(
            'aria-label',
            isLight
                ? translate('theme_to_dark_aria', 'Enable dark mode')
                : translate('theme_to_light_aria', 'Enable light mode'),
        );
    };

    const initThemeToggle = () => {
        const themeToggleBtn = document.getElementById('theme-toggle');
        if (!themeToggleBtn) return;

        const currentTheme = document.documentElement.dataset.theme || 'dark';
        updateThemeUI(themeToggleBtn, currentTheme);

        themeToggleBtn.addEventListener('click', () => {
            const activeTheme = document.documentElement.dataset.theme === 'light' ? 'light' : 'dark';
            const nextTheme = activeTheme === 'light' ? 'dark' : 'light';

            document.documentElement.dataset.theme = nextTheme;
            try {
                localStorage.setItem(storageKey, nextTheme);
            } catch (error) {
                // Ignore storage errors when localStorage is unavailable.
            }

            updateThemeUI(themeToggleBtn, nextTheme);
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initThemeToggle);
    } else {
        initThemeToggle();
    }
})();
