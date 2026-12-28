import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Nettoyage d'éventuels Service Workers résiduels sur l'origine locale
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.getRegistrations()
        .then((regs) => regs.forEach((reg) => reg.unregister()))
        .catch(() => {});
}

function animateCountUp(el) {
    const target = Number(el.getAttribute('data-countup'));
    if (!Number.isFinite(target) || target < 0) {
        return;
    }

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        el.textContent = String(target);
        return;
    }

    const duration = 420;
    const start = performance.now();

    const step = (now) => {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = String(Math.round(target * eased));
        if (progress < 1) {
            requestAnimationFrame(step);
        }
    };

    requestAnimationFrame(step);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-countup]').forEach(animateCountUp);

    document.querySelectorAll('canvas[data-chart-config]').forEach((canvas) => {
        try {
            const cfg = JSON.parse(canvas.getAttribute('data-chart-config') || '{}');
            if (cfg && cfg.type && cfg.data) {
                new Chart(canvas, cfg);
            }
        } catch (_) {
            // Configuration JSON invalide ignorée
        }
    });
});

Alpine.start();
