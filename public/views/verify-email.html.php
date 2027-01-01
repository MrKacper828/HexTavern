<?php
$stylesheets = ['/css/login.css'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$prefilledEmail = (string) ($old['email'] ?? '');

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
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>

        <h1 class="tome-title"><?= $escape($translate('auth.verify_heading')) ?></h1>
        <p class="tome-description">
            <?= $escape($translate('auth.verify_description')) ?>
        </p>

        <?php if (!empty($flashMessage)): ?>
            <div class="form-flash" role="status">
                <p class="form-flash-item"><?= $escape($flashMessage) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($warningMessage)): ?>
            <div class="form-warning" role="status">
                <p class="form-warning-item"><?= $escape($warningMessage) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p class="form-error-item"><?= $escape($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form id="verify-email-form" class="tome-form" method="post" action="/verify-email">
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
                        value="<?= $escape($prefilledEmail) ?>"
                        maxlength="255"
                        required
                        autocomplete="email"
                    >
                </div>
            </div>

            <div class="field-block">
                <label for="code" class="field-label"><?= $escape($translate('auth.verify_code_label')) ?></label>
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
                        placeholder="<?= $escape($translate('auth.code_placeholder')) ?>"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="tome-submit-btn">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                <span><?= $escape($translate('auth.verify_submit')) ?></span>
            </button>
        </form>

        <?php if ($prefilledEmail !== ''): ?>
            <form class="resend-form" method="post" action="/verify-email/resend">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                <input type="hidden" name="email" value="<?= $escape($prefilledEmail) ?>">
                <button type="submit" class="tome-secondary-btn">
                    <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                    <span><?= $escape($translate('auth.verify_resend_btn')) ?></span>
                </button>
            </form>
        <?php endif; ?>

        <div class="form-footer">
            <p><?= $escape($translate('auth.verify_wrong_email')) ?> <a href="/register" class="register-link"><?= $escape($translate('auth.verify_register_again')) ?></a></p>
            <p><a href="/login" class="register-link"><?= $escape($translate('auth.back_to_sign_in')) ?></a></p>
        </div>
    </section>
</main>
