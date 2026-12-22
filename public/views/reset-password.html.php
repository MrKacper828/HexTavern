<?php
$stylesheets = ['/css/login.css'];
$scripts = ['/js/auth.js'];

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
            Enter your email, the 6-digit reset code from your inbox, and your new password.
        </p>

        <?php if (!empty($flashMessage)): ?>
            <div class="form-flash" role="status">
                <p class="form-flash-item"><?= htmlspecialchars((string) $flashMessage, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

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
                <label for="email" class="field-label">Email</label>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-scroll field-icon" aria-hidden="true"></i>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="your.email@gmail.com"
                        value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="255"
                        required
                        autocomplete="email"
                    >
                </div>
            </div>

            <div class="field-block">
                <label for="code" class="field-label">Reset Code</label>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-shield-halved field-icon" aria-hidden="true"></i>
                    <input
                        type="text"
                        id="code"
                        name="code"
                        class="code-input"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        placeholder="000000"
                        required
                    >
                </div>
            </div>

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
                        autocomplete="new-password"
                    >
                    <button type="button" id="toggle-password" class="input-action-btn" aria-label="Show or hide password" aria-pressed="false">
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
                        autocomplete="new-password"
                    >
                    <button type="button" id="toggle-password-confirm" class="input-action-btn" aria-label="Show or hide password" aria-pressed="false">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="tome-submit-btn">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <span>Change Password</span>
            </button>

            <div class="form-footer">
                <p>Need a new code? <a href="/forgot-password" class="register-link">Request reset code</a></p>
                <p><a href="/login" class="register-link">Back to Sign In</a></p>
            </div>
        </form>
    </section>
</main>
