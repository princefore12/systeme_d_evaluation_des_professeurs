import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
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
