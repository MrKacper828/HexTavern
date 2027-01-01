<?php
$stylesheets = ['/css/campaigns.css'];

$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$activeId = $activeCampaignId ?? null;
$gameTableUrl = $activeId !== null
    ? '/campaigns/' . $escape($activeId)
    : '/campaigns';
$charactersUrl = $activeId !== null
    ? '/campaigns/' . $escape($activeId) . '/characters'
    : '/campaigns';

$errors = is_array($errors ?? null) ? $errors : [];
$oldName = (string) ($old['name'] ?? '');
$oldDescription = (string) ($old['description'] ?? '');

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

<main class="campaigns-chamber">
    <div class="campaigns-shell">
        <header class="campaigns-header campaigns-header-stacked">
            <a href="/campaigns" class="campaigns-back-link">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span><?= $escape($translate('campaigns.back_to_campaigns')) ?></span>
            </a>
            <h1 class="campaigns-title"><?= $escape($translate('campaigns.forge_btn')) ?></h1>
        </header>

        <section class="campaign-form-card" aria-labelledby="forge-campaign-heading">
            <h2 id="forge-campaign-heading" class="campaigns-section-title">
                <?= $escape($translate('campaigns.create_details_heading')) ?>
            </h2>
            <p class="campaign-form-lead">
                <?= $escape($translate('campaigns.create_lead_before_code')) ?><code>HEX-A7K9M2</code><?= $escape($translate('campaigns.create_lead_after_code')) ?>
            </p>

            <?php if ($errors !== []): ?>
                <div class="form-errors campaign-form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p class="form-error-item"><?= $escape($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="/campaigns/create" class="campaign-create-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">

                <label class="campaign-field" for="campaign-name">
                    <span class="campaign-field-label"><?= $escape($translate('campaigns.name_label')) ?></span>
                    <input
                        type="text"
                        id="campaign-name"
                        name="name"
                        class="campaign-field-input"
                        placeholder="<?= $escape($translate('campaigns.name_placeholder')) ?>"
                        value="<?= $escape($oldName) ?>"
                        minlength="2"
                        maxlength="120"
                        required
                    >
                    <span class="campaign-field-hint"><?= $escape($translate('campaigns.name_hint')) ?></span>
                </label>

                <label class="campaign-field" for="campaign-description">
                    <span class="campaign-field-label"><?= $escape($translate('campaigns.description_label')) ?></span>
                    <textarea
                        id="campaign-description"
                        name="description"
                        class="campaign-field-textarea"
                        rows="5"
                        maxlength="2000"
                        placeholder="<?= $escape($translate('campaigns.description_placeholder')) ?>"
                    ><?= $escape($oldDescription) ?></textarea>
                    <span class="campaign-field-hint"><?= $escape($translate('campaigns.description_hint')) ?></span>
                </label>

                <div class="campaign-form-actions">
                    <a href="/campaigns" class="campaign-cancel-btn"><?= $escape($translate('campaigns.cancel_btn')) ?></a>
                    <button type="submit" class="forge-campaign-btn">
                        <i class="fa-solid fa-hammer" aria-hidden="true"></i>
                        <span><?= $escape($translate('campaigns.create_submit_btn')) ?></span>
                    </button>
                </div>
            </form>
        </section>
    </div>
</main>
