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

        <h1 class="tome-title">Dungeon Master Login</h1>
        <p class="tome-description">
            Enter the world of imagination.
        </p>

        <?php if (!empty($flashMessage)): ?>
            <div class="form-flash" role="status">
                <p class="form-flash-item"><?= htmlspecialchars((string) $flashMessage, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($warningMessage)): ?>
            <div class="form-warning" role="status">
                <p class="form-warning-item"><?= htmlspecialchars((string) $warningMessage, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p class="form-error-item"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form id="login" class="tome-form" method="post" action="/login">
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
                <div class="field-label-row">
                    <label for="password" class="field-label">Password</label>
                    <a href="/forgot-password" class="field-hint-link">Forgot password?</a>
                </div>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-key field-icon" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="SecretPassword123"
                        maxlength="128"
                        required
                        autocomplete="current-password"
                    >
                    <button type="button" id="toggle-password" class="input-action-btn" aria-label="Show or hide password" aria-pressed="false">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="checkbox-row">
                <label class="tome-checkbox-label" for="remember">
                    <input type="checkbox" id="remember" name="remember" class="tome-checkbox"<?= !empty($old['remember']) ? ' checked' : '' ?>>
                    <span class="checkbox-box" aria-hidden="true"></span>
                    <span class="checkbox-text">Remember this device</span>
                </label>
            </div>

            <button type="submit" class="tome-submit-btn">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                <span>Sign In</span>
            </button>

            <div class="form-footer">
                <p>New DM? <a href="/register" class="register-link">Register here</a></p>
            </div>
        </form>
    </section>
</main>
