(function () {
    'use strict';

    const gift = window.__GIFT_DATA__ || {};
    const slides = Array.from(document.querySelectorAll('.slide'));
    const chrome = document.getElementById('story-chrome');
    const barsEl = document.getElementById('story-bars');
    const footerControls = document.getElementById('story-footer-controls');
    const slideCounterText = document.getElementById('slide-counter-text');
    const tapPrev = document.getElementById('tap-prev');
    const tapNext = document.getElementById('tap-next');
    const btnPrev = document.getElementById('btn-prev');
    const btnNext = document.getElementById('btn-next');
    const openBtn = document.getElementById('open-gift-btn');
    const replayBtn = document.getElementById('replay-btn');
    const musicToggle = document.getElementById('music-toggle');
    const musicLabel = document.getElementById('music-label');

    let currentIndex = 0;
    let ytPlayer = null;
    let ytReady = false;
    let isMusicPlaying = false;

    // Parse start date
    const startDate = gift.start_date ? new Date(gift.start_date) : new Date();
    const validDate = isNaN(startDate.getTime()) ? new Date() : startDate;

    // Format cover date in pt-BR
    const coverDateLabel = document.getElementById('cover-date-label');
    if (coverDateLabel) {
        const formatted = new Intl.DateTimeFormat('pt-BR', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(validDate);
        coverDateLabel.textContent = 'Desde ' + formatted;
    }

    // Build top progress bars (excluding cover slide 0)
    const contentSlidesCount = Math.max(1, slides.length - 1);
    if (barsEl) {
        for (let i = 0; i < contentSlidesCount; i++) {
            const bar = document.createElement('div');
            bar.className = 'story-bar';
            bar.innerHTML = '<div class="story-bar-fill"></div>';
            barsEl.appendChild(bar);
        }
    }

    // Render Star Map & Moon Phase
    const skyCanvas = document.getElementById('star-map-canvas');
    if (skyCanvas && window.LembrancinhaStarMap) {
        const moon = window.LembrancinhaStarMap.render(skyCanvas, validDate);
        const moonTitle = document.getElementById('moon-phase-name');
        if (moonTitle) moonTitle.textContent = moon.name;

        const skyMeta = document.getElementById('sky-meta-label');
        if (skyMeta) {
            const dateStr = new Intl.DateTimeFormat('pt-BR', {
                day: '2-digit',
                month: 'long',
                year: 'numeric',
            }).format(validDate);
            skyMeta.textContent = `${dateStr} · ${gift.city || 'Brasil'}`;
        }
    }

    // Live Counter
    function updateCounter() {
        const now = new Date();
        let diffSec = Math.max(0, Math.floor((now.getTime() - validDate.getTime()) / 1000));

        const years = Math.floor(diffSec / (365.25 * 86400));
        diffSec -= Math.floor(years * 365.25 * 86400);
        const months = Math.floor(diffSec / (30.4375 * 86400));
        diffSec -= Math.floor(months * 30.4375 * 86400);
        const days = Math.floor(diffSec / 86400);
        diffSec -= days * 86400;
        const hours = Math.floor(diffSec / 3600);
        diffSec -= hours * 3600;
        const minutes = Math.floor(diffSec / 60);
        const seconds = diffSec % 60;

        const setUnit = (u, val) => {
            const el = document.querySelector(`[data-unit="${u}"]`);
            if (el) el.textContent = val;
        };

        setUnit('years', String(years));
        setUnit('months', String(months));
        setUnit('days', String(days));
        setUnit('hours', String(hours).padStart(2, '0'));
        setUnit('minutes', String(minutes).padStart(2, '0'));
        setUnit('seconds', String(seconds).padStart(2, '0'));

        const poetic = document.getElementById('poetic-stats');
        if (poetic) {
            const totalDays = Math.max(1, Math.floor((now.getTime() - validDate.getTime()) / 86400000));
            const heartbeats = Math.floor((now.getTime() - validDate.getTime()) / 1000 * 1.25);
            poetic.innerHTML =
                `Já foram <strong>${totalDays.toLocaleString('pt-BR')}</strong> pores do sol juntos<br>` +
                `e cerca de <strong>${Math.floor(heartbeats / 1000).toLocaleString('pt-BR')} mil</strong> batidas de coração.`;
        }
    }
    updateCounter();
    setInterval(updateCounter, 1000);

    // YouTube IFrame API setup (if music_id provided)
    if (gift.music_id) {
        const tag = document.createElement('script');
        tag.src = 'https://www.youtube.com/iframe_api';
        document.head.appendChild(tag);

        window.onYouTubeIframeAPIReady = function () {
            ytPlayer = new YT.Player('yt-player', {
                height: '1',
                width: '1',
                videoId: gift.music_id,
                playerVars: {
                    autoplay: 0,
                    controls: 0,
                    loop: 1,
                    playlist: gift.music_id,
                    playsinline: 1,
                },
                events: {
                    onReady: function () {
                        ytReady = true;
                    },
                },
            });
        };
    }

    function playMusic() {
        if (ytPlayer && ytReady && typeof ytPlayer.playVideo === 'function') {
            try {
                ytPlayer.playVideo();
                isMusicPlaying = true;
                if (musicLabel) musicLabel.textContent = 'Tocando';
            } catch (_) {}
        }
    }

    function toggleMusic() {
        if (!ytPlayer || !ytReady) return;
        if (isMusicPlaying) {
            ytPlayer.pauseVideo();
            isMusicPlaying = false;
            if (musicLabel) musicLabel.textContent = 'Pausada';
        } else {
            ytPlayer.playVideo();
            isMusicPlaying = true;
            if (musicLabel) musicLabel.textContent = 'Tocando';
        }
    }

    if (musicToggle) {
        musicToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleMusic();
        });
    }

    // Slide navigation
    function goToSlide(index) {
        const clamped = Math.max(0, Math.min(slides.length - 1, index));
        currentIndex = clamped;

        slides.forEach((s, i) => {
            s.classList.toggle('is-active', i === currentIndex);
        });

        const isCover = currentIndex === 0;
        if (chrome) chrome.hidden = isCover;
        if (footerControls) footerControls.hidden = isCover;
        if (tapPrev) tapPrev.hidden = isCover;
        if (tapNext) tapNext.hidden = isCover;

        if (!isCover && barsEl) {
            const bars = barsEl.querySelectorAll('.story-bar');
            const activeBarIdx = currentIndex - 1;
            bars.forEach((b, i) => {
                b.classList.toggle('is-done', i < activeBarIdx);
                b.classList.toggle('is-active', i === activeBarIdx);
            });
            if (slideCounterText) {
                slideCounterText.textContent = `${currentIndex} / ${slides.length - 1}`;
            }
        }
    }

    if (openBtn) {
        openBtn.addEventListener('click', () => {
            playMusic();
            goToSlide(1);
        });
    }

    if (replayBtn) {
        replayBtn.addEventListener('click', () => goToSlide(1));
    }

    if (tapPrev) tapPrev.addEventListener('click', () => goToSlide(currentIndex - 1));
    if (tapNext) tapNext.addEventListener('click', () => goToSlide(currentIndex + 1));
    if (btnPrev) btnPrev.addEventListener('click', () => goToSlide(currentIndex - 1));
    if (btnNext) btnNext.addEventListener('click', () => goToSlide(currentIndex + 1));

    // Keyboard navigation
    document.addEventListener('keydown', (e) => {
        if (currentIndex === 0 && (e.key === 'Enter' || e.key === ' ')) {
            playMusic();
            goToSlide(1);
            return;
        }
        if (e.key === 'ArrowRight') goToSlide(currentIndex + 1);
        if (e.key === 'ArrowLeft' && currentIndex > 1) goToSlide(currentIndex - 1);
    });

    // Touch swipe navigation
    let touchStartX = 0;
    const deck = document.getElementById('slides-deck');
    if (deck) {
        deck.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].clientX;
        }, { passive: true });

        deck.addEventListener('touchend', (e) => {
            if (currentIndex === 0) return;
            const dx = e.changedTouches[0].clientX - touchStartX;
            if (Math.abs(dx) > 48) {
                if (dx < 0) goToSlide(currentIndex + 1);
                else if (currentIndex > 1) goToSlide(currentIndex - 1);
            }
        }, { passive: true });
    }

    // Quiz interaction
    document.querySelectorAll('.quiz-options').forEach((group) => {
        const answer = parseInt(group.getAttribute('data-answer') || '0', 10);
        const feedback = group.parentElement ? group.parentElement.querySelector('.quiz-feedback') : null;

        group.querySelectorAll('.quiz-opt-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const chosen = parseInt(btn.getAttribute('data-index') || '0', 10);
                group.querySelectorAll('.quiz-opt-btn').forEach((b) => {
                    b.classList.remove('is-correct', 'is-wrong');
                });
                if (chosen === answer) {
                    btn.classList.add('is-correct');
                    if (feedback) feedback.textContent = 'Acertou em cheio! Vocês se conhecem mesmo ♥';
                } else {
                    btn.classList.add('is-wrong');
                    if (feedback) feedback.textContent = 'Quase! Tenta de novo 😉';
                }
            });
        });
    });

    // Envelope interaction
    const envelopeBtn = document.getElementById('open-envelope-btn');
    const letterPaper = document.getElementById('letter-paper');
    if (envelopeBtn && letterPaper) {
        envelopeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            envelopeBtn.hidden = true;
            letterPaper.hidden = false;
            envelopeBtn.setAttribute('aria-expanded', 'true');
        });
    }
})();
