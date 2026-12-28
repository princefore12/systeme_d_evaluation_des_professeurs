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

const prefersReducedMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function animateCountUp(el) {
    const target = Number(el.getAttribute('data-countup'));
    if (!Number.isFinite(target) || target < 0) {
        return;
    }

    if (prefersReducedMotion()) {
        el.textContent = String(target);
        return;
    }

    const duration = 420;
    const start = performance.now();

    const step = (now) => {
        const progress = Math.max(0, Math.min(1, (now - start) / duration));
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = String(Math.round(target * eased));
        if (progress < 1) {
            requestAnimationFrame(step);
        }
    };

    requestAnimationFrame(step);
}

document.addEventListener('alpine:init', () => {
    Alpine.data('adminShell', () => ({
        sidebarOpen: false,
        desktopSidebarOpen: true,
        viewportDesktop: Boolean(window.matchMedia && window.matchMedia('(min-width: 1024px)').matches),

        init() {
            try {
                if (localStorage.getItem('utt_admin_sidebar') === 'closed') {
                    this.desktopSidebarOpen = false;
                }
            } catch (_) {
                // Stockage indisponible
            }

            if (window.matchMedia) {
                const mq = window.matchMedia('(min-width: 1024px)');
                const syncViewport = (e) => {
                    this.viewportDesktop = e.matches;
                    if (e.matches) {
                        this.sidebarOpen = false;
                    }
                };
                if (typeof mq.addEventListener === 'function') {
                    mq.addEventListener('change', syncViewport);
                }
            }
        },

        isSidebarExpanded() {
            return this.viewportDesktop ? this.desktopSidebarOpen : this.sidebarOpen;
        },

        toggleSidebar() {
            if (this.viewportDesktop) {
                this.desktopSidebarOpen = !this.desktopSidebarOpen;
                this.persistDesktopState();
            } else {
                this.sidebarOpen = !this.sidebarOpen;
            }
        },

        closeSidebar() {
            if (this.viewportDesktop) {
                this.desktopSidebarOpen = false;
                this.persistDesktopState();
            } else {
                this.sidebarOpen = false;
            }
        },

        persistDesktopState() {
            try {
                localStorage.setItem('utt_admin_sidebar', this.desktopSidebarOpen ? 'open' : 'closed');
            } catch (_) {
                // Ignorer
            }
            setTimeout(() => window.dispatchEvent(new Event('resize')), prefersReducedMotion() ? 0 : 220);
        },
    }));

    Alpine.data('campagneListFilter', (config = {}) => ({
        query: '',
        status: 'all',
        items: Array.isArray(config.items) ? config.items : [],

        matches(id) {
            const item = this.items.find((entry) => Number(entry.id) === Number(id));
            if (!item) {
                return false;
            }
            if (this.status !== 'all' && item.status !== this.status) {
                return false;
            }
            const q = this.query.trim().toLowerCase();
            if (!q) {
                return true;
            }

            return String(item.search || '').toLowerCase().includes(q);
        },

        visibleCount() {
            return this.items.filter((item) => this.matches(item.id)).length;
        },

        reset() {
            this.query = '';
            this.status = 'all';
        },
    }));

    Alpine.data('campagneWizard', (config = {}) => ({
        semestre: config.initialSemestre || 'S5',
        cible: config.initialCible || 'permanents_uniquement',
        classeFilter: 'all',
        query: '',
        strictSync: true,
        items: Array.isArray(config.items) ? config.items : [],
        selectedIds: Array.isArray(config.initialSelected) ? config.initialSelected.map(String) : [],
        effectifs: config.initialEffectifs && typeof config.initialEffectifs === 'object' ? { ...config.initialEffectifs } : {},

        matchesFilterCriteria(item) {
            if (this.strictSync) {
                if (item.semestre !== this.semestre) {
                    return false;
                }
                if (this.cible === 'permanents_uniquement' && !item.isPermanent) {
                    return false;
                }
            }
            return true;
        },

        matches(id) {
            const item = this.items.find((entry) => String(entry.id) === String(id));
            if (!item) {
                return false;
            }
            if (!this.matchesFilterCriteria(item)) {
                return false;
            }
            if (this.classeFilter !== 'all' && String(item.classeId) !== String(this.classeFilter)) {
                return false;
            }
            const q = this.query.trim().toLowerCase();
            if (!q) {
                return true;
            }

            return String(item.search || '').toLowerCase().includes(q);
        },

        visibleItems() {
            return this.items.filter((item) => this.matches(item.id));
        },

        selectVisible() {
            const ids = new Set(this.selectedIds);
            this.visibleItems().forEach((item) => ids.add(String(item.id)));
            this.selectedIds = Array.from(ids);
        },

        unselectVisible() {
            const visibleSet = new Set(this.visibleItems().map((item) => String(item.id)));
            this.selectedIds = this.selectedIds.filter((id) => !visibleSet.has(String(id)));
        },

        classeVisibleItems(classeId) {
            return this.items.filter(
                (item) => String(item.classeId) === String(classeId) && this.matchesFilterCriteria(item),
            );
        },

        toggleClasse(classeId) {
            const eligible = this.classeVisibleItems(classeId);
            if (eligible.length === 0) {
                return;
            }
            const eligibleIds = eligible.map((item) => String(item.id));
            const allSelected = eligibleIds.every((id) => this.selectedIds.includes(id));
            const next = new Set(this.selectedIds);

            if (allSelected) {
                eligibleIds.forEach((id) => next.delete(id));
            } else {
                eligibleIds.forEach((id) => next.add(id));
            }
            this.selectedIds = Array.from(next);
        },

        selectedCountForClasse(classeId) {
            const selectedSet = new Set(this.selectedIds.map(String));
            return this.items.filter(
                (item) => String(item.classeId) === String(classeId) && selectedSet.has(String(item.id)),
            ).length;
        },

        isClasseActive(classeId) {
            return this.selectedCountForClasse(classeId) > 0;
        },

        activeClassesCount() {
            const selectedSet = new Set(this.selectedIds.map(String));
            const classes = new Set();
            this.items.forEach((item) => {
                if (selectedSet.has(String(item.id))) {
                    classes.add(String(item.classeId));
                }
            });
            return classes.size;
        },

        totalExpectedStudents() {
            const selectedSet = new Set(this.selectedIds.map(String));
            const classes = new Set();
            this.items.forEach((item) => {
                if (selectedSet.has(String(item.id))) {
                    classes.add(String(item.classeId));
                }
            });
            let total = 0;
            classes.forEach((cid) => {
                const val = Number(this.effectifs[cid] || 0);
                if (Number.isFinite(val) && val > 0) {
                    total += val;
                }
            });
            return total;
        },

        outsideFilterCount() {
            const selectedSet = new Set(this.selectedIds.map(String));
            return this.items.filter(
                (item) => selectedSet.has(String(item.id)) && !this.matchesFilterCriteria(item),
            ).length;
        },

        pruneOutsideFilter() {
            const allowedIds = new Set(
                this.items.filter((item) => this.matchesFilterCriteria(item)).map((item) => String(item.id)),
            );
            this.selectedIds = this.selectedIds.filter((id) => allowedIds.has(String(id)));
        },
    }));

    Alpine.data('campagneShowManager', (config = {}) => ({
        query: '',
        items: Array.isArray(config.items) ? config.items : [],
        editingContexte: {
            url: '',
            code: '',
            intitule: '',
            classe: '',
            notes: '',
        },

        matches(id) {
            const item = this.items.find((entry) => Number(entry.id) === Number(id));
            if (!item) {
                return false;
            }
            const q = this.query.trim().toLowerCase();
            if (!q) {
                return true;
            }

            return String(item.search || '').toLowerCase().includes(q);
        },

        visibleCount() {
            return this.items.filter((item) => this.matches(item.id)).length;
        },

        openContexte(payload) {
            this.editingContexte = {
                url: String(payload.url || ''),
                code: String(payload.code || ''),
                intitule: String(payload.intitule || ''),
                classe: String(payload.classe || ''),
                notes: String(payload.notes || ''),
            };
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-contexte' }));
        },
    }));

    Alpine.data('referentielManager', (config = {}) => ({
        query: '',
        subFilter: 'all',
        items: Array.isArray(config.items) ? config.items : [],
        editingAffectation: {
            url: '',
            code: '',
            intitule: '',
            classe: '',
            enseignant_id: '',
            salle_id: '',
            creneau_edt: '',
        },

        matches(id) {
            const item = this.items.find((entry) => String(entry.id) === String(id));
            if (!item) {
                return false;
            }
            if (this.subFilter !== 'all' && String(item.group || '') !== String(this.subFilter)) {
                return false;
            }
            const q = this.query.trim().toLowerCase();
            if (!q) {
                return true;
            }

            return String(item.search || '').toLowerCase().includes(q);
        },

        visibleCount() {
            return this.items.filter((item) => this.matches(item.id)).length;
        },

        reset() {
            this.query = '';
            this.subFilter = 'all';
        },

        openEditAffectation(payload) {
            this.editingAffectation = {
                url: String(payload.url || ''),
                code: String(payload.code || ''),
                intitule: String(payload.intitule || ''),
                classe: String(payload.classe || ''),
                enseignant_id: payload.enseignant_id ? String(payload.enseignant_id) : '',
                salle_id: payload.salle_id ? String(payload.salle_id) : '',
                creneau_edt: String(payload.creneau_edt || ''),
            };
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-affectation' }));
        },
    }));

    Alpine.data('ficheSequenceListFilter', (config = {}) => ({
        query: '',
        status: 'all',
        items: Array.isArray(config.items) ? config.items : [],

        matches(id) {
            const item = this.items.find((entry) => Number(entry.id) === Number(id));
            if (!item) {
                return false;
            }
            if (this.status !== 'all' && item.status !== this.status) {
                return false;
            }
            const q = this.query.trim().toLowerCase();
            if (!q) {
                return true;
            }

            return String(item.search || '').toLowerCase().includes(q);
        },

        visibleCount() {
            return this.items.filter((item) => this.matches(item.id)).length;
        },

        reset() {
            this.query = '';
            this.status = 'all';
        },
    }));
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-countup]').forEach(animateCountUp);

    const reduceMotion = prefersReducedMotion();
    document.querySelectorAll('canvas[data-chart-config]').forEach((canvas) => {
        try {
            const cfg = JSON.parse(canvas.getAttribute('data-chart-config') || '{}');
            if (cfg && cfg.type && cfg.data) {
                if (reduceMotion) {
                    cfg.options = { ...(cfg.options || {}), animation: false };
                }
                new Chart(canvas, cfg);
            }
        } catch (_) {
            // Configuration JSON invalide ignorée
        }
    });
});

Alpine.start();
