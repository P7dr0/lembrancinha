<?php

declare(strict_types=1);

use App\Security;

$isEdit = !empty($editGift);
$g = $editGift ?? [];
$defaultFormat = ($_GET['formato'] ?? '') === 'album' ? 'album' : 'retrospectiva';
$selectedFormat = (string) ($g['format'] ?? $defaultFormat);
$selectedTheme = (string) ($g['theme'] ?? 'vinho');
$musicUrl = !empty($g['music_id']) ? 'https://www.youtube.com/watch?v=' . $g['music_id'] : '';
$initialPhotos = json_encode($g['photos'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$initialQuiz = json_encode($g['quiz'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$initialAlbum = json_encode($g['album'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$submitUrl = $isEdit ? '/api/gifts/' . rawurlencode((string) $g['slug']) : '/api/gifts';
?>
<section class="wizard-page">
    <div class="container">
        <div class="section-head" style="margin-bottom:1.75rem;">
            <p class="eyebrow"><?= $isEdit ? 'Modo edição · Mesmo link e QR Code' : 'Criação gratuita · Stories ou Livro 3D' ?></p>
            <h1><?= $isEdit ? 'Editar presente' : 'Monte a história de vocês' ?></h1>
            <p class="section-sub">
                <?= $isEdit
                    ? 'Atualize fotos, textos, música ou widgets. O link e o QR Code continuam exatamente os mesmos.'
                    : 'Escolha o formato, preencha passo a passo e acompanhe a prévia ao vivo. Link e QR Code saem na hora.' ?>
            </p>
        </div>

        <div class="wizard-layout">
            <div class="wizard-card">
                <div class="wizard-progress" id="wizard-progress" aria-label="Etapas da criação">
                    <button type="button" data-step="0" class="is-active" aria-label="Etapa 1: O Casal"></button>
                    <button type="button" data-step="1" aria-label="Etapa 2: Música"></button>
                    <button type="button" data-step="2" aria-label="Etapa 3: Fotos"></button>
                    <button type="button" data-step="3" aria-label="Etapa 4: Carta"></button>
                    <button type="button" data-step="4" aria-label="Etapa 5: Extras e Publicar"></button>
                </div>

                <div id="wizard-error" class="alert-error" hidden></div>

                <form id="creator-form"
                    data-csrf="<?= Security::e($csrfToken) ?>"
                    data-max-photos="<?= (int) $maxPhotos ?>"
                    data-submit-url="<?= Security::e($submitUrl) ?>"
                    data-is-edit="<?= $isEdit ? '1' : '0' ?>">

                    <!-- Step 1: Format, Couple & Theme -->
                    <div class="step-panel is-active" data-panel="0">
                        <p class="eyebrow">Etapa 1 de 5</p>
                        <h2>Formato e história do casal</h2>

                        <div class="field">
                            <label>Escolha o formato do presente</label>
                            <div class="format-picker" id="format-picker">
                                <button type="button" class="format-option <?= $selectedFormat === 'retrospectiva' ? 'is-selected' : '' ?>" data-format="retrospectiva">
                                    <strong>Retrospectiva (Stories)</strong>
                                    <span>Stories animados em tela cheia com música e quiz</span>
                                </button>
                                <button type="button" class="format-option <?= $selectedFormat === 'album' ? 'is-selected' : '' ?>" data-format="album">
                                    <strong>Álbum Interativo (Livro 3D)</strong>
                                    <span>Páginas que viram em 3D, vitrola, pote de motivos e “Aceita?”</span>
                                </button>
                            </div>
                            <input type="hidden" id="format" name="format" value="<?= Security::e($selectedFormat) ?>">
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label for="partner_a">Seu nome</label>
                                <input type="text" id="partner_a" name="partner_a" class="input" value="<?= Security::e($g['partner_a'] ?? '') ?>" placeholder="Ex: Lucas" maxlength="80" required>
                            </div>
                            <div class="field">
                                <label for="partner_b">Nome do seu amor</label>
                                <input type="text" id="partner_b" name="partner_b" class="input" value="<?= Security::e($g['partner_b'] ?? '') ?>" placeholder="Ex: Marina" maxlength="80" required>
                            </div>
                        </div>

                        <div class="field">
                            <label for="title">Título da retrospectiva</label>
                            <input type="text" id="title" name="title" class="input" value="<?= Security::e($g['title'] ?? 'Nossa História') ?>" maxlength="160">
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label for="start_date">Quando tudo começou?</label>
                                <input type="datetime-local" id="start_date" name="start_date" class="input" value="<?= Security::e($g['start_date'] ?? '2024-06-12T19:30') ?>" required>
                                <p class="field-hint">Usada no contador ao vivo e no céu daquela noite.</p>
                            </div>
                            <div class="field">
                                <label for="city">Cidade desse dia</label>
                                <input type="text" id="city" name="city" class="input" placeholder="Ex: São Paulo, Brasil" value="<?= Security::e($g['city'] ?? 'São Paulo, Brasil') ?>" maxlength="120">
                            </div>
                        </div>

                        <div class="field">
                            <label>Tema visual</label>
                            <div class="theme-picker" id="theme-picker">
                                <?php
                                $themes = [
                                    'vinho' => ['Vinho', 'linear-gradient(135deg,#2A0C14,#7B1E2E)'],
                                    'noite' => ['Noite', 'linear-gradient(135deg,#0C1426,#1B2B4B)'],
                                    'vintage' => ['Vintage', 'linear-gradient(135deg,#2B2118,#6B4E35)'],
                                    'botanico' => ['Botânico', 'linear-gradient(135deg,#12251D,#2A5745)'],
                                ];
                                foreach ($themes as $key => [$label, $bg]):
                                ?>
                                <button type="button" class="theme-option <?= $selectedTheme === $key ? 'is-selected' : '' ?>" data-theme="<?= $key ?>">
                                    <span class="theme-swatch" style="background:<?= $bg ?>;"></span>
                                    <?= $label ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" id="theme" name="theme" value="<?= Security::e($selectedTheme) ?>">
                        </div>
                    </div>

                    <!-- Step 2: Music -->
                    <div class="step-panel" data-panel="1">
                        <p class="eyebrow">Etapa 2 de 5</p>
                        <h2>A música de vocês</h2>
                        <p class="section-sub" style="margin-bottom:1.25rem;">
                            Cole o link de qualquer música no YouTube. Ela tocará automaticamente quando seu amor apertar em “Abrir presente”.
                        </p>

                        <div class="field">
                            <label for="music_url">Link do YouTube (opcional)</label>
                            <input type="url" id="music_url" name="music_url" class="input" value="<?= Security::e($musicUrl) ?>" placeholder="https://www.youtube.com/watch?v=...">
                            <p class="field-hint" id="music-status">Aceita links youtube.com/watch, youtu.be ou Shorts.</p>
                        </div>

                        <div class="field">
                            <label for="music_title">Nome da música / artista (para mostrar na capa)</label>
                            <input type="text" id="music_title" name="music_title" class="input" value="<?= Security::e($g['music_title'] ?? '') ?>" placeholder="Ex: Until I Found You — Stephen Sanchez" maxlength="160">
                        </div>
                    </div>

                    <!-- Step 3: Photos -->
                    <div class="step-panel" data-panel="2">
                        <p class="eyebrow">Etapa 3 de 5</p>
                        <h2>Fotos e momentos</h2>
                        <p class="section-sub" style="margin-bottom:1.25rem;">
                            Escolha até <?= (int) $maxPhotos ?> fotos. Elas são otimizadas automaticamente para WebP no seu navegador antes do envio.
                        </p>

                        <label class="upload-dropzone" for="photo-input" id="upload-dropzone">
                            <input type="file" id="photo-input" accept="image/*" multiple hidden>
                            <strong>Toque para escolher fotos da galeria</strong>
                            <p class="field-hint" id="upload-status">JPG, PNG ou WebP · Compressão automática</p>
                        </label>

                        <div class="photo-list" id="photo-list"></div>
                    </div>

                    <!-- Step 4: Letter -->
                    <div class="step-panel" data-panel="3">
                        <p class="eyebrow">Etapa 4 de 5</p>
                        <h2>Sua carta de amor</h2>
                        <p class="section-sub" style="margin-bottom:1.25rem;">
                            Essa mensagem vai aparecer dentro de um envelope lacrado que quem recebe toca para abrir.
                        </p>

                        <div class="field">
                            <label for="letter">Escreva com o coração</label>
                            <textarea id="letter" name="letter" class="textarea" rows="8" maxlength="5000" placeholder="Desde o dia em que a gente se conheceu..."><?= Security::e($g['letter'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Step 5: Quiz (Stories) or Album Widgets (Livro 3D) & Publish -->
                    <div class="step-panel" data-panel="4">
                        <p class="eyebrow">Etapa 5 de 5</p>

                        <div id="stories-extras-panel" <?= $selectedFormat === 'album' ? 'hidden' : '' ?>>
                            <h2>Quiz do casal (opcional)</h2>
                            <p class="section-sub" style="margin-bottom:1.25rem;">
                                Crie até 3 perguntas divertidas sobre a história de vocês para deixar a retrospectiva ainda mais interativa.
                            </p>
                            <div id="quiz-list"></div>
                            <button type="button" class="btn btn-secondary btn-sm" id="add-quiz-btn">+ Adicionar pergunta</button>
                        </div>

                        <div id="album-extras-panel" <?= $selectedFormat === 'album' ? '' : 'hidden' ?>>
                            <h2>Páginas interativas do Álbum 3D</h2>
                            <p class="section-sub" style="margin-bottom:1.25rem;">
                                Personalize o Pote de Motivos, as cartas “Abra quando...” e a página especial “Aceita?”.
                            </p>

                            <div class="field">
                                <label for="album_reasons">Pote de Motivos (um motivo por linha)</label>
                                <textarea id="album_reasons" class="textarea" rows="4" placeholder="O jeito como você sorri pela manhã&#10;Seu abraço no fim do dia&#10;Como você transforma qualquer momento simples em especial"></textarea>
                                <p class="field-hint">Cada linha vira um bilhetinho sorteado ao estourar a rolha do pote.</p>
                            </div>

                            <div class="field">
                                <label>Cartas “Abra quando...” (opcional)</label>
                                <div id="open-when-list"></div>
                                <button type="button" class="btn btn-secondary btn-sm" id="add-open-when-btn">+ Adicionar carta “Abra quando...”</button>
                            </div>

                            <div class="quiz-card">
                                <label style="display:flex; align-items:center; gap:0.5rem; font-weight:600; cursor:pointer; margin-bottom:0.75rem;">
                                    <input type="checkbox" id="proposal_enabled" checked>
                                    Incluir página interativa “Aceita?” (com botão Não que foge)
                                </label>
                                <div class="field">
                                    <label for="proposal_question">Pergunta</label>
                                    <input type="text" id="proposal_question" class="input" value="Aceita continuar escrevendo esse livro comigo para sempre?" maxlength="180">
                                </div>
                                <div class="field" style="margin-bottom:0;">
                                    <label for="proposal_yes">Mensagem quando clicar em “Sim”</label>
                                    <input type="text" id="proposal_yes" class="input" value="Sabia que você ia dizer sim! Te amo muito ♥" maxlength="240">
                                </div>
                            </div>
                        </div>

                        <?php if (!$isEdit && !empty($turnstileSiteKey)): ?>
                        <div class="field" style="margin-top:1.25rem;">
                            <div class="cf-turnstile" data-sitekey="<?= Security::e($turnstileSiteKey) ?>"></div>
                        </div>
                        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                        <?php endif; ?>
                    </div>

                    <div class="wizard-nav">
                        <button type="button" class="btn btn-ghost" id="prev-step-btn" hidden>← Voltar</button>
                        <div style="margin-left:auto; display:flex; gap:0.65rem;">
                            <button type="button" class="btn btn-primary" id="next-step-btn">Continuar →</button>
                            <button type="submit" class="btn btn-primary" id="publish-btn" hidden>
                                <?= $isEdit ? 'Salvar alterações ✦' : 'Publicar grátis ✦' ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Live Phone Preview -->
            <aside class="wizard-preview-col" aria-label="Prévia ao vivo do presente">
                <div class="phone-frame">
                    <div class="phone-notch" aria-hidden="true"></div>
                    <div class="phone-screen" id="preview-screen">
                        <div class="mock-bars" aria-hidden="true">
                            <span class="done"></span>
                            <span class="active"></span>
                            <span></span>
                            <span></span>
                        </div>
                        <img src="/assets/demo/sunset.webp" alt="Prévia da capa" class="mock-photo" id="preview-photo">
                        <div class="mock-overlay" id="preview-overlay">
                            <span class="mock-tag" id="preview-title">Nossa História</span>
                            <h2 class="mock-names" id="preview-names">Seu nome &amp; Seu amor</h2>
                            <p class="mock-caption" id="preview-date">Desde 12 de junho de 2024</p>
                            <div class="mock-music" id="preview-music" hidden>
                                <span aria-hidden="true">♪</span>
                                <span id="preview-music-text"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="preview-caption" id="preview-format-caption">Prévia ao vivo da capa</p>
            </aside>
        </div>
    </div>
</section>

<script>
    window.__INITIAL_PHOTOS__ = <?= $initialPhotos ?>;
    window.__INITIAL_QUIZ__ = <?= $initialQuiz ?>;
    window.__INITIAL_ALBUM__ = <?= $initialAlbum ?>;
</script>
<script src="/assets/js/creator.js"></script>
