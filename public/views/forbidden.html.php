<?php
$stylesheets = ['/css/login.css'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$isGuest = ($userRole ?? null) === 'guest';
$isAuthenticated = ($isLoggedIn ?? false) === true;
$safeGuestCampaignId = $escape($guestCampaignId ?? 1);

$ctaUrl = '/login';
$ctaLabel = $translate('nav.sign_in');
$ctaIcon = 'fa-right-to-bracket';

if ($isAuthenticated && $isGuest) {
    $ctaUrl = '/campaigns/' . $safeGuestCampaignId;
    $ctaLabel = $translate('nav.return_to_table');
    $ctaIcon = 'fa-dice-d20';
} elseif ($isAuthenticated) {
    $ctaUrl = '/campaigns';
    $ctaLabel = $translate('errors.back_to_campaigns');
    $ctaIcon = 'fa-book-open';
}

ob_start();
?>
<nav class="portal-nav" aria-label="<?= $escape($translate('nav.aria_main')) ?>">
    <a href="/" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.tavern_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.tavern_secondary')) ?></span>
    </a>
    <?php if ($isAuthenticated && $isGuest): ?>
        <a href="/campaigns/<?= $safeGuestCampaignId ?>" class="portal-link">
            <span class="link-primary"><?= $escape($translate('nav.game_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.game_secondary')) ?></span>
        </a>
    <?php elseif ($isAuthenticated): ?>
        <a href="/campaigns" class="portal-link">
            <span class="link-primary"><?= $escape($translate('nav.campaigns_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.campaigns_secondary')) ?></span>
        </a>
    <?php else: ?>
        <a href="/campaigns/join" class="portal-link">
            <span class="link-primary"><?= $escape($translate('nav.join_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.join_secondary')) ?></span>
        </a>
        <a href="/login" class="portal-link">
            <span class="link-primary"><?= $escape($translate('nav.dm_login_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.dm_login_secondary')) ?></span>
        </a>
    <?php endif; ?>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="login-chamber">
    <section class="tome-card tome-card-centered" aria-labelledby="forbidden-title">
        <span class="tome-corner top-left" aria-hidden="true"></span>
        <span class="tome-corner top-right" aria-hidden="true"></span>
        <span class="tome-corner bottom-left" aria-hidden="true"></span>
        <span class="tome-corner bottom-right" aria-hidden="true"></span>

        <div class="tome-emblem" aria-hidden="true">
            <i class="fa-solid fa-shield-halved"></i>
        </div>

        <p class="tome-error-code">
            <?= $escape($errorCode ?? 403) ?>
        </p>

        <h1 id="forbidden-title" class="tome-title">
            <?= $escape($errorTitle ?? $translate('errors.forbidden_title')) ?>
        </h1>

        <p class="tome-description tome-error-description">
            <?= $escape($errorMessage ?? $translate('errors.forbidden_default')) ?>
        </p>

        <a href="<?= $ctaUrl ?>" class="tome-submit-btn">
            <i class="fa-solid <?= $escape($ctaIcon) ?>" aria-hidden="true"></i>
            <span><?= $escape($ctaLabel) ?></span>
        </a>
    </section>
</main>
