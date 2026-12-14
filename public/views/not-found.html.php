<?php
$stylesheets = ['/css/login.css'];

$isGuest = ($userRole ?? null) === 'guest';
$isAuthenticated = ($isLoggedIn ?? false) === true;
$safeGuestCampaignId = htmlspecialchars((string) ($guestCampaignId ?? 1), ENT_QUOTES, 'UTF-8');

ob_start();
?>
<nav class="portal-nav" aria-label="Main navigation">
    <a href="/" class="portal-link">
        <span class="link-primary">The Tavern</span>
        <span class="link-secondary">Main</span>
    </a>
    <?php if ($isAuthenticated && $isGuest): ?>
        <a href="/campaigns/<?= $safeGuestCampaignId ?>" class="portal-link">
            <span class="link-primary">Game</span>
            <span class="link-secondary">Table</span>
        </a>
    <?php elseif ($isAuthenticated): ?>
        <a href="/campaigns" class="portal-link">
            <span class="link-primary">Campaigns</span>
            <span class="link-secondary">List</span>
        </a>
    <?php else: ?>
        <a href="/campaigns/join" class="portal-link">
            <span class="link-primary">Join</span>
            <span class="link-secondary">Room</span>
        </a>
        <a href="/login" class="portal-link">
            <span class="link-primary">DM</span>
            <span class="link-secondary">Login</span>
        </a>
    <?php endif; ?>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="login-chamber">
    <section class="tome-card tome-card-centered" aria-labelledby="not-found-title">
        <span class="tome-corner top-left" aria-hidden="true"></span>
        <span class="tome-corner top-right" aria-hidden="true"></span>
        <span class="tome-corner bottom-left" aria-hidden="true"></span>
        <span class="tome-corner bottom-right" aria-hidden="true"></span>

        <div class="tome-emblem" aria-hidden="true">
            <i class="fa-solid fa-dice-d20"></i>
        </div>

        <p class="tome-error-code">404</p>

        <h1 id="not-found-title" class="tome-title">Page Not Found</h1>

        <p class="tome-description tome-error-description">
            The page you are looking for does not exist or has been moved.
        </p>

        <a href="/" class="tome-submit-btn">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
            <span>Return to Tavern</span>
        </a>
    </section>
</main>
