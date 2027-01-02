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
    <a href="/campaigns/join" class="portal-link active">
        <span class="link-primary"><?= $escape($translate('nav.join_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.join_secondary')) ?></span>
    </a>
    <a href="/login" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.dm_login_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.dm_login_secondary')) ?></span>
    </a>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="login-chamber">
    <section class="tome-card parchment-card">
        <span class="tome-corner top-left" aria-hidden="true"></span>
        <span class="tome-corner top-right" aria-hidden="true"></span>
        <span class="tome-corner bottom-left" aria-hidden="true"></span>
        <span class="tome-corner bottom-right" aria-hidden="true"></span>

        <div class="tome-emblem" aria-hidden="true">
            <i class="fa-solid fa-dungeon"></i>
        </div>

        <h1 class="tome-title"><?= $escape($translate('join.heading')) ?></h1>
        <p class="tome-description">
            <?= $escape($translate('join.description')) ?>
        </p>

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

        <form id="join-form" class="tome-form" method="post" action="/campaigns/join">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
            <div class="field-block">
                <label for="room-code" class="field-label"><?= $escape($translate('join.room_code_label')) ?></label>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-hashtag field-icon" aria-hidden="true"></i>
                    <input
                        type="text"
                        id="room-code"
                        name="room_code"
                        placeholder="<?= $escape($translate('join.room_code_placeholder')) ?>"
                        value="<?= $escape($old['room_code'] ?? '') ?>"
                        maxlength="32"
                        required
                    >
                </div>
            </div>

            <div class="field-block">
                <label for="username" class="field-label"><?= $escape($translate('join.username_label')) ?></label>
                <div class="field-input-wrap">
                    <i class="fa-solid fa-user field-icon" aria-hidden="true"></i>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="<?= $escape($translate('join.username_placeholder')) ?>"
                        value="<?= $escape($old['username'] ?? '') ?>"
                        minlength="2"
                        maxlength="50"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="tome-submit-btn">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <span><?= $escape($translate('join.submit_btn')) ?></span>
            </button>

            <div class="form-footer">
                <p><?= $escape($translate('join.dm_prompt')) ?> <a href="/login" class="register-link"><?= $escape($translate('join.dm_ledger_link')) ?> &rarr;</a></p>
            </div>
        </form>
    </section>
</main>
