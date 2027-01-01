(function () {
    const scopeEl = document.querySelector('.login-chamber');
    const translate = (key, fallback) => {
        if (window.HexTavernI18n && typeof window.HexTavernI18n.t === 'function') {
            return window.HexTavernI18n.t(key, {}, scopeEl, fallback);
        }

        return fallback;
    };

    const setupPasswordToggle = (btnId, inputId) => {
        const btn = document.getElementById(btnId);
        const input = document.getElementById(inputId);
        if (!btn || !input) {
            return;
        }

        btn.addEventListener('click', () => {
            const showPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', showPassword ? 'text' : 'password');
            btn.setAttribute('aria-pressed', String(showPassword));

            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = showPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
            }
        });
    };

    setupPasswordToggle('toggle-password', 'password');
    setupPasswordToggle('toggle-password-confirm', 'password-confirm');

    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('password-confirm');
    const indicator = document.getElementById('password-match-status');
    const matchText = indicator ? indicator.querySelector('.match-text') : null;

    const checkPasswordMatch = () => {
        if (!confirmInput || !passwordInput || !indicator || !matchText) {
            return;
        }

        if (confirmInput.value.length === 0) {
            indicator.classList.remove('active', 'mismatch', 'matched');
            confirmInput.setCustomValidity('');
            return;
        }

        indicator.classList.add('active');

        if (passwordInput.value === confirmInput.value) {
            const matchedLabel = translate('passwords_match', 'Passwords match');
            indicator.classList.remove('mismatch');
            indicator.classList.add('matched');
            matchText.textContent = matchedLabel;
            confirmInput.setCustomValidity('');
        } else {
            const mismatchLabel = translate('passwords_mismatch', 'Passwords do not match');
            indicator.classList.remove('matched');
            indicator.classList.add('mismatch');
            matchText.textContent = mismatchLabel;
            confirmInput.setCustomValidity(mismatchLabel);
        }
    };

    if (passwordInput && confirmInput) {
        confirmInput.addEventListener('input', checkPasswordMatch);
        passwordInput.addEventListener('input', checkPasswordMatch);
    }
})();
