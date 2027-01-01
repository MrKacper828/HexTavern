<?php
$stylesheets = ['/css/login.css'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

ob_start();
?>
<nav class="portal-nav" aria-label="<?= $escape($translate('nav.aria_main')) ?>">
    <a href="/" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.tavern_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.tavern_secondary')) ?></span>
    </a>
    <a href="/campaigns/join" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.join_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.join_secondary')) ?></span>
    </a>
    <a href="/login" class="portal-link active">
        <span class="link-primary"><?= $escape($translate('nav.dm_login_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.dm_login_secondary')) ?></span>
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

        <h1 class="tome-title"><?= $escape($translate('auth.forgot_heading')) ?></h1>
        <p class="tome-description">
            <?= $escape($translate('auth.forgot_description')) ?>
        </p>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p class="form-error-item"><?= $escape($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form id="forgot-password-form" class="tome-form" method="post" action="/forgot-password">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
            <div class="field-block">
                <label for="email" class="field-label"><?= $escape($translate('auth.email_label')) ?></label>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-scroll field-icon" aria-hidden="true"></i>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="<?= $escape($translate('auth.email_placeholder')) ?>"
                        value="<?= $escape($old['email'] ?? '') ?>"
                        maxlength="255"
                        required
                        autocomplete="email"
                    >
                </div>
            </div>

            <button type="submit" class="tome-submit-btn">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                <span><?= $escape($translate('auth.forgot_submit')) ?></span>
            </button>

            <div class="form-footer">
                <p><?= $escape($translate('auth.forgot_has_code')) ?> <a href="/reset-password" class="register-link"><?= $escape($translate('auth.forgot_enter_code')) ?></a></p>
                <p><?= $escape($translate('auth.forgot_remember_prompt')) ?> <a href="/login" class="register-link"><?= $escape($translate('nav.sign_in')) ?></a></p>
            </div>
        </form>
    </section>
</main>
