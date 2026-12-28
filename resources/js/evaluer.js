import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Nettoyage d'éventuels Service Workers résiduels sur l'origine locale
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.getRegistrations()
        .then((regs) => regs.forEach((reg) => reg.unregister()))
        .catch(() => {});
}

const prefersReducedMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function clearAllIterDrafts() {
    [sessionStorage, localStorage].forEach((store) => {
        try {
            Object.keys(store)
                .filter((k) => k.startsWith('utt_iter_draft_'))
                .forEach((k) => store.removeItem(k));
        } catch (_) {
            // Stockage indisponible
        }
    });
}

function readDraftProgress(storageKey) {
    if (!storageKey) {
        return 0;
    }

    try {
        const raw = sessionStorage.getItem(storageKey);
        if (!raw) {
            return 0;
        }
        const saved = JSON.parse(raw);
        if (!saved || typeof saved !== 'object') {
            return 0;
        }
        const answerCount = Object.values(saved.answers || {})
            .filter((v) => v !== undefined && v !== null && String(v) !== '').length;
        const textCount = Object.values(saved.texts || {})
            .filter((v) => typeof v === 'string' && v.trim() !== '').length;

        return answerCount + textCount;
    } catch (_) {
        return 0;
    }
}

const MAX_COUPON_CHARS = 8;

function cleanCouponChars(raw) {
    return String(raw || '')
        .toUpperCase()
        .replace(/[^A-Z0-9]/g, '')
        .slice(0, MAX_COUPON_CHARS);
}

function formatCouponCode(raw) {
    const cleaned = cleanCouponChars(raw);

    if (cleaned.length <= 4) {
        return cleaned;
    }

    return `${cleaned.slice(0, 4)}-${cleaned.slice(4)}`;
}

