<?php

declare(strict_types=1);

use App\Security;

$theme = $gift['theme'] ?? 'vinho';
$coverPhoto = $gift['photos'][0]['file_url'] ?? '/assets/demo/sunset.webp';
$album = is_array($gift['album'] ?? null) ? $gift['album'] : [];
$reasons = is_array($album['reasons'] ?? null) ? array_values(array_filter($album['reasons'])) : [];
$openWhen = is_array($album['open_when'] ?? null) ? $album['open_when'] : [];
$proposal = is_array($album['proposal'] ?? null) ? $album['proposal'] : [];
$proposalEnabled = !empty($proposal['enabled']);
$hasMusic = !empty($gift['music_id']);
$hasLetter = trim((string) $gift['letter']) !== '';

// Build table of contents index dynamically so every chapter jump matches its exact page index
$toc = [];
$pageCursor = 2; // 0 = Cover, 1 = TOC
$toc[] = ['label' => 'Nosso tempo juntos', 'page' => $pageCursor++];
if ($hasMusic) {
    $toc[] = ['label' => 'A nossa vitrola', 'page' => $pageCursor++];
}
$toc[] = ['label' => 'O céu daquela noite', 'page' => $pageCursor++];
if (!empty($gift['photos'])) {
    $toc[] = ['label' => 'Nossos momentos (' . count($gift['photos']) . ' fotos)', 'page' => $pageCursor];
    $pageCursor += count($gift['photos']);
}
if (!empty($reasons)) {
    $toc[] = ['label' => 'Pote de motivos', 'page' => $pageCursor++];
}
if (!empty($openWhen)) {
    $toc[] = ['label' => 'Cartas “Abra quando...”', 'page' => $pageCursor++];
}
if ($hasLetter) {
    $toc[] = ['label' => 'Carta lacrada', 'page' => $pageCursor++];
}
if ($proposalEnabled) {
    $toc[] = ['label' => 'Uma pergunta especial', 'page' => $pageCursor++];
}

