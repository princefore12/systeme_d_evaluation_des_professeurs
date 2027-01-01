@extends('layouts.admin')
@section('title', 'Nouvelle campagne')
@section('header', 'Créer une campagne d’évaluation')
@section('subheader', 'Assistant synchronisé : sélectionnez les enseignements par semestre/cible puis renseignez les effectifs attendus')

@section('content')
    @php
        $initialSelected = array_map('strval', (array) old('affectation_ids', []));
        $initialEffectifs = [];
        foreach ($classes as $cl) {
            $initialEffectifs[(string) $cl->id] = (int) old('effectifs.'.$cl->id, 0);
        }

        $wizardItems = $affectations->map(fn ($aff): array => [
            'id' => (string) $aff->id,
            'classeId' => (string) $aff->classe_id,
            'classeCode' => $aff->classe->code,
            'semestre' => $aff->semestre,
            'isPermanent' => $aff->enseignant?->isPermanentCames() ?? false,
            'search' => implode(' ', array_filter([
                $aff->classe->code,
                $aff->semestre,
                $aff->ecue->code,
                $aff->ecue->ue?->code,
                $aff->ecue->intitule,
                $aff->enseignant?->nom_affiche_edt,
            ])),
        ])->values()->all();
    @endphp

    <div class="mb-4">
        <a href="{{ route('admin.campagnes.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring rounded">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/></svg>
            <span>Retour à la liste des campagnes</span>
        </a>
    </div>

    <form method="POST"
          action="{{ route('admin.campagnes.store') }}"
          data-campagne-wizard
          x-data="campagneWizard({
              initialSemestre: @js(old('semestre', 'S5')),
              initialCible: @js(old('cible_enseignants', 'permanents_uniquement')),
              initialSelected: @js($initialSelected),
              initialEffectifs: @js($initialEffectifs),
              items: @js($wizardItems),
          })"
          class="space-y-6">
        @csrf

        <!-- Étape 1 : Paramètres généraux -->
        <x-card title="1. Cadre et paramètres de la campagne" subtitle="Définissez le semestre et le périmètre enseignant pour filtrer automatiquement la maquette">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label for="titre" class="block text-xs font-bold text-foreground">Titre de la campagne *</label>
                    <input id="titre"
                           name="titre"
                           value="{{ old('titre') }}"
                           required
                           placeholder="Ex. Évaluation des Enseignements S5 — Permanents CAMES"
                           class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                </div>
                <div>
                    <label for="annee_academique_id" class="block text-xs font-bold text-foreground">Année académique *</label>
                    <select id="annee_academique_id"
                            name="annee_academique_id"
                            class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        @foreach ($annees as $an)
                            <option value="{{ $an->id }}" @selected(old('annee_academique_id', $an->is_courante ? $an->id : null) == $an->id)>{{ $an->libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="semestre" class="block text-xs font-bold text-foreground">Semestre *</label>
                    <select id="semestre"
                            name="semestre"
                            x-model="semestre"
                            class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        @foreach (['S1', 'S2', 'S3', 'S4', 'S5', 'S6'] as $s)
                            <option value="{{ $s }}" @selected(old('semestre', 'S5') === $s)>Semestre {{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cible_enseignants" class="block text-xs font-bold text-foreground">Cible enseignants *</label>
                    <select id="cible_enseignants"
                            name="cible_enseignants"
                            x-model="cible"
                            class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        <option value="permanents_uniquement" @selected(old('cible_enseignants', 'permanents_uniquement') === 'permanents_uniquement')>Enseignants permanents uniquement (éligibles CAMES)</option>
                        <option value="tous" @selected(old('cible_enseignants') === 'tous')>Ensemble des enseignants du département</option>
                    </select>
                </div>
                <div>
                    <label for="date_fin" class="block text-xs font-bold text-foreground">Date de fin (clôture automatique — facultatif)</label>
                    <input id="date_fin"
                           type="date"
                           name="date_fin"
                           min="{{ now()->toDateString() }}"
                           value="{{ old('date_fin') }}"
                           class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 font-mono text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    <p class="mt-1 text-[11px] text-muted-foreground">Clôture automatique à 23h59 à cette date (laisser vide pour une clôture manuelle).</p>
                </div>
                <div class="flex items-end md:col-span-2">
                    <label class="flex min-h-10 w-full cursor-pointer items-center gap-2.5 rounded-lg border border-accent-gold-border bg-accent-gold-muted/60 px-3 text-xs font-semibold text-foreground">
                        <input type="hidden" name="inclure_volet_semestriel" value="0">
                        <input type="checkbox"
                               name="inclure_volet_semestriel"
                               value="1"
                               @checked(old() ? old('inclure_volet_semestriel') === '1' : true)
                               class="h-4 w-4 rounded border-border text-primary focus-visible:ring-ring">
                        <span>Activer le Volet B (Organisation &amp; Infrastructures)</span>
                    </label>
                </div>
            </div>

            <details class="mt-4 overflow-hidden rounded-xl border border-border-subtle bg-surface-subtle/60">
                <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-2.5 text-xs font-bold text-foreground hover:bg-muted/60 [&::-webkit-details-marker]:hidden">
                    <span>Seuils statistiques &amp; échantillonnage CAMES avancés</span>
                    <span class="text-[11px] font-normal text-muted-foreground">Valeurs réglementaires par défaut</span>
                </summary>
                <div class="grid grid-cols-1 gap-4 border-t border-border-subtle p-4 sm:grid-cols-3">
                    <div>
                        <label for="seuil_k_anonymat" class="block text-xs font-semibold text-foreground">Seuil k-anonymat (min. répondants)</label>
                        <input id="seuil_k_anonymat" type="number" min="3" max="20" name="seuil_k_anonymat" value="{{ old('seuil_k_anonymat', 5) }}"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface px-3 py-1.5 font-mono text-sm">
                    </div>
                    <div>
                        <label for="seuil_alerte_participation_pct" class="block text-xs font-semibold text-foreground">Alerte participation (&lt; %)</label>
                        <input id="seuil_alerte_participation_pct" type="number" min="10" max="90" name="seuil_alerte_participation_pct" value="{{ old('seuil_alerte_participation_pct', 35) }}"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface px-3 py-1.5 font-mono text-sm">
                    </div>
                    <div>
                        <label for="plafond_echantillon_cames" class="block text-xs font-semibold text-foreground">Plafond échantillon CAMES (N ≤ 50)</label>
                        <input id="plafond_echantillon_cames" type="number" min="10" max="50" name="plafond_echantillon_cames" value="{{ old('plafond_echantillon_cames', 50) }}"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface px-3 py-1.5 font-mono text-sm">
                    </div>
                </div>
            </details>
        </x-card>

        <!-- Étape 2 : Sélection assistée des ECUE -->
        <x-card title="2. Sélection assistée des enseignements (ECUE)"
                subtitle="La liste se synchronise automatiquement sur le semestre et la cible choisis ci-dessus"
                :padded="false">
            <x-slot:actions>
                <span class="inline-flex items-center rounded-full border border-primary-border bg-primary-muted px-3 py-1 font-mono text-xs font-bold text-primary tabular-nums">
                    <span x-text="selectedIds.length">0</span> sélectionné(s)
                </span>
            </x-slot:actions>

            <div class="space-y-3 border-b border-border-subtle bg-surface-subtle/60 p-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Filtrer par code ECUE, intitulé, enseignant ou classe…"
                               aria-label="Filtrer les enseignements"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    <select x-model="classeFilter"
                            aria-label="Filtrer par classe"
                            class="min-h-9.5 rounded-lg border border-border bg-surface px-3 text-xs font-semibold text-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        <option value="all">Toutes les classes</option>
                        @foreach ($classes as $cl)
                            <option value="{{ $cl->id }}">{{ $cl->code }}</option>
                        @endforeach
                    </select>

                    <label class="inline-flex min-h-9.5 cursor-pointer items-center gap-2 rounded-lg border border-border bg-surface px-3 text-xs font-semibold text-foreground">
                        <input type="checkbox" x-model="strictSync" class="h-4 w-4 rounded border-border text-primary">
                        <span>Synchroniser semestre &amp; cible</span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($classes as $cl)
                            <button type="button"
                                    @click="toggleClasse('{{ $cl->id }}')"
                                    x-show="classeVisibleItems('{{ $cl->id }}').length > 0"
                                    :class="isClasseActive('{{ $cl->id }}') ? 'border-primary bg-primary-muted text-primary' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                    class="inline-flex min-h-8 cursor-pointer items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                <span>{{ $cl->code }}</span>
                                <span class="font-mono text-[10px] tabular-nums" x-text="selectedCountForClasse('{{ $cl->id }}') + '/' + classeVisibleItems('{{ $cl->id }}').length"></span>
                            </button>
                        @endforeach
                    </div>

                    <div class="flex gap-2">
                        <button type="button"
                                @click="selectVisible()"
                                class="cursor-pointer rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs font-semibold text-foreground hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            Tout cocher (<span x-text="visibleItems().length"></span>)
                        </button>
                        <button type="button"
                                @click="unselectVisible()"
                                class="cursor-pointer rounded-lg border border-border-subtle bg-surface px-2.5 py-1.5 text-xs font-semibold text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            Tout décocher
                        </button>
                    </div>
                </div>

                <div x-show="outsideFilterCount() > 0"
                     x-cloak
                     class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-warning-border bg-warning-muted px-3 py-2 text-xs text-warning">
                    <span>
                        <strong x-text="outsideFilterCount()"></strong> enseignement(s) sélectionné(s) ne correspondent plus au semestre/cible actif.
                    </span>
                    <button type="button"
                            @click="pruneOutsideFilter()"
                            class="cursor-pointer font-bold underline underline-offset-2 hover:text-foreground">
                        Retirer les cours hors filtre
                    </button>
                </div>
            </div>

            <div class="max-h-96 overflow-y-auto">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 z-10 border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                        <tr>
                            <th class="w-10 px-3 py-2.5"><span class="sr-only">Sélection</span></th>
                            <th class="px-2 py-2.5">Classe</th>
                            <th class="px-2 py-2.5">Sem.</th>
                            <th class="px-2 py-2.5">ECUE</th>
                            <th class="px-2 py-2.5">Enseignant</th>
                            <th class="px-3 py-2.5">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($affectations as $aff)
                            <tr x-show="matches('{{ $aff->id }}')"
                                :class="selectedIds.includes('{{ $aff->id }}') ? 'bg-primary-muted/35' : 'hover:bg-surface-subtle'"
                                class="transition-colors">
                                <td class="px-3 py-2">
                                    <input type="checkbox"
                                           name="affectation_ids[]"
                                           value="{{ $aff->id }}"
                                           x-model="selectedIds"
                                           aria-label="Sélectionner {{ $aff->ecue->code }} ({{ $aff->classe->code }})"
                                           class="h-4 w-4 rounded border-border text-primary focus-visible:ring-ring">
                                </td>
                                <td class="px-2 py-2 font-mono font-bold text-foreground">{{ $aff->classe->code }}</td>
                                <td class="px-2 py-2 font-mono text-muted-foreground">{{ $aff->semestre }}</td>
                                <td class="px-2 py-2">
                                    <span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span>
                                    <span class="font-medium text-foreground">{{ $aff->ecue->intitule }}</span>
                                    @if ($aff->classe->niveau === 'L2' && $aff->ecue->ue?->isTroncCommunL2())
                                        <x-badge variant="warning" class="ml-1">TC L2</x-badge>
                                    @endif
                                    @if ($aff->ecue->requiertBlocTp())
                                        <x-badge variant="info" class="ml-1">TP</x-badge>
                                    @endif
                                </td>
                                <td class="px-2 py-2 text-foreground">{{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</td>
                                <td class="px-3 py-2">
                                    @if ($aff->enseignant?->isPermanentCames())
                                        <x-badge variant="primary">Permanent CAMES</x-badge>
                                    @elseif ($aff->enseignant)
                                        <x-badge variant="neutral">{{ ucfirst($aff->enseignant->statut) }}</x-badge>
                                    @else
                                        <x-badge variant="warning">À pourvoir</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div x-show="visibleItems().length === 0" x-cloak class="p-8 text-center">
                    <p class="text-sm font-bold text-foreground">Aucun enseignement visible pour ce filtre</p>
                    <p class="mt-1 text-xs text-muted-foreground">Désactivez « Synchroniser semestre &amp; cible » ou modifiez la recherche.</p>
                </div>
            </div>
        </x-card>

        <!-- Étape 3 : Effectifs attendus par classe -->
        <x-card title="3. Effectifs attendus par classe"
                subtitle="Les classes contenant au moins un enseignement coché sont mises en évidence automatiquement (effectif requis ≥ 1)">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($classes as $cl)
                    <div :class="isClasseActive('{{ $cl->id }}')
                            ? 'border-primary bg-primary-muted/35 ring-1 ring-primary/20 shadow-2xs'
                            : 'border-border-subtle bg-surface-subtle/70 opacity-75'"
                         class="rounded-xl border p-3.5 transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <label for="eff_{{ $cl->id }}" class="block text-xs font-extrabold text-foreground">
                                {{ $cl->code }}
                                <span class="block font-normal text-muted-foreground">{{ $cl->filiere->code }} · {{ $cl->niveau }}</span>
                            </label>
                            <span x-show="isClasseActive('{{ $cl->id }}')"
                                  x-cloak
                                  class="inline-flex items-center rounded-full border border-primary-border bg-surface px-2 py-0.5 text-[10px] font-bold text-primary tabular-nums">
                                Requis · <span class="ml-0.5" x-text="selectedCountForClasse('{{ $cl->id }}')"></span> cours
                            </span>
                        </div>
                        <input id="eff_{{ $cl->id }}"
                               type="number"
                               min="0"
                               max="1000"
                               name="effectifs[{{ $cl->id }}]"
                               x-model.number="effectifs['{{ $cl->id }}']"
                               class="mt-2.5 min-h-9.5 w-full rounded-lg border border-border bg-surface px-3 py-1.5 font-mono text-sm font-semibold text-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                @endforeach
            </div>
        </x-card>

        <!-- Barre de validation récapitulative -->
        <div class="flex flex-col gap-3 rounded-2xl border border-border bg-surface p-4 shadow-[var(--shadow-card)] sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="text-xs text-muted-foreground">
                <strong class="font-mono text-sm text-foreground tabular-nums" x-text="selectedIds.length">0</strong> enseignement(s) ·
                <strong class="font-mono text-sm text-foreground tabular-nums" x-text="activeClassesCount()">0</strong> classe(s) ·
                <strong class="font-mono text-sm text-primary tabular-nums" x-text="totalExpectedStudents()">0</strong> étudiant(s) attendus
            </div>
            <div class="flex flex-wrap justify-end gap-2.5">
                <x-button :href="route('admin.campagnes.index')" variant="outline">Annuler</x-button>
                <x-button type="submit" size="lg">Créer la campagne en brouillon</x-button>
            </div>
        </div>
    </form>
@endsection
