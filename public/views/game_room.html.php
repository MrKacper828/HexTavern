<?php
$stylesheets = ['/css/game_room.css'];

$isGuest = ($userRole ?? null) === 'guest';
$safeCampaignId = htmlspecialchars((string) ($campaign['id'] ?? $campaignId ?? 1), ENT_QUOTES, 'UTF-8');
$safeCampaignName = htmlspecialchars((string) ($campaign['name'] ?? 'Campaign Table'), ENT_QUOTES, 'UTF-8');
$safeRoomCode = htmlspecialchars((string) ($campaign['room_code'] ?? ''), ENT_QUOTES, 'UTF-8');
$rawDmName = trim((string) ($campaign['dm_username'] ?? $campaign['dm_email'] ?? 'Dungeon Master'));
$safeDmName = htmlspecialchars($rawDmName !== '' ? $rawDmName : 'Dungeon Master', ENT_QUOTES, 'UTF-8');
$rawRollerName = $isGuest
    ? (string) ($userName ?? 'Adventurer')
    : (($isLoggedIn ?? false)
        ? (string) ($userName ?? 'Dungeon Master') . ' (DM)'
        : ($rawDmName !== '' ? $rawDmName : 'Dungeon Master') . ' (DM)');
$safeRollerName = htmlspecialchars($rawRollerName, ENT_QUOTES, 'UTF-8');

$players = [
    ['name' => 'Lyra Nightshade', 'class_level' => 'Rogue 5', 'ac' => 15, 'hp_current' => 24, 'hp_max' => 28],
    ['name' => 'Eldrin the Grey', 'class_level' => 'Wizard 5', 'ac' => 12, 'hp_current' => 14, 'hp_max' => 20],
    ['name' => 'Rosie Proudfoot', 'class_level' => 'Cleric 5', 'ac' => 18, 'hp_current' => 30, 'hp_max' => 30],
    ['name' => 'Thalia Whisperwind', 'class_level' => 'Fighter 5', 'ac' => 17, 'hp_current' => 45, 'hp_max' => 52],
    ['name' => 'Faelen Moonshadow', 'class_level' => 'Bard 5', 'ac' => 14, 'hp_current' => 28, 'hp_max' => 34],
    ['name' => 'Torvald Deepdelver', 'class_level' => 'Paladin 5', 'ac' => 19, 'hp_current' => 40, 'hp_max' => 40],
];

$diceTypes = [
    ['key' => 'd4', 'label' => 'D4', 'sides' => 4, 'qty' => 0],
    ['key' => 'd6', 'label' => 'D6', 'sides' => 6, 'qty' => 0],
    ['key' => 'd8', 'label' => 'D8', 'sides' => 8, 'qty' => 0],
    ['key' => 'd10', 'label' => 'D10', 'sides' => 10, 'qty' => 0],
    ['key' => 'd12', 'label' => 'D12', 'sides' => 12, 'qty' => 0],
    ['key' => 'd20', 'label' => 'D20', 'sides' => 20, 'qty' => 1],
    ['key' => 'd100', 'label' => 'D100', 'sides' => 100, 'qty' => 0],
];

$dieSvgShapes = [
    'd4' => '<polygon points="12,3 21,19 3,19" />',
    'd6' => '<rect x="4" y="4" width="16" height="16" rx="2" />',
    'd8' => '<polygon points="12,2 21,12 12,22 3,12" />',
    'd10' => '<polygon points="12,2 20,10 12,22 4,10" />',
    'd12' => '<polygon points="12,2 21,9 18,20 6,20 3,9" />',
    'd20' => '<polygon points="12,2 20,7 20,17 12,22 4,17 4,7" />',
    'd100' => '<circle cx="12" cy="12" r="9" /><circle cx="12" cy="12" r="3" />',
];

