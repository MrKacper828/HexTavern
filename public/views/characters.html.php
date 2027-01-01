<?php
$stylesheets = ['/css/characters.css'];
$scripts = ['/js/characters.js'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$charactersJsI18n = isset($jsI18n) && is_callable($jsI18n) ? (string) $jsI18n('js.characters') : '{}';

$safeCampaignId = $escape($campaign->id() ?? $campaignId ?? 1);
$safeCampaignName = $escape($campaign->name() !== '' ? $campaign->name() : $translate('characters.unknown_campaign'));
$characters = is_array($characters ?? null) ? $characters : [];
$characterSubtitles = is_array($characterSubtitles ?? null) ? $characterSubtitles : [];

ob_start();
?>
<nav class="portal-nav" aria-label="<?= $escape($translate('nav.aria_main')) ?>">
    <a href="/campaigns" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.campaigns_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.campaigns_secondary')) ?></span>
    </a>
    <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link">
        <span class="link-primary"><?= $escape($translate('nav.game_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.game_secondary')) ?></span>
    </a>
    <a href="/campaigns/<?= $safeCampaignId ?>/characters" class="portal-link active" aria-current="page">
        <span class="link-primary"><?= $escape($translate('nav.characters_primary')) ?></span>
        <span class="link-secondary"><?= $escape($translate('nav.characters_secondary')) ?></span>
    </a>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="characters-chambers" data-campaign-id="<?= $safeCampaignId ?>" data-i18n="<?= $escape($charactersJsI18n) ?>">
    <div class="characters-shell">
        <header class="characters-header">
            <div class="characters-header-text">
                <h1 class="characters-title"><?= $escape($translate('characters.heading')) ?></h1>
                <p class="characters-campaign-name">
                    <i class="fa-solid fa-dungeon" aria-hidden="true"></i>
                    <span><?= $safeCampaignName ?></span>
                </p>
            </div>

            <form method="post" action="/campaigns/<?= $safeCampaignId ?>/characters" class="new-character-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                <button type="submit" class="new-scroll-btn">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span><?= $escape($translate('characters.new_scroll_btn')) ?></span>
                </button>
            </form>
        </header>

        <section class="characters-section" aria-labelledby="characters-list-heading">
            <h2 id="characters-list-heading" class="characters-section-title">
                <?= $escape($translate('characters.list_heading', ['count' => count($characters)])) ?>
            </h2>

            <ul class="characters-list"<?= $characters === [] ? ' hidden' : '' ?>>
                <?php foreach ($characters as $character): ?>
                    <?php
                    $numericCharacterId = $character->id();
                    $characterId = $escape($numericCharacterId);
                    $rawCharacterName = $character->name() !== '' ? $character->name() : $translate('characters.unnamed_character');
                    $characterName = $escape($rawCharacterName);
                    $rawSubtitle = trim((string) ($characterSubtitles[$numericCharacterId] ?? ''));
                    $characterSubtitle = $escape($rawSubtitle);
                    $rawAvatarPath = trim((string) ($character->avatarPath() ?? ''));
                    $avatarPath = $escape($rawAvatarPath);
                    ?>
                    <li class="character-card">
                        <div class="character-identity">
                            <?php if ($rawAvatarPath !== ''): ?>
                                <div class="character-avatar">
                                    <img src="<?= $avatarPath ?>" alt="<?= $escape($translate('table.portrait_alt', ['name' => $rawCharacterName])) ?>">
                                </div>
                            <?php else: ?>
                                <div class="character-avatar character-avatar-placeholder" aria-hidden="true">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                            <?php endif; ?>

                            <div class="character-info">
                                <h3 class="character-name"><?= $characterName ?></h3>
                                <?php if ($rawSubtitle !== ''): ?>
                                    <p class="character-subtitle"><?= $characterSubtitle ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="character-actions">
                            <a
                                href="/campaigns/<?= $safeCampaignId ?>/characters/<?= $characterId ?>"
                                class="open-scroll-btn"
                                data-character-id="<?= $characterId ?>"
                            >
                                <i class="fa-solid fa-scroll" aria-hidden="true"></i>
                                <span><?= $escape($translate('characters.open_scroll_btn')) ?></span>
                            </a>

                            <button
                                type="button"
                                class="delete-scroll-btn"
                                data-delete-trigger
                                data-character-id="<?= $characterId ?>"
                                data-character-name="<?= $characterName ?>"
                                aria-label="<?= $escape($translate('characters.delete_aria', ['name' => $rawCharacterName])) ?>"
                                title="<?= $escape($translate('characters.delete_title')) ?>"
                            >
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span><?= $escape($translate('characters.delete_btn')) ?></span>
                            </button>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div id="characters-empty" class="characters-empty"<?= $characters !== [] ? ' hidden' : '' ?>>
                <i class="fa-solid fa-scroll" aria-hidden="true"></i>
                <h3><?= $escape($translate('characters.empty_heading')) ?></h3>
                <p><?= $escape($translate('characters.empty_description')) ?></p>
            </div>

            <span id="characters-feedback" class="sr-only" aria-live="polite"></span>
        </section>
    </div>
</main>

<dialog
    id="delete-character-modal"
    class="delete-modal"
    aria-labelledby="delete-modal-title"
    aria-describedby="delete-modal-desc"
>
    <div class="delete-modal-content">
        <div class="delete-modal-icon" aria-hidden="true">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h2 id="delete-modal-title" class="delete-modal-title"><?= $escape($translate('characters.delete_modal_title')) ?></h2>
        <p id="delete-modal-desc" class="delete-modal-desc">
            <?= $escape($translate('characters.delete_modal_desc_before')) ?><strong id="delete-modal-character-name"><?= $escape($translate('characters.delete_modal_default_name')) ?></strong><?= $escape($translate('characters.delete_modal_desc_after')) ?>
        </p>
        <p id="delete-modal-error" class="delete-modal-error" role="alert" hidden></p>
        <div class="delete-modal-actions">
            <button type="button" class="modal-cancel-btn" data-modal-cancel>
                <span><?= $escape($translate('characters.delete_modal_cancel')) ?></span>
            </button>

            <button type="button" class="modal-confirm-btn" data-modal-confirm>
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                <span><?= $escape($translate('characters.delete_modal_confirm')) ?></span>
            </button>
        </div>
    </div>
</dialog>
