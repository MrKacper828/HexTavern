<?php
$stylesheets = ['/css/character.css'];

$isGuest = ($userRole ?? null) === 'guest';
$safeCampaignId = htmlspecialchars((string) ($campaign['id'] ?? $campaignId ?? 1), ENT_QUOTES, 'UTF-8');
$safeCampaignName = htmlspecialchars((string) ($campaign['name'] ?? 'Campaign'), ENT_QUOTES, 'UTF-8');
$character = is_array($character ?? null) ? $character : [];
$safeCharacterId = htmlspecialchars((string) ($character['id'] ?? ''), ENT_QUOTES, 'UTF-8');
$activeTab = in_array(($activeTab ?? 'stats'), ['stats', 'paths', 'combat', 'spells', 'bio'], true)
    ? (string) $activeTab
    : 'stats';
$safeActiveTab = htmlspecialchars($activeTab, ENT_QUOTES, 'UTF-8');

$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$formatModifier = static function (int $score): string {
    $mod = $score - 10;

    return $mod >= 0 ? '+' . $mod : (string) $mod;
};

$primaryPath = trim((string) (
    ($character['master_path'] ?? '')
    ?: (($character['expert_path'] ?? '') ?: ($character['novice_path'] ?? ''))
));
$rawAvatarPath = trim((string) ($character['avatar_path'] ?? ''));

$weapons = is_array($character['weapons'] ?? null) ? $character['weapons'] : [];
$features = is_array($character['features'] ?? null) ? $character['features'] : [];
$spells = is_array($character['spells'] ?? null) ? $character['spells'] : [];
$errors = is_array($errors ?? null) ? $errors : [];
$flashMessage = is_string($flashMessage ?? null) ? trim($flashMessage) : '';

$attributes = [
    ['key' => 'strength', 'label' => 'Strength', 'short' => 'STR', 'value' => (int) ($character['strength'] ?? 10)],
    ['key' => 'agility', 'label' => 'Agility', 'short' => 'AGI', 'value' => (int) ($character['agility'] ?? 10)],
    ['key' => 'intellect', 'label' => 'Intellect', 'short' => 'INT', 'value' => (int) ($character['intellect'] ?? 10)],
    ['key' => 'will', 'label' => 'Will', 'short' => 'WIL', 'value' => (int) ($character['will'] ?? 10)],
];

$tabs = [
    ['key' => 'stats', 'label' => 'Stats & Traits', 'icon' => 'fa-shield-halved'],
    ['key' => 'paths', 'label' => 'Paths & Talents', 'icon' => 'fa-compass'],
    ['key' => 'combat', 'label' => 'Combat & Gear', 'icon' => 'fa-khanda'],
    ['key' => 'spells', 'label' => 'Spells', 'icon' => 'fa-wand-sparkles'],
    ['key' => 'bio', 'label' => 'Bio & Secrets', 'icon' => 'fa-feather-pointed'],
];