$rollLog = [
    [
        'roller' => 'Brokk (Barbarian)',
        'formula' => '1d20 + 2d6 + 3',
        'time' => '20:17',
        'groups' => [
            ['type' => 'D20', 'values' => [15], 'summary' => '1d20: 15'],
            ['type' => 'D6', 'values' => [4, 6], 'summary' => '2d6: 10'],
        ],
        'modifier' => '+ 3',
        'total' => 28,
    ],
    [
        'roller' => 'Lyra Nightshade (Rogue)',
        'formula' => '1d20 - 2',
        'time' => '20:15',
        'groups' => [
            ['type' => 'D20', 'values' => [11], 'summary' => '1d20: 11'],
        ],
        'modifier' => '- 2',
        'total' => 9,
    ],
    [
        'roller' => 'Rosie Proudfoot (Cleric)',
        'formula' => '3d8 + 4',
        'time' => '20:12',
        'groups' => [
            ['type' => 'D8', 'values' => [5, 7, 3], 'summary' => '3d8: 15'],
        ],
        'modifier' => '+ 4',
        'total' => 19,
    ],
];

ob_start();
?>
<nav class="portal-nav" aria-label="Main navigation">
    <?php if ($isGuest): ?>
        <a href="/campaigns/<?= $safeCampaignId ?>" class="portal-link active" aria-current="page">
            <span class="link-primary">Game</span>
            <span class="link-secondary">Table</span>
        </a>
        <button type="button" class="portal-link portal-link-btn" data-open-own-scroll>
            <span class="link-primary">My Character</span>
            <span class="link-secondary">Scroll</span>
        </button>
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

<main class="table-chamber" data-roller-name="<?= $safeRollerName ?>">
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
                    <button type="button" class="dm-notes-btn" data-dm-notes-toggle>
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
                        <span class="active-count-badge"><?= count($players) ?> Active</span>
                    </div>

                    <ul class="players-list">
                        <?php foreach ($players as $player): ?>
                            <?php
                            $playerName = htmlspecialchars((string) $player['name'], ENT_QUOTES, 'UTF-8');
                            $playerClass = htmlspecialchars((string) $player['class_level'], ENT_QUOTES, 'UTF-8');
                            $playerAc = (int) $player['ac'];
                            $hpCurrent = (int) $player['hp_current'];
                            $hpMax = (int) $player['hp_max'];
                            ?>
                            <li class="player-item">
                                <button
                                    type="button"
                                    class="player-card"
                                    data-character-name="<?= $playerName ?>"
                                >
                                    <div class="player-card-top">
                                        <div class="player-identity">
                                            <div class="player-avatar player-avatar-placeholder" aria-hidden="true">
                                                <i class="fa-solid fa-user"></i>
                                            </div>
                                            <div class="player-meta">
                                                <h3 class="player-name"><?= $playerName ?></h3>
                                                <p class="player-class"><?= $playerClass ?></p>
                                            </div>
                                        </div>

                                        <div class="player-ac">
                                            <span class="ac-label">AC</span>
                                            <strong class="ac-value"><?= $playerAc ?></strong>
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
                                value="4"
                                step="1"
                            >
                        </div>

                        <div class="formula-readout">
                            <span class="formula-label">Formula</span>
                            <code id="dice-formula-value" class="formula-value">1d20 + 4</code>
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

                        <?php if (!$isGuest): ?>
                            <button type="button" id="clear-log-btn" class="clear-log-btn">
                                <span>Clear Logs</span>
                                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                            </button>
                        <?php endif; ?>
                    </div>

                    <ol id="roll-log-list" class="roll-log-list">
                        <?php foreach ($rollLog as $entry): ?>
                            <?php
                            $roller = htmlspecialchars((string) $entry['roller'], ENT_QUOTES, 'UTF-8');
                            $formula = htmlspecialchars((string) $entry['formula'], ENT_QUOTES, 'UTF-8');
                            $time = htmlspecialchars((string) $entry['time'], ENT_QUOTES, 'UTF-8');
                            $modifier = htmlspecialchars((string) $entry['modifier'], ENT_QUOTES, 'UTF-8');
                            $total = (int) $entry['total'];
                            ?>
                            <li class="roll-entry">
                                <div class="roll-entry-header">
                                    <h3 class="roll-roller"><?= $roller ?></h3>
                                    <div class="roll-entry-meta">
                                        <code class="roll-formula-pill"><?= $formula ?></code>
                                        <time class="roll-time"><?= $time ?></time>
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

                    <div id="roll-log-empty" class="roll-log-empty" hidden>
                        <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                        <p>No rolls recorded yet. Select dice above and roll the tray.</p>
                    </div>
                </section>
            </div>
        </div>

        <span id="table-feedback" class="sr-only" aria-live="polite"></span>
    </div>
</main>

<script src="/js/game_room.js" defer></script>
