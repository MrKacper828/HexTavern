<?php
$stylesheets = ['/css/login.css'];
$scripts = ['/js/auth.js'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$authJsI18n = isset($jsI18n) && is_callable($jsI18n) ? (string) $jsI18n('js.auth') : '{}';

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

<main class="login-chamber" data-i18n="<?= $escape($authJsI18n) ?>">
    <section class="tome-card">
        <span class="tome-corner top-left" aria-hidden="true"></span>
        <span class="tome-corner top-right" aria-hidden="true"></span>
        <span class="tome-corner bottom-left" aria-hidden="true"></span>
        <span class="tome-corner bottom-right" aria-hidden="true"></span>

        <div class="tome-emblem" aria-hidden="true">
            <i class="fa-solid fa-book-open"></i>
        </div>

        <h1 class="tome-title"><?= $escape($translate('auth.reset_heading')) ?></h1>
        <p class="tome-description">
            <?= $escape($translate('auth.reset_description')) ?>
        </p>

        <?php if (!empty($flashMessage)): ?>
            <div class="form-flash" role="status">
                <p class="form-flash-item"><?= $escape($flashMessage) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p class="form-error-item"><?= $escape($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form id="reset-password-form" class="tome-form" method="post" action="/reset-password">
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

            <div class="field-block">
                <label for="code" class="field-label"><?= $escape($translate('auth.reset_code_label')) ?></label>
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
                        placeholder="<?= $escape($translate('auth.code_placeholder')) ?>"
                        required
                    >
                </div>
            </div>

            <div class="field-block">
                <div class="field-label-row">
                    <label for="password" class="field-label"><?= $escape($translate('auth.new_password_label')) ?></label>
                    <div id="password-match-status" class="password-match-indicator" aria-live="polite">
                        <span class="match-dot" aria-hidden="true"></span>
                        <span class="match-text"><?= $escape($translate('auth.passwords_must_match')) ?></span>
                    </div>
                </div>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-key field-icon" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="<?= $escape($translate('auth.password_placeholder')) ?>"
                        minlength="8"
                        maxlength="128"
                        required
                        autocomplete="new-password"
                    >
                    <button type="button" id="toggle-password" class="input-action-btn" aria-label="<?= $escape($translate('auth.toggle_password_aria')) ?>" aria-pressed="false">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="field-block">
                <div class="field-label-row">
                    <label for="password-confirm" class="field-label"><?= $escape($translate('auth.new_password_confirm_label')) ?></label>
                </div>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-key field-icon" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="password-confirm"
                        name="password_confirm"
                        placeholder="<?= $escape($translate('auth.new_password_confirm_placeholder')) ?>"
                        minlength="8"
                        maxlength="128"
                        required
                        autocomplete="new-password"
                    >
                    <button type="button" id="toggle-password-confirm" class="input-action-btn" aria-label="<?= $escape($translate('auth.toggle_password_aria')) ?>" aria-pressed="false">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="tome-submit-btn">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <span><?= $escape($translate('auth.reset_submit')) ?></span>
            </button>

            <div class="form-footer">
                <p><?= $escape($translate('auth.reset_need_code')) ?> <a href="/forgot-password" class="register-link"><?= $escape($translate('auth.reset_request_code')) ?></a></p>
                <p><a href="/login" class="register-link"><?= $escape($translate('auth.back_to_sign_in')) ?></a></p>
            </div>
        </form>
    </section>
</main>
