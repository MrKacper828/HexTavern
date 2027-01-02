<?php
$stylesheets = ['/css/campaigns.css'];
$scripts = ['/js/campaigns.js'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$campaignsJsI18n = isset($jsI18n) && is_callable($jsI18n) ? (string) $jsI18n('js.campaigns') : '{}';

$activeId = $activeCampaignId ?? null;
$gameTableUrl = $activeId !== null
    ? '/campaigns/' . $escape($activeId)
    : '/campaigns';
$charactersUrl = $activeId !== null
    ? '/campaigns/' . $escape($activeId) . '/characters'
    : '/campaigns';

ob_start();
?>
<nav class="portal-nav" aria-label="<?= $escape($translate('nav.aria_main')) ?>">
    <a href="/campaigns" class="portal-link active" aria-current="page">
        <span class="link-primary"><?= $escape($translate('nav.campaigns_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.campaigns_secondary')) ?></span>
    </a>
    <a href="<?= $gameTableUrl ?>" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.game_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.game_secondary')) ?></span>
    </a>
    <a href="<?= $charactersUrl ?>" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.characters_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.characters_secondary')) ?></span>
    </a>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="campaigns-chamber" data-i18n="<?= $escape($campaignsJsI18n) ?>">
    <div class="campaigns-shell">
        <header class="campaigns-header">
            <h1 class="campaigns-title"><?= $escape($translate('campaigns.heading')) ?></h1>
            <a href="/campaigns/create" class="forge-campaign-btn">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span><?= $escape($translate('campaigns.forge_btn')) ?></span>
            </a>
        </header>

        <?php if (!empty($flashMessage)): ?>
            <div class="campaigns-flash" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <span><?= $escape($flashMessage) ?></span>
            </div>
        <?php endif; ?>

        <section class="campaigns-section" aria-labelledby="campaigns-list-heading">
            <h2 id="campaigns-list-heading" class="campaigns-section-title">
                <?= $escape($translate('campaigns.list_heading', ['count' => count($campaigns)])) ?>
            </h2>

            <?php if ($campaigns === []): ?>
                <div class="campaigns-empty">
                    <i class="fa-solid fa-scroll" aria-hidden="true"></i>
                    <h3><?= $escape($translate('campaigns.empty_heading')) ?></h3>
                    <p><?= $escape($translate('campaigns.empty_description')) ?></p>
                </div>
            <?php else: ?>
                <ul class="campaigns-list">
                    <?php foreach ($campaigns as $campaign): ?>
                        <?php
                        $campaignId = $escape($campaign->id());
                        $campaignName = $escape($campaign->name());
                        $rawRoomCode = $campaign->roomCode();
                        $roomCode = $escape($rawRoomCode);
                        $rawLastPlayed = (string) ($lastPlayedLabels[$campaign->id()] ?? $translate('campaigns.not_played_yet'));
                        $dmDisplayName = $campaign->dmDisplayName();
                        $dmOwnerName = $dmDisplayName !== '' ? $dmDisplayName : $translate('campaigns.unknown_dm');
                        ?>
                        <li class="campaign-card">
                            <div class="campaign-info">
                                <h3 class="campaign-name">
                                    <a href="/campaigns/<?= $campaignId ?>"><?= $campaignName ?></a>
                                </h3>
                                <div class="campaign-meta-row">
                                    <p class="campaign-meta">
                                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                        <span><?= $escape($translate('campaigns.last_played_label', ['date' => $rawLastPlayed])) ?></span>
                                    </p>
                                    <?php $isCampaignLocked = $campaign->isLocked(); ?>
                                    <span class="campaign-lock-badge <?= $isCampaignLocked ? 'is-locked' : 'is-open' ?>">
                                        <i class="fa-solid <?= $isCampaignLocked ? 'fa-lock' : 'fa-lock-open' ?>" aria-hidden="true"></i>
                                        <span><?= $escape($translate($isCampaignLocked ? 'campaigns.status_locked' : 'campaigns.status_open')) ?></span>
                                    </span>
                                    <?php if ($isAdmin ?? false): ?>
                                        <span class="campaign-owner-badge">
                                            <i class="fa-solid fa-crown" aria-hidden="true"></i>
                                            <span><?= $escape($translate('campaigns.dm_owner_badge', ['name' => $dmOwnerName])) ?></span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="campaign-actions">
                                <div class="room-code-pill">
                                    <span class="room-code-label"><?= $escape($translate('campaigns.room_code_label')) ?></span>
                                    <code class="room-code-value"><?= $roomCode ?></code>
                                    <button
                                        type="button"
                                        class="room-code-copy"
                                        data-copy-code="<?= $roomCode ?>"
                                        aria-label="<?= $escape($translate('campaigns.copy_room_code_aria', ['code' => $rawRoomCode])) ?>"
                                        title="<?= $escape($translate('campaigns.copy_room_code_title')) ?>"
                                    >
                                        <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <a href="/campaigns/<?= $campaignId ?>" class="enter-room-btn">
                                    <?= $escape($translate('campaigns.enter_room_btn')) ?>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <span id="copy-feedback" class="sr-only" aria-live="polite"></span>
        </section>
    </div>
</main>