ob_start();
?>
<nav class="portal-nav" aria-label="Main navigation">
    <?php if ($isGuest): ?>
        <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link">
            <span class="link-primary">Game</span>
            <span class="link-secondary">Table</span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>/my-character" class="portal-link active" aria-current="page">
            <span class="link-primary">My Character</span>
            <span class="link-secondary">Scroll</span>
        </a>
    <?php else: ?>
        <a href="/campaigns" class="portal-link">
            <span class="link-primary">Campaigns</span>
            <span class="link-secondary">List</span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link">
            <span class="link-primary">Game</span>
            <span class="link-secondary">Table</span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>/characters" class="portal-link active" aria-current="page">
            <span class="link-primary">Characters</span>
            <span class="link-secondary">Scrolls</span>
        </a>
    <?php endif; ?>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="scroll-chamber">
    <div class="scroll-shell">
        <div class="scroll-topbar">
            <div class="scroll-topbar-left">
                <?php if ($isGuest): ?>
                    <a href="/campaigns/<?= $safeCampaignId ?>" class="scroll-back-link">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <span>Back to Table</span>
                    </a>
                <?php else: ?>
                    <a href="/campaigns/<?= $safeCampaignId ?>/characters" class="scroll-back-link">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <span>Back to Character Scrolls</span>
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
                    <span>Unsaved changes</span>
                </span>
                <button type="submit" form="character-scroll-form" class="save-scroll-btn save-scroll-btn-top">
                    <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                    <span>Save Scroll</span>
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
                                alt="Portrait of <?= $escape($character['name'] ?? 'Character') ?>"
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
                                <span id="portrait-upload-label"><?= $rawAvatarPath !== '' ? 'Change' : 'Upload' ?></span>
                            </label>

                            <input type="hidden" name="remove_avatar" id="remove-avatar-input" value="0">
                            <button
                                type="button"
                                id="remove-portrait-btn"
                                class="portrait-remove-btn"
                                <?= $rawAvatarPath === '' ? 'hidden' : '' ?>
                                title="Remove portrait"
                                aria-label="Remove portrait"
                            >
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Remove</span>
                            </button>
                        </div>

                        <span id="portrait-hint" class="portrait-hint">JPG, PNG, WebP · max 2 MB</span>
                    </div>

                    <div class="scroll-identity-fields">
                        <div class="scroll-name-group">
                            <label for="char-name" class="sr-only">Character Name</label>
                            <input
                                id="char-name"
                                name="name"
                                type="text"
                                class="scroll-name-input"
                                maxlength="120"
                                required
                                value="<?= $escape($character['name'] ?? '') ?>"
                                placeholder="Character Name"
                            >
                        </div>

                        <div class="scroll-meta-grid">
                            <label class="scroll-inline-field">
                                <span class="scroll-inline-label">Ancestry</span>
                                <input
                                    type="text"
                                    name="ancestry"
                                    maxlength="80"
                                    value="<?= $escape($character['ancestry'] ?? '') ?>"
                                    placeholder="e.g. Dwarf"
                                >
                            </label>

                            <label class="scroll-inline-field scroll-level-field">
                                <span class="scroll-inline-label">Level</span>
                                <input
                                    type="number"
                                    name="level"
                                    min="0"
                                    max="20"
                                    value="<?= (int) ($character['level'] ?? 1) ?>"
                                >
                            </label>

                            <div class="scroll-path-pill">
                                <span class="scroll-inline-label">Active Path</span>
                                <strong id="header-active-path"><?= $escape($primaryPath !== '' ? $primaryPath : 'Unaligned') ?></strong>
                            </div>

                            <?php if ($isGuest): ?>
                                <div class="scroll-path-pill">
                                    <span class="scroll-inline-label">Player</span>
                                    <strong><?= $escape($character['player_name'] ?? $userName ?? 'Guest') ?></strong>
                                </div>
                            <?php else: ?>
                                <label class="scroll-inline-field">
                                    <span class="scroll-inline-label">Assigned Player</span>
                                    <input
                                        type="text"
                                        name="player_name"
                                        maxlength="80"
                                        value="<?= $escape($character['player_name'] ?? '') ?>"
                                        placeholder="Guest nick (optional)"
                                    >
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="scroll-combat-strip">
                    <div class="combat-tile combat-tile-hp">
                        <span class="combat-tile-label">Hit Points</span>
                        <div class="hp-pair-inputs">
                            <label for="char-hp-current" class="sr-only">Current HP</label>
                            <input
                                id="char-hp-current"
                                name="hp_current"
                                type="number"
                                min="0"
                                max="9999"
                                class="combat-number-input combat-hp-current"
                                value="<?= (int) ($character['hp_current'] ?? 10) ?>"
                            >
                            <span class="hp-slash" aria-hidden="true">/</span>
                            <label for="char-hp-max" class="sr-only">Max HP</label>
                            <input
                                id="char-hp-max"
                                name="hp_max"
                                type="number"
                                min="1"
                                max="9999"
                                class="combat-number-input combat-hp-max"
                                value="<?= (int) ($character['hp_max'] ?? 10) ?>"
                            >
                        </div>
                    </div>

                    <label class="combat-tile">
                        <span class="combat-tile-label">Defense</span>
                        <input
                            name="defense"
                            type="number"
                            min="0"
                            max="999"
                            class="combat-number-input"
                            value="<?= (int) ($character['defense'] ?? 10) ?>"
                        >
                    </label>

                    <label class="combat-tile">
                        <span class="combat-tile-label">Speed</span>
                        <input
                            name="speed"
                            type="number"
                            min="0"
                            max="999"
                            class="combat-number-input"
                            value="<?= (int) ($character['speed'] ?? 10) ?>"
                        >
                    </label>

                    <label class="combat-tile">
                        <span class="combat-tile-label">Perception</span>
                        <input
                            name="perception"
                            type="number"
                            min="0"
                            max="999"
                            class="combat-number-input"
                            value="<?= (int) ($character['perception'] ?? 10) ?>"
                        >
                    </label>
                </div>
            </header>

            <div class="scroll-tabs" role="tablist" aria-label="Character scroll sections">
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
                    <h2 class="scroll-section-heading">Core Attributes (Shadow of the Demon Lord)</h2>
                    <div class="attributes-grid">
                        <?php foreach ($attributes as $attr): ?>
                            <div class="attribute-card">
                                <span class="attribute-label"><?= $escape($attr['label']) ?></span>
                                <strong class="attribute-modifier" data-attr-mod="<?= $escape($attr['key']) ?>">
                                    <?= $escape($formatModifier($attr['value'])) ?>
                                </strong>
                                <label class="attribute-score-wrap">
                                    <span class="sr-only"><?= $escape($attr['label']) ?> score</span>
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

                    <h2 class="scroll-section-heading">Secondary Traits &amp; Dark Taint</h2>
                    <div class="secondary-stats-grid">
                        <label class="field-box">
                            <span class="field-label">Healing Rate</span>
                            <input type="number" name="healing_rate" min="0" max="999" value="<?= (int) ($character['healing_rate'] ?? 2) ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label">Power</span>
                            <input type="number" name="power" min="0" max="99" value="<?= (int) ($character['power'] ?? 0) ?>">
                        </label>
                        <label class="field-box field-box-warning">
                            <span class="field-label">Insanity</span>
                            <input type="number" name="insanity" min="0" max="99" value="<?= (int) ($character['insanity'] ?? 0) ?>">
                        </label>
                        <label class="field-box field-box-warning">
                            <span class="field-label">Corruption</span>
                            <input type="number" name="corruption" min="0" max="99" value="<?= (int) ($character['corruption'] ?? 0) ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label">Size</span>
                            <input type="text" name="size" maxlength="30" value="<?= $escape($character['size'] ?? '1') ?>">
                        </label>
                    </div>

                    <div class="two-col-fields">
                        <label class="field-box">
                            <span class="field-label">Languages</span>
                            <textarea name="languages" rows="2" placeholder="Common, Dwarvish..."><?= $escape($character['languages'] ?? '') ?></textarea>
                        </label>
                        <label class="field-box">
                            <span class="field-label">Professions</span>
                            <textarea name="professions" rows="2" placeholder="Miner, Siege Sapper..."><?= $escape($character['professions'] ?? '') ?></textarea>
                        </label>
                    </div>

                    <label class="field-box">
                        <span class="field-label">Ancestry &amp; Racial Talents</span>
                        <textarea name="racial_talents" rows="3" placeholder="Darkvision, ancestry traits..."><?= $escape($character['racial_talents'] ?? '') ?></textarea>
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
                        <h2 class="scroll-section-heading">Trackable Features &amp; Resource Counters</h2>
                        <button type="button" id="add-feature-btn" class="add-row-btn">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Add Feature</span>
                        </button>
                    </div>

                    <div id="features-list" class="repeatable-list">
                        <?php foreach ($features as $feature): ?>
                            <?php
                            $fUsesCurrent = (int) ($feature['uses_current'] ?? 0);
                            $fUsesMax = (int) ($feature['uses_max'] ?? 0);
                            ?>
                            <div class="repeatable-card feature-card-item" data-repeatable-item>
                                <div class="feature-top-row">
                                    <label class="field-box feature-name-field">
                                        <span class="field-label">Feature Name</span>
                                        <input type="text" name="features_name[]" maxlength="120" value="<?= $escape($feature['name'] ?? '') ?>" placeholder="e.g. Furious Rage">
                                    </label>

                                    <div class="uses-counter-group" data-counter-group>
                                        <span class="field-label">Uses (Current / Max)</span>
                                        <div class="uses-counter-controls">
                                            <button type="button" class="counter-step-btn" data-counter-step="-1" aria-label="Decrease feature uses">-</button>
                                            <input type="number" name="features_uses_current[]" min="0" max="999" class="counter-input" data-counter-current value="<?= $fUsesCurrent ?>" aria-label="Current feature uses">
                                            <span class="counter-slash" aria-hidden="true">/</span>
                                            <input type="number" name="features_uses_max[]" min="0" max="999" class="counter-input" data-counter-max value="<?= $fUsesMax ?>" aria-label="Max feature uses">
                                            <button type="button" class="counter-step-btn" data-counter-step="1" aria-label="Increase feature uses">+</button>
                                        </div>
                                    </div>

                                    <button type="button" class="remove-row-btn" data-remove-row aria-label="Remove feature" title="Remove feature">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <label class="field-box">
                                    <span class="field-label">Description</span>
                                    <textarea name="features_description[]" rows="2" placeholder="Effect, triggers, duration..."><?= $escape($feature['description'] ?? '') ?></textarea>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="features-empty" class="repeatable-empty"<?= $features !== [] ? ' hidden' : '' ?>>
                        No trackable features yet. Add abilities with limited uses per rest or passive notes.
                    </p>

                    <h2 class="scroll-section-heading">Character Paths</h2>
                    <div class="paths-stack">
                        <fieldset class="path-fieldset">
                            <legend>Novice Path</legend>
                            <div class="two-col-fields">
                                <label class="field-box">
                                    <span class="field-label">Path Name</span>
                                    <input type="text" name="novice_path" maxlength="80" data-path-input value="<?= $escape($character['novice_path'] ?? '') ?>" placeholder="Warrior, Rogue, Magician, Priest">
                                </label>
                                <label class="field-box">
                                    <span class="field-label">Training</span>
                                    <input type="text" name="novice_training" value="<?= $escape($character['novice_training'] ?? '') ?>" placeholder="Weapons, traditions, skills...">
                                </label>
                            </div>
                            <label class="field-box">
                                <span class="field-label">Novice Talents</span>
                                <textarea name="novice_talents" rows="2"><?= $escape($character['novice_talents'] ?? '') ?></textarea>
                            </label>
                        </fieldset>

                        <fieldset class="path-fieldset">
                            <legend>Expert Path</legend>
                            <div class="two-col-fields">
                                <label class="field-box">
                                    <span class="field-label">Path Name</span>
                                    <input type="text" name="expert_path" maxlength="80" data-path-input value="<?= $escape($character['expert_path'] ?? '') ?>" placeholder="Berserker, Assassin, Wizard, Cleric">
                                </label>
                                <label class="field-box">
                                    <span class="field-label">Character Goal</span>
                                    <input type="text" name="expert_goal" value="<?= $escape($character['expert_goal'] ?? '') ?>" placeholder="Personal objective...">
                                </label>
                            </div>
                            <label class="field-box">
                                <span class="field-label">Story Background</span>
                                <textarea name="expert_story" rows="2"><?= $escape($character['expert_story'] ?? '') ?></textarea>
                            </label>
                            <label class="field-box">
                                <span class="field-label">Expert Talents</span>
                                <textarea name="expert_talents" rows="2"><?= $escape($character['expert_talents'] ?? '') ?></textarea>
                            </label>
                        </fieldset>

                        <fieldset class="path-fieldset">
                            <legend>Master Path</legend>
                            <div class="two-col-fields">
                                <label class="field-box">
                                    <span class="field-label">Path Name</span>
                                    <input type="text" name="master_path" maxlength="80" data-path-input value="<?= $escape($character['master_path'] ?? '') ?>" placeholder="Unlocked at Level 7">
                                </label>
                                <label class="field-box">
                                    <span class="field-label">Master Quest</span>
                                    <input type="text" name="master_quest" value="<?= $escape($character['master_quest'] ?? '') ?>" placeholder="Final calling or quest...">
                                </label>
                            </div>
                            <label class="field-box">
                                <span class="field-label">Story Background</span>
                                <textarea name="master_story" rows="2"><?= $escape($character['master_story'] ?? '') ?></textarea>
                            </label>
                            <label class="field-box">
                                <span class="field-label">Master Talents</span>
                                <textarea name="master_talents" rows="2"><?= $escape($character['master_talents'] ?? '') ?></textarea>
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
                        <h2 class="scroll-section-heading">Weapons &amp; Attacks</h2>
                        <button type="button" id="add-weapon-btn" class="add-row-btn">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Add Weapon</span>
                        </button>
                    </div>

                    <div id="weapons-list" class="repeatable-list">
                        <?php foreach ($weapons as $weapon): ?>
                            <div class="repeatable-card weapon-card-item" data-repeatable-item>
                                <div class="weapon-fields-grid">
                                    <label class="field-box">
                                        <span class="field-label">Weapon Name</span>
                                        <input type="text" name="weapons_name[]" maxlength="120" value="<?= $escape($weapon['name'] ?? '') ?>" placeholder="e.g. Masterwork Greataxe">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label">Grip / Type</span>
                                        <input type="text" name="weapons_grip[]" maxlength="60" value="<?= $escape($weapon['grip'] ?? '') ?>" placeholder="Two-Handed / Ranged">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label">Damage</span>
                                        <input type="text" name="weapons_damage[]" maxlength="60" value="<?= $escape($weapon['damage'] ?? '') ?>" placeholder="3d6">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label">To Hit</span>
                                        <input type="text" name="weapons_attack_bonus[]" maxlength="30" value="<?= $escape($weapon['attack_bonus'] ?? '') ?>" placeholder="+5 (1 boon)">
                                    </label>
                                    <button type="button" class="remove-row-btn" data-remove-row aria-label="Remove weapon" title="Remove weapon">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <label class="field-box">
                                    <span class="field-label">Properties</span>
                                    <input type="text" name="weapons_properties[]" value="<?= $escape($weapon['properties'] ?? '') ?>" placeholder="Finesse, Heavy, Thrown (Short)...">
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="weapons-empty" class="repeatable-empty"<?= $weapons !== [] ? ' hidden' : '' ?>>
                        No weapons added yet. Click &ldquo;Add Weapon&rdquo; to equip attacks.
                    </p>

                    <h2 class="scroll-section-heading">Armor &amp; Shield</h2>
                    <div class="two-col-fields">
                        <div class="subpanel-card">
                            <div class="two-col-fields">
                                <label class="field-box">
                                    <span class="field-label">Armor</span>
                                    <input type="text" name="armor_name" maxlength="120" value="<?= $escape($character['armor_name'] ?? '') ?>" placeholder="Brigandine Armor">
                                </label>
                                <label class="field-box">
                                    <span class="field-label">Armor Defense</span>
                                    <input type="text" name="armor_defense" maxlength="40" value="<?= $escape($character['armor_defense'] ?? '') ?>" placeholder="15 + Agility">
                                </label>
                            </div>
                            <label class="field-box">
                                <span class="field-label">Armor Properties</span>
                                <input type="text" name="armor_properties" value="<?= $escape($character['armor_properties'] ?? '') ?>">
                            </label>
                        </div>

                        <div class="subpanel-card">
                            <label class="field-box">
                                <span class="field-label">Shield</span>
                                <input type="text" name="shield_name" maxlength="120" value="<?= $escape($character['shield_name'] ?? '') ?>" placeholder="Oak Heater Shield">
                            </label>
                            <label class="field-box">
                                <span class="field-label">Shield Properties</span>
                                <input type="text" name="shield_properties" value="<?= $escape($character['shield_properties'] ?? '') ?>" placeholder="+2 Defense">
                            </label>
                        </div>
                    </div>

                    <h2 class="scroll-section-heading">Wealth &amp; Equipment</h2>
                    <div class="two-col-fields">
                        <label class="field-box">
                            <span class="field-label">Lifestyle / Wealth Tier</span>
                            <input type="text" name="wealth_tier" maxlength="60" value="<?= $escape($character['wealth_tier'] ?? '') ?>" placeholder="Destitute, Getting By, Comfortable...">
                        </label>
                        <label class="field-box">
                            <span class="field-label">Coins &amp; Treasure</span>
                            <input type="text" name="wealth_coins" maxlength="120" value="<?= $escape($character['wealth_coins'] ?? '') ?>" placeholder="45 GC, 12 SS">
                        </label>
                    </div>
                    <label class="field-box">
                        <span class="field-label">Inventory &amp; Satchel</span>
                        <textarea name="gear" rows="4" placeholder="Packs, tools, torches, potions..."><?= $escape($character['gear'] ?? '') ?></textarea>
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
                        <h2 class="scroll-section-heading">Grimoire &amp; Spells</h2>
                        <button type="button" id="add-spell-btn" class="add-row-btn">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Add Spell</span>
                        </button>
                    </div>

                    <div id="spells-list" class="repeatable-list">
                        <?php foreach ($spells as $spell): ?>
                            <?php
                            $sUsesCurrent = (int) ($spell['uses_current'] ?? 0);
                            $sUsesMax = (int) ($spell['uses_max'] ?? 0);
                            ?>
                            <div class="repeatable-card spell-card-item" data-repeatable-item>
                                <div class="spell-top-row">
                                    <label class="field-box spell-name-field">
                                        <span class="field-label">Spell Name</span>
                                        <input type="text" name="spells_name[]" maxlength="120" value="<?= $escape($spell['name'] ?? '') ?>" placeholder="e.g. Arcane Bolt">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label">Tradition</span>
                                        <input type="text" name="spells_tradition[]" maxlength="80" value="<?= $escape($spell['tradition'] ?? '') ?>" placeholder="Arcana">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label">Type</span>
                                        <input type="text" name="spells_type[]" maxlength="40" value="<?= $escape($spell['spell_type'] ?? '') ?>" placeholder="Attack / Utility">
                                    </label>
                                    <label class="field-box spell-rank-field">
                                        <span class="field-label">Rank</span>
                                        <input type="number" name="spells_rank[]" min="0" max="10" value="<?= (int) ($spell['spell_rank'] ?? 0) ?>">
                                    </label>

                                    <div class="uses-counter-group" data-counter-group>
                                        <span class="field-label">Castings (Left / Max)</span>
                                        <div class="uses-counter-controls">
                                            <button type="button" class="counter-step-btn" data-counter-step="-1" aria-label="Decrease spell castings">-</button>
                                            <input type="number" name="spells_uses_current[]" min="0" max="999" class="counter-input" data-counter-current value="<?= $sUsesCurrent ?>" aria-label="Remaining spell castings">
                                            <span class="counter-slash" aria-hidden="true">/</span>
                                            <input type="number" name="spells_uses_max[]" min="0" max="999" class="counter-input" data-counter-max value="<?= $sUsesMax ?>" aria-label="Max spell castings">
                                            <button type="button" class="counter-step-btn" data-counter-step="1" aria-label="Increase spell castings">+</button>
                                        </div>
                                    </div>

                                    <button type="button" class="remove-row-btn" data-remove-row aria-label="Remove spell" title="Remove spell">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div class="three-col-fields">
                                    <label class="field-box">
                                        <span class="field-label">Requirements</span>
                                        <input type="text" name="spells_requirements[]" value="<?= $escape($spell['requirements'] ?? '') ?>" placeholder="Implement, focus...">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label">Target / Area</span>
                                        <input type="text" name="spells_target_area[]" maxlength="120" value="<?= $escape($spell['target_area'] ?? '') ?>" placeholder="One creature within medium range">
                                    </label>
                                    <label class="field-box">
                                        <span class="field-label">Duration</span>
                                        <input type="text" name="spells_duration[]" maxlength="80" value="<?= $escape($spell['duration'] ?? '') ?>" placeholder="Instantaneous / 1 minute">
                                    </label>
                                </div>

                                <label class="field-box">
                                    <span class="field-label">Effect &amp; Notes</span>
                                    <textarea name="spells_description[]" rows="2" placeholder="Spell effect, attack roll 20+, triggered effect..."><?= $escape($spell['description'] ?? '') ?></textarea>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="spells-empty" class="repeatable-empty"<?= $spells !== [] ? ' hidden' : '' ?>>
                        No spells recorded yet. Click &ldquo;Add Spell&rdquo; to build this character&rsquo;s grimoire.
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
                        <h2 class="scroll-section-heading">Public Identity</h2>
                        <span class="visibility-badge visibility-public">Visible to Party</span>
                    </div>

                    <label class="field-box">
                        <span class="field-label">Appearance</span>
                        <textarea name="appearance" rows="3" placeholder="Distinguishing marks, clothing, bearing..."><?= $escape($character['appearance'] ?? '') ?></textarea>
                    </label>

                    <div class="four-col-fields">
                        <label class="field-box">
                            <span class="field-label">Age</span>
                            <input type="text" name="age" maxlength="40" value="<?= $escape($character['age'] ?? '') ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label">Gender</span>
                            <input type="text" name="gender" maxlength="40" value="<?= $escape($character['gender'] ?? '') ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label">Build</span>
                            <input type="text" name="build" maxlength="80" value="<?= $escape($character['build'] ?? '') ?>">
                        </label>
                        <label class="field-box">
                            <span class="field-label">Religion</span>
                            <input type="text" name="religion" maxlength="120" value="<?= $escape($character['religion'] ?? '') ?>">
                        </label>
                    </div>

                    <div class="bio-section-header bio-section-private">
                        <h2 class="scroll-section-heading">Private History &amp; Secrets</h2>
                        <span class="visibility-badge visibility-private">Owner &amp; DM Only</span>
                    </div>

                    <div class="two-col-fields">
                        <label class="field-box">
                            <span class="field-label">Personality</span>
                            <textarea name="personality" rows="3"><?= $escape($character['personality'] ?? '') ?></textarea>
                        </label>
                        <label class="field-box">
                            <span class="field-label">Background / Past</span>
                            <textarea name="background" rows="3"><?= $escape($character['background'] ?? '') ?></textarea>
                        </label>
                    </div>

                    <div class="two-col-fields">
                        <label class="field-box">
                            <span class="field-label">Quirk / Hatred / Habit</span>
                            <textarea name="quirk" rows="3"><?= $escape($character['quirk'] ?? '') ?></textarea>
                        </label>
                        <label class="field-box">
                            <span class="field-label">Private Character Notes</span>
                            <textarea name="private_notes" rows="3" placeholder="Hidden motives, secrets kept from the party..."><?= $escape($character['private_notes'] ?? '') ?></textarea>
                        </label>
                    </div>
                </section>
            </div>

            <footer class="scroll-footer">
                <span id="scroll-dirty-status" class="scroll-dirty-status" data-dirty-indicator hidden>Unsaved changes</span>
                <button type="submit" class="save-scroll-btn">
                    <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                    <span>Save Character Scroll</span>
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
                <span class="field-label">Weapon Name</span>
                <input type="text" name="weapons_name[]" maxlength="120" placeholder="e.g. Broadsword">
            </label>
            <label class="field-box">
                <span class="field-label">Grip / Type</span>
                <input type="text" name="weapons_grip[]" maxlength="60" placeholder="One-Handed">
            </label>
            <label class="field-box">
                <span class="field-label">Damage</span>
                <input type="text" name="weapons_damage[]" maxlength="60" placeholder="1d6 + 1">
            </label>
            <label class="field-box">
                <span class="field-label">To Hit</span>
                <input type="text" name="weapons_attack_bonus[]" maxlength="30" placeholder="+2">
            </label>
            <button type="button" class="remove-row-btn" data-remove-row aria-label="Remove weapon" title="Remove weapon">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        </div>
        <label class="field-box">
            <span class="field-label">Properties</span>
            <input type="text" name="weapons_properties[]" placeholder="Finesse, Heavy, Thrown...">
        </label>
    </div>
