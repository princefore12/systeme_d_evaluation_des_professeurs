@extends('layouts.admin')
@section('title', 'Tableau de bord')
@section('header', 'Tableau de bord — Département ITER')
@section('subheader', 'Pilotage qualitatif des enseignements, fiches de séquence et conformité CAMES 2024–2028')

@section('content')
    <div class="bg-authority-panel anim-enter mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-white/10 p-5 text-white shadow-[var(--shadow-card)] sm:px-6">
        <div class="min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-widest text-accent-gold-border">Département ITER · Direction M. GNENESSIO Robert</p>
            <h2 class="font-display mt-1 text-xl font-extrabold text-white sm:text-2xl">Bienvenue, {{ $user->nom_complet }}</h2>
            <p class="mt-1 text-xs text-sidebar-muted">Année académique 2026–2027 · Suivi des enseignements, fiches de séquence et conformité CAMES 2024–2028.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($user->isDirection())
                <x-button :href="route('admin.campagnes.create')" variant="gold" size="sm">Nouvelle campagne</x-button>
            @endif
            @if ($user->hasRole('admin_scolarite', 'direction_iter'))
                <a href="{{ route('admin.imports.index') }}"
                   class="inline-flex min-h-8.5 items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                    Imports CSV / Excel
                </a>
            @endif
            @if ($user->hasRole('direction_iter', 'evaluateur_responsable'))
                <a href="{{ route('admin.fiches-sequences.index') }}"
                   class="inline-flex min-h-8.5 items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                    Fiches de séquence
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Enseignants réels"
                     :value="$counts['enseignants']"
                     :hint="$counts['enseignants_permanents'].' permanents CAMES · zéro login en ligne'"
                     accent="primary"
                     class="anim-enter">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card label="Maquette UE / ECUE"
                     :value="$counts['ues'].' / '.$counts['ecues']"
                     :hint="$counts['ecues_tp'].' ECUE avec bloc TP actif'"
                     accent="gold"
                     class="anim-enter anim-delay-1">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card label="Affectations (N:M)"
                     :value="$counts['affectations']"
                     :hint="$counts['affectations_vacantes'].' sans enseignant (ex. STIM511)'"
                     accent="info"
                     class="anim-enter anim-delay-2">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card label="Classes &amp; Salles"
                     :value="$counts['classes'].' / '.$counts['salles']"
                     hint="Campus Marcory Zone 4C"
                     accent="success"
                     class="anim-enter anim-delay-3">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <x-card title="Répartition des affectations par classe"
                subtitle="Référentiel 2026–2027 (L1 tronc commun + L2/L3 I, IMT, EEA)"
                :badge="$counts['affectations'].' cours'"
                class="lg:col-span-2">
            <canvas data-chart-config='@json($chartConfig)' height="115" aria-label="Graphique des affectations par classe"></canvas>
        </x-card>

        <x-card title="Indicateurs de pilotage" subtitle="Synthèse en temps réel" accent="gold">
            <dl class="divide-y divide-border-subtle text-sm">
                <div class="flex items-center justify-between py-3 first:pt-0">
                    <dt class="text-muted-foreground">Campagnes ouvertes</dt>
                    <dd class="font-display text-lg font-extrabold text-foreground tabular-nums" data-countup="{{ $counts['campagnes_ouvertes'] }}">{{ $counts['campagnes_ouvertes'] }}</dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-muted-foreground">Fiches de séquence déposées</dt>
                    <dd class="font-display text-lg font-extrabold text-foreground tabular-nums"><span data-countup="{{ $counts['fiches_deposees'] }}">{{ $counts['fiches_deposees'] }}</span> <span class="font-sans text-xs font-medium text-muted-foreground">/ {{ $counts['affectations'] }}</span></dd>
                </div>
                @if (! $user->isAdminScolarite())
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
                @endif
            </dl>
        </x-card>
    </div>

    <div class="mt-6">
        <x-card title="Campagnes récentes"
                subtitle="Ouverture à la demande (Q4) et ciblage enseignants permanents (Q27)"
                :padded="! $campagnesRecentes->isEmpty()">
            @if ($user->isDirection())
                <x-slot:actions>
                    <x-button :href="route('admin.campagnes.create')" size="sm">Nouvelle campagne</x-button>
                </x-slot:actions>
            @endif

            @if ($campagnesRecentes->isEmpty())
                <div class="p-5">
                    <x-empty-state title="Aucune campagne créée pour le moment"
                                   description="Lancez une campagne d’évaluation par coupons jetables pour ouvrir la collecte anonyme auprès des classes de l’ITER.">
                        @if ($user->isDirection())
                            <x-slot:action>
                                <x-button :href="route('admin.campagnes.create')" size="sm">Créer une première campagne</x-button>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-border text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-3">Titre</th>
                                <th class="py-2 pr-3">Semestre</th>
                                <th class="py-2 pr-3">Cible</th>
                                <th class="py-2 pr-3">Statut</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($campagnesRecentes as $camp)
                                <tr class="transition-colors hover:bg-surface-subtle">
                                    <td class="py-3 pr-3 font-semibold text-foreground">{{ $camp->titre }}</td>
                                    <td class="py-3 pr-3 font-mono text-xs">{{ $camp->semestre }}</td>
                                    <td class="py-3 pr-3 text-xs">{{ $camp->estEligibleCames() ? 'Permanents (CAMES)' : 'Tous' }}</td>
                                    <td class="py-3 pr-3">
                                        @if ($camp->statut === 'ouverte')
                                            <x-badge variant="success" :dot="true">Ouverte</x-badge>
                                        @elseif ($camp->statut === 'cloturee')
                                            <x-badge variant="neutral" :dot="true">Clôturée</x-badge>
                                        @else
                                            <x-badge variant="warning" :dot="true">Brouillon</x-badge>
                                        @endif
                                    </td>
                                    <td class="py-3 text-right">
                                        <x-button :href="route('admin.campagnes.show', $camp)" variant="outline" size="sm">Ouvrir</x-button>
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
