<?php
$stylesheets = ['/css/login.css', '/css/home.css'];
$translate = static fn (string $key, array $params = []): string => isset($t) && is_callable($t)
    ? (string) $t($key, $params)
    : $key;
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<main class="home-chamber">
    <section class="hero">
        <h1 class="hero-title">
            <?= $escape($translate('home.hero_title')) ?>
        </h1>
        <p class="hero-subtitle">
            <?= $escape($translate('home.hero_subtitle')) ?>
        </p>
    </section>

    <section class="home-cards-container">
        <article class="tome-card">
            <span class="tome-corner top-left" aria-hidden="true"></span>
            <span class="tome-corner top-right" aria-hidden="true"></span>
            <span class="tome-corner bottom-left" aria-hidden="true"></span>
            <span class="tome-corner bottom-right" aria-hidden="true"></span>

            <div class="tome-emblem" aria-hidden="true">
                <i class="fa-solid fa-book-open"></i>
            </div>

            <h2 class="tome-title"><?= $escape($translate('home.dm_title')) ?></h2>
            <p class="tome-description">
                <?= $escape($translate('home.dm_description')) ?>
            </p>

            <div class="tome-form">
                <a href="/login" class="tome-submit-btn">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>
                    <span><?= $escape($translate('home.dm_login_btn')) ?></span>
                </a>

                <div class="card-footer-slot">
                    <p><?= $escape($translate('home.dm_new_prompt')) ?> <a href="/register" class="register-link"><?= $escape($translate('home.dm_register_link')) ?></a></p>
                </div>
            </div>
        </article>

        <article class="tome-card parchment-card">
            <span class="tome-corner top-left" aria-hidden="true"></span>
            <span class="tome-corner top-right" aria-hidden="true"></span>
            <span class="tome-corner bottom-left" aria-hidden="true"></span>
            <span class="tome-corner bottom-right" aria-hidden="true"></span>

            <div class="tome-emblem" aria-hidden="true">
                <i class="fa-solid fa-dungeon"></i>
            </div>

            <h2 class="tome-title"><?= $escape($translate('home.player_title')) ?></h2>
            <p class="tome-description">
                <?= $escape($translate('home.player_description')) ?>
            </p>

            <div class="tome-form">
                <a href="/campaigns/join" class="tome-submit-btn">
                    <i class="fa-solid fa-key" aria-hidden="true"></i>
                    <span><?= $escape($translate('home.player_join_btn')) ?></span>
                </a>

                <div class="card-footer-slot" aria-hidden="true"></div>
            </div>
        </article>
    </section>

    <section class="home-features">
        <div class="feature-item">
            <div class="feature-icon" aria-hidden="true">
                <i class="fa-solid fa-dice-d20"></i>
            </div>
            <div class="feature-content">
                <h3 class="feature-title"><?= $escape($translate('home.feature_table_title')) ?></h3>
                <p class="feature-desc">
                    <?= $escape($translate('home.feature_table_desc')) ?>
                </p>
            </div>
        </div>

        <div class="feature-item">
            <div class="feature-icon" aria-hidden="true">
                <i class="fa-solid fa-feather-pointed"></i>
            </div>
            <div class="feature-content">
                <h3 class="feature-title"><?= $escape($translate('home.feature_cards_title')) ?></h3>
                <p class="feature-desc">
                    <?= $escape($translate('home.feature_cards_desc')) ?>
                </p>
            </div>
        </div>

        <div class="feature-item">
            <div class="feature-icon" aria-hidden="true">
                <i class="fa-solid fa-display"></i>
            </div>
            <div class="feature-content">
                <h3 class="feature-title"><?= $escape($translate('home.feature_install_title')) ?></h3>
                <p class="feature-desc">
                    <?= $escape($translate('home.feature_install_desc')) ?>
                </p>
            </div>
        </div>
    </section>
</main>
