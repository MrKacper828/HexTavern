<?php
$stylesheets = ['/css/campaigns.css'];

$activeId = $activeCampaignId ?? null;
$gameTableUrl = $activeId !== null
    ? '/campaigns/' . htmlspecialchars((string) $activeId, ENT_QUOTES, 'UTF-8')
    : '/campaigns';
$charactersUrl = $activeId !== null
    ? '/campaigns/' . htmlspecialchars((string) $activeId, ENT_QUOTES, 'UTF-8') . '/characters'
    : '/campaigns';

$errors = is_array($errors ?? null) ? $errors : [];
$oldName = (string) ($old['name'] ?? '');
$oldDescription = (string) ($old['description'] ?? '');

ob_start();
?>
<nav class="portal-nav" aria-label="Main navigation">
    <a href="/campaigns" class="portal-link active" aria-current="page">
        <span class="link-primary">Campaigns</span>
        <span class="link-secondary">List</span>
    </a>
    <a href="<?= $gameTableUrl ?>" class="portal-link">
        <span class="link-primary">Game</span>
        <span class="link-secondary">Table</span>
    </a>
    <a href="<?= $charactersUrl ?>" class="portal-link">
        <span class="link-primary">Characters</span>
        <span class="link-secondary">Scrolls</span>
    </a>
</nav>
<?php
$navbarContent = ob_get_clean();
?>

<main class="campaigns-chamber">
    <div class="campaigns-shell">
        <header class="campaigns-header campaigns-header-stacked">
            <a href="/campaigns" class="campaigns-back-link">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Back to Campaigns</span>
            </a>
            <h1 class="campaigns-title">Forge New Campaign</h1>
        </header>

        <section class="campaign-form-card" aria-labelledby="forge-campaign-heading">
            <h2 id="forge-campaign-heading" class="campaigns-section-title">
                Campaign Details
            </h2>
            <p class="campaign-form-lead">
                Set a title and chronicle summary. A unique room code (for example <code>HEX-A7K9M2</code>) will be generated automatically for your players.
            </p>

            <?php if ($errors !== []): ?>
                <div class="form-errors campaign-form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p class="form-error-item"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="/campaigns/create" class="campaign-create-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <label class="campaign-field" for="campaign-name">
                    <span class="campaign-field-label">Campaign Name</span>
                    <input
                        type="text"
                        id="campaign-name"
                        name="name"
                        class="campaign-field-input"
                        placeholder="e.g. Curse of the Ashen Keep"
                        value="<?= htmlspecialchars($oldName, ENT_QUOTES, 'UTF-8') ?>"
                        minlength="2"
                        maxlength="120"
                        required
                    >
                    <span class="campaign-field-hint">Required, 2 to 120 characters.</span>
                </label>

                <label class="campaign-field" for="campaign-description">
                    <span class="campaign-field-label">Description (optional)</span>
                    <textarea
                        id="campaign-description"
                        name="description"
                        class="campaign-field-textarea"
                        rows="5"
                        maxlength="2000"
                        placeholder="Setting, tone, starting hook, or house rules for your table..."
                    ><?= htmlspecialchars($oldDescription, ENT_QUOTES, 'UTF-8') ?></textarea>
                    <span class="campaign-field-hint">Optional, up to 2000 characters.</span>
                </label>

                <div class="campaign-form-actions">
                    <a href="/campaigns" class="campaign-cancel-btn">Cancel</a>
                    <button type="submit" class="forge-campaign-btn">
                        <i class="fa-solid fa-hammer" aria-hidden="true"></i>
                        <span>Forge Campaign</span>
                    </button>
                </div>
            </form>
        </section>
    </div>
</main>