$albumDataJson = json_encode([
    'slug' => $gift['slug'],
    'theme' => $theme,
    'title' => $gift['title'],
    'partner_a' => $gift['partner_a'],
    'partner_b' => $gift['partner_b'],
    'start_date' => $gift['start_date'],
    'city' => $gift['city'],
    'music_id' => $gift['music_id'],
    'music_title' => $gift['music_title'],
    'reasons' => $reasons,
    'open_when' => $openWhen,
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
    <link rel="stylesheet" href="/assets/css/album.css">
</head>
<body class="album-body" data-theme="<?= Security::e($theme) ?>">
    <div class="album-topbar">
        <div class="album-couple-label">
            <span aria-hidden="true">✦</span>
            <span><?= Security::e($gift['partner_a']) ?> &amp; <?= Security::e($gift['partner_b']) ?></span>
        </div>
        <div class="album-top-actions">
            <?php if ($hasMusic): ?>
            <button type="button" class="top-chip" id="album-music-btn" aria-label="Tocar ou pausar música">
                <span>♪</span> <span id="album-music-label">Música</span>
            </button>
            <?php endif; ?>
            <button type="button" class="top-chip" id="album-sfx-btn" aria-label="Ativar ou silenciar som de papel">
                <span id="album-sfx-label">Som: ON</span>
            </button>
        </div>
    </div>

    <?php if ($hasMusic): ?>
    <div class="yt-hidden" aria-hidden="true"><div id="yt-album-player"></div></div>
    <?php endif; ?>

    <main class="book-stage" id="book-stage">
        <div class="book-viewport" id="book-viewport">
            <div class="book-spine-edge" aria-hidden="true"></div>

            <!-- Page 0: Hardcover -->
            <section class="book-page page-cover is-current" data-page="0">
                <div class="cover-frame">
                    <p class="cover-eyebrow"><?= Security::e($gift['title']) ?></p>
                    <div class="cover-arch">
                        <img src="<?= Security::e($coverPhoto) ?>" alt="Capa do álbum">
                    </div>
                    <h1 class="cover-names">
                        <?= Security::e($gift['partner_a']) ?>
                        <span class="amp">&amp;</span>
                        <?= Security::e($gift['partner_b']) ?>
                    </h1>
                    <p class="cover-ribbon" id="album-cover-date"></p>
                    <button type="button" class="book-cta-btn" id="open-book-btn">Abrir nosso álbum →</button>
                </div>
            </section>

            <!-- Page 1: Ex-Libris & Table of Contents -->
            <section class="book-page page-paper" data-page="1">
                <div class="page-inner">
                    <p class="page-kicker">Ex-Libris</p>
                    <h2 class="page-heading">Sumário da nossa história</h2>
                    <p class="page-lead">Este livro pertence a <strong><?= Security::e($gift['partner_a']) ?> &amp; <?= Security::e($gift['partner_b']) ?></strong>.</p>

                    <ol class="toc-list">
                        <?php foreach ($toc as $idx => $entry): ?>
                        <li>
                            <button type="button" class="toc-jump-btn" data-jump="<?= (int) $entry['page'] ?>">
                                <span class="toc-num"><?= str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                <span class="toc-title"><?= Security::e($entry['label']) ?></span>
                                <span class="toc-dots" aria-hidden="true"></span>
                                <span class="toc-pg">p. <?= (int) $entry['page'] + 1 ?></span>
                            </button>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
                <span class="page-number">2</span>
            </section>

            <!-- Page 2: Live Counter -->
            <section class="book-page page-paper" data-page="2">
                <div class="page-inner centered-page">
                    <p class="page-kicker">Capítulo I</p>
                    <h2 class="page-heading">Nosso tempo juntos</h2>
                    <p class="page-lead">Contando ao vivo desde o dia em que tudo começou.</p>

                    <div class="book-counter-grid" id="album-counter">
                        <div class="book-counter-box"><strong data-unit="years">0</strong><span>anos</span></div>
                        <div class="book-counter-box"><strong data-unit="months">0</strong><span>meses</span></div>
                        <div class="book-counter-box"><strong data-unit="days">0</strong><span>dias</span></div>
                        <div class="book-counter-box"><strong data-unit="hours">00</strong><span>horas</span></div>
                        <div class="book-counter-box"><strong data-unit="minutes">00</strong><span>min</span></div>
                        <div class="book-counter-box"><strong data-unit="seconds">00</strong><span>seg</span></div>
                    </div>

                    <p class="book-poetic" id="album-poetic"></p>
                </div>
                <span class="page-number">3</span>
            </section>

            <!-- Optional Page: Vinyl Turntable -->
            <?php if ($hasMusic): ?>
            <section class="book-page page-paper" data-page="music">
                <div class="page-inner centered-page">
                    <p class="page-kicker">Trilha sonora</p>
                    <h2 class="page-heading">A nossa vitrola</h2>

                    <div class="turntable" id="turntable">
                        <div class="vinyl-disc" id="vinyl-disc">
                            <div class="vinyl-grooves"></div>
                            <div class="vinyl-label">
                                <img src="<?= Security::e($coverPhoto) ?>" alt="">
                            </div>
                            <div class="vinyl-spindle"></div>
                        </div>
                        <div class="tonearm" id="tonearm" aria-hidden="true"></div>
                    </div>

                    <p class="vinyl-song-title">♪ <?= Security::e($gift['music_title'] ?: 'Nossa música especial') ?></p>
                    <button type="button" class="book-secondary-btn" id="vinyl-toggle-btn">Tocar na vitrola</button>
                </div>
                <span class="page-number"></span>
            </section>
            <?php endif; ?>

            <!-- Night Sky Page -->
            <section class="book-page page-paper page-sky-sheet" data-page="sky">
                <div class="page-inner centered-page">
                    <p class="page-kicker">Naquela noite</p>
                    <h2 class="page-heading" id="album-moon-name">O céu daquela noite</h2>
                    <div class="book-sky-frame">
                        <canvas id="album-star-canvas" width="480" height="480" aria-label="Mapa estelar"></canvas>
                    </div>
                    <p class="page-lead" id="album-sky-meta"><?= Security::e($gift['city']) ?></p>
                </div>
                <span class="page-number"></span>
            </section>

            <!-- Photo Pages -->
            <?php foreach ($gift['photos'] as $pIdx => $photo): ?>
            <section class="book-page page-paper" data-page="photo-<?= $pIdx ?>">
                <div class="page-inner centered-page">
                    <div class="polaroid-frame">
                        <span class="washi-tape" aria-hidden="true"></span>
                        <img src="<?= Security::e($photo['file_url']) ?>" alt="<?= Security::e($photo['caption'] ?: 'Foto do casal') ?>" loading="lazy">
                        <?php if (!empty($photo['moment_date'])): ?>
                        <span class="polaroid-date"><?= Security::e($photo['moment_date']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($photo['caption'])): ?>
                    <p class="polaroid-caption">“<?= Security::e($photo['caption']) ?>”</p>
                    <?php endif; ?>
                </div>
                <span class="page-number"></span>
            </section>
            <?php endforeach; ?>

            <!-- Reasons Jar Page -->
            <?php if (!empty($reasons)): ?>
            <section class="book-page page-paper" data-page="reasons">
                <div class="page-inner centered-page">
                    <p class="page-kicker">Toque no pote</p>
                    <h2 class="page-heading">Pote de motivos</h2>
                    <p class="page-lead">Estoure a rolha para ler por que eu te amo.</p>

                    <button type="button" class="jar-widget" id="reasons-jar-btn" aria-label="Sortear um motivo">
                        <span class="jar-cork" id="jar-cork"></span>
                        <span class="jar-body">
                            <span class="jar-hearts" aria-hidden="true">♥ ✦ ♥</span>
                            <span class="jar-count" id="jar-count">0 / <?= count($reasons) ?> lidos</span>
                        </span>
                    </button>

                    <div class="reason-note" id="reason-note" hidden>
                        <p id="reason-note-text"></p>
                    </div>
                </div>
                <span class="page-number"></span>
            </section>
            <?php endif; ?>

            <!-- Open When Letters Page -->
            <?php if (!empty($openWhen)): ?>
            <section class="book-page page-paper" data-page="open-when">
                <div class="page-inner">
                    <p class="page-kicker">Para abrir no momento certo</p>
                    <h2 class="page-heading">Cartas “Abra quando...”</h2>
                    <p class="page-lead">Toque em um envelope para ler o que guardei para você.</p>

                    <div class="open-when-grid">
                        <?php foreach ($openWhen as $owIdx => $card): ?>
                        <button type="button" class="mini-envelope" data-open-when="<?= $owIdx ?>">
                            <span class="mini-seal" aria-hidden="true">✦</span>
                            <span class="mini-label"><?= Security::e($card['label']) ?></span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <span class="page-number"></span>
            </section>
            <?php endif; ?>

            <!-- Sealed Letter Page -->
            <?php if ($hasLetter): ?>
            <section class="book-page page-paper" data-page="letter">
                <div class="page-inner centered-page">
                    <p class="page-kicker">Com lacre de cera</p>
                    <h2 class="page-heading">Minha carta para você</h2>

                    <button type="button" class="wax-envelope" id="album-wax-btn">
                        <span class="wax-flap" aria-hidden="true"></span>
                        <span class="wax-dot" aria-hidden="true">✦</span>
                        <span class="wax-cta">Toque para quebrar o lacre</span>
                    </button>

                    <article class="album-letter-box" id="album-letter-box" hidden>
                        <div class="album-letter-scroll">
                            <?= nl2br(Security::e($gift['letter'])) ?>
                        </div>
                    </article>
                </div>
                <span class="page-number"></span>
            </section>
            <?php endif; ?>

            <!-- Proposal "Aceita?" Page -->
            <?php if ($proposalEnabled): ?>
            <section class="book-page page-paper" data-page="proposal">
                <div class="page-inner centered-page proposal-stage" id="proposal-stage">
                    <p class="page-kicker">Uma última pergunta</p>
                    <h2 class="page-heading proposal-question">
                        <?= Security::e($proposal['question'] ?: 'Aceita continuar escrevendo nossa história comigo?') ?>
                    </h2>

                    <div class="proposal-buttons" id="proposal-buttons">
                        <button type="button" class="book-cta-btn" id="proposal-yes-btn">Sim ♥</button>
                        <button type="button" class="book-secondary-btn proposal-no-btn" id="proposal-no-btn">Não</button>
                    </div>

                    <div class="proposal-result" id="proposal-result" hidden>
                        <p><?= Security::e($proposal['yes_message'] ?: 'Sabia que você ia dizer sim! ♥') ?></p>
                    </div>
                    <canvas class="confetti-layer" id="confetti-canvas" width="420" height="560" aria-hidden="true"></canvas>
                </div>
                <span class="page-number"></span>
            </section>
            <?php endif; ?>

            <!-- Back Cover -->
            <section class="book-page page-cover page-backcover" data-page="back">
                <div class="cover-frame">
                    <p class="cover-eyebrow">Fim deste capítulo</p>
                    <h2 class="cover-names">
                        <?= Security::e($gift['partner_a']) ?>
                        <span class="amp">&amp;</span>
                        <?= Security::e($gift['partner_b']) ?>
                    </h2>
                    <p class="backcover-note">Que a nossa história ganhe páginas novas todos os dias.</p>
                    <button type="button" class="book-cta-btn" id="book-restart-btn">Folhear do começo</button>
                    <a href="/" class="subtle-book-link">Feito gratuitamente no <strong>Lembrancinha</strong> — crie o seu</a>
                </div>
            </section>
        </div>
    </main>

    <!-- Bottom book navigation -->
    <footer class="book-controls">
        <button type="button" class="book-nav-btn" id="book-prev-btn">← Página anterior</button>
        <span class="book-page-indicator" id="book-page-indicator">Capa</span>
        <button type="button" class="book-nav-btn" id="book-next-btn">Virar página →</button>
    </footer>

    <!-- Open-When Letter Modal -->
    <div class="ow-modal" id="ow-modal" hidden role="dialog" aria-modal="true" aria-labelledby="ow-modal-title">
        <div class="ow-modal-card">
            <p class="page-kicker">Abra quando...</p>
            <h3 id="ow-modal-title"></h3>
            <p id="ow-modal-body" class="ow-modal-body"></p>
            <button type="button" class="book-secondary-btn" id="ow-modal-close">Fechar carta</button>
        </div>
    </div>

    <script>
        window.__ALBUM_DATA__ = <?= $albumDataJson ?>;
    </script>
    <script src="/assets/js/star-map.js"></script>
    <script src="/assets/js/album.js"></script>
</body>
</html>
