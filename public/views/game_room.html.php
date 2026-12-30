<?php
$stylesheets = ['/css/game_room.css'];
$scripts = ['/js/game_room.js'];

$isGuest = ($userRole ?? null) === 'guest';
$safeCampaignId = htmlspecialchars((string) ($campaign->id() ?? $campaignId ?? 1), ENT_QUOTES, 'UTF-8');
$safeCampaignName = htmlspecialchars($campaign->name() !== '' ? $campaign->name() : 'Campaign Table', ENT_QUOTES, 'UTF-8');
$safeRoomCode = htmlspecialchars($campaign->roomCode(), ENT_QUOTES, 'UTF-8');
$rawDmName = $campaign->dmDisplayName();
$safeDmName = htmlspecialchars($rawDmName !== '' ? $rawDmName : 'Dungeon Master', ENT_QUOTES, 'UTF-8');
$rawRollerName = $isGuest
    ? (string) ($userName ?? 'Adventurer')
    : (($isLoggedIn ?? false)
        ? (string) ($userName ?? 'Dungeon Master') . ' (DM)'
        : ($rawDmName !== '' ? $rawDmName : 'Dungeon Master') . ' (DM)');
$safeRollerName = htmlspecialchars($rawRollerName, ENT_QUOTES, 'UTF-8');

