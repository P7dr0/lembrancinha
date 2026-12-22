(function () {
    'use strict';

    /**
     * Computes real lunar phase fraction (0 = New Moon, 0.5 = Full Moon)
     * from a JS Date using the J2000 synodic month reference.
     */
    function getMoonPhaseInfo(date) {
        const synodicMonth = 29.53058867;
        const knownNewMoon = Date.UTC(2000, 0, 6, 18, 14, 0);
        const diffDays = (date.getTime() - knownNewMoon) / 86400000;
        let phase = (diffDays % synodicMonth) / synodicMonth;
        if (phase < 0) phase += 1;

        let name = 'Lua Nova';
        if (phase < 0.03 || phase >= 0.97) name = 'Lua Nova';
        else if (phase < 0.22) name = 'Lua Crescente';
        else if (phase < 0.28) name = 'Quarto Crescente';
        else if (phase < 0.47) name = 'Gibosa Crescente';
        else if (phase < 0.53) name = 'Lua Cheia';
        else if (phase < 0.72) name = 'Gibosa Minguante';
        else if (phase < 0.78) name = 'Quarto Minguante';
        else name = 'Lua Minguante';

        return { phase, name };
    }

    /**
     * Deterministic PRNG seeded by date timestamp so the starfield uniquely reflects the exact date.
     */
    function mulberry32(seed) {
        let a = seed >>> 0;
        return function () {
            a |= 0;
            a = (a + 0x6d2b79f5) | 0;
            let t = Math.imul(a ^ (a >>> 15), 1 | a);
            t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        };
    }

    function renderStarMap(canvas, dateInput) {
        if (!canvas || !canvas.getContext) return { name: 'Sob as estrelas' };

        const date = dateInput instanceof Date && !isNaN(dateInput) ? dateInput : new Date();
        const ctx = canvas.getContext('2d');
        const w = canvas.width;
        const h = canvas.height;
        const cx = w / 2;
        const cy = h / 2;
        const radius = w * 0.48;

        ctx.clearRect(0, 0, w, h);

        // Deep sky radial gradient
        const grad = ctx.createRadialGradient(cx, cy * 0.85, 20, cx, cy, radius);
        grad.addColorStop(0, '#182848');
        grad.addColorStop(0.65, '#0D172B');
        grad.addColorStop(1, '#070C18');

        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.fillStyle = grad;
        ctx.fill();
        ctx.clip();

        // Subtle celestial grid rings
        ctx.strokeStyle = 'rgba(232, 209, 154, 0.11)';
        ctx.lineWidth = 1;
        [0.35, 0.65, 0.92].forEach((r) => {
            ctx.beginPath();
            ctx.arc(cx, cy, radius * r, 0, Math.PI * 2);
            ctx.stroke();
        });

        // Deterministic starfield rotated by day of year
        const seed = Math.floor(date.getTime() / 60000);
        const rand = mulberry32(seed);
        const brightStars = [];

        for (let i = 0; i < 240; i++) {
            const angle = rand() * Math.PI * 2;
            const dist = Math.sqrt(rand()) * radius * 0.94;
            const x = cx + Math.cos(angle) * dist;
            const y = cy + Math.sin(angle) * dist;
            const size = rand() < 0.12 ? 1.8 + rand() * 1.4 : 0.6 + rand() * 1.1;
            const alpha = 0.35 + rand() * 0.65;

            ctx.beginPath();
            ctx.arc(x, y, size, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(255, 248, 232, ${alpha.toFixed(2)})`;
            ctx.fill();

            if (size > 2.35 && brightStars.length < 18) {
                brightStars.push({ x, y });
            }
        }

        // Delicate constellation lines connecting nearby bright stars
        ctx.strokeStyle = 'rgba(232, 209, 154, 0.24)';
        ctx.lineWidth = 1;
        for (let i = 0; i < brightStars.length; i++) {
            for (let j = i + 1; j < brightStars.length; j++) {
                const dx = brightStars[i].x - brightStars[j].x;
                const dy = brightStars[i].y - brightStars[j].y;
                const d = Math.hypot(dx, dy);
                if (d > 35 && d < 125) {
                    ctx.beginPath();
                    ctx.moveTo(brightStars[i].x, brightStars[i].y);
                    ctx.lineTo(brightStars[j].x, brightStars[j].y);
                    ctx.stroke();
                }
            }
        }

        // Draw Moon with true phase illumination
        const moon = getMoonPhaseInfo(date);
        const moonR = radius * 0.21;
        const mx = cx;
        const my = cy;

        // Soft moon halo
        const halo = ctx.createRadialGradient(mx, my, moonR * 0.5, mx, my, moonR * 2.1);
        halo.addColorStop(0, 'rgba(247, 232, 196, 0.25)');
        halo.addColorStop(1, 'rgba(247, 232, 196, 0)');
        ctx.fillStyle = halo;
        ctx.beginPath();
        ctx.arc(mx, my, moonR * 2.1, 0, Math.PI * 2);
        ctx.fill();

        // Dark lunar disc
        ctx.beginPath();
        ctx.arc(mx, my, moonR, 0, Math.PI * 2);
        ctx.fillStyle = '#141E33';
        ctx.fill();

        // Illuminated lunar phase
        ctx.save();
        ctx.beginPath();
        ctx.arc(mx, my, moonR, 0, Math.PI * 2);
        ctx.clip();

        const illum = moon.phase;
        ctx.fillStyle = '#F7EBD2';
        if (illum <= 0.5) {
            // Waxing: right side illuminated
            ctx.beginPath();
            ctx.arc(mx, my, moonR, -Math.PI / 2, Math.PI / 2, false);
            const k = Math.cos(illum * 2 * Math.PI); // 1 -> -1
            ctx.ellipse(mx, my, Math.abs(k) * moonR, moonR, 0, Math.PI / 2, -Math.PI / 2, k < 0);
            ctx.fill();
        } else {
            // Waning: left side illuminated
            ctx.beginPath();
            ctx.arc(mx, my, moonR, Math.PI / 2, (3 * Math.PI) / 2, false);
            const k = Math.cos(illum * 2 * Math.PI); // -1 -> 1
            ctx.ellipse(mx, my, Math.abs(k) * moonR, moonR, 0, -Math.PI / 2, Math.PI / 2, k > 0);
            ctx.fill();
        }
        ctx.restore();

        ctx.restore();
        return moon;
    }

    window.LembrancinhaStarMap = {
        render: renderStarMap,
        getMoonPhaseInfo: getMoonPhaseInfo,
    };
})();
