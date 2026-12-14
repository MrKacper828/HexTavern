<?php
$stylesheets = ['/css/login.css'];

ob_start();
?>
<nav class="portal-nav" aria-label="Nawigacja główna">
    <a href="/" class="portal-link">
        <span class="link-primary">The Tavern</span>
        <span class="link-secondary">Main</span>
    </a>
    <a href="/campaigns/join" class="portal-link">
        <span class="link-primary">Join</span>
        <span class="link-secondary">Room</span>
    </a>
    <a href="/login" class="portal-link active">
        <span class="link-primary">DM</span>
        <span class="link-secondary">Login</span>
    </a>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="login-chamber">
    <section class="tome-card">
        <span class="tome-corner top-left" aria-hidden="true"></span>
        <span class="tome-corner top-right" aria-hidden="true"></span>
        <span class="tome-corner bottom-left" aria-hidden="true"></span>
        <span class="tome-corner bottom-right" aria-hidden="true"></span>

        <div class="tome-emblem" aria-hidden="true">
            <i class="fa-solid fa-book-open"></i>
        </div>

        <h1 class="tome-title">Create New Password</h1>
        <p class="tome-description">
            Enter your new password below to regain access to your account.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p class="form-error-item"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form id="reset-password-form" class="tome-form" method="post" action="/reset-password">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <div class="field-block">
                <div class="field-label-row">
                    <label for="password" class="field-label">New Password</label>
                    <div id="password-match-status" class="password-match-indicator" aria-live="polite">
                        <span class="match-dot" aria-hidden="true"></span>
                        <span class="match-text">Passwords must match</span>
                    </div>
                </div>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-key field-icon" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="SecretPassword123"
                        minlength="8"
                        maxlength="128"
                        required
                    >
                    <button type="button" id="toggle-password" class="input-action-btn" aria-label="Show or hide password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="field-block">
                <div class="field-label-row">
                    <label for="password-confirm" class="field-label">Confirm New Password</label>
                </div>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-key field-icon" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="password-confirm"
                        name="password_confirm"
                        placeholder="Repeat your new password"
                        minlength="8"
                        maxlength="128"
                        required
                    >
                    <button type="button" id="toggle-password-confirm" class="input-action-btn" aria-label="Show or hide password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="tome-submit-btn">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <span>Change Password</span>
            </button>
        </form>
    </section>
</main>

<script>
    const setupPasswordToggle = (btnId, inputId) => {
        const btn = document.getElementById(btnId);
        const input = document.getElementById(inputId);
        if (!btn || !input) return;

        btn.addEventListener('click', () => {
            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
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
        if (!confirmInput || !passwordInput || !indicator || !matchText) return;

        if (confirmInput.value.length === 0) {
            indicator.classList.remove('active', 'mismatch', 'matched');
            confirmInput.setCustomValidity('');
            return;
        }

        indicator.classList.add('active');

        if (passwordInput.value === confirmInput.value) {
            indicator.classList.remove('mismatch');
            indicator.classList.add('matched');
            matchText.textContent = 'Passwords match';
            confirmInput.setCustomValidity('');
        } else {
            indicator.classList.remove('matched');
            indicator.classList.add('mismatch');
            matchText.textContent = 'Passwords do not match';
            confirmInput.setCustomValidity('Passwords do not match');
        }
    };

    if (passwordInput && confirmInput) {
        confirmInput.addEventListener('input', checkPasswordMatch);
        passwordInput.addEventListener('input', checkPasswordMatch);
    }
</script>