$players = is_array($players ?? null) ? $players : [];
$guestCharacterId = isset($guestCharacterId) && is_numeric($guestCharacterId) ? (int) $guestCharacterId : null;
$diceTypes = is_array($diceTypes ?? null) ? $diceTypes : [];
$rollLog = is_array($rollLog ?? null) ? $rollLog : [];
$dmNotes = is_array($dmNotes ?? null) ? $dmNotes : [];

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
<nav class="portal-nav" aria-label="Main navigation">
    <?php if ($isGuest): ?>
        <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link active" aria-current="page">
            <span class="link-primary">Game</span>
            <span class="link-secondary">Table</span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>/my-character" class="portal-link">
            <span class="link-primary">My Character</span>
            <span class="link-secondary">Scroll</span>
        </a>
    <?php else: ?>
        <a href="/campaigns" class="portal-link">
            <span class="link-primary">Campaigns</span>
            <span class="link-secondary">List</span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link active" aria-current="page">
            <span class="link-primary">Game</span>
            <span class="link-secondary">Table</span>
        </a>
        <a href="/campaigns/<?= $safeCampaignId ?>/characters" class="portal-link">
            <span class="link-primary">Characters</span>
            <span class="link-secondary">Scrolls</span>
        </a>
    <?php endif; ?>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="table-chamber" data-campaign-id="<?= $safeCampaignId ?>" data-roller-name="<?= $safeRollerName ?>">
    <div class="table-shell">
        <header class="table-session-bar">
            <div class="session-heading">
                <span class="session-eyebrow">Table Session</span>
                <h1 class="session-title"><?= $safeCampaignName ?></h1>
            </div>

            <div class="session-bar-actions">
                <div class="room-code-pill">
                    <span class="room-code-label">Code</span>
                    <code class="room-code-value"><?= $safeRoomCode ?></code>
                    <button
                        type="button"
                        class="room-code-copy"
                        data-copy-code="<?= $safeRoomCode ?>"
                        aria-label="Copy room code <?= $safeRoomCode ?>"
                        title="Copy room code"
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
                        <span>DM Notes</span>
                        <span class="dm-notes-dot" aria-hidden="true"></span>
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <div class="table-grid">
            <aside class="party-column" aria-label="Session host and players">
                <section class="host-card" aria-label="Dungeon Master">
                    <div class="host-avatar" aria-hidden="true">DM</div>
                    <div class="host-info">
                        <div class="host-name-row">
                            <span class="host-name"><?= $safeDmName ?></span>
                            <span class="host-badge">Host</span>
                        </div>
                        <span class="host-status">
                            <span class="host-status-dot" aria-hidden="true"></span>
                            <span>Active Master</span>
                        </span>
                    </div>
                </section>

                <section class="players-panel" aria-labelledby="players-heading">
                    <div class="panel-header">
                        <h2 id="players-heading" class="panel-title">
                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                            <span>Connected Players</span>
                        </h2>
                        <span id="players-active-count" class="active-count-badge"><?= count($players) ?> Active</span>
                    </div>

                    <p id="players-empty" class="players-empty"<?= $players !== [] ? ' hidden' : '' ?>>No character scrolls in this campaign yet.</p>

                    <ul id="players-list" class="players-list"<?= $players === [] ? ' hidden' : '' ?>>
                        <?php foreach ($players as $player): ?>
                                <?php
                                $numericPlayerId = $player->id();
                                $isOwnCharacter = $isGuest && $guestCharacterId !== null && $numericPlayerId === $guestCharacterId;
                                $canQuickEdit = !$isGuest || $isOwnCharacter;
                                $playerId = htmlspecialchars((string) $numericPlayerId, ENT_QUOTES, 'UTF-8');
                                $playerName = htmlspecialchars($player->name() !== '' ? $player->name() : 'Unnamed Adventurer', ENT_QUOTES, 'UTF-8');
                                $playerSubtitle = htmlspecialchars((string) ($playerSubtitles[$numericPlayerId] ?? 'Adventurer'), ENT_QUOTES, 'UTF-8');
                                $rawAvatarPath = trim((string) ($player->avatarPath() ?? ''));
                                $avatarPath = htmlspecialchars($rawAvatarPath, ENT_QUOTES, 'UTF-8');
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
                                                        <img src="<?= $avatarPath ?>" alt="Portrait of <?= $playerName ?>">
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
                                                            <span class="player-you-badge">You</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <p class="player-class"><?= $playerSubtitle ?></p>
                                                </div>
                                            </div>

                                            <div class="player-ac">
                                                <span class="ac-label">DEF</span>
                                                <strong class="ac-value"><?= $playerDefense ?></strong>
                                            </div>
                                        </div>

                                        <div class="player-hp-block">
                                            <div class="player-hp-row">
                                                <span class="hp-label">HP</span>
                                                <span class="hp-numbers">
                                                    <strong><?= $hpCurrent ?></strong> / <?= $hpMax ?>
                                                </span>
                                            </div>
                                            <progress
                                                class="hp-bar"
                                                value="<?= $hpCurrent ?>"
                                                max="<?= $hpMax ?>"
                                                aria-label="Hit points for <?= $playerName ?>: <?= $hpCurrent ?> of <?= $hpMax ?>"
                                            ></progress>
                                        </div>
                                    </button>
                                </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            </aside>

            <div class="play-column">
                <section class="dice-panel" aria-labelledby="dice-controller-heading">
                    <div class="panel-header">
                        <div class="dice-heading-group">
                            <h2 id="dice-controller-heading" class="panel-title">
                                <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                                <span>Dice Controller</span>
                            </h2>
                            <span class="panel-subtitle">Select quantity &amp; roll</span>
                        </div>

                        <button type="button" id="reset-dice-btn" class="reset-dice-btn">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Reset Quantities</span>
                        </button>
                    </div>

                    <div class="dice-grid">
                        <?php foreach ($diceTypes as $die): ?>
                            <?php
                            $dieKey = htmlspecialchars((string) $die['key'], ENT_QUOTES, 'UTF-8');
                            $dieLabel = htmlspecialchars((string) $die['label'], ENT_QUOTES, 'UTF-8');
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
                                        aria-label="Decrease <?= $dieLabel ?> quantity"
                                    >-</button>
                                    <span class="die-qty"><?= $dieQty ?></span>
                                    <button
                                        type="button"
                                        class="die-step-btn"
                                        data-step="1"
                                        aria-label="Increase <?= $dieLabel ?> quantity"
                                    >+</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="dice-controls-bar">
                        <div class="modifier-field">
                            <label for="dice-modifier" class="modifier-label">Modifier</label>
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
                            <span class="formula-label">Formula</span>
                            <code id="dice-formula-value" class="formula-value">1d20</code>
                        </div>

                        <button type="button" id="roll-tray-btn" class="roll-tray-btn">
                            <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                            <span>Roll Dice Tray</span>
                        </button>
                    </div>
                </section>

                <section class="roll-log-panel" aria-labelledby="roll-log-heading">
                    <div class="panel-header">
                        <h2 id="roll-log-heading" class="panel-title">
                            <i class="fa-regular fa-clipboard" aria-hidden="true"></i>
                            <span>Dice Roll Log</span>
                        </h2>

                        <div class="roll-log-actions">
                            <button
                                type="button"
                                id="refresh-log-btn"
                                class="refresh-log-btn"
                                aria-label="Refresh dice roll log"
                                title="Refresh dice roll log"
                            >
                                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                <span>Refresh</span>
                            </button>

                            <?php if (!$isGuest): ?>
                                <button type="button" id="clear-log-btn" class="clear-log-btn">
                                    <span>Clear Logs</span>
                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="roll-log-error" class="roll-log-error" role="alert" hidden></div>

                    <ol id="roll-log-list" class="roll-log-list"<?= $rollLog === [] ? ' hidden' : '' ?>>
                        <?php foreach ($rollLog as $entry): ?>
                            <?php
                            $roller = htmlspecialchars((string) $entry['roller'], ENT_QUOTES, 'UTF-8');
                            $formula = htmlspecialchars((string) $entry['formula'], ENT_QUOTES, 'UTF-8');
                            $time = htmlspecialchars((string) $entry['time'], ENT_QUOTES, 'UTF-8');
                            $createdAt = htmlspecialchars((string) ($entry['created_at'] ?? ''), ENT_QUOTES, 'UTF-8');
                            $modifier = htmlspecialchars((string) $entry['modifier'], ENT_QUOTES, 'UTF-8');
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
                                        $groupType = htmlspecialchars((string) $group['type'], ENT_QUOTES, 'UTF-8');
                                        $groupSummary = htmlspecialchars((string) $group['summary'], ENT_QUOTES, 'UTF-8');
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
                                    <span class="roll-modifier-pill">Modifier: <?= $modifier ?></span>
                                    <span class="roll-total-badge">
                                        <span class="roll-total-label">Total</span>
                                        <strong class="roll-total-value"><?= $total ?></strong>
                                    </span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>

                    <div id="roll-log-empty" class="roll-log-empty"<?= $rollLog !== [] ? ' hidden' : '' ?>>
                        <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                        <p>No rolls recorded yet. Select dice above and roll the tray.</p>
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
        ['key' => 'story', 'label' => 'Story'],
        ['key' => 'encounters', 'label' => 'Encounters'],
        ['key' => 'loot', 'label' => 'Loot'],
        ['key' => 'notes', 'label' => 'Notes'],
    ];
    $initialNoteText = htmlspecialchars((string) ($dmNotes['story'] ?? ''), ENT_QUOTES, 'UTF-8');
    ?>
    <aside id="dm-notes-window" class="dm-notes-window" aria-labelledby="dm-notes-heading" hidden>
        <div class="dm-notes-header">
            <div class="dm-notes-title-wrap">
                <i class="fa-regular fa-note-sticky" aria-hidden="true"></i>
                <h2 id="dm-notes-heading" class="dm-notes-title">DM Private Notes</h2>
            </div>

            <div class="dm-notes-controls">
                <button
                    type="button"
                    id="dm-notes-resize-btn"
                    class="dm-notes-icon-btn"
                    aria-label="Expand DM notes"
                    aria-pressed="false"
                    title="Expand DM notes"
                >
                    <i class="fa-solid fa-up-right-and-down-left-from-center" aria-hidden="true"></i>
                </button>
                <button
                    type="button"
                    id="dm-notes-close-btn"
                    class="dm-notes-icon-btn"
                    aria-label="Close DM notes"
                    title="Close DM notes"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="dm-notes-tabs" role="tablist" aria-label="DM note categories">
            <?php foreach ($noteTabs as $index => $tab): ?>
                <?php
                $tabKey = htmlspecialchars($tab['key'], ENT_QUOTES, 'UTF-8');
                $tabLabel = htmlspecialchars($tab['label'], ENT_QUOTES, 'UTF-8');
                $defaultContent = htmlspecialchars((string) ($dmNotes[$tab['key']] ?? ''), ENT_QUOTES, 'UTF-8');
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
            <label for="dm-notes-textarea" class="sr-only">DM private notes</label>
            <textarea
                id="dm-notes-textarea"
                class="dm-notes-textarea"
                maxlength="20000"
                placeholder="Write private story notes, encounters, loot, or reminders..."
            ><?= $initialNoteText ?></textarea>
        </div>

        <div class="dm-notes-footer">
            <span id="dm-notes-status" class="dm-notes-status">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                <span>All changes saved</span>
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
                        <h2 id="quick-scroll-title" class="quick-scroll-title">Character Scroll</h2>
                        <span id="quick-scroll-mode-badge" class="quick-scroll-mode-badge" hidden>View Only</span>
                    </div>
                    <p id="quick-scroll-subtitle" class="quick-scroll-subtitle"></p>
                </div>
            </div>
            <button
                type="button"
                id="quick-scroll-close"
                class="quick-scroll-close-btn"
                aria-label="Close character overview"
                title="Close"
            >
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <div id="quick-scroll-loading" class="quick-scroll-state" hidden>
            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
            <span>Unfurling character scroll...</span>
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
                    <span>Open Full Scroll</span>
                </a>
                <button type="submit" form="quick-scroll-form" id="quick-save-btn" class="quick-save-btn" hidden>
                    <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                    <span>Save to Scroll</span>
                </button>
            </div>
        </footer>
    </div>
</dialog>
