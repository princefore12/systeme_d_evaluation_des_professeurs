@extends('layouts.evaluer')
@section('title', 'Charte d’anonymat ARTCI')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            @if ($hasActiveToken ?? false)
                <a href="{{ route('evaluer.tableau') }}"
                   class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-1 text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/>
                    </svg>
                    <span>Retour à mes volets à évaluer</span>
                </a>
            @else
                <a href="{{ route('evaluer.index') }}"
                   class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-1 text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/>
                    </svg>
                    <span>Retour à la saisie du coupon</span>
                </a>
            @endif
        </div>

        <!-- Bandeau d'autorité réglementaire -->
        <section class="anim-enter rounded-3xl bg-surface/75 p-1.5 shadow-[var(--shadow-elevated)] ring-1 ring-border/80">
            <div class="bg-authority-panel rounded-[20px] p-6 text-white sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full border border-accent-gold-bright/40 bg-accent-gold/20 px-2.5 py-0.5 text-xs font-semibold text-accent-gold-border">
                        Loi n° 2013-450 (ARTCI)
                    </span>
                    <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-white">
                        CAMES CCI 2024–2028
                    </span>
                </div>
                <h1 class="font-display mt-4 text-balance text-2xl font-extrabold leading-tight text-white sm:text-3xl">
                    Charte d’anonymat, déontologie &amp; objectifs de l’évaluation
                </h1>
                <p class="mt-2.5 max-w-2xl text-sm leading-relaxed text-sidebar-muted">
                    Université Tertiaire et Technologique LOKO — Département ITER (Marcory Zone 4C). Garanties techniques et juridiques applicables à chaque campagne d’évaluation des enseignements.
                </p>
            </div>
        </section>

        <!-- Frise pédagogique de séparation cryptographique -->
        <section class="anim-enter anim-delay-1 rounded-2xl border border-border bg-surface p-5 shadow-[var(--shadow-card)] sm:p-6">
            <h2 class="font-display text-base font-bold text-foreground">
                Comment votre anonymat est garanti techniquement
            </h2>
            <ol class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                <li class="rounded-xl border border-border-subtle bg-surface-subtle p-4">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-primary-muted font-mono text-xs font-extrabold text-primary">1</span>
                    <h3 class="mt-2.5 text-sm font-bold text-foreground">Jeton haché SHA-256</h3>
                    <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                        Votre code papier n’est jamais stocké en clair : seule son empreinte cryptographique <code class="font-mono font-semibold text-foreground">SHA-256</code> vérifie qu’il n’a pas encore été utilisé.
                    </p>
                </li>
                <li class="rounded-xl border border-border-subtle bg-surface-subtle p-4">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-accent-gold-muted font-mono text-xs font-extrabold text-accent-gold">2</span>
                    <h3 class="mt-2.5 text-sm font-bold text-foreground">Rupture d’identité &amp; zéro IP</h3>
                    <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                        Aucun nom, aucun numéro matricule, aucune adresse IP ni heure exacte de dépôt ne sont enregistrés. Le bulletin reçoit un identifiant aléatoire <code class="font-mono font-semibold text-foreground">UUID v4</code>.
                    </p>
                </li>
                <li class="rounded-xl border border-border-subtle bg-surface-subtle p-4">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-success-muted font-mono text-xs font-extrabold text-success">3</span>
                    <h3 class="mt-2.5 text-sm font-bold text-foreground">Seuil k-anonymat N ≥ 5</h3>
                    <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                        Les moyennes et commentaires écrits restent intégralement masqués tant que moins de <strong>5 étudiants</strong> ont répondu sur un même cours ou une même filière.
                    </p>
                </li>
            </ol>
        </section>

        <!-- 4 engagements institutionnels -->
        <section class="anim-enter anim-delay-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <article class="rounded-2xl border border-border bg-surface p-5 shadow-[var(--shadow-card)]">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-muted text-primary" aria-hidden="true">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.42a12.08 12.08 0 01.66 6.41A11.95 11.95 0 0012 20.05a11.95 11.95 0 00-6.82-3.06 12.08 12.08 0 01.66-6.41L12 14z"/>
                        </svg>
                    </span>
                    <h3 class="text-sm font-bold text-foreground">1. Finalité exclusivement pédagogique</h3>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-muted-foreground">
                    Cette plateforme évalue <strong class="text-foreground">la qualité de l’enseignement dispensé et reçu</strong> (contenu, déroulement, supports, travaux pratiques, organisation et infrastructures). Elle ne sert jamais à classer ni à sanctionner automatiquement les enseignants.
                </p>
            </article>

            <article class="rounded-2xl border border-border bg-surface p-5 shadow-[var(--shadow-card)]">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-accent-gold-muted text-accent-gold" aria-hidden="true">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                        </svg>
                    </span>
                    <h3 class="text-sm font-bold text-foreground">2. Indépendance totale vis-à-vis de la scolarité</h3>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-muted-foreground">
                    Votre participation est totalement dissociée de votre dossier académique, de vos examens et de vos notes. Le coupon à usage unique sert exclusivement à éviter les doublons, sans qu’aucune corrélation ne puisse jamais être établie avec les appréciations exprimées.
                </p>
            </article>

            <article class="rounded-2xl border border-border bg-surface p-5 shadow-[var(--shadow-card)]">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-success-muted text-success" aria-hidden="true">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                        </svg>
                    </span>
                    <h3 class="text-sm font-bold text-foreground">3. Protection des petits effectifs</h3>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-muted-foreground">
                    Les statistiques détaillées et verbatims libres ne sont débloqués que dès <strong class="text-foreground">5 répondants minimum</strong> (<span class="font-mono">k = 5</span>). Sur les synthèses transversales, les groupes inférieurs au seuil sont exclus pour éviter toute déduction par soustraction.
                </p>
            </article>

            <article class="rounded-2xl border border-border bg-surface p-5 shadow-[var(--shadow-card)]">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-info-muted text-info" aria-hidden="true">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 3"/>
                        </svg>
                    </span>
                    <h3 class="text-sm font-bold text-foreground">4. Conservation &amp; souveraineté</h3>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-muted-foreground">
                    Les données agrégées sont hébergées localement ou dans l’espace CEDEAO (Art. 26 de la Loi n° 2013-450) et archivées <strong class="text-foreground">5 ans</strong> conformément aux cycles d’accréditation et de synthèse du CAMES.
                </p>
            </article>
        </section>
    </div>
@endsection
