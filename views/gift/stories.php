<?php

declare(strict_types=1);

use App\Security;

$theme = $gift['theme'] ?? 'vinho';
$coverPhoto = $gift['photos'][0]['file_url'] ?? '/assets/demo/sunset.webp';
$giftJson = json_encode([
    'slug' => $gift['slug'],
    'theme' => $theme,
    'title' => $gift['title'],
    'partner_a' => $gift['partner_a'],
    'partner_b' => $gift['partner_b'],
    'start_date' => $gift['start_date'],
    'city' => $gift['city'],
    'music_id' => $gift['music_id'],
    'music_title' => $gift['music_title'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= Security::e($pageTitle) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%237B1E2E'/><text x='50%' y='56%' dominant-baseline='middle' text-anchor='middle' font-size='58' fill='%23FAF6F1'>✦</text></svg>">
    <meta name="description" content="<?= Security::e($metaDescription) ?>">
    <?php if (!empty($noIndex)): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= Security::e($pageTitle) ?>">
    <meta property="og:description" content="<?= Security::e($metaDescription) ?>">
    <?php if (!empty($ogImage)): ?>
    <meta property="og:image" content="<?= Security::e($ogImage) ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/stories.css">
</head>
<body class="stories-body" data-theme="<?= Security::e($theme) ?>">
    <div class="ambient-bg" style="background-image: url('<?= Security::e($coverPhoto) ?>');" aria-hidden="true"></div>

    <main class="story-shell" id="story-app">
        <!-- Top progress bars + header -->
        <header class="story-chrome" id="story-chrome" hidden>
            <div class="story-bars" id="story-bars" role="tablist" aria-label="Progresso da retrospectiva"></div>
            <div class="story-topbar">
                <div class="story-couple-badge">
                    <span class="couple-dot" aria-hidden="true">✦</span>
                    <span><?= Security::e($gift['partner_a']) ?> &amp; <?= Security::e($gift['partner_b']) ?></span>
                </div>
                <?php if (!empty($gift['music_id'])): ?>
                <button type="button" class="music-toggle" id="music-toggle" aria-label="Pausar ou tocar música">
                    <span class="music-icon" aria-hidden="true">♪</span>
                    <span class="music-label" id="music-label">Tocando</span>
                </button>
                <?php endif; ?>
            </div>
        </header>

        <!-- Hidden YouTube player container -->
        <?php if (!empty($gift['music_id'])): ?>
        <div class="yt-hidden" aria-hidden="true">
            <div id="yt-player"></div>
        </div>
        <?php endif; ?>

        <!-- Tap zones (left/right) -->
        <div class="tap-zone tap-prev" id="tap-prev" aria-label="Voltar slide" hidden></div>
        <div class="tap-zone tap-next" id="tap-next" aria-label="Próximo slide" hidden></div>

        <!-- Slides deck -->
        <div class="slides-deck" id="slides-deck">
            <!-- Slide 0: Cover -->
            <section class="slide slide-cover is-active" data-slide="cover">
                <img src="<?= Security::e($coverPhoto) ?>" alt="" class="slide-bg-img">
                <div class="slide-scrim"></div>
                <div class="slide-content cover-content">
                    <p class="story-eyebrow"><?= Security::e($gift['title']) ?></p>
                    <h1 class="story-title">
                        <?= Security::e($gift['partner_a']) ?>
                        <span class="amp">&amp;</span>
                        <?= Security::e($gift['partner_b']) ?>
                    </h1>
                    <p class="story-date-label" id="cover-date-label"></p>

                    <?php if (!empty($gift['music_title'])): ?>
                    <p class="cover-music-hint">♪ <?= Security::e($gift['music_title']) ?></p>
                    <?php endif; ?>

                    <button type="button" class="open-gift-btn" id="open-gift-btn">
                        Abrir presente
                    </button>
                    <p class="sound-tip">Aumente o volume para a experiência completa</p>
                </div>
            </section>

            <!-- Slide 1: Live Counter -->
            <section class="slide slide-counter" data-slide="counter">
                <div class="slide-content centered-content">
                    <p class="story-eyebrow">Desde aquele dia</p>
                    <h2 class="slide-heading">Nosso tempo juntos</h2>
                    <p class="slide-sub">Cada segundo ao seu lado conta.</p>

                    <div class="counter-grid" id="live-counter" aria-live="polite">
                        <div class="counter-cell"><strong data-unit="years">0</strong><span>anos</span></div>
                        <div class="counter-cell"><strong data-unit="months">0</strong><span>meses</span></div>
                        <div class="counter-cell"><strong data-unit="days">0</strong><span>dias</span></div>
                        <div class="counter-cell"><strong data-unit="hours">00</strong><span>horas</span></div>
                        <div class="counter-cell"><strong data-unit="minutes">00</strong><span>min</span></div>
                        <div class="counter-cell"><strong data-unit="seconds">00</strong><span>seg</span></div>
                    </div>

                    <div class="poetic-stats" id="poetic-stats"></div>
                </div>
            </section>

            <!-- Slide 2: Night Sky & Moon Phase -->
            <section class="slide slide-sky" data-slide="sky">
                <div class="slide-content centered-content">
                    <p class="story-eyebrow">O céu daquela noite</p>
                    <h2 class="slide-heading" id="moon-phase-name">Sob as estrelas</h2>
                    <div class="sky-canvas-wrap">
                        <canvas id="star-map-canvas" width="520" height="520" aria-label="Mapa estelar e fase da lua da noite especial"></canvas>
                    </div>
                    <p class="sky-caption" id="sky-meta-label">
                        <?= Security::e($gift['city']) ?>
                    </p>
                </div>
            </section>

            <!-- Photo Slides -->
            <?php foreach ($gift['photos'] as $index => $photo): ?>
            <section class="slide slide-photo" data-slide="photo-<?= $index ?>">
                <img src="<?= Security::e($photo['file_url']) ?>" alt="<?= Security::e($photo['caption'] ?: 'Momento do casal') ?>" class="slide-bg-img ken-burns" loading="lazy">
                <div class="slide-scrim slide-scrim-photo"></div>
                <div class="slide-content photo-content">
                    <?php if (!empty($photo['moment_date'])): ?>
                    <span class="moment-date"><?= Security::e($photo['moment_date']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($photo['caption'])): ?>
                    <p class="moment-caption">“<?= Security::e($photo['caption']) ?>”</p>
                    <?php endif; ?>
                </div>
            </section>
            <?php endforeach; ?>

            <!-- Quiz Slides -->
            <?php foreach ($gift['quiz'] as $qIndex => $item): ?>
            <section class="slide slide-quiz" data-slide="quiz-<?= $qIndex ?>">
                <div class="slide-content centered-content">
                    <p class="story-eyebrow">Quiz do casal · <?= $qIndex + 1 ?> de <?= count($gift['quiz']) ?></p>
                    <h2 class="slide-heading quiz-question"><?= Security::e($item['question']) ?></h2>
                    <div class="quiz-options" data-answer="<?= (int) $item['answer'] ?>">
                        <?php foreach ($item['options'] as $oIndex => $opt): ?>
                        <button type="button" class="quiz-opt-btn" data-index="<?= $oIndex ?>">
                            <?= Security::e($opt) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <p class="quiz-feedback" aria-live="polite"></p>
                </div>
            </section>
            <?php endforeach; ?>

            <!-- Love Letter Slide -->
            <?php if (trim((string) $gift['letter']) !== ''): ?>
            <section class="slide slide-letter" data-slide="letter">
                <div class="slide-content centered-content">
                    <p class="story-eyebrow">Para você guardar</p>
                    <h2 class="slide-heading">Uma carta para você</h2>

                    <div class="envelope-stage" id="envelope-stage">
                        <button type="button" class="envelope-card" id="open-envelope-btn" aria-expanded="false">
                            <span class="envelope-flap" aria-hidden="true"></span>
                            <span class="wax-seal" aria-hidden="true">✦</span>
                            <span class="envelope-cta">Toque para abrir o envelope</span>
                        </button>

                        <article class="letter-paper" id="letter-paper" hidden>
                            <div class="letter-scroll">
                                <?= nl2br(Security::e($gift['letter'])) ?>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- Final Slide -->
            <section class="slide slide-outro" data-slide="outro">
                <div class="slide-content centered-content">
                    <p class="story-eyebrow">Para sempre</p>
                    <h2 class="story-title outro-title">
                        <?= Security::e($gift['partner_a']) ?> &amp; <?= Security::e($gift['partner_b']) ?>
                    </h2>
                    <p class="slide-sub">
                        Obrigado por viver essa história comigo.
                    </p>
                    <button type="button" class="open-gift-btn" id="replay-btn">Rever do começo</button>

                    <a href="/" class="subtle-brand-link">
                        Feito gratuitamente no <strong>Lembrancinha</strong> — crie o seu
                    </a>
                </div>
            </section>
        </div>

        <!-- Bottom subtle nav hint -->
        <footer class="story-footer-controls" id="story-footer-controls" hidden>
            <button type="button" class="nav-pill" id="btn-prev" aria-label="Anterior">← Anterior</button>
            <span class="slide-counter-text" id="slide-counter-text">1 / 1</span>
            <button type="button" class="nav-pill" id="btn-next" aria-label="Próximo">Próximo →</button>
        </footer>
    </main>

    <script>
        window.__GIFT_DATA__ = <?= $giftJson ?>;
    </script>
    <script src="/assets/js/star-map.js"></script>
    <script src="/assets/js/stories.js"></script>
</body>
</html>