</template>

<template id="feature-row-template">
    <div class="repeatable-card feature-card-item" data-repeatable-item>
        <div class="feature-top-row">
            <label class="field-box feature-name-field">
                <span class="field-label">Feature Name</span>
                <input type="text" name="features_name[]" maxlength="120" placeholder="e.g. Catch Your Breath">
            </label>

            <div class="uses-counter-group" data-counter-group>
                <span class="field-label">Uses (Current / Max)</span>
                <div class="uses-counter-controls">
                    <button type="button" class="counter-step-btn" data-counter-step="-1" aria-label="Decrease feature uses">-</button>
                    <input type="number" name="features_uses_current[]" min="0" max="999" class="counter-input" data-counter-current value="0" aria-label="Current feature uses">
                    <span class="counter-slash" aria-hidden="true">/</span>
                    <input type="number" name="features_uses_max[]" min="0" max="999" class="counter-input" data-counter-max value="0" aria-label="Max feature uses">
                    <button type="button" class="counter-step-btn" data-counter-step="1" aria-label="Increase feature uses">+</button>
                </div>
            </div>

            <button type="button" class="remove-row-btn" data-remove-row aria-label="Remove feature" title="Remove feature">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        </div>

        <label class="field-box">
            <span class="field-label">Description</span>
            <textarea name="features_description[]" rows="2" placeholder="Effect, triggers, duration..."></textarea>
        </label>
    </div>
