<?php
$stylesheets = ['/css/game_room.css'];
$scripts = ['/js/game_room.js'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$translateChoice = static fn (string $key, int $count, array $params = []): string => isset($tc) && is_callable($tc)
    ? (string) $tc($key, $count, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$tableJsI18n = isset($jsI18n) && is_callable($jsI18n) ? (string) $jsI18n('js.game_room') : '{}';

$isGuest = ($userRole ?? null) === 'guest';
$isLobbyLocked = $campaign->isLocked();
$safeCampaignId = $escape($campaign->id() ?? $campaignId ?? 1);
$safeCampaignName = $escape($campaign->name() !== '' ? $campaign->name() : $translate('table.default_campaign_name'));
$rawRoomCode = $campaign->roomCode();
$safeRoomCode = $escape($rawRoomCode);
$rawDmName = $campaign->dmDisplayName();
$safeDmName = $escape($rawDmName !== '' ? $rawDmName : $translate('common.dungeon_master'));
$rawRollerName = $isGuest
    ? (string) ($userName ?? $translate('common.adventurer'))
    : (($isLoggedIn ?? false)
        ? (string) ($userName ?? $translate('common.dungeon_master')) . $translate('table.dm_roller_suffix')
        : ($rawDmName !== '' ? $rawDmName : $translate('common.dungeon_master')) . $translate('table.dm_roller_suffix'));
$safeRollerName = $escape($rawRollerName);

$players = is_array($players ?? null) ? $players : [];
$guestCharacterId = isset($guestCharacterId) && is_numeric($guestCharacterId) ? (int) $guestCharacterId : null;
$diceTypes = is_array($diceTypes ?? null) ? $diceTypes : [];
$rollLog = is_array($rollLog ?? null) ? $rollLog : [];
$dmNotes = is_array($dmNotes ?? null) ? $dmNotes : [];
$activeGuests = is_array($activeGuests ?? null) ? $activeGuests : [];
$guestsReferenceTime = new DateTimeImmutable();

$dieSvgShapes = [
    'd4' => '<polygon points="12,3 21,19 3,19" />',
    'd6' => '<rect x="4" y="4" width="16" height="16" rx="2" />',
    'd8' => '<polygon points="12,2 21,12 12,22 3,12" />',
    'd10' => '<polygon points="12,2 20,10 12,22 4,10" />',
    'd12' => '<polygon points="12,2 21,9 18,20 6,20 3,9" />',
    'd20' => '<polygon points="12,2 20,7 20,17 12,22 4,17 4,7" />',
    'd100' => '<circle cx="12" cy="12" r="9" /><circle cx="12" cy="12" r="3" />',
];

ob_start();
?>
<nav class="portal-nav" aria-label="<?= $escape($translate('nav.aria_main')) ?>">
    <?php if ($isGuest): ?>
        <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link active" aria-current="page">
            <span class="link-primary"><?= $escape($translate('nav.game_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.game_secondary')) ?></span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>/my-character" class="portal-link">
            <span class="link-primary"><?= $escape($translate('nav.my_character_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.my_character_secondary')) ?></span>
        </a>
    <?php else: ?>
        <a href="/campaigns" class="portal-link">
            <span class="link-primary"><?= $escape($translate('nav.campaigns_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.campaigns_secondary')) ?></span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link active" aria-current="page">
            <span class="link-primary"><?= $escape($translate('nav.game_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.game_secondary')) ?></span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>/characters" class="portal-link">
            <span class="link-primary"><?= $escape($translate('nav.characters_primary')) ?></span>
            <span class="link-secondary"><?= $escape($translate('nav.characters_secondary')) ?></span>
        </a>
    <?php endif; ?>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="table-chamber" data-campaign-id="<?= $safeCampaignId ?>" data-roller-name="<?= $safeRollerName ?>" data-i18n="<?= $escape($tableJsI18n) ?>">
    <div class="table-shell">
        <header class="table-session-bar">
            <div class="session-heading">
                <span class="session-eyebrow"><?= $escape($translate('table.session_eyebrow')) ?></span>
                <h1 class="session-title"><?= $safeCampaignName ?></h1>
            </div>

            <div class="session-bar-actions">
                <?php if (!$isGuest): ?>
                    <button
                        type="button"
                        id="lobby-lock-btn"
                        class="lobby-lock-btn<?= $isLobbyLocked ? ' is-locked' : '' ?>"
                        data-locked="<?= $isLobbyLocked ? 'true' : 'false' ?>"
                        aria-pressed="<?= $isLobbyLocked ? 'true' : 'false' ?>"
                        title="<?= $escape($translate($isLobbyLocked ? 'table.lobby_unlock_title' : 'table.lobby_lock_title')) ?>"
                    >
                        <i class="fa-solid <?= $isLobbyLocked ? 'fa-lock' : 'fa-lock-open' ?>" aria-hidden="true"></i>
                        <span class="lobby-lock-text"><?= $escape($translate($isLobbyLocked ? 'table.lobby_locked_label' : 'table.lobby_open_label')) ?></span>
                    </button>
                <?php else: ?>
                    <span id="lobby-locked-badge" class="lobby-status-badge is-locked"<?= !$isLobbyLocked ? ' hidden' : '' ?>>
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <span><?= $escape($translate('table.lobby_locked_label')) ?></span>
                    </span>
                <?php endif; ?>

                <div class="room-code-pill">
                    <span class="room-code-label"><?= $escape($translate('campaigns.room_code_label')) ?></span>
                    <code class="room-code-value"><?= $safeRoomCode ?></code>
                    <button
                        type="button"
                        class="room-code-copy"
                        data-copy-code="<?= $safeRoomCode ?>"
                        aria-label="<?= $escape($translate('campaigns.copy_room_code_aria', ['code' => $rawRoomCode])) ?>"
                        title="<?= $escape($translate('campaigns.copy_room_code_title')) ?>"
                    >
                        <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    </button>
                </div>

                <?php if (!$isGuest): ?>
                    <button
                        type="button"
                        id="dm-notes-toggle"
                        class="dm-notes-btn"
                        aria-expanded="false"
                        aria-controls="dm-notes-window"
                        data-dm-notes-toggle
                    >
                        <i class="fa-regular fa-note-sticky" aria-hidden="true"></i>
                        <span><?= $escape($translate('table.dm_notes_btn')) ?></span>
                        <span class="dm-notes-dot" aria-hidden="true"></span>
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <div class="table-grid">
            <aside class="party-column" aria-label="<?= $escape($translate('table.party_column_aria')) ?>">
                <section class="host-card" aria-label="<?= $escape($translate('common.dungeon_master')) ?>">
                    <div class="host-avatar" aria-hidden="true"><?= $escape($translate('table.dm_short')) ?></div>
                    <div class="host-info">
                        <div class="host-name-row">
                            <span class="host-name"><?= $safeDmName ?></span>
                            <span class="host-badge"><?= $escape($translate('table.host_badge')) ?></span>
                        </div>
                        <span class="host-status">
                            <span class="host-status-dot" aria-hidden="true"></span>
                            <span><?= $escape($translate('table.host_status')) ?></span>
                        </span>
                    </div>
                </section>

                <section class="players-panel" aria-labelledby="players-heading">
                    <div class="panel-header">
                        <h2 id="players-heading" class="panel-title">
                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                            <span><?= $escape($translate('table.party_heading')) ?></span>
                        </h2>
                        <span id="players-active-count" class="active-count-badge"><?= $escape($translateChoice('table.players_count', count($players))) ?></span>
                    </div>

                    <?php if (!$isGuest): ?>
                        <div class="party-panel-tabs" role="tablist" aria-label="<?= $escape($translate('table.party_tabs_aria')) ?>">
                            <button
                                type="button"
                                id="party-tab-btn"
                                class="party-tab-btn is-active"
                                role="tab"
                                aria-selected="true"
                                aria-controls="party-tab-panel"
                                data-party-tab="party"
                            >
                                <i class="fa-solid fa-users" aria-hidden="true"></i>
                                <span><?= $escape($translate('table.party_heading')) ?></span>
                                <span id="party-tab-count" class="party-tab-count"><?= count($players) ?></span>
                            </button>
                            <button
                                type="button"
                                id="guests-tab-btn"
                                class="party-tab-btn"
                                role="tab"
                                aria-selected="false"
                                aria-controls="guests-tab-panel"
                                data-party-tab="guests"
                            >
                                <i class="fa-solid fa-user-clock" aria-hidden="true"></i>
                                <span><?= $escape($translate('table.guests_heading')) ?></span>
                                <span id="guests-tab-count" class="party-tab-count"><?= count($activeGuests) ?></span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <div id="party-tab-panel" class="party-tab-panel"<?= !$isGuest ? ' role="tabpanel" aria-labelledby="party-tab-btn"' : '' ?>>
                    <p id="players-empty" class="players-empty"<?= $players !== [] ? ' hidden' : '' ?>><?= $escape($translate('table.players_empty')) ?></p>

                    <ul id="players-list" class="players-list"<?= $players === [] ? ' hidden' : '' ?>>
                        <?php foreach ($players as $player): ?>
                                <?php
                                $numericPlayerId = $player->id();
                                $isOwnCharacter = $isGuest && $guestCharacterId !== null && $numericPlayerId === $guestCharacterId;
                                $canQuickEdit = !$isGuest || $isOwnCharacter;
                                $playerId = $escape($numericPlayerId);
                                $rawPlayerName = $player->name() !== '' ? $player->name() : $translate('table.unnamed_adventurer');
                                $playerName = $escape($rawPlayerName);
                                $playerSubtitle = $escape($playerSubtitles[$numericPlayerId] ?? $translate('common.adventurer'));
                                $rawAvatarPath = trim((string) ($player->avatarPath() ?? ''));
                                $avatarPath = $escape($rawAvatarPath);
                                $playerDefense = $player->defense();
                                $hpCurrent = $player->hpCurrent();
                                $hpMax = max(1, $player->hpMax());
                                ?>
                                <li class="player-item">
                                    <button
                                        type="button"
                                        class="player-card<?= $isOwnCharacter ? ' is-own-character' : '' ?>"
                                        data-character-id="<?= $playerId ?>"
                                        data-character-name="<?= $playerName ?>"
                                        data-can-edit="<?= $canQuickEdit ? 'true' : 'false' ?>"
                                    >
                                        <div class="player-card-top">
                                            <div class="player-identity">
                                                <?php if ($rawAvatarPath !== ''): ?>
                                                    <div class="player-avatar">
                                                        <img src="<?= $avatarPath ?>" alt="<?= $escape($translate('table.portrait_alt', ['name' => $rawPlayerName])) ?>">
                                                    </div>
                                                <?php else: ?>
                                                    <div class="player-avatar player-avatar-placeholder" aria-hidden="true">
                                                        <i class="fa-solid fa-user"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="player-meta">
                                                    <div class="player-name-row">
                                                        <h3 class="player-name"><?= $playerName ?></h3>
                                                        <?php if ($isOwnCharacter): ?>
                                                            <span class="player-you-badge"><?= $escape($translate('table.you_badge')) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <p class="player-class"><?= $playerSubtitle ?></p>
                                                </div>
                                            </div>

                                            <div class="player-ac">
                                                <span class="ac-label"><?= $escape($translate('table.def_short')) ?></span>
                                                <strong class="ac-value"><?= $playerDefense ?></strong>
                                            </div>
                                        </div>

                                        <div class="player-hp-block">
                                            <div class="player-hp-row">
                                                <span class="hp-label"><?= $escape($translate('table.hp_short')) ?></span>
                                                <span class="hp-numbers">
                                                    <strong><?= $hpCurrent ?></strong> / <?= $hpMax ?>
                                                </span>
                                            </div>
                                            <progress
                                                class="hp-bar"
                                                value="<?= $hpCurrent ?>"
                                                max="<?= $hpMax ?>"
                                                aria-label="<?= $escape($translate('table.hp_aria', ['name' => $rawPlayerName, 'current' => $hpCurrent, 'max' => $hpMax])) ?>"
                                            ></progress>
                                        </div>
                                    </button>
                                </li>
                        <?php endforeach; ?>
                    </ul>
                    </div>

                    <?php if (!$isGuest): ?>
                        <div id="guests-tab-panel" class="party-tab-panel" role="tabpanel" aria-labelledby="guests-tab-btn" hidden>
                            <div id="guests-panel-error" class="guests-panel-error" role="alert" hidden></div>
                            <p id="guests-empty" class="players-empty"<?= $activeGuests !== [] ? ' hidden' : '' ?>><?= $escape($translate('table.guests_empty')) ?></p>
                            <ul id="guests-list" class="guests-list"<?= $activeGuests === [] ? ' hidden' : '' ?>>
                                <?php foreach ($activeGuests as $guest): ?>
                                    <?php
                                    $guestId = $escape($guest->id());
                                    $rawGuestName = $guest->guestName();
                                    $safeGuestName = $escape($rawGuestName);
                                    $rawCharName = trim((string) ($guest->characterName() ?? ''));
                                    $safeCharName = $escape($rawCharName);
                                    $isGuestOnline = $guest->isOnline($guestsReferenceTime);
                                    ?>
                                    <li class="guest-session-item" data-guest-session-id="<?= $guestId ?>">
                                        <div class="guest-session-info">
                                            <div class="guest-session-name-row">
                                                <span class="guest-presence-dot <?= $isGuestOnline ? 'is-online' : 'is-idle' ?>" aria-hidden="true"></span>
                                                <strong class="guest-session-name"><?= $safeGuestName ?></strong>
                                                <span class="guest-presence-label <?= $isGuestOnline ? 'is-online' : 'is-idle' ?>"><?= $escape($translate($isGuestOnline ? 'table.guest_status_online' : 'table.guest_status_idle')) ?></span>
                                            </div>
                                            <p class="guest-session-character">
                                                <?= $escape($rawCharName !== ''
                                                    ? $translate('table.guest_linked_character', ['name' => $rawCharName])
                                                    : $translate('table.guest_no_character')) ?>
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            class="guest-kick-btn"
                                            data-kick-guest-id="<?= $guestId ?>"
                                            data-kick-guest-name="<?= $safeGuestName ?>"
                                            data-kick-character-name="<?= $safeCharName ?>"
                                            aria-label="<?= $escape($translate('table.guest_kick_aria', ['name' => $rawGuestName])) ?>"
                                        >
                                            <i class="fa-solid fa-user-xmark" aria-hidden="true"></i>
                                            <span><?= $escape($translate('table.guest_kick_btn')) ?></span>
                                        </button>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </section>
            </aside>

            <div class="play-column">
                <section class="dice-panel" aria-labelledby="dice-controller-heading">
                    <div class="panel-header">
                        <div class="dice-heading-group">
                            <h2 id="dice-controller-heading" class="panel-title">
                                <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                                <span><?= $escape($translate('table.dice_heading')) ?></span>
                            </h2>
                            <span class="panel-subtitle"><?= $escape($translate('table.dice_subtitle')) ?></span>
                        </div>

                        <button type="button" id="reset-dice-btn" class="reset-dice-btn">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span><?= $escape($translate('table.reset_dice_btn')) ?></span>
                        </button>
                    </div>

                    <div class="dice-grid">
                        <?php foreach ($diceTypes as $die): ?>
                            <?php
                            $dieKey = $escape($die['key']);
                            $rawDieLabel = (string) $die['label'];
                            $dieLabel = $escape($rawDieLabel);
                            $dieSides = (int) $die['sides'];
                            $dieQty = (int) $die['qty'];
                            $isSelected = $dieQty > 0;
                            $svgShape = $dieSvgShapes[$die['key']] ?? '';
                            ?>
                            <div
                                class="die-tile<?= $isSelected ? ' is-selected' : '' ?>"
                                data-die="<?= $dieKey ?>"
                                data-dice-sides="<?= $dieSides ?>"
                            >
                                <div class="die-visual">
                                    <svg class="die-icon" viewBox="0 0 24 24" aria-hidden="true">
                                        <?= $svgShape ?>
                                    </svg>
                                    <span class="die-label"><?= $dieLabel ?></span>
                                </div>

                                <div class="die-stepper">
                                    <button
                                        type="button"
                                        class="die-step-btn"
                                        data-step="-1"
                                        aria-label="<?= $escape($translate('table.decrease_die_aria', ['die' => $rawDieLabel])) ?>"
                                    >-</button>
                                    <span class="die-qty"><?= $dieQty ?></span>
                                    <button
                                        type="button"
                                        class="die-step-btn"
                                        data-step="1"
                                        aria-label="<?= $escape($translate('table.increase_die_aria', ['die' => $rawDieLabel])) ?>"
                                    >+</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="dice-controls-bar">
                        <div class="modifier-field">
                            <label for="dice-modifier" class="modifier-label"><?= $escape($translate('table.modifier_label')) ?></label>
                            <input
                                id="dice-modifier"
                                class="modifier-input"
                                type="number"
                                value="0"
                                min="-999"
                                max="999"
                                step="1"
                            >
                        </div>

                        <div class="formula-readout">
                            <span class="formula-label"><?= $escape($translate('table.formula_label')) ?></span>
                            <code id="dice-formula-value" class="formula-value">1d20</code>
                        </div>

                        <button type="button" id="roll-tray-btn" class="roll-tray-btn">
                            <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                            <span><?= $escape($translate('table.roll_tray_btn')) ?></span>
                        </button>
                    </div>
                </section>

                <section class="roll-log-panel" aria-labelledby="roll-log-heading">
                    <div class="panel-header">
                        <h2 id="roll-log-heading" class="panel-title">
                            <i class="fa-regular fa-clipboard" aria-hidden="true"></i>
                            <span><?= $escape($translate('table.roll_log_heading')) ?></span>
                        </h2>

                        <div class="roll-log-actions">
                            <button
                                type="button"
                                id="refresh-log-btn"
                                class="refresh-log-btn"
                                aria-label="<?= $escape($translate('table.refresh_log_aria')) ?>"
                                title="<?= $escape($translate('table.refresh_log_aria')) ?>"
                            >
                                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                <span><?= $escape($translate('table.refresh_btn')) ?></span>
                            </button>

                            <?php if (!$isGuest): ?>
                                <button type="button" id="clear-log-btn" class="clear-log-btn">
                                    <span><?= $escape($translate('table.clear_logs_btn')) ?></span>
                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="roll-log-error" class="roll-log-error" role="alert" hidden></div>

                    <ol id="roll-log-list" class="roll-log-list"<?= $rollLog === [] ? ' hidden' : '' ?>>
                        <?php foreach ($rollLog as $entry): ?>
                            <?php
                            $roller = $escape($entry['roller']);
                            $formula = $escape($entry['formula']);
                            $time = $escape($entry['time']);
                            $createdAt = $escape($entry['created_at'] ?? '');
                            $rawModifier = (string) $entry['modifier'];
                            $total = (int) $entry['total'];
                            ?>
                            <li class="roll-entry">
                                <div class="roll-entry-header">
                                    <h3 class="roll-roller"><?= $roller ?></h3>
                                    <div class="roll-entry-meta">
                                        <code class="roll-formula-pill"><?= $formula ?></code>
                                        <time class="roll-time"<?= $createdAt !== '' ? ' datetime="' . $createdAt . '"' : '' ?>><?= $time ?></time>
                                    </div>
                                </div>

                                <div class="roll-groups">
                                    <?php foreach ($entry['groups'] as $group): ?>
                                        <?php
                                        $groupType = $escape($group['type']);
                                        $groupSummary = $escape($group['summary']);
                                        ?>
                                        <div class="roll-group-row">
                                            <div class="roll-group-left">
                                                <span class="roll-die-tag"><?= $groupType ?></span>
                                                <div class="roll-dice-values">
                                                    <?php foreach ($group['values'] as $index => $dieValue): ?>
                                                        <?php if ($index > 0): ?>
                                                            <span class="roll-plus" aria-hidden="true">+</span>
                                                        <?php endif; ?>
                                                        <span class="roll-die-value"><?= (int) $dieValue ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                            <span class="roll-group-subtotal"><?= $groupSummary ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="roll-entry-footer">
                                    <span class="roll-modifier-pill"><?= $escape($translate('table.modifier_entry', ['value' => $rawModifier])) ?></span>
                                    <span class="roll-total-badge">
                                        <span class="roll-total-label"><?= $escape($translate('table.total_label')) ?></span>
                                        <strong class="roll-total-value"><?= $total ?></strong>
                                    </span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>

                    <div id="roll-log-empty" class="roll-log-empty"<?= $rollLog !== [] ? ' hidden' : '' ?>>
                        <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                        <p><?= $escape($translate('table.roll_log_empty')) ?></p>
                    </div>
                </section>
            </div>
        </div>

        <span id="table-feedback" class="sr-only" aria-live="polite"></span>
    </div>
</main>

<?php if (!$isGuest): ?>
    <?php
    $noteTabs = [
        ['key' => 'story', 'label' => $translate('table.notes_tab_story')],
        ['key' => 'encounters', 'label' => $translate('table.notes_tab_encounters')],
        ['key' => 'loot', 'label' => $translate('table.notes_tab_loot')],
        ['key' => 'notes', 'label' => $translate('table.notes_tab_notes')],
    ];
    $initialNoteText = $escape($dmNotes['story'] ?? '');
    ?>
    <aside id="dm-notes-window" class="dm-notes-window" aria-labelledby="dm-notes-heading" hidden>
        <div class="dm-notes-header">
            <div class="dm-notes-title-wrap">
                <i class="fa-regular fa-note-sticky" aria-hidden="true"></i>
                <h2 id="dm-notes-heading" class="dm-notes-title"><?= $escape($translate('table.notes_heading')) ?></h2>
            </div>

            <div class="dm-notes-controls">
                <button
                    type="button"
                    id="dm-notes-resize-btn"
                    class="dm-notes-icon-btn"
                    aria-label="<?= $escape($translate('table.notes_expand')) ?>"
                    aria-pressed="false"
                    title="<?= $escape($translate('table.notes_expand')) ?>"
                >
                    <i class="fa-solid fa-up-right-and-down-left-from-center" aria-hidden="true"></i>
                </button>
                <button
                    type="button"
                    id="dm-notes-close-btn"
                    class="dm-notes-icon-btn"
                    aria-label="<?= $escape($translate('table.notes_close')) ?>"
                    title="<?= $escape($translate('table.notes_close')) ?>"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="dm-notes-tabs" role="tablist" aria-label="<?= $escape($translate('table.notes_tabs_aria')) ?>">
            <?php foreach ($noteTabs as $index => $tab): ?>
                <?php
                $tabKey = $escape($tab['key']);
                $tabLabel = $escape($tab['label']);
                $defaultContent = $escape($dmNotes[$tab['key']] ?? '');
                $isActiveTab = $index === 0;
                ?>
                <button
                    type="button"
                    class="dm-notes-tab<?= $isActiveTab ? ' is-active' : '' ?>"
                    role="tab"
                    aria-selected="<?= $isActiveTab ? 'true' : 'false' ?>"
                    aria-controls="dm-notes-textarea"
                    data-note-tab="<?= $tabKey ?>"
                    data-note-content="<?= $defaultContent ?>"
                ><?= $tabLabel ?></button>
            <?php endforeach; ?>
        </div>

        <div class="dm-notes-body">
            <label for="dm-notes-textarea" class="sr-only"><?= $escape($translate('table.notes_textarea_label')) ?></label>
            <textarea
                id="dm-notes-textarea"
                class="dm-notes-textarea"
                maxlength="20000"
                placeholder="<?= $escape($translate('table.notes_placeholder')) ?>"
            ><?= $initialNoteText ?></textarea>
        </div>

        <div class="dm-notes-footer">
            <span id="dm-notes-status" class="dm-notes-status">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                <span><?= $escape($translate('table.notes_all_saved')) ?></span>
            </span>
        </div>
    </aside>
<?php endif; ?>

<dialog
    id="quick-scroll-modal"
    class="quick-scroll-modal"
    aria-labelledby="quick-scroll-title"
>
    <div class="quick-scroll-shell">
        <header class="quick-scroll-header">
            <div class="quick-scroll-identity">
                <div id="quick-scroll-avatar" class="quick-scroll-avatar quick-scroll-avatar-placeholder">
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                </div>
                <div class="quick-scroll-heading">
                    <div class="quick-scroll-title-row">
                        <h2 id="quick-scroll-title" class="quick-scroll-title"><?= $escape($translate('table.quick_default_title')) ?></h2>
                        <span id="quick-scroll-mode-badge" class="quick-scroll-mode-badge" hidden><?= $escape($translate('table.quick_mode_view')) ?></span>
                    </div>
                    <p id="quick-scroll-subtitle" class="quick-scroll-subtitle"></p>
                </div>
            </div>
            <button
                type="button"
                id="quick-scroll-close"
                class="quick-scroll-close-btn"
                aria-label="<?= $escape($translate('table.quick_close_aria')) ?>"
                title="<?= $escape($translate('table.quick_close_title')) ?>"
            >
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <div id="quick-scroll-loading" class="quick-scroll-state" hidden>
            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
            <span><?= $escape($translate('table.quick_loading')) ?></span>
        </div>

        <div id="quick-scroll-error" class="quick-scroll-error" role="alert" hidden></div>

        <div id="quick-scroll-body" class="quick-scroll-body" hidden></div>

        <footer id="quick-scroll-footer" class="quick-scroll-footer" hidden>
            <span id="quick-scroll-status" class="quick-scroll-status"></span>
            <div class="quick-scroll-footer-actions">
                <a
                    id="quick-open-full-link"
                    href="#"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="quick-full-link-btn"
                    hidden
                >
                    <i class="fa-solid fa-up-right-from-square" aria-hidden="true"></i>
                    <span><?= $escape($translate('table.quick_open_full')) ?></span>
                </a>
                <button type="submit" form="quick-scroll-form" id="quick-save-btn" class="quick-save-btn" hidden>
                    <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                    <span><?= $escape($translate('table.quick_save_btn')) ?></span>
                </button>
            </div>
        </footer>
    </div>
</dialog>

<?php if (!$isGuest): ?>
    <dialog id="kick-guest-dialog" class="kick-confirm-dialog" aria-labelledby="kick-guest-dialog-title">
        <div class="kick-dialog-shell">
            <div class="kick-dialog-header">
                <h2 id="kick-guest-dialog-title" class="kick-dialog-title"><?= $escape($translate('table.kick_dialog_title')) ?></h2>
            </div>
            <div class="kick-dialog-body">
                <p id="kick-guest-dialog-desc" class="kick-dialog-desc"></p>
                <p class="kick-dialog-note"><?= $escape($translate('table.kick_dialog_note')) ?></p>
            </div>
            <div class="kick-dialog-actions">
                <button type="button" id="kick-guest-cancel" class="kick-dialog-btn is-cancel"><?= $escape($translate('table.kick_dialog_cancel')) ?></button>
                <button type="button" id="kick-guest-confirm" class="kick-dialog-btn is-confirm-kick">
                    <i class="fa-solid fa-user-xmark" aria-hidden="true"></i>
                    <span><?= $escape($translate('table.kick_dialog_confirm')) ?></span>
                </button>
            </div>
        </div>
    </dialog>
<?php endif; ?>
