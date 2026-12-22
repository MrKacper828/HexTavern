<?php
$stylesheets = ['/css/login.css'];

$prefilledEmail = (string) ($old['email'] ?? '');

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
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>

        <h1 class="tome-title">Verify Your Email</h1>
        <p class="tome-description">
            Enter the 6-digit verification code sent to your inbox. The code expires in 15 minutes.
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

        <form id="verify-email-form" class="tome-form" method="post" action="/verify-email">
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
                        value="<?= htmlspecialchars($prefilledEmail, ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="255"
                        required
                        autocomplete="email"
                    >
                </div>
            </div>

            <div class="field-block">
                <label for="code" class="field-label">Verification Code</label>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-key field-icon" aria-hidden="true"></i>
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

            <button type="submit" class="tome-submit-btn">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                <span>Verify &amp; Activate Account</span>
            </button>
        </form>

        <?php if ($prefilledEmail !== ''): ?>
            <form class="resend-form" method="post" action="/verify-email/resend">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="email" value="<?= htmlspecialchars($prefilledEmail, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="tome-secondary-btn">
                    <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                    <span>Resend verification code</span>
                </button>
            </form>
        <?php endif; ?>

        <div class="form-footer">
            <p>Wrong email? <a href="/register" class="register-link">Register again</a></p>
            <p><a href="/login" class="register-link">Back to Sign In</a></p>
        </div>
    </section>
</main>
