<?php
$activeLang = ($currentLang ?? 'en') === 'pl' ? 'pl' : 'en';
$nextLang = $activeLang === 'pl' ? 'en' : 'pl';
$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$commonJsI18n = isset($jsI18n) && is_callable($jsI18n) ? (string) $jsI18n('js.common') : '{}';
$safeCurrentUri = $escape($currentUri ?? '/');
?>
<!doctype html>
<html lang="<?= $escape($activeLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $escape($csrfToken ?? '') ?>">
    <title>
        <?= $escape($pageTitle ?? $translate('common.default_title')) ?>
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
    <script src="<?= htmlspecialchars($versionedAsset('/js/layout.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="<?= htmlspecialchars($versionedAsset('/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php foreach ($scripts ?? [] as $script): ?>
        <script src="<?= htmlspecialchars($versionedAsset((string) $script), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
</head>
<body data-i18n="<?= $escape($commonJsI18n) ?>">
    <header class="tavern-topbar">
        <a href="/" class="brand-group" aria-label="<?= $escape($translate('nav.brand_home_aria')) ?>">
            <div class="brand-emblem" aria-hidden="true">
                <i class="fa-solid fa-dice"></i>
            </div>
            <div class="brand-info">
                <span class="brand-title">HexTavern</span>
                <span class="brand-tagline"><?= $escape($translate('common.brand_tagline')) ?></span>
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
                            title="<?= $escape($translate('nav.user_menu_title')) ?>"
                            aria-label="<?= $escape($translate('nav.user_menu_aria')) ?>">
                        <span class="user-avatar-wrap">
                            <i class="fa-solid fa-user user-avatar-icon" aria-hidden="true"></i>
                            <span class="user-status-dot" aria-hidden="true"></span>
                        </span>
                        <span class="user-name"><?= $escape($userName ?? $translate('common.adventurer')) ?><?= $isGuest ? $escape($translate('common.guest_suffix')) : '' ?></span>
                        <i class="fa-solid fa-chevron-down user-chevron" aria-hidden="true"></i>
                    </button>

                    <div id="user-dropdown" class="user-dropdown" role="menu" hidden>
                        <?php if ($isGuest): ?>
                            <a href="/campaigns/<?= $escape($guestCampaignId ?? 1) ?>" class="user-dropdown-item" role="menuitem">
                                <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                                <span><?= $escape($translate('nav.return_to_table')) ?></span>
                            </a>
                            <div class="user-dropdown-divider" role="separator"></div>
                            <form method="post" action="/logout" class="user-dropdown-form">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                <button type="submit" class="user-dropdown-item user-dropdown-logout" role="menuitem">
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span><?= $escape($translate('nav.leave_session')) ?></span>
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="/campaigns" class="user-dropdown-item" role="menuitem">
                                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                                <span><?= $escape($translate('nav.my_campaigns')) ?></span>
                            </a>
                            <?php if ($isAdmin ?? false): ?>
                                <a href="/admin/users" class="user-dropdown-item" role="menuitem">
                                    <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
                                    <span><?= $escape($translate('nav.manage_users')) ?></span>
                                </a>
                            <?php endif; ?>
                            <div class="user-dropdown-divider" role="separator"></div>
                            <form method="post" action="/logout" class="user-dropdown-form">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                <button type="submit" class="user-dropdown-item user-dropdown-logout" role="menuitem">
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span><?= $escape($translate('nav.log_out')) ?></span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <a href="/login"
                   class="user-badge logged-out"
                   title="<?= $escape($translate('nav.sign_in')) ?>"
                   aria-label="<?= $escape($translate('nav.sign_in')) ?>">
                    <span class="user-avatar-wrap">
                        <i class="fa-solid fa-user user-avatar-icon" aria-hidden="true"></i>
                        <span class="user-status-dot" aria-hidden="true"></span>
                    </span>
                    <span class="user-name"><?= $escape($userName ?? $translate('common.not_logged_in')) ?></span>
                </a>
            <?php endif; ?>

            <button type="button" id="sound-toggle" class="util-btn" title="<?= $escape($translate('nav.sound_mute')) ?>" aria-label="<?= $escape($translate('nav.sound_mute')) ?>" aria-pressed="true">
                <i class="fa-solid fa-volume-high" aria-hidden="true"></i>
            </button>
            <button type="button" id="theme-toggle" class="util-btn" title="<?= $escape($translate('nav.theme_toggle_title')) ?>" aria-label="<?= $escape($translate('nav.theme_toggle_aria')) ?>">
                <i class="fa-regular fa-moon"></i>
            </button>
            <form method="post" action="/locale" class="lang-switch-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                <input type="hidden" name="lang" value="<?= $escape($nextLang) ?>">
                <input type="hidden" name="redirect" value="<?= $safeCurrentUri ?>">
                <button type="submit" id="lang-switch" class="lang-pill" title="<?= $escape($translate('nav.lang_switch_title')) ?>" aria-label="<?= $escape($translate('nav.lang_switch_aria')) ?>">
                    <span class="lang-option<?= $activeLang === 'pl' ? ' active' : '' ?>">PL</span>
                    <span class="lang-divider" aria-hidden="true">/</span>
                    <span class="lang-option<?= $activeLang === 'en' ? ' active' : '' ?>">EN</span>
                </button>
            </form>
        </div>
    </header>

    <?= $content ?>

    <footer class="app-footer">
        <div class="footer-col-left">
            <span><?= $escape($translate('footer.tagline')) ?></span>
        </div>
        <div class="footer-col-center">
            <a href="#"><?= $escape($translate('footer.rules')) ?></a>
            <a href="#"><?= $escape($translate('footer.policy')) ?></a>
            <a href="#"><?= $escape($translate('footer.patrons')) ?></a>
        </div>
        <div class="footer-col-right">
            <span>© 2026 HexTavern</span>
        </div>
    </footer>
</body>
</html>
