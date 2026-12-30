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
        selectedUeForEcue: config.initialEcueUeId ? String(config.initialEcueUeId) : '',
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

        openCreateEcue(ueId = '') {
            this.selectedUeForEcue = ueId ? String(ueId) : '';
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'create-ecue' }));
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

    Alpine.data('resultatsListFilter', (config = {}) => ({
        query: '',
        mode: 'all',
        items: Array.isArray(config.items) ? config.items : [],

        matches(id) {
            const item = this.items.find((entry) => Number(entry.id) === Number(id));
            if (!item) {
                return false;
            }
            if (this.mode === 'publies' && item.masked) {
                return false;
            }
            if (this.mode === 'masques' && !item.masked) {
                return false;
            }
            if (this.mode === 'alerte' && !item.alerte) {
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
            this.mode = 'all';
        },
    }));

    Alpine.data('syntheseListFilter', (config = {}) => ({
        query: '',
        status: 'all',
        copiedId: null,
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

        async copySha(hash, id) {
            try {
                if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    await navigator.clipboard.writeText(String(hash));
                    this.copiedId = id;
                    setTimeout(() => {
                        if (this.copiedId === id) {
                            this.copiedId = null;
                        }
                    }, 1800);
                }
            } catch (_) {
                // Presse-papiers indisponible
            }
        },
    }));

    Alpine.data('designationListFilter', (config = {}) => ({
        query: '',
        items: Array.isArray(config.items) ? config.items : [],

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
    }));

    Alpine.data('pdcaManager', () => ({
        editing: {
            url: '',
            campagne_id: '',
            filiere_id: '',
            affectation_id: '',
            salle_id: '',
            axe_concerne: 'pedagogie',
            constat: '',
            action_decidee: '',
            responsable_user_id: '',
            echeance: '',
            statut: 'planifie',
        },
        deleting: {
            url: '',
            label: '',
        },

        openEdit(payload) {
            this.editing = {
                url: String(payload.url || ''),
                campagne_id: String(payload.campagne_id || ''),
                filiere_id: payload.filiere_id ? String(payload.filiere_id) : '',
                affectation_id: payload.affectation_id ? String(payload.affectation_id) : '',
                salle_id: payload.salle_id ? String(payload.salle_id) : '',
                axe_concerne: String(payload.axe_concerne || 'pedagogie'),
                constat: String(payload.constat || ''),
                action_decidee: String(payload.action_decidee || ''),
                responsable_user_id: payload.responsable_user_id ? String(payload.responsable_user_id) : '',
                echeance: String(payload.echeance || ''),
                statut: String(payload.statut || 'planifie'),
            };
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-pdca' }));
        },

        openDelete(payload) {
            this.deleting = {
                url: String(payload.url || ''),
                label: String(payload.label || ''),
            };
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'delete-pdca' }));
        },
    }));

    Alpine.data('seanceSequenceManager', (config = {}) => ({
        baseMinutes: Number(config.baseMinutes || 0),
        prevuMinutes: Number(config.prevuMinutes || 0),
        createStart: String(config.createStart || '08:00'),
        createEnd: String(config.createEnd || '11:00'),
        createFileName: '',
        editFileName: '',
        editing: {
            id: config.oldEditId ? String(config.oldEditId) : '',
            url: String(config.oldEditUrl || ''),
            date_seance: String(config.oldEditDate || ''),
            heure_debut: String(config.oldEditStart || '08:00'),
            heure_fin: String(config.oldEditEnd || '11:00'),
            intervenant_nom_complet: String(config.oldEditIntervenant || ''),
            est_signee: Boolean(config.oldEditSignee ?? true),
            contenu: String(config.oldEditContenu || ''),
            evenement_perturbateur: String(config.oldEditEvent || ''),
        },
        deleting: {
            url: '',
            label: '',
        },

        parseDuration(start, end) {
            const m1 = /^(\d{2}):(\d{2})$/.exec(String(start || ''));
            const m2 = /^(\d{2}):(\d{2})$/.exec(String(end || ''));
            if (!m1 || !m2) {
                return 0;
            }
            const s = Number(m1[1]) * 60 + Number(m1[2]);
            const e = Number(m2[1]) * 60 + Number(m2[2]);

            return e > s ? e - s : 0;
        },

        formatMinutes(total) {
            const safe = Math.max(0, Math.round(Number(total) || 0));
            const h = Math.floor(safe / 60);
            const m = safe % 60;

            return m === 0 ? `${h}h` : `${h}h${String(m).padStart(2, '0')}`;
        },

        createDuration() {
            return this.parseDuration(this.createStart, this.createEnd);
        },

        projectedCumul() {
            return this.baseMinutes + this.createDuration();
        },

        projectedReste() {
            return Math.max(0, this.prevuMinutes - this.projectedCumul());
        },

        editDuration() {
            return this.parseDuration(this.editing.heure_debut, this.editing.heure_fin);
        },

        openEdit(payload) {
            this.editFileName = '';
            this.editing = {
                id: String(payload.id || ''),
                url: String(payload.url || ''),
                date_seance: String(payload.date_seance || ''),
                heure_debut: String(payload.heure_debut || '08:00'),
                heure_fin: String(payload.heure_fin || '11:00'),
                intervenant_nom_complet: String(payload.intervenant_nom_complet || ''),
                est_signee: Boolean(payload.est_signee),
                contenu: String(payload.contenu || ''),
                evenement_perturbateur: String(payload.evenement_perturbateur || ''),
            };
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-seance' }));
        },

        openDelete(payload) {
            this.deleting = {
                url: String(payload.url || ''),
                label: String(payload.label || ''),
            };
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'delete-seance' }));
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
