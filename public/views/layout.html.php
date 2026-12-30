<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <title>
        <?= htmlspecialchars($pageTitle ?? 'Aplikacja', ENT_QUOTES, 'UTF-8') ?>
    </title>

    <script>
    (function () {
        const storageKey = 'theme';
        let savedTheme = null;

        try {
            savedTheme = localStorage.getItem(storageKey);
        } catch (error) {
            savedTheme = null;
        }

        const hasSavedTheme = savedTheme === 'light' || savedTheme === 'dark';
        const systemPrefersDark = window.matchMedia(
            '(prefers-color-scheme: dark)'
        ).matches;

        document.documentElement.dataset.theme = hasSavedTheme
            ? savedTheme
            : (systemPrefersDark ? 'dark' : 'light');
    })();
    </script>

    <?php
    $versionedAsset = static fn (string $path): string => isset($assetUrl) && is_callable($assetUrl)
        ? (string) $assetUrl($path)
        : $path;
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($versionedAsset('/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($stylesheets ?? [] as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($versionedAsset((string) $stylesheet), ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="<?= htmlspecialchars($versionedAsset('/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="<?= htmlspecialchars($versionedAsset('/js/layout.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php foreach ($scripts ?? [] as $script): ?>
        <script src="<?= htmlspecialchars($versionedAsset((string) $script), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
</head>
<body>
    <header class="tavern-topbar">
        <a href="/" class="brand-group" aria-label="HexTavern - strona główna">
            <div class="brand-emblem" aria-hidden="true">
                <i class="fa-solid fa-dice"></i>
            </div>
            <div class="brand-info">
                <span class="brand-title">HexTavern</span>
                <span class="brand-tagline">ONLINE TAVERN TABLETOP</span>
            </div>
        </a>

        <?= $navbarContent ?? '' ?>

        <div class="utility-group">
            <?php if ($isLoggedIn ?? false): ?>
                <?php $isGuest = ($userRole ?? null) === 'guest'; ?>
                <div class="user-menu" id="user-menu">
                    <button type="button"
                            id="user-menu-toggle"
                            class="user-badge <?= $isGuest ? 'guest' : 'logged-in' ?>"
                            aria-haspopup="menu"
                            aria-expanded="false"
                            aria-controls="user-dropdown"
                            title="Menu użytkownika"
                            aria-label="Otwórz menu użytkownika">
                        <span class="user-avatar-wrap">
                            <i class="fa-solid fa-user user-avatar-icon" aria-hidden="true"></i>
                            <span class="user-status-dot" aria-hidden="true"></span>
                        </span>
                        <span class="user-name"><?= htmlspecialchars((string) ($userName ?? 'Adventurer'), ENT_QUOTES, 'UTF-8') ?><?= $isGuest ? ' (Guest)' : '' ?></span>
                        <i class="fa-solid fa-chevron-down user-chevron" aria-hidden="true"></i>
                    </button>

                    <div id="user-dropdown" class="user-dropdown" role="menu" hidden>
                        <?php if ($isGuest): ?>
                            <a href="/campaigns/<?= htmlspecialchars((string) ($guestCampaignId ?? 1), ENT_QUOTES, 'UTF-8') ?>" class="user-dropdown-item" role="menuitem">
                                <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                                <span>Return to Table</span>
                            </a>
                            <div class="user-dropdown-divider" role="separator"></div>
                            <form method="post" action="/logout" class="user-dropdown-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="user-dropdown-item user-dropdown-logout" role="menuitem">
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span>Leave Session</span>
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="/campaigns" class="user-dropdown-item" role="menuitem">
                                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                                <span>My Campaigns</span>
                            </a>
                            <?php if ($isAdmin ?? false): ?>
                                <a href="/admin/users" class="user-dropdown-item" role="menuitem">
                                    <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
                                    <span>Manage Users</span>
                                </a>
                            <?php endif; ?>
                            <div class="user-dropdown-divider" role="separator"></div>
                            <form method="post" action="/logout" class="user-dropdown-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="user-dropdown-item user-dropdown-logout" role="menuitem">
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span>Log Out</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <a href="/login"
                   class="user-badge logged-out"
                   title="Zaloguj się"
                   aria-label="Zaloguj się">
                    <span class="user-avatar-wrap">
                        <i class="fa-solid fa-user user-avatar-icon" aria-hidden="true"></i>
                        <span class="user-status-dot" aria-hidden="true"></span>
                    </span>
                    <span class="user-name"><?= htmlspecialchars((string) ($userName ?? 'User not logged in'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endif; ?>

            <button type="button" id="sound-toggle" class="util-btn" title="Mute tavern sound" aria-label="Mute tavern sound" aria-pressed="true">
                <i class="fa-solid fa-volume-high" aria-hidden="true"></i>
            </button>
            <button type="button" id="theme-toggle" class="util-btn" title="Zmień motyw" aria-label="Toggle theme">
                <i class="fa-regular fa-moon"></i>
            </button>
            <button type="button" id="lang-switch" class="lang-pill" aria-label="Wybierz język (PL / EN)">
                <span class="lang-option active">PL</span>
                <span class="lang-divider" aria-hidden="true">/</span>
                <span class="lang-option">EN</span>
            </button>
        </div>
    </header>

    <?= $content ?>

    <footer class="app-footer">
        <div class="footer-col-left">
            <span>HexTavern · Tabletop Simulator</span>
        </div>
        <div class="footer-col-center">
            <a href="#">Tavern Rules</a>
            <a href="#">Tavern Policy</a>
            <a href="#">Patrons</a>
        </div>
        <div class="footer-col-right">
            <span>© 2026 HexTavern</span>
        </div>
    </footer>
</body>
</html>
