<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Back-Office — UTT-LOKO / ITER</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-canvas-grid min-h-screen text-foreground antialiased">
    <div class="grid min-h-screen lg:grid-cols-12">
        <!-- Panneau gauche d'autorité institutionnelle (calibré pour tenir sans scroll sur 1440×900) -->
        <aside class="bg-authority-panel relative hidden overflow-hidden px-8 py-7 text-sidebar-foreground lg:col-span-5 lg:flex lg:flex-col lg:justify-between xl:px-10 xl:py-9">
            <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-primary via-accent-gold-bright to-primary" aria-hidden="true"></div>

            <!-- Filigrane géométrique subtil -->
            <svg class="pointer-events-none absolute -right-24 -bottom-24 h-88 w-88 text-white opacity-[0.055]" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
                <circle cx="100" cy="100" r="88"/>
                <circle cx="100" cy="100" r="64"/>
                <circle cx="100" cy="100" r="40"/>
                <line x1="12" y1="100" x2="188" y2="100"/>
                <line x1="100" y1="12" x2="100" y2="188"/>
                <polygon points="100,18 171,59 171,141 100,182 29,141 29,59"/>
            </svg>

            <div class="relative z-10">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/utt_loko_logo.png') }}"
                         alt="Logo UTT-LOKO"
                         class="h-12 w-auto shrink-0 rounded-xl bg-surface p-1.5 object-contain shadow-md ring-1 ring-accent-gold-bright/50">
                    <div class="leading-tight">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-accent-gold-border">Université Tertiaire et Technologique LOKO</p>
                        <p class="mt-0.5 text-sm font-semibold text-white">Département ITER · Marcory Zone 4C</p>
                    </div>
                </div>

                <div class="anim-enter mt-8">
                    <div class="h-1 w-14 rounded-full bg-accent-gold-bright" aria-hidden="true"></div>
                    <h1 class="font-display mt-4 text-balance text-3xl font-extrabold leading-[1.12] text-white xl:text-[2.15rem]">
                        Système de Pilotage &amp; d’Évaluation des Enseignements
                    </h1>
                    <p class="mt-3 max-w-md text-[13px] leading-relaxed text-sidebar-muted">
                        Suivi de la qualité pédagogique, contrôle des fiches de séquence et production des synthèses conformes au référentiel CAMES.
                    </p>
                </div>

                <!-- Bandeau chiffré institutionnel -->
                <div class="anim-enter anim-delay-1 mt-6 grid grid-cols-3 gap-2.5">
                    <div class="rounded-xl border border-white/10 bg-white/[0.04] px-3 py-2.5">
                        <p class="font-display text-lg font-extrabold leading-none text-white tabular-nums" data-countup="23">23</p>
                        <p class="mt-1 text-[10px] font-semibold uppercase tracking-wide text-accent-gold-border">Tables métier</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.04] px-3 py-2.5">
                        <p class="font-display text-lg font-extrabold leading-none text-white tabular-nums" data-countup="4">4</p>
                        <p class="mt-1 text-[10px] font-semibold uppercase tracking-wide text-accent-gold-border">Rôles RBAC</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.04] px-3 py-2.5">
                        <p class="font-mono text-sm font-bold leading-5 text-white">SHA-256</p>
                        <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-wide text-accent-gold-border">PDF scellé</p>
                    </div>
                </div>

                <ul class="anim-enter anim-delay-2 mt-6 space-y-2.5 text-sm">
                    <li class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/[0.03] p-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-accent-gold-bright/30 bg-accent-gold/15 text-accent-gold-border" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <div>
                            <p class="text-xs font-bold text-white">Double regard pédagogique</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-sidebar-muted">Retours anonymes étudiants croisés avec le contrôle des fiches de séquence.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/[0.03] p-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-accent-gold-bright/30 bg-accent-gold/15 text-accent-gold-border" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path stroke-linecap="round" d="M14 2v6h6M9 15h6M9 11h3"/></svg>
                        </span>
                        <div>
                            <p class="text-xs font-bold text-white">Conformité CAMES 2024–2028 (Note 139.2025)</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-sidebar-muted">Synthèses officielles scellées SHA-256 et remises en entretien humain.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/[0.03] p-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-accent-gold-bright/30 bg-accent-gold/15 text-accent-gold-border" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </span>
                        <div>
                            <p class="text-xs font-bold text-white">Loi ivoirienne n° 2013-450 (ARTCI)</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-sidebar-muted">Zéro table étudiants, zéro login enseignant en ligne, anonymat irréversible.</p>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="relative z-10 mt-6 flex items-center justify-between gap-3 rounded-xl border border-white/15 bg-white/[0.05] px-4 py-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-white">Étudiant muni d’un coupon ?</p>
                    <p class="text-[11px] text-sidebar-muted">Accès direct sans compte.</p>
                </div>
                <a href="{{ route('evaluer.index') }}"
                   class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-lg border border-accent-gold-bright/45 bg-accent-gold/25 px-3.5 py-1.5 text-xs font-semibold text-accent-gold-border transition-colors hover:bg-accent-gold/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                    <span>Urne /evaluer</span>
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
        </aside>

        <!-- Panneau droit d'authentification (double biseau premium) -->
        <main class="flex min-h-screen flex-col justify-center px-4 py-8 sm:px-8 lg:col-span-7 lg:px-14 xl:px-20">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <img src="{{ asset('images/utt_loko_logo.png') }}"
                         alt="Logo UTT-LOKO"
                         class="h-11 w-auto shrink-0 rounded-lg bg-surface p-1 object-contain ring-1 ring-border shadow-xs">
                    <div class="leading-tight">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-primary">UTT-LOKO · ITER</p>
                        <p class="text-xs text-muted-foreground">Pilotage Qualité &amp; CAMES</p>
                    </div>
                </div>

                <div class="anim-enter anim-delay-1 rounded-3xl bg-surface/70 p-1.5 shadow-[var(--shadow-elevated)] ring-1 ring-border/80">
                    <div class="overflow-hidden rounded-[20px] border border-border/70 bg-surface"
                         x-data="{ showPassword: false, submitting: false }">
                        <div class="h-1.5 w-full bg-gradient-to-r from-primary via-accent-gold-bright to-primary" aria-hidden="true"></div>

                        <div class="p-6 sm:p-8">
                            <div class="border-b border-border-subtle pb-5">
                                <x-badge variant="gold" :dot="true">Accès réservé Back-Office</x-badge>
                                <h2 class="font-display mt-3 text-2xl font-extrabold text-foreground">Connexion institutionnelle</h2>
                                <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                                    Identifiez-vous pour accéder à votre espace cloisonné par rôle.
                                </p>
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    <span class="rounded-md border border-border-subtle bg-surface-subtle px-2 py-0.5 text-[11px] font-semibold text-muted-foreground">Direction ITER</span>
                                    <span class="rounded-md border border-border-subtle bg-surface-subtle px-2 py-0.5 text-[11px] font-semibold text-muted-foreground">Évaluateurs</span>
                                    <span class="rounded-md border border-border-subtle bg-surface-subtle px-2 py-0.5 text-[11px] font-semibold text-muted-foreground">CIAQ</span>
                                    <span class="rounded-md border border-border-subtle bg-surface-subtle px-2 py-0.5 text-[11px] font-semibold text-muted-foreground">Scolarité</span>
                                </div>
                            </div>

                            @if ($errors->any())
                                <x-alert variant="danger" class="mt-5">
                                    <span id="login-error">{{ $errors->first() }}</span>
                                </x-alert>
                            @endif

                            <form method="POST"
                                  action="{{ route('login.submit') }}"
                                  @submit="submitting = true"
                                  class="mt-6 space-y-5">
                                @csrf

                                <div>
                                    <label for="username" class="block text-sm font-semibold text-foreground">Identifiant</label>
                                    <div class="relative mt-1.5">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted-foreground" aria-hidden="true">
                                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M5 20a7 7 0 0114 0"/></svg>
                                        </span>
                                        <input id="username"
                                               name="username"
                                               type="text"
                                               value="{{ old('username') }}"
                                               required
                                               autofocus
                                               autocomplete="username"
                                               placeholder="ex. direction.iter"
                                               @if ($errors->has('username')) aria-invalid="true" aria-describedby="login-error" @endif
                                               class="min-h-11 w-full rounded-lg border border-border bg-surface-subtle py-2.5 pl-10 pr-3.5 text-sm text-foreground transition-colors placeholder:text-muted-foreground hover:border-muted-foreground/40 focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-ring/20">
                                    </div>
                                </div>

                                <div>
                                    <label for="password" class="block text-sm font-semibold text-foreground">Mot de passe</label>
                                    <div class="relative mt-1.5">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted-foreground" aria-hidden="true">
                                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2"/><path stroke-linecap="round" d="M7 11V7a5 5 0 0110 0v4"/></svg>
                                        </span>
                                        <input id="password"
                                               name="password"
                                               :type="showPassword ? 'text' : 'password'"
                                               required
                                               autocomplete="current-password"
                                               placeholder="Saisissez votre mot de passe"
                                               @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-error" @endif
                                               class="min-h-11 w-full rounded-lg border border-border bg-surface-subtle py-2.5 pl-10 pr-12 text-sm text-foreground transition-colors placeholder:text-muted-foreground hover:border-muted-foreground/40 focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-ring/20">
                                        <button type="button"
                                                @click="showPassword = !showPassword"
                                                :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                                                :aria-pressed="showPassword"
                                                class="absolute inset-y-0 right-0 flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-r-lg text-muted-foreground transition-colors hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                            <svg x-show="!showPassword" class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg x-show="showPassword" x-cloak class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.94 17.94A10.94 10.94 0 0112 19c-6.5 0-10-7-10-7a18.4 18.4 0 015.06-5.94M9.9 4.24A10.4 10.4 0 0112 5c6.5 0 10 7 10 7a18.5 18.5 0 01-2.16 3.19M1 1l22 22"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 104.24 4.24"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <label for="remember" class="flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                                        <input id="remember"
                                               name="remember"
                                               type="checkbox"
                                               value="1"
                                               class="h-4 w-4 rounded border-border text-primary focus-visible:ring-2 focus-visible:ring-ring">
                                        <span>Maintenir ma session sur ce poste</span>
                                    </label>
                                </div>

                                <x-button type="submit" size="lg" class="w-full" x-bind:disabled="submitting">
                                    <span x-show="!submitting" class="inline-flex items-center gap-2">
                                        <span>Se connecter à l’espace de pilotage</span>
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </span>
                                    <span x-show="submitting" x-cloak>Vérification en cours…</span>
                                </x-button>
                            </form>

                            <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-border-subtle bg-surface-subtle px-3.5 py-2.5 text-xs text-muted-foreground">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 16v-4m0-4h.01"/></svg>
                                <p><strong class="text-foreground">Rappel :</strong> aucun compte enseignant en ligne (remise PDF en entretien humain).</p>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mt-5 text-center text-xs text-muted-foreground lg:hidden">
                    Vous êtes étudiant muni d’un coupon ?
                    <a href="{{ route('evaluer.index') }}" class="font-semibold text-primary underline underline-offset-2">Accéder à /evaluer</a>
                </p>

                <p class="mt-5 text-center text-[11px] text-muted-foreground">
                    © {{ date('Y') }} UTT-LOKO · Département ITER — Conformité Loi n° 2013-450 (ARTCI)
                </p>
            </div>
        </main>
    </div>
</body>
</html>
