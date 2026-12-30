@extends('layouts.admin')
@section('title', 'Résultats — '.$campagne->titre)
@section('header', 'Résultats croisés — '.$campagne->titre)
@section('subheader', 'Synthèse anonyme des retours étudiants (seuil k-anonymat N ≥ '.$campagne->seuil_k_anonymat.') et fiches de séquence')

@section('content')
    @php
        $rowItems = collect($rows)->map(function (array $row): array {
            $aff = $row['affectation'];
            $st = $row['stats'];

            return [
                'id' => $aff->id,
                'masked' => (bool) $st['masque_k_anonymat'],
                'alerte' => (bool) $st['alerte_participation'],
                'search' => implode(' ', array_filter([
                    $aff->classe->code,
                    $aff->ecue->code,
                    $aff->ecue->intitule,
                    $aff->enseignant?->nom_affiche_edt,
                ])),
            ];
        })->values()->all();
    @endphp

    <div x-data="resultatsListFilter({ items: @js($rowItems) })" class="space-y-6">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('admin.campagnes.show', $campagne) }}"
               class="inline-flex items-center gap-1.5 rounded text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/></svg>
                <span>Retour à la campagne</span>
            </a>
        </div>

        <!-- Bandeau d'autorité de la campagne -->
        <section class="bg-authority-panel anim-enter rounded-2xl border border-white/10 p-5 text-white shadow-[var(--shadow-card)] sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($campagne->statut === 'ouverte')
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-success-border/40 bg-success/25 px-2.5 py-0.5 text-xs font-semibold text-success-muted">
                                <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                Campagne ouverte
                            </span>
                        @elseif ($campagne->statut === 'cloturee')
                            <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-white">Clôturée</span>
                        @else
                            <span class="inline-flex items-center rounded-full border border-accent-gold-bright/40 bg-accent-gold/25 px-2.5 py-0.5 text-xs font-semibold text-accent-gold-border">Brouillon</span>
                        @endif
                        <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-white">
                            {{ $campagne->anneeAcademique->libelle }} · {{ $campagne->semestre }}
                        </span>
                        <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-white">
                            k-anonymat N ≥ {{ $campagne->seuil_k_anonymat }}
                        </span>
                        <span class="inline-flex items-center rounded-full border border-accent-gold-bright/35 bg-accent-gold/20 px-2.5 py-0.5 text-xs font-semibold text-accent-gold-border">
                            Alerte participation &lt; {{ $campagne->seuil_alerte_participation_pct }} %
                        </span>
                    </div>
                    <p class="text-xs text-sidebar-muted">
                        Les moyennes et commentaires ne sont affichés que pour les enseignements ayant atteint au moins {{ $campagne->seuil_k_anonymat }} répondants anonymes.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($voletB)
                        <a href="{{ route('admin.resultats.semestriel', [$campagne, 'filiere_id' => $filiereId]) }}"
                           class="inline-flex min-h-9 items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                            Volet B (Org. &amp; Infra.)
                        </a>
                    @endif
                    <x-button :href="route('admin.resultats.export-ciaq', [$campagne, 'filiere_id' => $filiereId])" variant="gold" size="sm">Rapport consolidé PDF</x-button>
                    <a href="{{ route('admin.resultats.export-excel', [$campagne, 'filiere_id' => $filiereId]) }}"
                       class="inline-flex min-h-9 items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                        Export Excel (.xlsx)
                    </a>
                </div>
            </div>
        </section>

        <!-- 4 cartes KPI consolidées -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Enseignements suivis" :value="$kpis['total_cours']" hint="Périmètre sélectionné" accent="primary" />
            <x-stat-card label="Résultats publiés" :value="$kpis['cours_publies']" :hint="'Seuil atteint (N ≥ '.$campagne->seuil_k_anonymat.')'" accent="success" />
            <x-stat-card label="Protégés k-anonymat" :value="$kpis['cours_masques_k']" :hint="$kpis['alertes_participation'].' alerte(s) participation'" accent="gold" />
            <x-stat-card label="Fiches de séquence déposées" :value="$kpis['fiches_deposees'].' / '.$kpis['total_cours']" hint="Contrôle administratif croisé" accent="info" />
        </div>

        <!-- Cockpit analytique par rubrique + synthèse Volet B -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <x-card title="Satisfaction par grande rubrique pédagogique"
                    subtitle="Agrégation des seuls enseignements publiés (anti-différenciation k-anonymat)"
                    :badge="$rubriquesStats['cours_retenus'].' cours retenu(s)'"
                    class="lg:col-span-2">
                @if ($chartRubriquesConfig)
                    <div class="relative h-72 w-full">
                        <canvas data-dashboard-chart="rubriques"
                                data-chart-config='@json($chartRubriquesConfig)'
                                aria-label="Graphique de satisfaction positive par grande rubrique pédagogique"></canvas>
                    </div>
                @else
                    <x-empty-state title="Agrégation en attente du seuil k-anonymat"
                                   :description="'Aucun enseignement du périmètre sélectionné n’a encore atteint '.$campagne->seuil_k_anonymat.' répondants anonymes.'"/>
                @endif
            </x-card>

            <x-card title="Volet B — Cadre & Infrastructures" subtitle="Organisation pédagogique et salles Marcory" accent="gold">
                @if (! $voletB)
                    <p class="text-sm text-muted-foreground">Le Volet B semestriel n’est pas activé sur cette campagne.</p>
                @elseif ($voletB['masque_k_anonymat'])
                    <x-alert variant="warning" title="Protection k-anonymat active">
                        {{ $voletB['n_repondants'] }} bulletin(s) recueilli(s) sur {{ $voletB['seuil_k'] }} requis avant publication des moyennes.
                    </x-alert>
                @else
                    <dl class="divide-y divide-border-subtle text-sm">
                        <div class="flex items-center justify-between py-3 first:pt-0">
                            <dt class="text-muted-foreground">Bulletins recueillis</dt>
                            <dd class="font-display text-lg font-extrabold text-foreground tabular-nums">{{ $voletB['n_repondants'] }} <span class="font-sans text-xs font-medium text-muted-foreground">/ {{ $voletB['effectif_attendu'] }}</span></dd>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <dt class="text-muted-foreground">Participation globale</dt>
                            <dd class="font-display text-lg font-extrabold {{ $voletB['alerte_participation'] ? 'text-warning' : 'text-success' }} tabular-nums">{{ $voletB['taux_participation'] }} %</dd>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <dt class="text-muted-foreground">Moyenne transversale</dt>
                            <dd class="font-display text-lg font-extrabold text-primary tabular-nums">{{ $voletB['moyenne_globale'] !== null ? number_format($voletB['moyenne_globale'], 2, ',', ' ').' / 4' : '—' }}</dd>
                        </div>
                    </dl>
                    <div class="mt-4 flex flex-col gap-2">
                        <x-button :href="route('admin.resultats.semestriel', [$campagne, 'filiere_id' => $filiereId])" variant="outline" size="sm" class="w-full">Analyser le Volet B</x-button>
                        <x-button :href="route('admin.pdca.index')" variant="ghost" size="sm" class="w-full">Ouvrir les plans d’action PDCA</x-button>
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Tableau croisé par enseignement -->
        <x-card title="Vue croisée par enseignement (ECUE)"
                subtitle="Cliquez sur « Analyser » pour consulter la répartition des 4 niveaux CAMES et les commentaires anonymes"
                :padded="false">
            <div class="flex flex-col gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher par ECUE, intitulé, classe ou enseignant…"
                               aria-label="Rechercher un enseignement"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    @if (auth()->user()->filiere_id === null)
                        <form method="GET" action="{{ route('admin.resultats.index', $campagne) }}">
                            <select name="filiere_id"
                                    aria-label="Filtrer par filière"
                                    onchange="this.form.submit()"
                                    class="min-h-9.5 rounded-lg border border-border bg-surface px-3 text-xs font-semibold text-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="">Toutes les filières ITER</option>
                                @foreach ($filieres as $fil)
                                    <option value="{{ $fil->id }}" @selected((string) $filiereId === (string) $fil->id)>{{ $fil->code }} — {{ $fil->intitule }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>

                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrer par disponibilité des résultats">
                    @foreach (['all' => 'Tous', 'publies' => 'Publiés (N ≥ k)', 'masques' => 'Masqués k-anonymat', 'alerte' => 'Participation faible'] as $mKey => $mLabel)
                        <button type="button"
                                @click="mode = '{{ $mKey }}'"
                                :aria-pressed="mode === '{{ $mKey }}' ? 'true' : 'false'"
                                :class="mode === '{{ $mKey }}' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                class="min-h-9 cursor-pointer rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            {{ $mLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2.5">Classe</th>
                            <th class="px-3 py-2.5">ECUE</th>
                            <th class="px-3 py-2.5">Enseignant</th>
                            <th class="min-w-44 px-3 py-2.5">Participation (N / E)</th>
                            <th class="px-3 py-2.5">Moyenne /4</th>
                            <th class="px-3 py-2.5">Fiche séquence</th>
                            <th class="px-4 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($rows as $row)
                            @php
                                $aff = $row['affectation'];
                                $st = $row['stats'];
                                $fs = $aff->ficheSequence;
                                $ratio = $st['effectif_attendu'] > 0 ? number_format(min(1, $st['n_repondants'] / $st['effectif_attendu']), 4, '.', '') : '0';
                            @endphp
                            <tr x-show="matches({{ $aff->id }})" class="transition-colors hover:bg-surface-subtle">
                                <td class="px-4 py-3 font-mono font-bold text-foreground">{{ $aff->classe->code }}</td>
                                <td class="px-3 py-3">
                                    <span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span>
                                    <span class="font-medium text-foreground">{{ $aff->ecue->intitule }}</span>
                                </td>
                                <td class="px-3 py-3 text-foreground">{{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</td>
                                <td class="px-3 py-3">
                                    <div class="mb-1 flex items-center justify-between gap-2 font-mono text-[11px] tabular-nums">
                                        <span class="font-semibold text-foreground">{{ $st['n_repondants'] }} / {{ $st['effectif_attendu'] }}</span>
                                        <span class="{{ $st['alerte_participation'] ? 'font-bold text-warning' : 'text-muted-foreground' }}">{{ $st['taux_participation'] }} %</span>
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                        <div class="progress-fill-gpu h-full w-full rounded-full {{ $st['alerte_participation'] ? 'bg-accent-gold-bright' : 'bg-success' }}"
                                             style="transform: scaleX({{ $ratio }});"></div>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    @if ($st['masque_k_anonymat'])
                                        <x-badge variant="warning" :dot="true">Masqué (k={{ $st['seuil_k'] }})</x-badge>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-primary-border bg-primary-muted px-2 py-0.5 font-mono text-xs font-extrabold text-primary tabular-nums">
                                            {{ $st['moyenne_globale'] !== null ? number_format($st['moyenne_globale'], 2, ',', ' ').' / 4' : '—' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    @if ($fs && $fs->statut_depot === 'deposee_a_temps')
                                        <x-badge variant="success" :dot="true">À temps</x-badge>
                                    @elseif ($fs && $fs->statut_depot === 'deposee_retard')
                                        <x-badge variant="warning" :dot="true">En retard</x-badge>
                                    @else
                                        <x-badge variant="neutral" :dot="true">Non déposée</x-badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <x-button :href="route('admin.resultats.affectation', [$campagne, $aff])" variant="outline" size="sm">Analyser</x-button>
                                        @if (auth()->user()->canEvaluateForCames($aff))
                                            <x-button :href="route('admin.syntheses.edit', [$campagne, $aff])" size="sm">Synthèse CAMES</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-8 text-center">
                <p class="text-sm font-bold text-foreground">Aucun enseignement ne correspond à votre filtre</p>
                <div class="mt-3">
                    <x-button type="button" variant="outline" size="sm" @click="reset()">Réinitialiser les filtres</x-button>
                </div>
            </div>
        </x-card>
    </div>
@endsection
