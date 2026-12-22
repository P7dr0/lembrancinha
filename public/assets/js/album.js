(function () {
    'use strict';

    const data = window.__ALBUM_DATA__ || {};
    const pages = Array.from(document.querySelectorAll('.book-page'));
    const prevBtn = document.getElementById('book-prev-btn');
    const nextBtn = document.getElementById('book-next-btn');
    const indicator = document.getElementById('book-page-indicator');
    const openBookBtn = document.getElementById('open-book-btn');
    const restartBtn = document.getElementById('book-restart-btn');
    const sfxBtn = document.getElementById('album-sfx-btn');
    const sfxLabel = document.getElementById('album-sfx-label');
    const musicBtn = document.getElementById('album-music-btn');
    const musicLabel = document.getElementById('album-music-label');
    const vinylToggleBtn = document.getElementById('vinyl-toggle-btn');
    const turntable = document.getElementById('turntable');

    let currentPage = 0;
    let sfxEnabled = true;
    let audioCtx = null;
    let ytPlayer = null;
    let ytReady = false;
    let musicPlaying = false;

    // Assign proper stacking z-index and sequential page numbers
    pages.forEach((p, idx) => {
        p.style.zIndex = String(pages.length - idx);
        const numEl = p.querySelector('.page-number');
        if (numEl && !numEl.textContent.trim()) {
            numEl.textContent = String(idx + 1);
        }
    });

    // Web Audio API synthesized paper flip & cork pop (zero external audio files!)
    function getAudioCtx() {
        if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
        return audioCtx;
    }

    function playPaperFlipSfx() {
        if (!sfxEnabled) return;
        const ctx = getAudioCtx();
        if (!ctx) return;
        const duration = 0.16;
        const bufferSize = Math.floor(ctx.sampleRate * duration);
        const buffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
        const out = buffer.getChannelData(0);
        for (let i = 0; i < bufferSize; i++) {
            const env = Math.sin((i / bufferSize) * Math.PI);
            out[i] = (Math.random() * 2 - 1) * env * 0.18;
        }
        const src = ctx.createBufferSource();
        src.buffer = buffer;

        const filter = ctx.createBiquadFilter();
        filter.type = 'bandpass';
        filter.frequency.setValueAtTime(1400, ctx.currentTime);
        filter.Q.setValueAtTime(1.2, ctx.currentTime);

        src.connect(filter);
        filter.connect(ctx.destination);
        src.start();
    }

    function playPopSfx() {
        if (!sfxEnabled) return;
        const ctx = getAudioCtx();
        if (!ctx) return;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(220, ctx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(620, ctx.currentTime + 0.08);
        gain.gain.setValueAtTime(0.22, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.11);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.12);
    }

    if (sfxBtn) {
        sfxBtn.addEventListener('click', () => {
            sfxEnabled = !sfxEnabled;
            if (sfxLabel) sfxLabel.textContent = sfxEnabled ? 'Som: ON' : 'Som: OFF';
        });
    }

    // Parse start date
    const startDate = data.start_date ? new Date(data.start_date) : new Date();
    const validDate = isNaN(startDate.getTime()) ? new Date() : startDate;

    const coverDateEl = document.getElementById('album-cover-date');
    if (coverDateEl) {
        coverDateEl.textContent = new Intl.DateTimeFormat('pt-BR', {
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        }).format(validDate);
    }

    // Live Counter
    function updateCounter() {
        const now = new Date();
        let diff = Math.max(0, Math.floor((now.getTime() - validDate.getTime()) / 1000));
        const years = Math.floor(diff / (365.25 * 86400));
        diff -= Math.floor(years * 365.25 * 86400);
        const months = Math.floor(diff / (30.4375 * 86400));
        diff -= Math.floor(months * 30.4375 * 86400);
        const days = Math.floor(diff / 86400);
        diff -= days * 86400;
        const hours = Math.floor(diff / 3600);
        diff -= hours * 3600;
        const minutes = Math.floor(diff / 60);
        const seconds = diff % 60;

        const setU = (u, v) => {
            const el = document.querySelector(`#album-counter [data-unit="${u}"]`);
            if (el) el.textContent = v;
        };
        setU('years', String(years));
        setU('months', String(months));
        setU('days', String(days));
        setU('hours', String(hours).padStart(2, '0'));
        setU('minutes', String(minutes).padStart(2, '0'));
        setU('seconds', String(seconds).padStart(2, '0'));

        const poetic = document.getElementById('album-poetic');
        if (poetic) {
            const totalDays = Math.max(1, Math.floor((now.getTime() - validDate.getTime()) / 86400000));
            poetic.innerHTML = `São <strong>${totalDays.toLocaleString('pt-BR')}</strong> dias colecionando memórias lado a lado.`;
        }
    }
    updateCounter();
    setInterval(updateCounter, 1000);

    // Star Map
    const starCanvas = document.getElementById('album-star-canvas');
    if (starCanvas && window.LembrancinhaStarMap) {
        const moon = window.LembrancinhaStarMap.render(starCanvas, validDate);
        const moonTitle = document.getElementById('album-moon-name');
        if (moonTitle) moonTitle.textContent = moon.name;
        const skyMeta = document.getElementById('album-sky-meta');
        if (skyMeta) {
            const ds = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' }).format(validDate);
            skyMeta.textContent = `${ds} · ${data.city || 'Brasil'}`;
        }
    }

    // YouTube IFrame API synced with Turntable
    function syncMusicUI() {
        if (turntable) turntable.classList.toggle('is-playing', musicPlaying);
        if (musicLabel) musicLabel.textContent = musicPlaying ? 'Tocando' : 'Pausada';
        if (vinylToggleBtn) vinylToggleBtn.textContent = musicPlaying ? 'Pausar vitrola' : 'Tocar na vitrola';
    }

    if (data.music_id) {
        const tag = document.createElement('script');
        tag.src = 'https://www.youtube.com/iframe_api';
        document.head.appendChild(tag);

        window.onYouTubeIframeAPIReady = function () {
            ytPlayer = new YT.Player('yt-album-player', {
                height: '1',
                width: '1',
                videoId: data.music_id,
                playerVars: { autoplay: 0, controls: 0, loop: 1, playlist: data.music_id, playsinline: 1 },
                events: { onReady: () => { ytReady = true; } },
            });
        };
    }

    function toggleMusic(forcePlay) {
        if (!ytPlayer || !ytReady) {
            // Still animate turntable nicely even if YouTube is offline/blocked
            musicPlaying = forcePlay === true ? true : !musicPlaying;
            syncMusicUI();
            return;
        }
        if (forcePlay === true || !musicPlaying) {
            try { ytPlayer.playVideo(); } catch (_) {}
            musicPlaying = true;
        } else {
            try { ytPlayer.pauseVideo(); } catch (_) {}
            musicPlaying = false;
        }
        syncMusicUI();
    }

    if (musicBtn) musicBtn.addEventListener('click', () => toggleMusic());
    if (vinylToggleBtn) vinylToggleBtn.addEventListener('click', () => toggleMusic());

    // Book page flipping
    function goToPage(target, playSound = true) {
        const clamped = Math.max(0, Math.min(pages.length - 1, target));
        if (clamped !== currentPage && playSound) {
            playPaperFlipSfx();
        }
        currentPage = clamped;

        pages.forEach((p, idx) => {
            p.classList.toggle('is-flipped', idx < currentPage);
            p.classList.toggle('is-current', idx === currentPage);
        });

        if (prevBtn) prevBtn.disabled = currentPage === 0;
        if (nextBtn) nextBtn.disabled = currentPage === pages.length - 1;

        if (indicator) {
            if (currentPage === 0) indicator.textContent = 'Capa';
            else if (currentPage === pages.length - 1) indicator.textContent = 'Contracapa';
            else indicator.textContent = `Página ${currentPage + 1} / ${pages.length}`;
        }
    }

    if (openBookBtn) {
        openBookBtn.addEventListener('click', () => {
            if (data.music_id) toggleMusic(true);
            goToPage(1);
        });
    }
    if (restartBtn) restartBtn.addEventListener('click', () => goToPage(0));
    if (prevBtn) prevBtn.addEventListener('click', () => goToPage(currentPage - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => goToPage(currentPage + 1));

    // TOC Jumps
    document.querySelectorAll('.toc-jump-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = parseInt(btn.getAttribute('data-jump') || '1', 10);
            goToPage(target);
        });
    });

    // Keyboard & Touch Swipe
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') goToPage(currentPage + 1);
        if (e.key === 'ArrowLeft') goToPage(currentPage - 1);
    });

    let swipeStartX = 0;
    const viewport = document.getElementById('book-viewport');
    if (viewport) {
        viewport.addEventListener('touchstart', (e) => { swipeStartX = e.changedTouches[0].clientX; }, { passive: true });
        viewport.addEventListener('touchend', (e) => {
            const dx = e.changedTouches[0].clientX - swipeStartX;
            if (Math.abs(dx) > 52) {
                if (dx < 0) goToPage(currentPage + 1);
                else goToPage(currentPage - 1);
            }
        }, { passive: true });
    }

    // Widget: Reasons Jar
    const jarBtn = document.getElementById('reasons-jar-btn');
    const reasonNote = document.getElementById('reason-note');
    const reasonText = document.getElementById('reason-note-text');
    const jarCount = document.getElementById('jar-count');
    const reasons = Array.isArray(data.reasons) ? data.reasons : [];
    let reasonIdx = 0;

    if (jarBtn && reasons.length > 0) {
        jarBtn.addEventListener('click', () => {
            playPopSfx();
            jarBtn.classList.add('is-popped');
            setTimeout(() => jarBtn.classList.remove('is-popped'), 320);

            const text = reasons[reasonIdx % reasons.length];
            reasonIdx++;
            if (reasonNote) reasonNote.hidden = false;
            if (reasonText) reasonText.textContent = `“${text}”`;
            if (jarCount) jarCount.textContent = `${Math.min(reasonIdx, reasons.length)} / ${reasons.length} lidos`;
        });
    }

    // Widget: Open-When Letters Modal
    const owModal = document.getElementById('ow-modal');
    const owTitle = document.getElementById('ow-modal-title');
    const owBody = document.getElementById('ow-modal-body');
    const owClose = document.getElementById('ow-modal-close');
    const openWhen = Array.isArray(data.open_when) ? data.open_when : [];

    document.querySelectorAll('[data-open-when]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const idx = parseInt(btn.getAttribute('data-open-when') || '0', 10);
            const item = openWhen[idx];
            if (!item || !owModal) return;
            playPaperFlipSfx();
            owTitle.textContent = item.label || '';
            owBody.textContent = item.message || '';
            owModal.hidden = false;
        });
    });

    if (owClose && owModal) {
        owClose.addEventListener('click', () => { owModal.hidden = true; });
        owModal.addEventListener('click', (e) => { if (e.target === owModal) owModal.hidden = true; });
    }

    // Widget: Sealed Wax Letter
    const waxBtn = document.getElementById('album-wax-btn');
    const letterBox = document.getElementById('album-letter-box');
    if (waxBtn && letterBox) {
        waxBtn.addEventListener('click', () => {
            playPaperFlipSfx();
            waxBtn.hidden = true;
            letterBox.hidden = false;
        });
    }

    // Widget: Proposal "Aceita?" with dodging "Não" + confetti "Sim"
    const yesBtn = document.getElementById('proposal-yes-btn');
    const noBtn = document.getElementById('proposal-no-btn');
    const propResult = document.getElementById('proposal-result');
    const propBtnsWrap = document.getElementById('proposal-buttons');
    const confettiCanvas = document.getElementById('confetti-canvas');

    function dodgeNoButton() {
        if (!noBtn) return;
        const dx = Math.round((Math.random() - 0.5) * 160);
        const dy = Math.round((Math.random() - 0.5) * 90);
        noBtn.style.transform = `translate(${dx}px, ${dy}px)`;
    }

    if (noBtn) {
        noBtn.addEventListener('mouseenter', dodgeNoButton);
        noBtn.addEventListener('touchstart', (e) => { e.preventDefault(); dodgeNoButton(); }, { passive: false });
        noBtn.addEventListener('click', (e) => { e.preventDefault(); dodgeNoButton(); });
    }

    function launchConfetti() {
        if (!confettiCanvas || !confettiCanvas.getContext) return;
        const ctx = confettiCanvas.getContext('2d');
        const w = confettiCanvas.width;
        const h = confettiCanvas.height;
        const colors = ['#DFBA7C', '#781D2E', '#E37B88', '#F2C97D', '#FFFFFF'];
        const parts = Array.from({ length: 70 }, () => ({
            x: w / 2,
            y: h * 0.45,
            vx: (Math.random() - 0.5) * 9,
            vy: -Math.random() * 8 - 2,
            size: 4 + Math.random() * 5,
            color: colors[Math.floor(Math.random() * colors.length)],
            rot: Math.random() * Math.PI,
            vr: (Math.random() - 0.5) * 0.2,
        }));

        let frame = 0;
        function tick() {
            ctx.clearRect(0, 0, w, h);
            parts.forEach((p) => {
                p.x += p.vx;
                p.y += p.vy;
                p.vy += 0.22;
                p.rot += p.vr;
                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rot);
                ctx.fillStyle = p.color;
                ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.65);
                ctx.restore();
            });
            frame++;
            if (frame < 95) requestAnimationFrame(tick);
            else ctx.clearRect(0, 0, w, h);
        }
        tick();
    }

    if (yesBtn) {
        yesBtn.addEventListener('click', () => {
            playPopSfx();
            if (propBtnsWrap) propBtnsWrap.hidden = true;
            if (propResult) propResult.hidden = false;
            launchConfetti();
        });
    }

    goToPage(0, false);
})();