document.addEventListener('DOMContentLoaded', () => {
    // Lecture sécurisée du coupon depuis le fragment #code= (jamais envoyé au serveur HTTP)
    const match = /^#code=([A-Za-z0-9-]+)$/.exec(window.location.hash);
    const codeInput = document.getElementById('code');
    const couponForm = document.querySelector('[data-coupon-form]');
    const slotsGroup = document.querySelector('[data-code-slots-group]');
    const errorCard = document.querySelector('[data-coupon-error-card]');
    const errorTitleEl = document.querySelector('[data-coupon-error-title]');
    const errorMsgEl = document.querySelector('[data-coupon-error-message]');
    const submitBtn = document.querySelector('[data-submit-coupon]');
    const submitIdle = document.querySelector('[data-submit-idle]');
    const submitLoading = document.querySelector('[data-submit-loading]');

    let previousChars = '';
    let slotState = errorCard && !errorCard.classList.contains('hidden') ? 'error' : 'idle';

    function setSubmitting(isSubmitting) {
        if (!submitBtn) {
            return;
        }
        submitBtn.disabled = isSubmitting;
        if (submitIdle) {
            submitIdle.classList.toggle('hidden', isSubmitting);
        }
        if (submitLoading) {
            submitLoading.classList.toggle('hidden', !isSubmitting);
            submitLoading.classList.toggle('inline-flex', isSubmitting);
        }
    }

    function showErrorCard(title, message) {
        slotState = 'error';
        if (errorTitleEl && title) {
            errorTitleEl.textContent = title;
        }
        if (errorMsgEl && message) {
            errorMsgEl.textContent = message;
        }
        if (errorCard) {
            errorCard.classList.remove('hidden', 'is-error-card-in');
            void errorCard.offsetWidth;
            errorCard.classList.add('is-error-card-in');
        }
        if (slotsGroup && !prefersReducedMotion()) {
            slotsGroup.classList.remove('is-coupon-shake');
            void slotsGroup.offsetWidth;
            slotsGroup.classList.add('is-coupon-shake');
        }
        if (codeInput) {
            codeInput.setAttribute('aria-invalid', 'true');
            syncCouponPreview(codeInput.value, false);
        }
    }

    function hideErrorCard() {
        if (slotState === 'error') {
            slotState = 'idle';
        }
        if (errorCard) {
            errorCard.classList.add('hidden');
            errorCard.classList.remove('is-error-card-in');
        }
        if (codeInput) {
            codeInput.removeAttribute('aria-invalid');
        }
    }

    function syncCouponPreview(value, animateNewChar = true) {
        const cleaned = cleanCouponChars(value);
        const len = cleaned.length;
        const isComplete = len >= 8;
        const isFocused = codeInput && document.activeElement === codeInput;

        document.querySelectorAll('[data-code-counter]').forEach((el) => {
            el.textContent = isComplete && slotState !== 'error'
                ? `✓ ${Math.min(len, 8)} / 8`
                : `${Math.min(len, 8)} / 8`;

            const isError = slotState === 'error';
            const isSuccess = (isComplete || slotState === 'success') && !isError;

            el.classList.toggle('bg-destructive-muted', isError);
            el.classList.toggle('text-destructive', isError);
            el.classList.toggle('border-destructive-border', isError);
            el.classList.toggle('bg-success-muted', isSuccess);
            el.classList.toggle('text-success', isSuccess);
            el.classList.toggle('border-success-border', isSuccess);
            el.classList.toggle('bg-white/10', !isError && !isSuccess);
            el.classList.toggle('text-accent-gold-border', !isError && !isSuccess);
            el.classList.toggle('border-white/15', !isError && !isSuccess);
        });

        document.querySelectorAll('[data-code-slot]').forEach((slot) => {
            const idx = Number(slot.getAttribute('data-code-slot'));
            const ch = cleaned[idx] || '';
            const prevCh = previousChars[idx] || '';
            const isNextActive = isFocused && slotState === 'idle' && idx === Math.min(len, 7) && !ch;
            const isError = slotState === 'error';
            const isSuccess = slotState === 'success';

            slot.textContent = ch || '·';

            slot.classList.toggle('border-destructive', isError);
            slot.classList.toggle('bg-destructive-muted', isError);
            slot.classList.toggle('text-destructive', isError);

            slot.classList.toggle('border-success', isSuccess);
            slot.classList.toggle('bg-success-muted', isSuccess);
            slot.classList.toggle('text-success', isSuccess);

            slot.classList.toggle('border-primary', !isError && !isSuccess && Boolean(ch));
            slot.classList.toggle('bg-primary-muted', !isError && !isSuccess && Boolean(ch));
            slot.classList.toggle('text-primary', !isError && !isSuccess && Boolean(ch));

            slot.classList.toggle('border-accent-gold-bright', isNextActive);
            slot.classList.toggle('ring-2', isNextActive);
            slot.classList.toggle('ring-accent-gold-bright/35', isNextActive);

            slot.classList.toggle('border-border', !isError && !isSuccess && !ch && !isNextActive);
            slot.classList.toggle('bg-surface-subtle', !isError && !isSuccess && !ch);
            slot.classList.toggle('text-muted-foreground', !isError && !isSuccess && !ch);

            if (animateNewChar && ch && ch !== prevCh && !prefersReducedMotion()) {
                slot.classList.remove('is-slot-pop');
                void slot.offsetWidth;
                slot.classList.add('is-slot-pop');
            }
        });

        document.querySelectorAll('[data-clear-coupon]').forEach((btn) => {
            btn.classList.toggle('opacity-50', len === 0);
            btn.disabled = len === 0;
        });

        previousChars = cleaned;
    }

    if (match && codeInput) {
        codeInput.value = formatCouponCode(decodeURIComponent(match[1]));
        history.replaceState(null, '', window.location.pathname);
    }

    if (codeInput) {
        if (window.matchMedia && window.matchMedia('(min-width: 1024px)').matches) {
            codeInput.focus({ preventScroll: true });
        }
        if (codeInput.value) {
            codeInput.value = formatCouponCode(codeInput.value);
        }
        syncCouponPreview(codeInput.value, false);

        codeInput.addEventListener('paste', (event) => {
            const clipboard = event.clipboardData || window.clipboardData;
            const pasted = clipboard ? clipboard.getData('text') : null;
            if (typeof pasted !== 'string') {
                return;
            }
            event.preventDefault();
            hideErrorCard();
            const start = typeof codeInput.selectionStart === 'number' ? codeInput.selectionStart : codeInput.value.length;
            const end = typeof codeInput.selectionEnd === 'number' ? codeInput.selectionEnd : codeInput.value.length;
            const merged = codeInput.value.slice(0, start) + pasted + codeInput.value.slice(end);
            codeInput.value = formatCouponCode(merged);
            syncCouponPreview(codeInput.value, true);
        });

        codeInput.addEventListener('input', () => {
            hideErrorCard();
            const formatted = formatCouponCode(codeInput.value);
            if (codeInput.value !== formatted) {
                codeInput.value = formatted;
            }
            syncCouponPreview(codeInput.value, true);
        });

        codeInput.addEventListener('focus', () => syncCouponPreview(codeInput.value, false));
        codeInput.addEventListener('blur', () => syncCouponPreview(codeInput.value, false));

        if (slotsGroup) {
            slotsGroup.addEventListener('click', () => codeInput.focus());
        }
    }

    // Boutons « Effacer » et « Effacer et réessayer »
    function resetCouponField() {
        if (!codeInput) {
            return;
        }
        hideErrorCard();
        codeInput.value = '';
        previousChars = '';
        syncCouponPreview('', false);
        codeInput.focus();
    }

    document.querySelectorAll('[data-clear-coupon], [data-reset-error-coupon]').forEach((btn) => {
        btn.addEventListener('click', resetCouponField);
    });

    // Bouton « Coller » depuis le presse-papiers
    document.querySelectorAll('[data-paste-coupon]').forEach((btn) => {
        const labelEl = btn.querySelector('[data-paste-label]');
        const defaultLabel = labelEl ? labelEl.textContent : '';

        btn.addEventListener('click', async () => {
            if (!codeInput || !navigator.clipboard || !navigator.clipboard.readText) {
                if (codeInput) {
                    codeInput.focus();
                }
                return;
            }

            try {
                const text = await navigator.clipboard.readText();
                const formatted = formatCouponCode(text);
                if (formatted) {
                    hideErrorCard();
                    codeInput.value = formatted;
                    codeInput.dispatchEvent(new Event('input', { bubbles: true }));
                    if (labelEl) {
                        labelEl.textContent = 'Collé !';
                        setTimeout(() => {
                            labelEl.textContent = defaultLabel;
                        }, 1600);
                    }
                }
                codeInput.focus();
            } catch (_) {
                codeInput.focus();
            }
        });
    });

    // Soumission AJAX progressive de vérification : reste sur /evaluer et anime la carte d'erreur
    if (couponForm && codeInput) {
        couponForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            hideErrorCard();
            setSubmitting(true);

            try {
                const response = await fetch(couponForm.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(couponForm),
                    credentials: 'same-origin',
                });

                let data = null;
                try {
                    data = await response.json();
                } catch (_) {
                    data = null;
                }

                if (response.ok && data && data.ok && data.redirect) {
                    clearAllIterDrafts();
                    slotState = 'success';
                    syncCouponPreview(codeInput.value, false);
                    setTimeout(() => {
                        window.location.assign(data.redirect);
                    }, prefersReducedMotion() ? 0 : 160);
                    return;
                }

                if (response.status === 419) {
                    showErrorCard('Session expirée', 'Actualisez la page puis saisissez de nouveau votre code de coupon.');
                    setSubmitting(false);
                    return;
                }

                if (response.status === 429) {
                    showErrorCard('Trop de tentatives', 'Veuillez patienter quelques instants avant de réessayer.');
                    setSubmitting(false);
                    return;
                }

                const title = (data && data.title) || 'Coupon invalide';
                const message = (data && data.message)
                    || (data && data.errors && data.errors.code && data.errors.code[0])
                    || 'Ce coupon n’existe pas ou n’est pas valide. Vérifiez les caractères saisis.';
                showErrorCard(title, message);
            } catch (_) {
                showErrorCard('Connexion interrompue', 'Impossible de contacter le serveur pour vérifier votre coupon. Réessayez dans un instant.');
            }

            setSubmitting(false);
        });
    }

    // Purge des brouillons sur « Changer de coupon » (PC partagé en salle informatique)
    document.querySelectorAll('form[data-clear-drafts]').forEach((form) => {
        form.addEventListener('submit', clearAllIterDrafts);
    });

    // Purge complète automatique sur l'écran de clôture /evaluer/merci
    if (document.querySelector('[data-purge-all-drafts]')) {
        clearAllIterDrafts();
    }
});

