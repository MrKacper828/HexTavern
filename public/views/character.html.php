<?php
$stylesheets = ['/css/character.css'];
$scripts = ['/js/character.js'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$characterJsI18n = isset($jsI18n) && is_callable($jsI18n) ? (string) $jsI18n('js.character') : '{}';

$isGuest = ($userRole ?? null) === 'guest';
$safeCampaignId = $escape($campaign->id() ?? $campaignId ?? 1);
$safeCampaignName = $escape($campaign->name() !== '' ? $campaign->name() : $translate('character.default_campaign'));
$safeCharacterId = $escape($character->id());
$activeTab = in_array(($activeTab ?? 'stats'), ['stats', 'paths', 'combat', 'spells', 'bio'], true)
    ? (string) $activeTab
    : 'stats';
$safeActiveTab = $escape($activeTab);

$formatModifier = static function (int $score) use ($character): string {
    $mod = $character->attributeModifierValue($score);

    return $mod >= 0 ? '+' . $mod : (string) $mod;
};

$primaryPath = $character->primaryPath();
$rawAvatarPath = trim((string) ($character->avatarPath() ?? ''));

$weapons = $character->weapons();
$features = $character->features();
$spells = $character->spells();
$errors = is_array($errors ?? null) ? $errors : [];
$flashMessage = is_string($flashMessage ?? null) ? trim($flashMessage) : '';

$attributes = [
    ['key' => 'strength', 'label' => $translate('character.attr_strength'), 'short' => $translate('character.attr_strength_short'), 'value' => $character->strength()],
    ['key' => 'agility', 'label' => $translate('character.attr_agility'), 'short' => $translate('character.attr_agility_short'), 'value' => $character->agility()],
    ['key' => 'intellect', 'label' => $translate('character.attr_intellect'), 'short' => $translate('character.attr_intellect_short'), 'value' => $character->intellect()],
    ['key' => 'will', 'label' => $translate('character.attr_will'), 'short' => $translate('character.attr_will_short'), 'value' => $character->will()],
];

$tabs = [
    ['key' => 'stats', 'label' => $translate('character.tab_stats'), 'icon' => 'fa-shield-halved'],
    ['key' => 'paths', 'label' => $translate('character.tab_paths'), 'icon' => 'fa-compass'],
    ['key' => 'combat', 'label' => $translate('character.tab_combat'), 'icon' => 'fa-khanda'],
    ['key' => 'spells', 'label' => $translate('character.tab_spells'), 'icon' => 'fa-wand-sparkles'],
    ['key' => 'bio', 'label' => $translate('character.tab_bio'), 'icon' => 'fa-feather-pointed'],
];

$rawPortraitName = $character->name() !== '' ? $character->name() : $translate('character.default_name');

ob_start();
?>
<nav class="portal-nav" aria-label="<?= $escape($translate('nav.aria_main')) ?>">
    <?php if ($isGuest): ?>
        <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link">
            <span class="link-primary"><?= $escape($translate('nav.game_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.game_secondary')) ?></span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>/my-character" class="portal-link active" aria-current="page">
            <span class="link-primary"><?= $escape($translate('nav.my_character_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.my_character_secondary')) ?></span>
        </a>
    <?php else: ?>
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
    <?php endif; ?>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="scroll-chamber" data-i18n="<?= $escape($characterJsI18n) ?>">
    <div class="scroll-shell">
        <div class="scroll-topbar">
            <div class="scroll-topbar-left">
                <?php if ($isGuest): ?>
                    <a href="/campaigns/<?= $safeCampaignId ?>" class="scroll-back-link">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <span><?= $escape($translate('character.back_to_table')) ?></span>
                    </a>
                <?php else: ?>
                    <a href="/campaigns/<?= $safeCampaignId ?>/characters" class="scroll-back-link">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <span><?= $escape($translate('character.back_to_scrolls')) ?></span>
                    </a>
                <?php endif; ?>

                <span class="scroll-campaign-tag">
                    <i class="fa-solid fa-dungeon" aria-hidden="true"></i>
                    <span><?= $safeCampaignName ?></span>
                </span>
            </div>

            <div class="scroll-topbar-actions">
                <span class="scroll-dirty-badge" data-dirty-indicator hidden>
                    <i class="fa-solid fa-circle" aria-hidden="true"></i>
                    <span><?= $escape($translate('character.unsaved_changes')) ?></span>
                </span>
                <button type="submit" form="character-scroll-form" class="save-scroll-btn save-scroll-btn-top">
                    <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                    <span><?= $escape($translate('character.save_scroll_btn')) ?></span>
                </button>
            </div>
        </div>

        <?php if ($flashMessage !== ''): ?>
            <div class="scroll-flash" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <span><?= $escape($flashMessage) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <ul class="form-errors scroll-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <li class="form-error-item"><?= $escape($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form
            method="post"
            action="/campaigns/<?= $safeCampaignId ?>/characters/<?= $safeCharacterId ?>"
            enctype="multipart/form-data"
            class="scroll-sheet"
            id="character-scroll-form"
            data-initial-dirty="<?= $errors !== [] ? 'true' : 'false' ?>"
            novalidate
        >
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
            <input type="hidden" name="active_tab" id="active-tab-input" value="<?= $safeActiveTab ?>">

            <header class="scroll-header">
                <div class="scroll-identity-row">
                    <div class="scroll-portrait-column">
                        <div class="scroll-portrait<?= $rawAvatarPath === '' ? ' scroll-portrait-placeholder' : '' ?>" id="portrait-preview-box">
                            <img
                                id="portrait-preview-img"
                                src="<?= $escape($rawAvatarPath) ?>"
                                alt="<?= $escape($translate('table.portrait_alt', ['name' => $rawPortraitName])) ?>"
                                <?= $rawAvatarPath === '' ? 'hidden' : '' ?>
                            >
                            <i
                                id="portrait-placeholder-icon"
                                class="fa-solid fa-user"
                                aria-hidden="true"
                                <?= $rawAvatarPath !== '' ? 'hidden' : '' ?>
                            ></i>
                        </div>

                        <div class="portrait-actions">
                            <input
                                type="file"
                                id="avatar-file-input"
                                name="avatar"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only"
                            >
                            <label for="avatar-file-input" class="portrait-upload-btn">
                                <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                <span id="portrait-upload-label"><?= $escape($rawAvatarPath !== '' ? $translate('character.portrait_change') : $translate('character.portrait_upload')) ?></span>
                            </label>

                            <input type="hidden" name="remove_avatar" id="remove-avatar-input" value="0">
                            <button
                                type="button"
                                id="remove-portrait-btn"
                                class="portrait-remove-btn"
                                <?= $rawAvatarPath === '' ? 'hidden' : '' ?>
                                title="<?= $escape($translate('character.portrait_remove_title')) ?>"
                                aria-label="<?= $escape($translate('character.portrait_remove_title')) ?>"
                            >
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span><?= $escape($translate('character.portrait_remove_btn')) ?></span>
                            </button>
                        </div>

                        <span id="portrait-hint" class="portrait-hint"><?= $escape($translate('character.portrait_hint')) ?></span>
                    </div>

                    <div class="scroll-identity-fields">
                        <div class="scroll-name-group">
                            <label for="char-name" class="sr-only"><?= $escape($translate('character.name_label')) ?></label>
                            <input
                                id="char-name"
                                name="name"
                                type="text"
                                class="scroll-name-input"
                                maxlength="120"
                                required
                                value="<?= $escape($character->name()) ?>"
                                placeholder="<?= $escape($translate('character.name_placeholder')) ?>"
                            >
                        </div>

                        <div class="scroll-meta-grid">
                            <label class="scroll-inline-field">
                                <span class="scroll-inline-label"><?= $escape($translate('character.ancestry_label')) ?></span>
                                <input
                                    type="text"
                                    name="ancestry"
                                    maxlength="80"
                                    value="<?= $escape($character->ancestry()) ?>"
                                    placeholder="<?= $escape($translate('character.ancestry_placeholder')) ?>"
                                >
                            </label>

                            <label class="scroll-inline-field scroll-level-field">
                                <span class="scroll-inline-label"><?= $escape($translate('character.level_label')) ?></span>
                                <input
                                    type="number"
                                    name="level"
                                    min="0"
                                    max="20"
                                    value="<?= $character->level() ?>"
                                >
                            </label>

                            <div class="scroll-path-pill">
                                <span class="scroll-inline-label"><?= $escape($translate('character.active_path_label')) ?></span>
                                <strong id="header-active-path"><?= $escape($primaryPath !== '' ? $primaryPath : $translate('character.unaligned')) ?></strong>
                            </div>

                            <?php if ($isGuest): ?>
                                <div class="scroll-path-pill">
                                    <span class="scroll-inline-label"><?= $escape($translate('character.player_label')) ?></span>
                                    <strong><?= $escape($character->playerName() ?? $userName ?? $translate('character.guest_fallback')) ?></strong>
                                </div>
                            <?php else: ?>
                                <label class="scroll-inline-field">
                                    <span class="scroll-inline-label"><?= $escape($translate('character.assigned_player_label')) ?></span>
                                    <input
                                        type="text"
                                        name="player_name"
                                        maxlength="80"
                                        value="<?= $escape($character->playerName() ?? '') ?>"
                                        placeholder="<?= $escape($translate('character.assigned_player_placeholder')) ?>"
                                    >
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="scroll-combat-strip">
                    <div class="combat-tile combat-tile-hp">
                        <span class="combat-tile-label"><?= $escape($translate('character.hit_points_label')) ?></span>
                        <div class="hp-pair-inputs">
                            <label for="char-hp-current" class="sr-only"><?= $escape($translate('character.hp_current_label')) ?></label>
                            <input
                                id="char-hp-current"
                                name="hp_current"
                                type="number"
                                min="0"
                                max="9999"
                                class="combat-number-input combat-hp-current"
                                value="<?= $character->hpCurrent() ?>"
                            >
                            <span class="hp-slash" aria-hidden="true">/</span>
                            <label for="char-hp-max" class="sr-only"><?= $escape($translate('character.hp_max_label')) ?></label>
                            <input
                                id="char-hp-max"
                                name="hp_max"
                                type="number"
                                min="1"
                                max="9999"
                                class="combat-number-input combat-hp-max"
                                value="<?= $character->hpMax() ?>"
                            >
                        </div>
                    </div>

                    <label class="combat-tile">
                        <span class="combat-tile-label"><?= $escape($translate('character.defense_label')) ?></span>
                        <input
                            name="defense"
                            type="number"
                            min="0"
                            max="999"
                            class="combat-number-input"
                            value="<?= $character->defense() ?>"
                        >
                    </label>

                    <label class="combat-tile">
                        <span class="combat-tile-label"><?= $escape($translate('character.speed_label')) ?></span>
                        <input
                            name="speed"
                            type="number"
                            min="0"
                            max="999"
                            class="combat-number-input"
                            value="<?= $character->speed() ?>"
                        >
                    </label>

                    <label class="combat-tile">
                        <span class="combat-tile-label"><?= $escape($translate('character.perception_label')) ?></span>
                        <input
                            name="perception"
                            type="number"
                            min="0"
                            max="999"
                            class="combat-number-input"
                            value="<?= $character->perception() ?>"
                        >
                    </label>
                </div>
            </header>

            <div class="scroll-tabs" role="tablist" aria-label="<?= $escape($translate('character.tabs_aria')) ?>">
                <?php foreach ($tabs as $tab): ?>
                    <?php $isSelected = $activeTab === $tab['key']; ?>
                    <button
                        type="button"
                        role="tab"
                        id="tab-btn-<?= $escape($tab['key']) ?>"
                        class="scroll-tab-btn<?= $isSelected ? ' is-active' : '' ?>"
                        aria-selected="<?= $isSelected ? 'true' : 'false' ?>"
                        aria-controls="tab-panel-<?= $escape($tab['key']) ?>"
                        data-tab="<?= $escape($tab['key']) ?>"
                    >
                        <i class="fa-solid <?= $escape($tab['icon']) ?>" aria-hidden="true"></i>
                        <span><?= $escape($tab['label']) ?><?php if ($tab['key'] === 'spells'): ?> <span id="spells-tab-count">(<?= count($spells) ?>)</span><?php endif; ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="scroll-panels">
                <section
                    id="tab-panel-stats"
                    class="scroll-panel"
                    role="tabpanel"
                    aria-labelledby="tab-btn-stats"
                    data-tab-panel="stats"
                    <?= $activeTab === 'stats' ? '' : 'hidden' ?>
                >
                    <h2 class="scroll-section-heading"><?= $escape($translate('character.section_core_attrs')) ?></h2>
                    <div class="attributes-grid">
                        <?php foreach ($attributes as $attr): ?>
                            <div class="attribute-card">
                                <span class="attribute-label"><?= $escape($attr['label']) ?></span>
                                <strong class="attribute-modifier" data-attr-mod="<?= $escape($attr['key']) ?>">
                                    <?= $escape($formatModifier($attr['value'])) ?>
                                </strong>
                                <label class="attribute-score-wrap">
                                    <span class="sr-only"><?= $escape($translate('character.attr_score_aria', ['label' => $attr['label']])) ?></span>
                                    <input
                                        type="number"
                                        name="<?= $escape($attr['key']) ?>"
                                        min="1"
                                        max="30"
                                        class="attribute-score-input"
                                        data-attr-input="<?= $escape($attr['key']) ?>"
                                        value="<?= $attr['value'] ?>"
                                    >
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <h2 class="scroll-section-heading"><?= $escape($translate('character.section_secondary_traits')) ?></h2>
                    <div class="secondary-stats-grid">
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.healing_rate_label')) ?></span>
                            <input type="number" name="healing_rate" min="0" max="999" value="<?= $character->healingRate() ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.power_label')) ?></span>
                            <input type="number" name="power" min="0" max="99" value="<?= $character->power() ?>">
                        </label>
                        <label class="field-box field-box-warning">
                            <span class="field-label"><?= $escape($translate('character.insanity_label')) ?></span>
                            <input type="number" name="insanity" min="0" max="99" value="<?= $character->insanity() ?>">
                        </label>
                        <label class="field-box field-box-warning">
                            <span class="field-label"><?= $escape($translate('character.corruption_label')) ?></span>
                            <input type="number" name="corruption" min="0" max="99" value="<?= $character->corruption() ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.size_label')) ?></span>
                            <input type="text" name="size" maxlength="30" value="<?= $escape($character->size()) ?>">
                        </label>
                    </div>

                    <div class="two-col-fields">
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.languages_label')) ?></span>
                            <textarea name="languages" rows="2" placeholder="<?= $escape($translate('character.languages_placeholder')) ?>"><?= $escape($character->languages()) ?></textarea>
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.professions_label')) ?></span>
                            <textarea name="professions" rows="2" placeholder="<?= $escape($translate('character.professions_placeholder')) ?>"><?= $escape($character->professions()) ?></textarea>
                        </label>
                    </div>

                    <label class="field-box">
                        <span class="field-label"><?= $escape($translate('character.racial_talents_label')) ?></span>
                        <textarea name="racial_talents" rows="3" placeholder="<?= $escape($translate('character.racial_talents_placeholder')) ?>"><?= $escape($character->racialTalents()) ?></textarea>
                    </label>
                </section>

                <section
                    id="tab-panel-paths"
                    class="scroll-panel"
                    role="tabpanel"
                    aria-labelledby="tab-btn-paths"
                    data-tab-panel="paths"
                    <?= $activeTab === 'paths' ? '' : 'hidden' ?>
                >
                    <div class="panel-subheader">
                        <h2 class="scroll-section-heading"><?= $escape($translate('character.section_features')) ?></h2>
                        <button type="button" id="add-feature-btn" class="add-row-btn">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span><?= $escape($translate('character.add_feature_btn')) ?></span>
                        </button>
                    </div>

                    <div id="features-list" class="repeatable-list">
                        <?php foreach ($features as $feature): ?>
                            <?php
                            $fUsesCurrent = $feature->usesCurrent();
                            $fUsesMax = $feature->usesMax();
                            ?>
                            <div class="repeatable-card feature-card-item" data-repeatable-item>
                                <div class="feature-top-row">
                                    <label class="field-box feature-name-field">
                                        <span class="field-label"><?= $escape($translate('character.feature_name_label')) ?></span>
                                        <input type="text" name="features_name[]" maxlength="120" value="<?= $escape($feature->name()) ?>" placeholder="<?= $escape($translate('character.feature_name_placeholder')) ?>">
                                    </label>

                                    <div class="uses-counter-group" data-counter-group>
                                        <span class="field-label"><?= $escape($translate('character.uses_label')) ?></span>
                                        <div class="uses-counter-controls">
                                            <button type="button" class="counter-step-btn" data-counter-step="-1" aria-label="<?= $escape($translate('character.decrease_feature_uses_aria')) ?>">-</button>
                                            <input type="number" name="features_uses_current[]" min="0" max="999" class="counter-input" data-counter-current value="<?= $fUsesCurrent ?>" aria-label="<?= $escape($translate('character.current_feature_uses_aria')) ?>">
                                            <span class="counter-slash" aria-hidden="true">/</span>
                                            <input type="number" name="features_uses_max[]" min="0" max="999" class="counter-input" data-counter-max value="<?= $fUsesMax ?>" aria-label="<?= $escape($translate('character.max_feature_uses_aria')) ?>">
                                            <button type="button" class="counter-step-btn" data-counter-step="1" aria-label="<?= $escape($translate('character.increase_feature_uses_aria')) ?>">+</button>
                                        </div>
                                    </div>

                                    <button type="button" class="remove-row-btn" data-remove-row aria-label="<?= $escape($translate('character.remove_feature_aria')) ?>" title="<?= $escape($translate('character.remove_feature_aria')) ?>">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.description_label')) ?></span>
                                    <textarea name="features_description[]" rows="2" placeholder="<?= $escape($translate('character.feature_desc_placeholder')) ?>"><?= $escape($feature->description()) ?></textarea>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="features-empty" class="repeatable-empty"<?= $features !== [] ? ' hidden' : '' ?>>
                        <?= $escape($translate('character.features_empty')) ?>
                    </p>

                    <h2 class="scroll-section-heading"><?= $escape($translate('character.section_paths')) ?></h2>
                    <div class="paths-stack">
                        <fieldset class="path-fieldset">
                            <legend><?= $escape($translate('character.novice_path_legend')) ?></legend>
                            <div class="two-col-fields">
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.path_name_label')) ?></span>
                                    <input type="text" name="novice_path" maxlength="80" data-path-input value="<?= $escape($character->novicePath()) ?>" placeholder="<?= $escape($translate('character.novice_path_placeholder')) ?>">
                                </label>
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.training_label')) ?></span>
                                    <input type="text" name="novice_training" value="<?= $escape($character->noviceTraining()) ?>" placeholder="<?= $escape($translate('character.training_placeholder')) ?>">
                                </label>
                            </div>
                            <label class="field-box">
                                <span class="field-label"><?= $escape($translate('character.novice_talents_label')) ?></span>
                                <textarea name="novice_talents" rows="2"><?= $escape($character->noviceTalents()) ?></textarea>
                            </label>
                        </fieldset>

                        <fieldset class="path-fieldset">
                            <legend><?= $escape($translate('character.expert_path_legend')) ?></legend>
                            <div class="two-col-fields">
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.path_name_label')) ?></span>
                                    <input type="text" name="expert_path" maxlength="80" data-path-input value="<?= $escape($character->expertPath()) ?>" placeholder="<?= $escape($translate('character.expert_path_placeholder')) ?>">
                                </label>
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.expert_goal_label')) ?></span>
                                    <input type="text" name="expert_goal" value="<?= $escape($character->expertGoal()) ?>" placeholder="<?= $escape($translate('character.expert_goal_placeholder')) ?>">
                                </label>
                            </div>
                            <label class="field-box">
                                <span class="field-label"><?= $escape($translate('character.story_background_label')) ?></span>
                                <textarea name="expert_story" rows="2"><?= $escape($character->expertStory()) ?></textarea>
                            </label>
                            <label class="field-box">
                                <span class="field-label"><?= $escape($translate('character.expert_talents_label')) ?></span>
                                <textarea name="expert_talents" rows="2"><?= $escape($character->expertTalents()) ?></textarea>
                            </label>
                        </fieldset>

                        <fieldset class="path-fieldset">
                            <legend><?= $escape($translate('character.master_path_legend')) ?></legend>
                            <div class="two-col-fields">
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.path_name_label')) ?></span>
                                    <input type="text" name="master_path" maxlength="80" data-path-input value="<?= $escape($character->masterPath()) ?>" placeholder="<?= $escape($translate('character.master_path_placeholder')) ?>">
                                </label>
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.master_quest_label')) ?></span>
                                    <input type="text" name="master_quest" value="<?= $escape($character->masterQuest()) ?>" placeholder="<?= $escape($translate('character.master_quest_placeholder')) ?>">
                                </label>
                            </div>
                            <label class="field-box">
                                <span class="field-label"><?= $escape($translate('character.story_background_label')) ?></span>
                                <textarea name="master_story" rows="2"><?= $escape($character->masterStory()) ?></textarea>
                            </label>
                            <label class="field-box">
                                <span class="field-label"><?= $escape($translate('character.master_talents_label')) ?></span>
                                <textarea name="master_talents" rows="2"><?= $escape($character->masterTalents()) ?></textarea>
                            </label>
                        </fieldset>
                    </div>
                </section>

                <section
                    id="tab-panel-combat"
                    class="scroll-panel"
                    role="tabpanel"
                    aria-labelledby="tab-btn-combat"
                    data-tab-panel="combat"
                    <?= $activeTab === 'combat' ? '' : 'hidden' ?>
                >
                    <div class="panel-subheader">
                        <h2 class="scroll-section-heading"><?= $escape($translate('character.section_weapons')) ?></h2>
                        <button type="button" id="add-weapon-btn" class="add-row-btn">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span><?= $escape($translate('character.add_weapon_btn')) ?></span>
                        </button>
                    </div>

                    <div id="weapons-list" class="repeatable-list">
                        <?php foreach ($weapons as $weapon): ?>
                            <div class="repeatable-card weapon-card-item" data-repeatable-item>
                                <div class="weapon-fields-grid">
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.weapon_name_label')) ?></span>
                                        <input type="text" name="weapons_name[]" maxlength="120" value="<?= $escape($weapon->name()) ?>" placeholder="<?= $escape($translate('character.weapon_name_placeholder')) ?>">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.weapon_grip_label')) ?></span>
                                        <input type="text" name="weapons_grip[]" maxlength="60" value="<?= $escape($weapon->grip()) ?>" placeholder="<?= $escape($translate('character.weapon_grip_placeholder')) ?>">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.weapon_damage_label')) ?></span>
                                        <input type="text" name="weapons_damage[]" maxlength="60" value="<?= $escape($weapon->damage()) ?>" placeholder="<?= $escape($translate('character.weapon_damage_placeholder')) ?>">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.weapon_to_hit_label')) ?></span>
                                        <input type="text" name="weapons_attack_bonus[]" maxlength="30" value="<?= $escape($weapon->attackBonus()) ?>" placeholder="<?= $escape($translate('character.weapon_to_hit_placeholder')) ?>">
                                    </label>
                                    <button type="button" class="remove-row-btn" data-remove-row aria-label="<?= $escape($translate('character.remove_weapon_aria')) ?>" title="<?= $escape($translate('character.remove_weapon_aria')) ?>">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.weapon_properties_label')) ?></span>
                                    <input type="text" name="weapons_properties[]" value="<?= $escape($weapon->properties()) ?>" placeholder="<?= $escape($translate('character.weapon_properties_placeholder')) ?>">
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="weapons-empty" class="repeatable-empty"<?= $weapons !== [] ? ' hidden' : '' ?>>
                        <?= $escape($translate('character.weapons_empty')) ?>
                    </p>

                    <h2 class="scroll-section-heading"><?= $escape($translate('character.section_armor_shield')) ?></h2>
                    <div class="two-col-fields">
                        <div class="subpanel-card">
                            <div class="two-col-fields">
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.armor_label')) ?></span>
                                    <input type="text" name="armor_name" maxlength="120" value="<?= $escape($character->armorName()) ?>" placeholder="<?= $escape($translate('character.armor_placeholder')) ?>">
                                </label>
                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.armor_defense_label')) ?></span>
                                    <input type="text" name="armor_defense" maxlength="40" value="<?= $escape($character->armorDefense()) ?>" placeholder="<?= $escape($translate('character.armor_defense_placeholder')) ?>">
                                </label>
                            </div>
                            <label class="field-box">
                                <span class="field-label"><?= $escape($translate('character.armor_properties_label')) ?></span>
                                <input type="text" name="armor_properties" value="<?= $escape($character->armorProperties()) ?>">
                            </label>
                        </div>

                        <div class="subpanel-card">
                            <label class="field-box">
                                <span class="field-label"><?= $escape($translate('character.shield_label')) ?></span>
                                <input type="text" name="shield_name" maxlength="120" value="<?= $escape($character->shieldName()) ?>" placeholder="<?= $escape($translate('character.shield_placeholder')) ?>">
                            </label>
                            <label class="field-box">
                                <span class="field-label"><?= $escape($translate('character.shield_properties_label')) ?></span>
                                <input type="text" name="shield_properties" value="<?= $escape($character->shieldProperties()) ?>" placeholder="<?= $escape($translate('character.shield_properties_placeholder')) ?>">
                            </label>
                        </div>
                    </div>

                    <h2 class="scroll-section-heading"><?= $escape($translate('character.section_wealth_gear')) ?></h2>
                    <div class="two-col-fields">
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.wealth_tier_label')) ?></span>
                            <input type="text" name="wealth_tier" maxlength="60" value="<?= $escape($character->wealthTier()) ?>" placeholder="<?= $escape($translate('character.wealth_tier_placeholder')) ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.wealth_coins_label')) ?></span>
                            <input type="text" name="wealth_coins" maxlength="120" value="<?= $escape($character->wealthCoins()) ?>" placeholder="<?= $escape($translate('character.wealth_coins_placeholder')) ?>">
                        </label>
                    </div>
                    <label class="field-box">
                        <span class="field-label"><?= $escape($translate('character.gear_label')) ?></span>
                        <textarea name="gear" rows="4" placeholder="<?= $escape($translate('character.gear_placeholder')) ?>"><?= $escape($character->gear()) ?></textarea>
                    </label>
                </section>

                <section
                    id="tab-panel-spells"
                    class="scroll-panel"
                    role="tabpanel"
                    aria-labelledby="tab-btn-spells"
                    data-tab-panel="spells"
                    <?= $activeTab === 'spells' ? '' : 'hidden' ?>
                >
                    <div class="panel-subheader">
                        <h2 class="scroll-section-heading"><?= $escape($translate('character.section_spells')) ?></h2>
                        <button type="button" id="add-spell-btn" class="add-row-btn">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span><?= $escape($translate('character.add_spell_btn')) ?></span>
                        </button>
                    </div>

                    <div id="spells-list" class="repeatable-list">
                        <?php foreach ($spells as $spell): ?>
                            <?php
                            $sUsesCurrent = $spell->usesCurrent();
                            $sUsesMax = $spell->usesMax();
                            ?>
                            <div class="repeatable-card spell-card-item" data-repeatable-item>
                                <div class="spell-top-row">
                                    <label class="field-box spell-name-field">
                                        <span class="field-label"><?= $escape($translate('character.spell_name_label')) ?></span>
                                        <input type="text" name="spells_name[]" maxlength="120" value="<?= $escape($spell->name()) ?>" placeholder="<?= $escape($translate('character.spell_name_placeholder')) ?>">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.spell_tradition_label')) ?></span>
                                        <input type="text" name="spells_tradition[]" maxlength="80" value="<?= $escape($spell->tradition()) ?>" placeholder="<?= $escape($translate('character.spell_tradition_placeholder')) ?>">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.spell_type_label')) ?></span>
                                        <input type="text" name="spells_type[]" maxlength="40" value="<?= $escape($spell->spellType()) ?>" placeholder="<?= $escape($translate('character.spell_type_placeholder')) ?>">
                                    </label>
                                    <label class="field-box spell-rank-field">
                                        <span class="field-label"><?= $escape($translate('character.spell_rank_label')) ?></span>
                                        <input type="number" name="spells_rank[]" min="0" max="10" value="<?= $spell->spellRank() ?>">
                                    </label>

                                    <div class="uses-counter-group" data-counter-group>
                                        <span class="field-label"><?= $escape($translate('character.spell_castings_label')) ?></span>
                                        <div class="uses-counter-controls">
                                            <button type="button" class="counter-step-btn" data-counter-step="-1" aria-label="<?= $escape($translate('character.decrease_spell_castings_aria')) ?>">-</button>
                                            <input type="number" name="spells_uses_current[]" min="0" max="999" class="counter-input" data-counter-current value="<?= $sUsesCurrent ?>" aria-label="<?= $escape($translate('character.current_spell_castings_aria')) ?>">
                                            <span class="counter-slash" aria-hidden="true">/</span>
                                            <input type="number" name="spells_uses_max[]" min="0" max="999" class="counter-input" data-counter-max value="<?= $sUsesMax ?>" aria-label="<?= $escape($translate('character.max_spell_castings_aria')) ?>">
                                            <button type="button" class="counter-step-btn" data-counter-step="1" aria-label="<?= $escape($translate('character.increase_spell_castings_aria')) ?>">+</button>
                                        </div>
                                    </div>

                                    <button type="button" class="remove-row-btn" data-remove-row aria-label="<?= $escape($translate('character.remove_spell_aria')) ?>" title="<?= $escape($translate('character.remove_spell_aria')) ?>">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div class="three-col-fields">
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.spell_requirements_label')) ?></span>
                                        <input type="text" name="spells_requirements[]" value="<?= $escape($spell->requirements()) ?>" placeholder="<?= $escape($translate('character.spell_requirements_placeholder')) ?>">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.spell_target_label')) ?></span>
                                        <input type="text" name="spells_target_area[]" maxlength="120" value="<?= $escape($spell->targetArea()) ?>" placeholder="<?= $escape($translate('character.spell_target_placeholder')) ?>">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label"><?= $escape($translate('character.spell_duration_label')) ?></span>
                                        <input type="text" name="spells_duration[]" maxlength="80" value="<?= $escape($spell->duration()) ?>" placeholder="<?= $escape($translate('character.spell_duration_placeholder')) ?>">
                                    </label>
                                </div>

                                <label class="field-box">
                                    <span class="field-label"><?= $escape($translate('character.spell_effect_label')) ?></span>
                                    <textarea name="spells_description[]" rows="2" placeholder="<?= $escape($translate('character.spell_effect_placeholder')) ?>"><?= $escape($spell->description()) ?></textarea>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="spells-empty" class="repeatable-empty"<?= $spells !== [] ? ' hidden' : '' ?>>
                        <?= $escape($translate('character.spells_empty')) ?>
                    </p>
                </section>

                <section
                    id="tab-panel-bio"
                    class="scroll-panel"
                    role="tabpanel"
                    aria-labelledby="tab-btn-bio"
                    data-tab-panel="bio"
                    <?= $activeTab === 'bio' ? '' : 'hidden' ?>
                >
                    <div class="bio-section-header">
                        <h2 class="scroll-section-heading"><?= $escape($translate('character.section_public_identity')) ?></h2>
                        <span class="visibility-badge visibility-public"><?= $escape($translate('character.badge_visible_party')) ?></span>
                    </div>

                    <label class="field-box">
                        <span class="field-label"><?= $escape($translate('character.appearance_label')) ?></span>
                        <textarea name="appearance" rows="3" placeholder="<?= $escape($translate('character.appearance_placeholder')) ?>"><?= $escape($character->appearance()) ?></textarea>
                    </label>

                    <div class="four-col-fields">
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.age_label')) ?></span>
                            <input type="text" name="age" maxlength="40" value="<?= $escape($character->age()) ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.gender_label')) ?></span>
                            <input type="text" name="gender" maxlength="40" value="<?= $escape($character->gender()) ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.build_label')) ?></span>
                            <input type="text" name="build" maxlength="80" value="<?= $escape($character->build()) ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.religion_label')) ?></span>
                            <input type="text" name="religion" maxlength="120" value="<?= $escape($character->religion()) ?>">
                        </label>
                    </div>

                    <div class="bio-section-header bio-section-private">
                        <h2 class="scroll-section-heading"><?= $escape($translate('character.section_private_history')) ?></h2>
                        <span class="visibility-badge visibility-private"><?= $escape($translate('character.badge_owner_dm_only')) ?></span>
                    </div>

                    <div class="two-col-fields">
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.personality_label')) ?></span>
                            <textarea name="personality" rows="3"><?= $escape($character->personality()) ?></textarea>
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.background_label')) ?></span>
                            <textarea name="background" rows="3"><?= $escape($character->background()) ?></textarea>
                        </label>
                    </div>

                    <div class="two-col-fields">
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.quirk_label')) ?></span>
                            <textarea name="quirk" rows="3"><?= $escape($character->quirk()) ?></textarea>
                        </label>
                        <label class="field-box">
                            <span class="field-label"><?= $escape($translate('character.private_notes_label')) ?></span>
                            <textarea name="private_notes" rows="3" placeholder="<?= $escape($translate('character.private_notes_placeholder')) ?>"><?= $escape($character->privateNotes()) ?></textarea>
                        </label>
                    </div>
                </section>
            </div>

            <footer class="scroll-footer">
                <span id="scroll-dirty-status" class="scroll-dirty-status" data-dirty-indicator hidden><?= $escape($translate('character.unsaved_changes')) ?></span>
                <button type="submit" class="save-scroll-btn">
                    <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                    <span><?= $escape($translate('character.save_character_scroll_btn')) ?></span>
                </button>
            </footer>
        </form>
    </div>

    <span id="character-feedback" class="sr-only" aria-live="polite"></span>
</main>

<template id="weapon-row-template">
    <div class="repeatable-card weapon-card-item" data-repeatable-item>
        <div class="weapon-fields-grid">
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.weapon_name_label')) ?></span>
                <input type="text" name="weapons_name[]" maxlength="120" placeholder="<?= $escape($translate('character.weapon_name_template_placeholder')) ?>">
            </label>
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.weapon_grip_label')) ?></span>
                <input type="text" name="weapons_grip[]" maxlength="60" placeholder="<?= $escape($translate('character.weapon_grip_template_placeholder')) ?>">
            </label>
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.weapon_damage_label')) ?></span>
                <input type="text" name="weapons_damage[]" maxlength="60" placeholder="<?= $escape($translate('character.weapon_damage_template_placeholder')) ?>">
            </label>
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.weapon_to_hit_label')) ?></span>
                <input type="text" name="weapons_attack_bonus[]" maxlength="30" placeholder="<?= $escape($translate('character.weapon_to_hit_template_placeholder')) ?>">
            </label>
            <button type="button" class="remove-row-btn" data-remove-row aria-label="<?= $escape($translate('character.remove_weapon_aria')) ?>" title="<?= $escape($translate('character.remove_weapon_aria')) ?>">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        </div>
        <label class="field-box">
            <span class="field-label"><?= $escape($translate('character.weapon_properties_label')) ?></span>
            <input type="text" name="weapons_properties[]" placeholder="<?= $escape($translate('character.weapon_properties_template_placeholder')) ?>">
        </label>
    </div>
</template>

<template id="feature-row-template">
    <div class="repeatable-card feature-card-item" data-repeatable-item>
        <div class="feature-top-row">
            <label class="field-box feature-name-field">
                <span class="field-label"><?= $escape($translate('character.feature_name_label')) ?></span>
                <input type="text" name="features_name[]" maxlength="120" placeholder="<?= $escape($translate('character.feature_name_template_placeholder')) ?>">
            </label>

            <div class="uses-counter-group" data-counter-group>
                <span class="field-label"><?= $escape($translate('character.uses_label')) ?></span>
                <div class="uses-counter-controls">
                    <button type="button" class="counter-step-btn" data-counter-step="-1" aria-label="<?= $escape($translate('character.decrease_feature_uses_aria')) ?>">-</button>
                    <input type="number" name="features_uses_current[]" min="0" max="999" class="counter-input" data-counter-current value="0" aria-label="<?= $escape($translate('character.current_feature_uses_aria')) ?>">
                    <span class="counter-slash" aria-hidden="true">/</span>
                    <input type="number" name="features_uses_max[]" min="0" max="999" class="counter-input" data-counter-max value="0" aria-label="<?= $escape($translate('character.max_feature_uses_aria')) ?>">
                    <button type="button" class="counter-step-btn" data-counter-step="1" aria-label="<?= $escape($translate('character.increase_feature_uses_aria')) ?>">+</button>
                </div>
            </div>

            <button type="button" class="remove-row-btn" data-remove-row aria-label="<?= $escape($translate('character.remove_feature_aria')) ?>" title="<?= $escape($translate('character.remove_feature_aria')) ?>">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        </div>

        <label class="field-box">
            <span class="field-label"><?= $escape($translate('character.description_label')) ?></span>
            <textarea name="features_description[]" rows="2" placeholder="<?= $escape($translate('character.feature_desc_placeholder')) ?>"></textarea>
        </label>
    </div>
</template>

<template id="spell-row-template">
    <div class="repeatable-card spell-card-item" data-repeatable-item>
        <div class="spell-top-row">
            <label class="field-box spell-name-field">
                <span class="field-label"><?= $escape($translate('character.spell_name_label')) ?></span>
                <input type="text" name="spells_name[]" maxlength="120" placeholder="<?= $escape($translate('character.spell_name_placeholder')) ?>">
            </label>
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.spell_tradition_label')) ?></span>
                <input type="text" name="spells_tradition[]" maxlength="80" placeholder="<?= $escape($translate('character.spell_tradition_placeholder')) ?>">
            </label>
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.spell_type_label')) ?></span>
                <input type="text" name="spells_type[]" maxlength="40" placeholder="<?= $escape($translate('character.spell_type_placeholder')) ?>">
            </label>
            <label class="field-box spell-rank-field">
                <span class="field-label"><?= $escape($translate('character.spell_rank_label')) ?></span>
                <input type="number" name="spells_rank[]" min="0" max="10" value="0">
            </label>

            <div class="uses-counter-group" data-counter-group>
                <span class="field-label"><?= $escape($translate('character.spell_castings_label')) ?></span>
                <div class="uses-counter-controls">
                    <button type="button" class="counter-step-btn" data-counter-step="-1" aria-label="<?= $escape($translate('character.decrease_spell_castings_aria')) ?>">-</button>
                    <input type="number" name="spells_uses_current[]" min="0" max="999" class="counter-input" data-counter-current value="1" aria-label="<?= $escape($translate('character.current_spell_castings_aria')) ?>">
                    <span class="counter-slash" aria-hidden="true">/</span>
                    <input type="number" name="spells_uses_max[]" min="0" max="999" class="counter-input" data-counter-max value="1" aria-label="<?= $escape($translate('character.max_spell_castings_aria')) ?>">
                    <button type="button" class="counter-step-btn" data-counter-step="1" aria-label="<?= $escape($translate('character.increase_spell_castings_aria')) ?>">+</button>
                </div>
            </div>

            <button type="button" class="remove-row-btn" data-remove-row aria-label="<?= $escape($translate('character.remove_spell_aria')) ?>" title="<?= $escape($translate('character.remove_spell_aria')) ?>">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        </div>

        <div class="three-col-fields">
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.spell_requirements_label')) ?></span>
                <input type="text" name="spells_requirements[]" placeholder="<?= $escape($translate('character.spell_requirements_placeholder')) ?>">
            </label>
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.spell_target_label')) ?></span>
                <input type="text" name="spells_target_area[]" maxlength="120" placeholder="<?= $escape($translate('character.spell_target_placeholder')) ?>">
            </label>
            <label class="field-box">
                <span class="field-label"><?= $escape($translate('character.spell_duration_label')) ?></span>
                <input type="text" name="spells_duration[]" maxlength="80" placeholder="<?= $escape($translate('character.spell_duration_placeholder')) ?>">
            </label>
        </div>

        <label class="field-box">
            <span class="field-label"><?= $escape($translate('character.spell_effect_label')) ?></span>
            <textarea name="spells_description[]" rows="2" placeholder="<?= $escape($translate('character.spell_effect_placeholder')) ?>"></textarea>
        </label>
    </div>
</template>

<dialog
    id="unsaved-changes-modal"
    class="unsaved-modal"
    aria-labelledby="unsaved-modal-title"
    aria-describedby="unsaved-modal-desc"
>
    <div class="unsaved-modal-content">
        <div class="unsaved-modal-icon" aria-hidden="true">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h2 id="unsaved-modal-title" class="unsaved-modal-title"><?= $escape($translate('character.unsaved_modal_title')) ?></h2>
        <p id="unsaved-modal-desc" class="unsaved-modal-desc">
            <?= $escape($translate('character.unsaved_modal_desc')) ?>
        </p>
        <div class="unsaved-modal-actions">
            <button type="button" class="unsaved-stay-btn" data-unsaved-stay>
                <span><?= $escape($translate('character.unsaved_stay_btn')) ?></span>
            </button>
            <button type="button" class="unsaved-leave-btn" data-unsaved-leave>
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span><?= $escape($translate('character.unsaved_leave_btn')) ?></span>
            </button>
        </div>
    </div>
</dialog>
