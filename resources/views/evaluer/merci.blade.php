@extends('layouts.evaluer')
@section('title', 'Merci pour votre participation')

@section('content')
    <div class="mx-auto max-w-3xl">
        <section data-purge-all-drafts="true"
                 class="anim-enter rounded-3xl bg-surface/75 p-1.5 shadow-[var(--shadow-elevated)] ring-1 ring-border/80">
            <div class="overflow-hidden rounded-[20px] border border-border-subtle bg-surface">
                <!-- Bandeau de clôture institutionnel -->
                <div class="bg-authority-panel px-6 py-9 text-center text-white sm:px-10 sm:py-11">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-success-border/40 bg-success/25 text-success-muted shadow-xs">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <p class="mt-4 text-xs font-bold uppercase tracking-wider text-accent-gold-border">
                        Évaluation clôturée · UTT-LOKO / ITER
                    </p>
                    <h1 class="font-display mt-2 text-balance text-2xl font-extrabold leading-tight text-white sm:text-3xl">
                        Toutes vos évaluations ont été enregistrées
                    </h1>
                    <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-sidebar-muted">
                        Merci pour votre contribution concrète à l’amélioration continue des cours, des travaux pratiques et des infrastructures du campus Marcory Zone 4C.
                    </p>
                </div>

                <!-- 3 cartes-preuves synthétiques -->
                <div class="p-6 sm:p-8">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-2xl border border-border-subtle bg-surface-subtle p-4 text-center">
                            <span class="mx-auto flex h-9 w-9 items-center justify-center rounded-xl bg-primary-muted text-primary" aria-hidden="true">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <h2 class="mt-2.5 text-sm font-bold text-foreground">Bulletin anonyme</h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                                Scellé sous identifiant aléatoire <code class="font-mono font-semibold text-foreground">UUID v4</code> sans IP ni identité.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-border-subtle bg-surface-subtle p-4 text-center">
                            <span class="mx-auto flex h-9 w-9 items-center justify-center rounded-xl bg-accent-gold-muted text-accent-gold" aria-hidden="true">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2"/><path stroke-linecap="round" d="M7 11V7a5 5 0 0110 0v4"/>
                                </svg>
                            </span>
                            <h2 class="mt-2.5 text-sm font-bold text-foreground">Jeton désactivé</h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                                Empreinte <code class="font-mono font-semibold text-foreground">SHA-256</code> marquée épuisée de façon irréversible.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-border-subtle bg-surface-subtle p-4 text-center">
                            <span class="mx-auto flex h-9 w-9 items-center justify-center rounded-xl bg-success-muted text-success" aria-hidden="true">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 4v8m4-8v8m4-8v8M5 6l1 14a2 2 0 002 2h8a2 2 0 002-2l1-14"/>
                                </svg>
                            </span>
                            <h2 class="mt-2.5 text-sm font-bold text-foreground">Appareil nettoyé</h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                                Tous les brouillons locaux ont été effacés de ce navigateur (poste partagé sûr).
                            </p>
                        </div>
                    </div>

                    <div class="mt-7 flex flex-col items-center justify-center gap-3 sm:flex-row">
                        <x-button :href="route('evaluer.index')" size="lg" class="min-h-11 w-full sm:w-auto">
                            Retour à l’accueil de l’évaluation
                        </x-button>
                        <x-button :href="route('evaluer.charte')" variant="outline" size="lg" class="min-h-11 w-full sm:w-auto">
                            Lire la charte ARTCI
                        </x-button>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