document.addEventListener('alpine:init', () => {
    Alpine.data('tableauVolets', (config = {}) => ({
        query: '',
        filter: 'all',
        items: Array.isArray(config.items) ? config.items : [],
        semestrielKey: config.semestrielKey || '',
        draftCounts: {},

        init() {
            this.refreshDrafts();
            window.addEventListener('pageshow', () => this.refreshDrafts());
        },

        refreshDrafts() {
            const counts = {};
            this.items.forEach((item) => {
                if (item.storageKey) {
                    counts[item.storageKey] = readDraftProgress(item.storageKey);
                }
            });
            if (this.semestrielKey) {
                counts[this.semestrielKey] = readDraftProgress(this.semestrielKey);
            }
            this.draftCounts = counts;
        },

        draftCount(storageKey) {
            return Number(this.draftCounts[storageKey] || 0);
        },

        matchesItem(id) {
            const item = this.items.find((entry) => Number(entry.id) === Number(id));
            if (!item) {
                return false;
            }
            if (this.filter === 'todo' && item.done) {
                return false;
            }
            if (this.filter === 'done' && !item.done) {
                return false;
            }
            const q = this.query.trim().toLowerCase();
            if (!q) {
                return true;
            }

            return String(item.search || '').toLowerCase().includes(q);
        },

        visibleCount() {
            return this.items.filter((item) => this.matchesItem(item.id)).length;
        },

        resetFilters() {
            this.query = '';
            this.filter = 'all';
        },
    }));

    Alpine.data('voteForm', (config) => ({
        storageKey: config.storageKey,
        purge: Boolean(config.purge),
        startedAt: Date.now(),
        durationSeconds: 0,
        answers: {},
        texts: {},
        rubriques: Array.isArray(config.rubriques) ? config.rubriques : [],
        questionOrder: Array.isArray(config.questionOrder) ? config.questionOrder.map(String) : [],
        draftSaved: false,
        missingQuestionId: null,
        submitting: false,
        showSpeedWarning: false,
        totalLikert: Number(config.totalLikert || 0),

        init() {
            if (this.purge) {
                try {
                    sessionStorage.removeItem(this.storageKey);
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
                const raw = sessionStorage.getItem(this.storageKey);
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
                    if (this.answeredCount() > 0 || Object.values(this.texts).some((v) => String(v || '').trim() !== '')) {
                        this.draftSaved = true;
                    }
                }
            } catch (_) {
                // Ignore brouillon corrompu
            }

            this.$watch('answers', () => {
                if (this.missingQuestionId && this.isAnswered(this.missingQuestionId)) {
                    this.missingQuestionId = null;
                }
                this.persist();
            });
            this.$watch('texts', () => this.persist());
        },

        persist() {
            try {
                sessionStorage.setItem(
                    this.storageKey,
                    JSON.stringify({
                        answers: this.answers,
                        texts: this.texts,
                        savedAt: Date.now(),
                    }),
                );
                this.draftSaved = this.answeredCount() > 0
                    || Object.values(this.texts).some((v) => String(v || '').trim() !== '');
            } catch (_) {
                // Quota plein ou navigation privée
            }
        },

        isAnswered(qId) {
            const val = this.answers[String(qId)];
            return val !== undefined && val !== null && String(val) !== '';
        },

        answeredCount() {
            if (this.questionOrder.length > 0) {
                return this.questionOrder.filter((qId) => this.isAnswered(qId)).length;
            }
            return Object.values(this.answers).filter((v) => v !== undefined && v !== null && String(v) !== '').length;
        },

        rubriqueAnsweredCount(questionIds) {
            if (!Array.isArray(questionIds)) {
                return 0;
            }
            return questionIds.filter((qId) => this.isAnswered(qId)).length;
        },

        isRubriqueComplete(questionIds) {
            if (!Array.isArray(questionIds) || questionIds.length === 0) {
                return false;
            }
            return this.rubriqueAnsweredCount(questionIds) >= questionIds.length;
        },

        textLength(qId) {
            const val = this.texts[String(qId)];
            return typeof val === 'string' ? val.length : 0;
        },

        scrollToSection(sectionId) {
            const el = document.getElementById(sectionId);
            if (!el) {
                return;
            }
            el.scrollIntoView({
                behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                block: 'start',
            });
        },

        scrollToFirstUnanswered() {
            const firstMissing = this.questionOrder.find((qId) => !this.isAnswered(qId));
            if (!firstMissing) {
                return;
            }
            this.missingQuestionId = firstMissing;
            const target = document.getElementById(`critere-${firstMissing}`);
            if (target) {
                target.scrollIntoView({
                    behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                    block: 'center',
                });
                const firstInput = target.querySelector('input[type="radio"]');
                if (firstInput) {
                    setTimeout(() => firstInput.focus({ preventScroll: true }), prefersReducedMotion() ? 0 : 250);
                }
            }
        },

        progressPercent() {
            if (this.totalLikert <= 0) {
                return 0;
            }
            return Math.min(100, Math.round((this.answeredCount() / this.totalLikert) * 100));
        },

        handleSubmit(event) {
            if (this.answeredCount() < this.totalLikert) {
                event.preventDefault();
                this.scrollToFirstUnanswered();
                return;
            }

            this.durationSeconds = Math.max(1, Math.round((Date.now() - this.startedAt) / 1000));
            const durationInput = event.currentTarget?.querySelector('input[name="duration_seconds"]');
            if (durationInput) {
                durationInput.value = String(this.durationSeconds);
            }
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
                sessionStorage.removeItem(this.storageKey);
                localStorage.removeItem(this.storageKey);
                this.draftSaved = false;
            } catch (_) {
                // Ignorer
            }
        },
    }));
});

Alpine.start();
