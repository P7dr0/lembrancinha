(function () {
    'use strict';

    const card = document.getElementById('printable-card');
    const qrCanvas = document.getElementById('qr-canvas');
    const copyBtn = document.getElementById('copy-link-btn');
    const urlInput = document.getElementById('share-url-input');
    const downloadBtn = document.getElementById('download-qr-btn');
    const printBtn = document.getElementById('print-card-btn');

    if (!card || !qrCanvas) return;

    const shareUrl = card.getAttribute('data-share-url') || window.location.href;
    const couple = card.getAttribute('data-couple') || 'lembrancinha';

    function renderQr() {
        if (window.QRCodeMini && typeof window.QRCodeMini.drawToCanvas === 'function') {
            window.QRCodeMini.drawToCanvas(qrCanvas, shareUrl, {
                dark: '#21181A',
                light: '#FFFFFF',
                margin: 2,
            });
        }
    }
    renderQr();

    if (copyBtn && urlInput) {
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(urlInput.value);
                copyBtn.textContent = 'Copiado!';
                setTimeout(() => { copyBtn.textContent = 'Copiar'; }, 2000);
            } catch (_) {
                urlInput.select();
                document.execCommand('copy');
                copyBtn.textContent = 'Copiado!';
                setTimeout(() => { copyBtn.textContent = 'Copiar'; }, 2000);
            }
        });
    }

    if (downloadBtn) {
        downloadBtn.addEventListener('click', () => {
            const link = document.createElement('a');
            const safeName = couple.toLowerCase().replace(/[^a-z0-9]+/g, '-');
            link.download = `qrcode-${safeName}.png`;
            link.href = qrCanvas.toDataURL('image/png');
            link.click();
        });
    }

    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }
})();
