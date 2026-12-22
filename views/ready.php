<?php

declare(strict_types=1);

use App\Security;

$whatsappText = rawurlencode("Preparei uma surpresa especial para você ♥ Abre quando tiver um tempinho: " . $shareUrl);
?>
<section class="wizard-page">
    <div class="container">
        <div class="section-head no-print" style="margin-bottom:2rem;">
            <p class="eyebrow">Publicado com sucesso · 100% gratuito</p>
            <h1>O presente de <?= Security::e($gift['partner_a']) ?> &amp; <?= Security::e($gift['partner_b']) ?> está pronto!</h1>
            <p class="section-sub">
                Envie o link direto no WhatsApp ou imprima o cartão ao lado com o QR Code para entregar em mãos.
            </p>
        </div>

        <div class="ready-grid">
            <div class="wizard-card no-print">
                <h2>Compartilhe o link</h2>
                <p class="section-sub">Quem receber abre direto no navegador do celular, sem aplicativo e sem anúncios.</p>

                <div class="share-box">
                    <input type="text" id="share-url-input" class="input" value="<?= Security::e($shareUrl) ?>" readonly>
                    <button type="button" class="btn btn-primary" id="copy-link-btn">Copiar</button>
                </div>

                <div class="hero-actions" style="margin-bottom:1.5rem;">
                    <a href="/p/<?= Security::e($gift['slug']) ?>" class="btn btn-primary" id="open-present-link">Abrir presente agora</a>
                    <a href="https://wa.me/?text=<?= $whatsappText ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">Enviar no WhatsApp</a>
                </div>

                <div style="padding-top:1.25rem; border-top:1px solid var(--border); display:flex; flex-wrap:wrap; gap:0.75rem;">
                    <button type="button" class="btn btn-secondary btn-sm" id="download-qr-btn">Baixar QR Code (PNG)</button>
                    <button type="button" class="btn btn-secondary btn-sm" id="print-card-btn">Imprimir cartão</button>
                </div>
            </div>

            <div class="printable-card" id="printable-card" data-share-url="<?= Security::e($shareUrl) ?>" data-couple="<?= Security::e($gift['partner_a'] . ' & ' . $gift['partner_b']) ?>">
                <p class="eyebrow" style="margin-bottom:0.4rem;">Uma lembrancinha para você</p>
                <h3><?= Security::e($gift['partner_a']) ?> &amp; <?= Security::e($gift['partner_b']) ?></h3>
                <p class="section-sub" style="font-size:0.9rem;"><?= Security::e($gift['title']) ?></p>

                <div class="qr-wrap">
                    <canvas id="qr-canvas" width="220" height="220" aria-label="QR Code do presente"></canvas>
                </div>

                <p style="margin:0; font-size:0.88rem; color:var(--ink-muted);">
                    Aponte a câmera do celular para abrir sua surpresa ✦
                </p>
            </div>
        </div>
    </div>
</section>

<script src="/assets/js/qr-mini.js"></script>
<script src="/assets/js/qrcode-card.js"></script>
