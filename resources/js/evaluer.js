import Alpine from 'alpinejs';

window.Alpine = Alpine;

function clearAllIterDrafts() {
    try {
        Object.keys(localStorage)
            .filter((k) => k.startsWith('utt_iter_draft_'))
            .forEach((k) => localStorage.removeItem(k));
    } catch (_) {
        // Stockage indisponible
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // Lecture sécurisée du coupon depuis le fragment #code= (jamais envoyé au serveur HTTP)
    const match = /^#code=([A-Za-z0-9-]+)$/.exec(window.location.hash);
    const codeInput = document.getElementById('code');
    if (match && codeInput) {
        codeInput.value = decodeURIComponent(match[1]);
        history.replaceState(null, '', window.location.pathname);
    }

    // Purge des brouillons sur « Changer de coupon » (PC partagé en salle informatique)
    document.querySelectorAll('form[data-clear-drafts]').forEach((form) => {
        form.addEventListener('submit', clearAllIterDrafts);
    });
});

document.addEventListener('alpine:init', () => {
    Alpine.data('voteForm', (config) => ({
        storageKey: config.storageKey,
        purge: Boolean(config.purge),
        startedAt: Date.now(),
        durationSeconds: 0,
        answers: {},
        texts: {},
        submitting: false,
        showSpeedWarning: false,
        totalLikert: Number(config.totalLikert || 0),

        init() {
            if (this.purge) {
                try {
                    localStorage.removeItem(this.storageKey);
                } catch (_) {
                    // Stockage navigateur indisponible
                }
                return;
            }

            if (config.initialAnswers && typeof config.initialAnswers === 'object') {
                Object.assign(this.answers, config.initialAnswers);
            }
            if (config.initialTexts && typeof config.initialTexts === 'object') {
                Object.assign(this.texts, config.initialTexts);
            }

            try {
                const raw = localStorage.getItem(this.storageKey);
                if (raw) {
                    const saved = JSON.parse(raw);
                    if (saved && typeof saved === 'object') {
                        Object.entries(saved.answers || {}).forEach(([k, v]) => {
                            if (this.answers[k] === undefined || this.answers[k] === '') {
                                this.answers[k] = String(v);
                            }
                        });
                        Object.entries(saved.texts || {}).forEach(([k, v]) => {
                            if (this.texts[k] === undefined || this.texts[k] === '') {
                                this.texts[k] = String(v);
                            }
                        });
                    }
                }
            } catch (_) {
                // Ignore brouillon corrompu
            }

            this.$watch('answers', () => this.persist(), { deep: true });
            this.$watch('texts', () => this.persist(), { deep: true });
        },

        persist() {
            try {
                localStorage.setItem(
                    this.storageKey,
                    JSON.stringify({
                        answers: this.answers,
                        texts: this.texts,
                        savedAt: Date.now(),
                    }),
                );
            } catch (_) {
                // Quota plein ou navigation privée
            }
        },

        answeredCount() {
            return Object.values(this.answers).filter((v) => v !== undefined && v !== '').length;
        },

        progressPercent() {
            if (this.totalLikert <= 0) {
                return 0;
            }
            return Math.min(100, Math.round((this.answeredCount() / this.totalLikert) * 100));
        },

        handleSubmit(event) {
            this.durationSeconds = Math.max(1, Math.round((Date.now() - this.startedAt) / 1000));
            const numericVals = Object.values(this.answers).filter((v) => ['1', '2', '3', '4'].includes(String(v)));
            const allSame = numericVals.length >= 10 && new Set(numericVals).size === 1;

            if (this.durationSeconds < 20 && allSame && !this.showSpeedWarning) {
                event.preventDefault();
                this.showSpeedWarning = true;
                return;
            }

            this.submitting = true;
        },

        clearDraft() {
            try {
                localStorage.removeItem(this.storageKey);
            } catch (_) {
                // Ignorer
            }
        },
    }));
});

Alpine.start();
