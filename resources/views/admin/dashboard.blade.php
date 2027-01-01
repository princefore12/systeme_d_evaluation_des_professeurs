@extends('layouts.admin')
@section('title', 'Tableau de bord')
@section('header', 'Tableau de bord — Département ITER')
@section('subheader', 'Pilotage qualitatif des enseignements, fiches de séquence et conformité CAMES 2024–2028')

@section('content')
    <div class="bg-authority-panel anim-enter mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-white/10 p-5 text-white shadow-[var(--shadow-card)] sm:px-6">
        <div class="min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-widest text-accent-gold-border">Département ITER · Direction M. GNENESSIO Robert</p>
            <h2 class="font-display mt-1 text-xl font-extrabold text-white sm:text-2xl">Bienvenue, {{ $user->nom_complet }}</h2>
            <p class="mt-1 text-xs text-sidebar-muted">Année académique 2026–2027 · Suivi des enseignements, contrôle des fiches de séquence et conformité CAMES 2024–2028.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-button :href="route('admin.campagnes.create')" variant="gold" size="sm">Nouvelle campagne</x-button>
            <a href="{{ route('admin.imports.index') }}"
               class="inline-flex min-h-8.5 items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                Imports CSV / Excel
            </a>
            <a href="{{ route('admin.fiches-sequences.index') }}"
               class="inline-flex min-h-8.5 items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                Fiches de séquence
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Enseignants référencés"
                     :value="$counts['enseignants']"
                     :hint="$counts['enseignants_permanents'].' permanents CAMES · remise papier/PDF'"
                     accent="primary"
                     class="anim-enter">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card label="Maquette UE / ECUE"
                     :value="$counts['ues'].' / '.$counts['ecues']"
                     :hint="$counts['ecues_tp'].' ECUE avec bloc travaux pratiques'"
                     accent="gold"
                     class="anim-enter anim-delay-1">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card label="Enseignements programmés"
                     :value="$counts['affectations']"
                     :hint="$counts['affectations_vacantes'].' poste(s) à pourvoir dans l’EDT'"
                     accent="info"
                     class="anim-enter anim-delay-2">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card label="Classes & Salles"
                     :value="$counts['classes'].' / '.$counts['salles']"
                     hint="Campus Marcory Zone 4C"
                     accent="success"
                     class="anim-enter anim-delay-3">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <!-- Rangée analytique 1 : Graphique principal barres groupées + Indicateurs RBAC -->
    <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <x-card title="Couverture des enseignements & fiches de séquence par classe"
                subtitle="Référentiel 2026–2027 (L1 tronc commun, L2 tronc commun + filières, L3 filières I / IMT / EEA)"
                :badge="$counts['affectations'].' cours'"
                class="lg:col-span-2">
            <div class="relative h-72 w-full">
                <canvas data-dashboard-chart="classes"
                        data-chart-config='@json($chartClassesConfig)'
                        aria-label="Graphique comparatif des enseignements prévus et des fiches de séquence déposées par classe"></canvas>
            </div>
        </x-card>

        <x-card title="Indicateurs de pilotage" subtitle="Synthèse opérationnelle en temps réel" accent="gold">
            <dl class="divide-y divide-border-subtle text-sm">
                <div class="flex items-center justify-between py-3 first:pt-0">
                    <dt class="text-muted-foreground">Campagnes ouvertes</dt>
                    <dd class="font-display text-lg font-extrabold text-foreground tabular-nums" data-countup="{{ $counts['campagnes_ouvertes'] }}">{{ $counts['campagnes_ouvertes'] }}</dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-muted-foreground">Fiches de séquence déposées</dt>
                    <dd class="font-display text-lg font-extrabold text-foreground tabular-nums">
                        <span data-countup="{{ $counts['fiches_deposees'] }}">{{ $counts['fiches_deposees'] }}</span>
                        <span class="font-sans text-xs font-medium text-muted-foreground">/ {{ $counts['affectations'] }}</span>
                    </dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-muted-foreground">Postes sans enseignant</dt>
                    <dd class="font-display text-lg font-extrabold {{ $counts['affectations_vacantes'] > 0 ? 'text-warning' : 'text-success' }} tabular-nums" data-countup="{{ $counts['affectations_vacantes'] }}">{{ $counts['affectations_vacantes'] }}</dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-muted-foreground">Bulletins anonymes recueillis</dt>
                    <dd class="font-display text-lg font-extrabold text-success tabular-nums" data-countup="{{ $counts['soumissions_total'] }}">{{ $counts['soumissions_total'] }}</dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-muted-foreground">Synthèses CAMES</dt>
                    <dd class="font-display text-lg font-extrabold text-primary tabular-nums" data-countup="{{ $counts['syntheses_cames'] }}">{{ $counts['syntheses_cames'] }}</dd>
                </div>
                <div class="flex items-center justify-between py-3 last:pb-0">
                    <dt class="text-muted-foreground">Actions PDCA actives</dt>
                    <dd class="font-display text-lg font-extrabold text-warning tabular-nums" data-countup="{{ $counts['pdca_ouverts'] }}">{{ $counts['pdca_ouverts'] }}</dd>
                </div>
            </dl>
        </x-card>
    </div>

    <!-- Rangée analytique 2 : 2 anneaux Doughnut complémentaires conformes RBAC -->
    <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">
        <x-card title="Contrôle des fiches de séquence"
                subtitle="Répartition des dépôts sur les {{ $counts['affectations'] }} enseignements programmés">
            <div class="flex flex-col items-center gap-5 sm:flex-row">
                <div class="relative h-52 w-52 shrink-0">
                    <canvas data-dashboard-chart="fiches"
                            data-chart-config='@json($chartFichesConfig)'
                            aria-label="Graphique de répartition des fiches de séquence par statut"></canvas>
                </div>
                <div class="grid w-full grid-cols-1 gap-2.5 text-sm">
                    <div class="flex items-center justify-between rounded-xl border border-success-border bg-success-muted/60 px-3.5 py-2.5">
                        <span class="flex items-center gap-2 font-medium text-foreground">
                            <span class="h-2.5 w-2.5 rounded-full bg-success" aria-hidden="true"></span>
                            Déposées à temps
                        </span>
                        <span class="font-mono font-extrabold text-success tabular-nums">{{ $counts['fiches_a_temps'] }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl border border-warning-border bg-warning-muted/60 px-3.5 py-2.5">
                        <span class="flex items-center gap-2 font-medium text-foreground">
                            <span class="h-2.5 w-2.5 rounded-full bg-accent-gold-bright" aria-hidden="true"></span>
                            En retard
                        </span>
                        <span class="font-mono font-extrabold text-warning tabular-nums">{{ $counts['fiches_retard'] }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl border border-border-subtle bg-surface-subtle px-3.5 py-2.5">
                        <span class="flex items-center gap-2 font-medium text-foreground">
                            <span class="h-2.5 w-2.5 rounded-full bg-border" aria-hidden="true"></span>
                            Non déposées
                        </span>
                        <span class="font-mono font-extrabold text-muted-foreground tabular-nums">{{ $counts['fiches_non_deposees'] }}</span>
                    </div>
                </div>
            </div>
        </x-card>

        <x-card title="Structure du corps enseignant ITER"
                subtitle="Répartition statutaire et périmètre éligible CAMES CCI">
            <div class="flex flex-col items-center gap-5 sm:flex-row">
                <div class="relative h-52 w-52 shrink-0">
                    <canvas data-dashboard-chart="enseignants"
                            data-chart-config='@json($chartEnseignantsConfig)'
                            aria-label="Graphique de répartition statutaire du corps enseignant ITER"></canvas>
                </div>
                <div class="grid w-full grid-cols-1 gap-2.5 text-sm">
                    <div class="flex items-center justify-between rounded-xl border border-primary-border bg-primary-muted/60 px-3.5 py-2.5">
                        <span class="flex items-center gap-2 font-medium text-foreground">
                            <span class="h-2.5 w-2.5 rounded-full bg-primary" aria-hidden="true"></span>
                            Permanents CAMES
                        </span>
                        <span class="font-mono font-extrabold text-primary tabular-nums">{{ $counts['enseignants_permanents'] }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl border border-border-subtle bg-surface-subtle px-3.5 py-2.5">
                        <span class="flex items-center gap-2 font-medium text-foreground">
                            <span class="h-2.5 w-2.5 rounded-full bg-secondary" aria-hidden="true"></span>
                            Vacataires
                        </span>
                        <span class="font-mono font-extrabold text-foreground tabular-nums">{{ $counts['enseignants_vacataires'] }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl border border-accent-gold-border bg-accent-gold-muted/60 px-3.5 py-2.5">
                        <span class="flex items-center gap-2 font-medium text-foreground">
                            <span class="h-2.5 w-2.5 rounded-full bg-accent-gold-bright" aria-hidden="true"></span>
                            Associés
                        </span>
                        <span class="font-mono font-extrabold text-accent-gold tabular-nums">{{ $counts['enseignants_associes'] }}</span>
                    </div>
                </div>
            </div>
        </x-card>
    </div>

    <div class="mt-6">
        <x-card title="Campagnes récentes"
                subtitle="Suivi des ouvertures à la demande et du ciblage des enseignants permanents CAMES"
                :padded="! $campagnesRecentes->isEmpty()">
            <x-slot:actions>
                <x-button :href="route('admin.campagnes.create')" size="sm">Nouvelle campagne</x-button>
            </x-slot:actions>

            @if ($campagnesRecentes->isEmpty())
                <div class="p-5">
                    <x-empty-state title="Aucune campagne créée pour le moment"
                                   description="Lancez une campagne d’évaluation par coupons jetables pour ouvrir la collecte anonyme auprès des classes de l’ITER.">
                        <x-slot:action>
                            <x-button :href="route('admin.campagnes.create')" size="sm">Créer une première campagne</x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-border bg-surface-subtle text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Campagne</th>
                                <th class="px-3 py-2.5">Année / Sem.</th>
                                <th class="px-3 py-2.5">Périmètre</th>
                                <th class="px-3 py-2.5">Cours / Coupons</th>
                                <th class="px-3 py-2.5">Statut</th>
                                <th class="px-4 py-2.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($campagnesRecentes as $camp)
                                <tr class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-3 font-semibold text-foreground">{{ $camp->titre }}</td>
                                    <td class="px-3 py-3 font-mono text-xs text-muted-foreground">{{ $camp->anneeAcademique->libelle }} · {{ $camp->semestre }}</td>
                                    <td class="px-3 py-3 text-xs">{{ $camp->estEligibleCames() ? 'Corps permanent CAMES' : 'Ensemble des enseignants' }}</td>
                                    <td class="px-3 py-3 font-mono text-xs text-muted-foreground tabular-nums">
                                        {{ $camp->affectations_count }} ECUE · {{ $camp->jetons_count }} coupons
                                    </td>
                                    <td class="px-3 py-3">
                                        @if ($camp->statut === 'ouverte')
                                            <x-badge variant="success" :dot="true">Ouverte</x-badge>
                                        @elseif ($camp->statut === 'cloturee')
                                            <x-badge variant="neutral" :dot="true">Clôturée</x-badge>
                                        @else
                                            <x-badge variant="warning" :dot="true">Brouillon</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex justify-end gap-2">
                                            <x-button :href="route('admin.campagnes.show', $camp)" variant="outline" size="sm">Gérer</x-button>
                                            <x-button :href="route('admin.resultats.index', $camp)" variant="secondary" size="sm">Résultats</x-button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
@endsection