</template>

<template id="spell-row-template">
    <div class="repeatable-card spell-card-item" data-repeatable-item>
        <div class="spell-top-row">
            <label class="field-box spell-name-field">
                <span class="field-label">Spell Name</span>
                <input type="text" name="spells_name[]" maxlength="120" placeholder="e.g. Arcane Bolt">
            </label>
            <label class="field-box">
                <span class="field-label">Tradition</span>
                <input type="text" name="spells_tradition[]" maxlength="80" placeholder="Arcana">
            </label>
            <label class="field-box">
                <span class="field-label">Type</span>
                <input type="text" name="spells_type[]" maxlength="40" placeholder="Attack / Utility">
            </label>
            <label class="field-box spell-rank-field">
                <span class="field-label">Rank</span>
                <input type="number" name="spells_rank[]" min="0" max="10" value="0">
            </label>

            <div class="uses-counter-group" data-counter-group>
                <span class="field-label">Castings (Left / Max)</span>
                <div class="uses-counter-controls">
                    <button type="button" class="counter-step-btn" data-counter-step="-1" aria-label="Decrease spell castings">-</button>
                    <input type="number" name="spells_uses_current[]" min="0" max="999" class="counter-input" data-counter-current value="1" aria-label="Remaining spell castings">
                    <span class="counter-slash" aria-hidden="true">/</span>
                    <input type="number" name="spells_uses_max[]" min="0" max="999" class="counter-input" data-counter-max value="1" aria-label="Max spell castings">
                    <button type="button" class="counter-step-btn" data-counter-step="1" aria-label="Increase spell castings">+</button>
                </div>
            </div>

            <button type="button" class="remove-row-btn" data-remove-row aria-label="Remove spell" title="Remove spell">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        </div>

        <div class="three-col-fields">
            <label class="field-box">
                <span class="field-label">Requirements</span>
                <input type="text" name="spells_requirements[]" placeholder="Implement, focus...">
            </label>
            <label class="field-box">
                <span class="field-label">Target / Area</span>
                <input type="text" name="spells_target_area[]" maxlength="120" placeholder="One creature within medium range">
            </label>
            <label class="field-box">
                <span class="field-label">Duration</span>
                <input type="text" name="spells_duration[]" maxlength="80" placeholder="Instantaneous / 1 minute">
            </label>
        </div>

        <label class="field-box">
            <span class="field-label">Effect &amp; Notes</span>
            <textarea name="spells_description[]" rows="2" placeholder="Spell effect, attack roll 20+, triggered effect..."></textarea>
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
        <h2 id="unsaved-modal-title" class="unsaved-modal-title">Unsaved changes on this scroll</h2>
        <p id="unsaved-modal-desc" class="unsaved-modal-desc">
            You have unsaved edits on this character scroll. If you leave now, those changes will be lost.
        </p>
        <div class="unsaved-modal-actions">
            <button type="button" class="unsaved-stay-btn" data-unsaved-stay>
                <span>Stay &amp; Keep Editing</span>
            </button>
            <button type="button" class="unsaved-leave-btn" data-unsaved-leave>
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span>Discard &amp; Leave</span>
            </button>
        </div>
    </div>
</dialog>

<script src="/js/character.js" defer></script>
