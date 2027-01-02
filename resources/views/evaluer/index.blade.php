@extends('layouts.evaluer')
@section('title', 'Saisie du coupon anonyme')
@section('suppress_global_errors', '1')

@section('content')
    @php
        $hasCouponError = $errors->has('code');
        $errorTitle = session('coupon_error_title', 'Coupon invalide');
        $errorMessage = $errors->first('code') ?: 'Ce coupon n’existe pas ou ne correspond à aucune campagne.';
    @endphp

    <div data-purge-all-drafts="true" class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:items-center lg:gap-12">
        <!-- Colonne gauche : éditorial institutionnel & chronologie connectée -->
        <section class="space-y-6 lg:col-span-6">
            <div class="anim-enter">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="gold" :dot="true">
                        Département ITER · {{ $anneeCourante ?? '2026–2027' }}
                    </x-badge>
                    @if (($campagnesOuvertesCount ?? 0) > 0)
                        <x-badge variant="success" :dot="true">
                            {{ $campagnesOuvertesCount }} campagne(s) ouverte(s)
                        </x-badge>
                    @endif
                </div>

                <h1 class="font-display mt-4 text-balance text-3xl font-extrabold leading-[1.12] text-foreground sm:text-4xl lg:text-[2.65rem]">
                    Évaluez la qualité des
                    <span class="text-primary">enseignements reçus</span>
                </h1>

                <p class="mt-4 max-w-xl text-sm leading-relaxed text-muted-foreground sm:text-[15px]">
                    Votre retour 100 % anonyme oriente concrètement l’amélioration des cours, des travaux pratiques, de l’organisation pédagogique et des salles du campus Marcory Zone 4C.
                </p>
            </div>

            <!-- Chronologie verticale connectée (palette institutionnelle unifiée Bordeaux / Or / Ardoise) -->
            <ol aria-label="Déroulement de l’évaluation" class="relative space-y-3 pt-1">
                <span class="absolute top-6 bottom-6 left-7 w-px bg-border" aria-hidden="true"></span>

                <li class="anim-enter anim-delay-1 step-card-hover relative flex items-start gap-3.5 rounded-xl border border-border/70 bg-surface/85 p-3 shadow-2xs">
                    <span class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-primary-border bg-primary-muted text-xs font-extrabold text-primary tabular-nums">
                        1
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-foreground">Validation anonyme du coupon</h2>
                        <p class="mt-0.5 text-xs leading-relaxed text-muted-foreground">Saisissez le code unique reçu en salle ou scannez son QR code pour ouvrir votre classe.</p>
                    </div>
                </li>

                <li class="anim-enter anim-delay-2 step-card-hover relative flex items-start gap-3.5 rounded-xl border border-border/70 bg-surface/85 p-3 shadow-2xs">
                    <span class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-accent-gold-border bg-accent-gold-muted text-xs font-extrabold text-accent-gold tabular-nums">
                        2
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-foreground">Évaluation des ECUE &amp; du campus</h2>
                        <p class="mt-0.5 text-xs leading-relaxed text-muted-foreground">Complétez le Volet A pour chaque matière ouverte, puis le Volet B sur l’organisation et les infrastructures.</p>
                    </div>
                </li>

                <li class="anim-enter anim-delay-3 step-card-hover relative flex items-start gap-3.5 rounded-xl border border-border/70 bg-surface/85 p-3 shadow-2xs">
                    <span class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-border bg-muted text-xs font-extrabold text-secondary tabular-nums">
                        3
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-foreground">Destruction irréversible du jeton</h2>
                        <p class="mt-0.5 text-xs leading-relaxed text-muted-foreground">Dès l’envoi final, le coupon expire définitivement sans aucun lien avec vos réponses enregistrées.</p>
                    </div>
                </li>
            </ol>

            <!-- Mentions légales ARTCI compactes -->
            <details class="anim-enter anim-delay-3 group overflow-hidden rounded-xl border border-border/80 bg-surface shadow-[var(--shadow-card)]">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-xs font-bold text-foreground transition-colors hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-success-muted text-success" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                        </span>
                        <span>Protection légale Loi n° 2013-450 (ARTCI, Art. 28)</span>
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-muted-foreground transition-transform duration-150 group-open:rotate-180 motion-reduce:transition-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                </summary>
                <div class="border-t border-border-subtle bg-surface-subtle/60 px-4 py-3.5 text-xs leading-relaxed text-muted-foreground">
                    <ul class="list-disc space-y-1.5 pl-4">
                        <li><strong class="text-foreground">Responsable :</strong> UTT-LOKO, Département ITER, Marcory Zone 4C.</li>
                        <li><strong class="text-foreground">Finalité :</strong> Amélioration continue des enseignements, accréditation MESRS/DGQE et dossiers qualitatifs CAMES.</li>
                        <li><strong class="text-foreground">Anonymat irréversible :</strong> Aucun nom, matricule, e-mail ni adresse IP collecté.</li>
                        <li><strong class="text-foreground">Conservation :</strong> Données agrégées conservées 5 ans selon les cycles CAMES.</li>
                    </ul>
                </div>
            </details>
        </section>

        <!-- Colonne droite : Billet d'Urne Officiel à double biseau, découpe perforée et carte d'erreur intégrée -->
        <section class="anim-enter anim-delay-1 relative lg:col-span-6">
            <div class="ticket-ambient-glow pointer-events-none absolute -inset-4 -z-10 rounded-[36px] blur-2xl" aria-hidden="true"></div>

            <div class="rounded-3xl bg-surface/75 p-1.5 shadow-[var(--shadow-elevated)] ring-1 ring-border/80">
                <div class="overflow-hidden rounded-[20px] border border-border/70 bg-surface">
                    <!-- Talon supérieur sombre du billet -->
                    <div class="bg-authority-panel px-5 py-4 text-white sm:px-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-accent-gold-bright/40 bg-accent-gold/20 text-accent-gold-border" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="5" width="18" height="14" rx="2"/><path stroke-linecap="round" d="M3 10h18M7 15h3"/></svg>
                                </span>
                                <div class="leading-tight">
                                    <p class="font-display text-base font-bold text-white">Billet d’accès à l’urne</p>
                                    <p class="mt-0.5 text-[11px] text-sidebar-muted">Jeton à usage unique · Hachage SHA-256</p>
                                </div>
                            </div>
                            <span data-code-counter
                                  class="inline-flex shrink-0 items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-1 font-mono text-[11px] font-bold text-accent-gold-border tabular-nums transition-colors duration-150">
                                0 / 8
                            </span>
                        </div>
                    </div>

                    <!-- Ligne de découpe perforée du coupon -->
                    <div class="relative flex items-center bg-surface py-1" aria-hidden="true">
                        <span class="-ml-2.5 h-5 w-5 shrink-0 rounded-full border-r border-border bg-background"></span>
                        <span class="mx-2 flex-1 border-t-2 border-dashed border-border-subtle"></span>
                        <span class="-mr-2.5 h-5 w-5 shrink-0 rounded-full border-l border-border bg-background"></span>
                    </div>

                    <!-- Carte d'erreur intégrée (affichée sans rechargement ni redirection vers /login ou /admin) -->
                    <div class="px-5 pt-2 sm:px-7">
                        <div data-coupon-error-card
                             role="alert"
                             aria-live="assertive"
                             class="{{ $hasCouponError ? 'is-error-card-in' : 'hidden' }} rounded-xl border border-destructive-border border-l-4 border-l-destructive bg-destructive-muted/90 p-3.5 shadow-2xs">
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface text-destructive ring-1 ring-destructive-border" aria-hidden="true">
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                        <circle cx="12" cy="12" r="10"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/>
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p data-coupon-error-title class="text-sm font-bold text-destructive">{{ $errorTitle }}</p>
                                    <p data-coupon-error-message class="mt-0.5 text-xs leading-relaxed text-foreground">{{ $errorMessage }}</p>
                                    <p class="mt-1.5 text-[11px] text-muted-foreground">
                                        Astuce : les caractères ambigus (<span class="font-mono font-semibold text-foreground">O/0</span> et <span class="font-mono font-semibold text-foreground">I/1</span>) ne sont jamais utilisés dans les coupons ITER.
                                    </p>
                                    <button type="button"
                                            data-reset-error-coupon
                                            class="mt-2.5 inline-flex min-h-8.5 cursor-pointer items-center gap-1.5 rounded-lg border border-destructive-border bg-surface px-3 py-1 text-xs font-semibold text-destructive transition-colors hover:bg-destructive hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 109-9 9.75 9.75 0 00-6.74 2.74L3 8"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5"/></svg>
                                        <span>Effacer et réessayer</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Zone de saisie officielle -->
                    <form method="POST"
                          action="{{ route('evaluer.verifier') }}"
                          data-coupon-form
                          class="px-5 pt-3 pb-6 sm:px-7 sm:pb-7">
                        @csrf

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="code" class="text-sm font-bold text-foreground">
                                Code du coupon
                            </label>
                            <div class="flex items-center gap-1.5">
                                <button type="button"
                                        data-paste-coupon
                                        class="inline-flex min-h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-border bg-surface-subtle px-2.5 py-1 text-xs font-semibold text-foreground transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                    <svg class="h-3.5 w-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                                    <span data-paste-label>Coller</span>
                                </button>
                                <button type="button"
                                        data-clear-coupon
                                        class="inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-lg border border-border-subtle bg-surface px-2.5 py-1 text-xs font-semibold text-muted-foreground opacity-50 transition-colors hover:bg-muted hover:text-foreground disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                    Effacer
                                </button>
                            </div>
                        </div>

                        <!-- Aperçu visuel 8 cases synchronisé en direct -->
                        <div data-code-slots-group
                             class="mt-3 flex cursor-text items-center justify-center gap-1 sm:gap-1.5"
                             aria-hidden="true">
                            @for ($i = 0; $i < 4; $i++)
                                <span data-code-slot="{{ $i }}"
                                      class="flex h-10 flex-1 min-w-0 items-center justify-center rounded-lg border border-border bg-surface-subtle font-mono text-base font-extrabold text-muted-foreground transition-colors duration-150 sm:h-11 sm:text-lg">·</span>
                            @endfor
                            <span class="px-0.5 font-mono text-base font-bold text-muted-foreground sm:px-1">—</span>
                            @for ($i = 4; $i < 8; $i++)
                                <span data-code-slot="{{ $i }}"
                                      class="flex h-10 flex-1 min-w-0 items-center justify-center rounded-lg border border-border bg-surface-subtle font-mono text-base font-extrabold text-muted-foreground transition-colors duration-150 sm:h-11 sm:text-lg">·</span>
                            @endfor
                        </div>

                        <input id="code"
                               name="code"
                               type="text"
                               value="{{ old('code', $prefillCode) }}"
                               placeholder="ABCD-2345"
                               maxlength="9"
                               required
                               autocomplete="off"
                               autocapitalize="characters"
                               spellcheck="false"
                               inputmode="text"
                               aria-describedby="code-help"
                               @if ($hasCouponError) aria-invalid="true" @endif
                               class="mt-3 min-h-12 w-full rounded-xl border border-border bg-surface-subtle px-4 py-2.5 text-center font-mono text-lg font-bold uppercase tracking-[0.2em] text-foreground transition-colors placeholder:text-muted-foreground/70 hover:border-primary/40 focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-ring/20 sm:text-xl">

                        <p id="code-help" class="mt-2.5 text-center text-xs leading-relaxed text-muted-foreground">
                            Code imprimé sur votre coupon de salle (tiret inséré automatiquement) ou lu via QR code.
                        </p>

                        <x-button type="submit" size="lg" data-submit-coupon class="mt-5 min-h-12 w-full">
                            <span data-submit-idle class="inline-flex items-center justify-center gap-2">
                                <span>Accéder à mes formulaires</span>
                                <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </span>
                            <span data-submit-loading class="hidden items-center justify-center gap-2">
                                <svg class="h-4 w-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                                <span>Vérification du coupon…</span>
                            </span>
                        </x-button>
                    </form>

                    <!-- Bandeau d'assurance bas de billet -->
                    <div class="border-t border-border-subtle bg-surface-subtle px-5 py-3 text-center text-[11px] font-medium text-muted-foreground sm:px-7">
                        Aucun cookie publicitaire · Aucune IP enregistrée · Séparé de la scolarité
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
