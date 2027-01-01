@extends('layouts.admin')
@section('title', 'Référentiel ITER')
@section('header', 'Référentiel pédagogique ITER (2026–2027)')
@section('subheader', 'Classes, salles du campus Marcory, maquettes UE / ECUE, corps enseignant et affectations')

@section('content')
    @php
        $tabs = [
            'affectations' => 'Affectations ('.$affectations->count().')',
            'enseignants' => 'Enseignants ('.$enseignants->count().')',
            'maquettes' => 'UE / ECUE ('.$ues->count().')',
            'salles' => 'Salles ('.$salles->count().')',
            'classes' => 'Classes ('.$classes->count().')',
        ];

        $defaultAnneeId = (string) ($anneeCourante?->id ?? $annees->first()?->id ?? '');
        $tcL1Filiere = $filieres->firstWhere('code', 'TC_L1');
        $tcL2Filiere = $filieres->firstWhere('code', 'TC');
        $specialiteFilieres = $filieres->filter(fn ($f): bool => in_array($f->code, \App\Models\Ue::SPECIALITE_CODES, true))->values();
        $ueFilieresL23 = $filieres->filter(fn ($f): bool => $f->code !== 'TC_L1')->values();

        $classeMetaMap = $classes->mapWithKeys(fn ($cl): array => [
            (string) $cl->id => [
                'niveau' => $cl->niveau,
                'filiereCode' => (string) ($cl->filiere?->code ?? ''),
            ],
        ])->all();

        $ecueMetaMap = $ecues->mapWithKeys(fn ($ecue): array => [
            (string) $ecue->id => [
                'niveau' => (string) ($ecue->ue?->niveau ?? ''),
                'semestre' => (string) ($ecue->ue?->semestre ?? ''),
                'filieres' => $ecue->ue ? $ecue->ue->filiereCodes() : [],
            ],
        ])->all();

        $oldAff = $errors->createAffectation->any();
        $oldEns = $errors->createEnseignant->any();
        $oldUe = $errors->createUe->any();
        $oldEcue = $errors->createEcue->any();
        $oldSalle = $errors->createSalle->any();
        $oldClasse = $errors->createClasse->any();

        $managerItems = match ($tab) {
            'enseignants' => $enseignants->map(fn ($ens): array => [
                'id' => (string) $ens->id,
                'group' => $ens->statut,
                'search' => implode(' ', array_filter([
                    $ens->matricule_interne,
                    $ens->nom_affiche_edt,
                    $ens->grade_cames,
                    $ens->cts_cames,
                    $ens->statut,
                ])),
            ])->values()->all(),
            'maquettes' => $ues->map(fn ($ue): array => [
                'id' => (string) $ue->id,
                'group' => $ue->niveau,
                'search' => implode(' ', array_filter([
                    $ue->code,
                    $ue->intitule,
                    $ue->niveau,
                    $ue->semestre,
                    implode(' ', $ue->filiereCodes()),
                    $ue->ecues->pluck('code')->implode(' '),
                    $ue->ecues->pluck('intitule')->implode(' '),
                ])),
            ])->values()->all(),
            'salles' => $salles->map(fn ($salle): array => [
                'id' => (string) $salle->id,
                'group' => 'all',
                'search' => implode(' ', array_filter([
                    $salle->code,
                    $salle->intitule,
                    $salle->batiment_ou_zone,
                ])),
            ])->values()->all(),
            'classes' => $classes->map(fn ($cl): array => [
                'id' => (string) $cl->id,
                'group' => $cl->niveau,
                'search' => implode(' ', array_filter([
                    $cl->code,
                    $cl->intitule,
                    $cl->niveau,
                    $cl->filiere->code,
                    $cl->anneeAcademique?->libelle,
                    $cl->batiment_ou_zone,
                ])),
            ])->values()->all(),
            default => $affectations->map(fn ($aff): array => [
                'id' => (string) $aff->id,
                'group' => $aff->enseignant_id === null ? 'vacant' : 'pourvu',
                'search' => implode(' ', array_filter([
                    $aff->classe->code,
                    $aff->semestre,
                    $aff->ecue->code,
                    $aff->ecue->intitule,
                    $aff->enseignant?->nom_affiche_edt,
                    $aff->salle?->code,
                    $aff->creneau_edt,
                ])),
            ])->values()->all(),
        };

        $initUeNiveau = $oldUe ? (string) old('niveau', 'L3') : 'L3';
        $initUeSemestre = $oldUe ? (string) old('semestre', 'S5') : 'S5';
        $initUeFiliere = $oldUe
            ? (string) old('filiere_id', (string) ($specialiteFilieres->first()?->id ?? $filieres->first()?->id ?? ''))
            : (string) ($specialiteFilieres->first()?->id ?? $filieres->first()?->id ?? '');

        $initClasseNiveau = $oldClasse ? (string) old('niveau', 'L3') : 'L3';
        $initClasseFiliere = $oldClasse
            ? (string) old('filiere_id', (string) ($specialiteFilieres->first()?->id ?? $filieres->first()?->id ?? ''))
            : (string) ($specialiteFilieres->first()?->id ?? $filieres->first()?->id ?? '');
    @endphp

    <div x-data="referentielManager({
            items: @js($managerItems),
            initialEcueUeId: @js($oldEcue ? (string) old('ue_id', '') : ''),
         })"
         class="space-y-5">
        <!-- Navigation segmentée par onglet -->
        <nav aria-label="Sections du référentiel" class="flex flex-wrap gap-2 rounded-2xl border border-border-subtle bg-surface p-2 shadow-[var(--shadow-card)]">
            @foreach ($tabs as $key => $lbl)
                <a href="{{ route('admin.referentiel.index', ['tab' => $key]) }}"
                   class="inline-flex min-h-9.5 items-center rounded-xl px-3.5 py-1.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {{ $tab === $key ? 'bg-primary text-primary-foreground shadow-xs' : 'text-muted-foreground hover:bg-muted hover:text-foreground' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </nav>

        @if ($tab === 'affectations')
            <x-card title="Affectations Classe × ECUE × Enseignant"
                    subtitle="Vue pleine largeur — créez une affectation ou modifiez l’enseignant, la salle et le créneau EDT"
                    :padded="false">
                <x-slot:actions>
                    <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-affectation')">
                        + Nouvelle affectation
                    </x-button>
                </x-slot:actions>

                <div class="flex flex-col gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                            </svg>
                            <input type="search"
                                   x-model="query"
                                   placeholder="Rechercher classe, ECUE, enseignant ou salle…"
                                   aria-label="Rechercher une affectation"
                                   class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>

                        <form method="GET" action="{{ route('admin.referentiel.index') }}" class="flex items-center gap-2">
                            <input type="hidden" name="tab" value="affectations">
                            <select name="filiere_id"
                                    aria-label="Filtrer par filière"
                                    onchange="this.form.submit()"
                                    class="min-h-9.5 rounded-lg border border-border bg-surface px-3 text-xs font-semibold text-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="">Toutes les filières</option>
                                @foreach ($filieres as $fil)
                                    <option value="{{ $fil->id }}" @selected((string) $filiereId === (string) $fil->id)>{{ $fil->code }} — {{ $fil->intitule }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrer par pourvoi">
                        @foreach (['all' => 'Tous', 'vacant' => 'À pourvoir', 'pourvu' => 'Pourvus'] as $gKey => $gLabel)
                            <button type="button"
                                    @click="subFilter = '{{ $gKey }}'"
                                    :aria-pressed="subFilter === '{{ $gKey }}' ? 'true' : 'false'"
                                    :class="subFilter === '{{ $gKey }}' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                    class="min-h-9 cursor-pointer rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                {{ $gLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Classe</th>
                                <th class="px-2 py-2.5">Sem.</th>
                                <th class="px-3 py-2.5">ECUE</th>
                                <th class="px-3 py-2.5">Enseignant</th>
                                <th class="px-3 py-2.5">Salle</th>
                                <th class="px-3 py-2.5">Créneau EDT</th>
                                <th class="px-4 py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($affectations as $aff)
                                <tr x-show="matches('{{ $aff->id }}')"
                                    class="transition-colors {{ $aff->enseignant_id === null ? 'bg-warning-muted/35 hover:bg-warning-muted/60' : 'hover:bg-surface-subtle' }}">
                                    <td class="px-4 py-2.5 font-mono font-bold text-foreground">{{ $aff->classe->code }}</td>
                                    <td class="px-2 py-2.5 font-mono text-muted-foreground">{{ $aff->semestre }}</td>
                                    <td class="px-3 py-2.5">
                                        <span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span>
                                        <span class="font-medium text-foreground">— {{ $aff->ecue->intitule }}</span>
                                        @if ($aff->classe->niveau === 'L2' && $aff->ecue->ue?->isTroncCommunL2())
                                            <x-badge variant="warning" class="ml-1">TC L2</x-badge>
                                        @endif
                                        @if ($aff->ecue->has_tp)
                                            <x-badge variant="info" class="ml-1">TP</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5">
                                        @if ($aff->enseignant)
                                            <span class="font-medium text-foreground">{{ $aff->enseignant->nom_affiche_edt }}</span>
                                        @else
                                            <x-badge variant="warning" :dot="true">Non affecté</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 font-mono text-muted-foreground">{{ $aff->salle?->code ?? '—' }}</td>
                                    <td class="px-3 py-2.5 text-muted-foreground">{{ $aff->creneau_edt ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button type="button"
                                                @click="openEditAffectation(@js([
                                                    'url' => route('admin.referentiel.affectations.update', $aff),
                                                    'code' => $aff->ecue->code,
                                                    'intitule' => $aff->ecue->intitule,
                                                    'classe' => $aff->classe->code.' · '.$aff->semestre,
                                                    'enseignant_id' => $aff->enseignant_id,
                                                    'salle_id' => $aff->salle_id,
                                                    'creneau_edt' => $aff->creneau_edt ?? '',
                                                ]))"
                                                class="cursor-pointer rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs font-semibold text-foreground hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                            Modifier
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-8 text-center">
                    <p class="text-sm font-bold text-foreground">Aucune affectation trouvée</p>
                    <div class="mt-3">
                        <x-button type="button" variant="outline" size="sm" @click="reset()">Réinitialiser la recherche</x-button>
                    </div>
                </div>
            </x-card>

            <!-- Modale de création d'affectation -->
            <x-modal name="create-affectation"
                     title="Créer une affectation pédagogique"
                     max-width="lg"
                     :default-open="$oldAff">
                <form method="POST"
                      action="{{ route('admin.referentiel.affectations.store') }}"
                      x-data="{
                          classeId: @js($oldAff ? (string) old('classe_id', '') : ''),
                          ecueId: @js($oldAff ? (string) old('ecue_id', '') : ''),
                          semestre: @js($oldAff ? (string) old('semestre', 'S5') : 'S5'),
                          classeMeta: @js($classeMetaMap),
                          ecueMeta: @js($ecueMetaMap),
                          ecueCompatible(id) {
                              if (!this.classeId || !this.classeMeta[this.classeId]) return true;
                              const cl = this.classeMeta[this.classeId];
                              const ec = this.ecueMeta[id];
                              if (!ec) return true;
                              if (ec.niveau !== cl.niveau) return false;
                              if (cl.niveau === 'L1') return cl.filiereCode === 'TC_L1';
                              if (cl.niveau === 'L2') return ec.filieres.includes('TC') || ec.filieres.includes(cl.filiereCode);
                              return ec.filieres.includes(cl.filiereCode);
                          },
                          syncClasse() {
                              const cl = this.classeMeta[this.classeId];
                              if (!cl) return;
                              if (cl.niveau === 'L1' && !['S1', 'S2'].includes(this.semestre)) this.semestre = 'S1';
                              if (cl.niveau === 'L2' && !['S3', 'S4'].includes(this.semestre)) this.semestre = 'S3';
                              if (cl.niveau === 'L3' && !['S5', 'S6'].includes(this.semestre)) this.semestre = 'S5';
                              if (this.ecueId && !this.ecueCompatible(this.ecueId)) this.ecueId = '';
                          }
                      }"
                      class="space-y-4 text-xs">
                    @csrf
                    @if ($oldAff)
                        <x-alert variant="danger" title="Veuillez corriger les champs suivants">
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach ($errors->createAffectation->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <p class="rounded-xl border border-border-subtle bg-surface-subtle p-3 text-muted-foreground">
                        Une affectation relie une <strong class="text-foreground">classe</strong> et un <strong class="text-foreground">ECUE compatible</strong> (L1 : TC_L1 · L2 : TC L2 ou sa filière · L3 : uniquement sa filière, sans tronc commun).
                    </p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="new_aff_annee" class="block font-bold text-foreground">Année académique *</label>
                            <select id="new_aff_annee"
                                    name="annee_academique_id"
                                    required
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                @foreach ($annees as $annee)
                                    <option value="{{ $annee->id }}" @selected(($oldAff ? (string) old('annee_academique_id') : $defaultAnneeId) === (string) $annee->id)>
                                        {{ $annee->libelle }}{{ $annee->is_courante ? ' (courante)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="new_aff_semestre" class="block font-bold text-foreground">Semestre *</label>
                            <select id="new_aff_semestre"
                                    name="semestre"
                                    x-model="semestre"
                                    required
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                @foreach (['S1' => 'S1 (L1)', 'S2' => 'S2 (L1)', 'S3' => 'S3 (L2)', 'S4' => 'S4 (L2)', 'S5' => 'S5 (L3)', 'S6' => 'S6 (L3)'] as $semCode => $semLabel)
                                    <option value="{{ $semCode }}">{{ $semLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="new_aff_classe" class="block font-bold text-foreground">Classe *</label>
                        <select id="new_aff_classe"
                                name="classe_id"
                                x-model="classeId"
                                @change="syncClasse()"
                                required
                                class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            <option value="">— Sélectionner une classe —</option>
                            @foreach ($classes as $cl)
                                <option value="{{ $cl->id }}">
                                    {{ $cl->code }} — {{ $cl->intitule }} ({{ $cl->niveau }} · {{ $cl->filiere->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="new_aff_ecue" class="block font-bold text-foreground">ECUE *</label>
                        <select id="new_aff_ecue"
                                name="ecue_id"
                                x-model="ecueId"
                                required
                                class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            <option value="">— Sélectionner un ECUE —</option>
                            @foreach ($ecues as $ecue)
                                @php $ecueFilieresLabel = implode('/', $ecue->ue->filiereCodes()); @endphp
                                <option value="{{ $ecue->id }}"
                                        :disabled="!ecueCompatible('{{ $ecue->id }}')">
                                    [{{ $ecue->ue->niveau }} · {{ $ecue->ue->semestre }} · {{ $ecueFilieresLabel }}] {{ $ecue->code }} — {{ $ecue->intitule }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="new_aff_enseignant" class="block font-bold text-foreground">Enseignant (facultatif)</label>
                        <select id="new_aff_enseignant"
                                name="enseignant_id"
                                class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            <option value="">— À pourvoir ultérieurement —</option>
                            @foreach ($enseignants as $ens)
                                <option value="{{ $ens->id }}" @selected($oldAff && (string) old('enseignant_id') === (string) $ens->id)>
                                    {{ $ens->nom_affiche_edt }} ({{ ucfirst($ens->statut) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="new_aff_salle" class="block font-bold text-foreground">Salle (facultatif)</label>
                            <select id="new_aff_salle"
                                    name="salle_id"
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="">— Non définie —</option>
                                @foreach ($salles as $salle)
                                    <option value="{{ $salle->id }}" @selected($oldAff && (string) old('salle_id') === (string) $salle->id)>
                                        {{ $salle->code }} — {{ $salle->intitule }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="new_aff_creneau" class="block font-bold text-foreground">Créneau EDT (facultatif)</label>
                            <input id="new_aff_creneau"
                                   name="creneau_edt"
                                   type="text"
                                   maxlength="120"
                                   value="{{ $oldAff ? old('creneau_edt') : '' }}"
                                   placeholder="Ex. Mardi 08h00 - 11h00"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-affectation')">Annuler</x-button>
                        <x-button type="submit">Créer l’affectation</x-button>
                    </div>
                </form>
            </x-modal>

            <!-- Modale unique de modification d'affectation -->
            <x-modal name="edit-affectation" title="Modifier l’affectation pédagogique" max-width="lg">
                <form method="POST" :action="editingAffectation.url" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div class="rounded-xl border border-border-subtle bg-surface-subtle p-3 text-xs">
                        <span class="font-mono font-bold text-primary" x-text="editingAffectation.code"></span>
                        <span class="font-semibold text-foreground" x-text="editingAffectation.intitule"></span>
                        <span class="ml-1 text-muted-foreground" x-text="'· ' + editingAffectation.classe"></span>
                    </div>

                    <div>
                        <label for="edit_aff_enseignant" class="block text-xs font-bold text-foreground">Enseignant titulaire / intervenant</label>
                        <select id="edit_aff_enseignant"
                                name="enseignant_id"
                                x-model="editingAffectation.enseignant_id"
                                class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            <option value="">— Non affecté (à pourvoir) —</option>
                            @foreach ($enseignants as $ens)
                                <option value="{{ $ens->id }}">{{ $ens->nom_affiche_edt }} ({{ ucfirst($ens->statut) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="edit_aff_salle" class="block text-xs font-bold text-foreground">Salle attribuée</label>
                            <select id="edit_aff_salle"
                                    name="salle_id"
                                    x-model="editingAffectation.salle_id"
                                    class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="">— Non définie —</option>
                                @foreach ($salles as $salle)
                                    <option value="{{ $salle->id }}">{{ $salle->code }} — {{ $salle->intitule }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="edit_aff_creneau" class="block text-xs font-bold text-foreground">Créneau horaire EDT</label>
                            <input id="edit_aff_creneau"
                                   name="creneau_edt"
                                   type="text"
                                   maxlength="120"
                                   x-model="editingAffectation.creneau_edt"
                                   placeholder="Ex. Mardi 08h00 - 11h00"
                                   class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'edit-affectation')">Annuler</x-button>
                        <x-button type="submit">Enregistrer l’affectation</x-button>
                    </div>
                </form>
            </x-modal>

        @elseif ($tab === 'enseignants')
            <x-card title="Corps enseignant ITER"
                    subtitle="Gestion administrative interne — aucune connexion en ligne enseignant (remise PDF lors d’entretien)"
                    :padded="false">
                <x-slot:actions>
                    <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-enseignant')">
                        + Nouvel enseignant
                    </x-button>
                </x-slot:actions>

                <div class="flex flex-col gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher par matricule, nom, grade ou CTS…"
                               aria-label="Rechercher un enseignant"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrer par statut">
                        @foreach (['all' => 'Tous', 'permanent' => 'Permanents', 'vacataire' => 'Vacataires', 'associe' => 'Associés'] as $sKey => $sLabel)
                            <button type="button"
                                    @click="subFilter = '{{ $sKey }}'"
                                    :aria-pressed="subFilter === '{{ $sKey }}' ? 'true' : 'false'"
                                    :class="subFilter === '{{ $sKey }}' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                    class="min-h-9 cursor-pointer rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                {{ $sLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Matricule</th>
                                <th class="px-3 py-2.5">Nom affiché EDT</th>
                                <th class="px-3 py-2.5">Statut RH</th>
                                <th class="px-3 py-2.5">Grade / CTS CAMES</th>
                                <th class="px-3 py-2.5">Fonction</th>
                                <th class="px-4 py-2.5 text-right">Cours</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($enseignants as $ens)
                                <tr x-show="matches('{{ $ens->id }}')" class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-2.5 font-mono font-semibold text-foreground">{{ $ens->matricule_interne }}</td>
                                    <td class="px-3 py-2.5 font-semibold text-foreground">{{ $ens->nom_affiche_edt }}</td>
                                    <td class="px-3 py-2.5">
                                        <x-badge :variant="$ens->isPermanentCames() ? 'primary' : 'neutral'" :dot="true">{{ ucfirst($ens->statut) }}</x-badge>
                                    </td>
                                    <td class="px-3 py-2.5 font-mono text-muted-foreground">{{ $ens->grade_cames ?? '—' }}{{ $ens->cts_cames ? ' / '.$ens->cts_cames : '' }}</td>
                                    <td class="px-3 py-2.5 text-muted-foreground">{{ $ens->fonction_actuelle ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono font-bold tabular-nums">{{ $ens->affectations_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-8 text-center text-xs text-muted-foreground">
                    Aucun enseignant ne correspond à votre recherche.
                </div>
            </x-card>

            <x-modal name="create-enseignant"
                     title="Enregistrer un enseignant ITER"
                     max-width="lg"
                     :default-open="$oldEns">
                <form method="POST" action="{{ route('admin.referentiel.enseignants.store') }}" class="space-y-4 text-xs">
                    @csrf
                    @if ($oldEns)
                        <x-alert variant="danger" title="Veuillez corriger les champs suivants">
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach ($errors->createEnseignant->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="ens_mat" class="font-bold text-foreground">Matricule interne *</label>
                            <input id="ens_mat"
                                   name="matricule_interne"
                                   value="{{ $oldEns ? old('matricule_interne') : '' }}"
                                   required
                                   maxlength="24"
                                   placeholder="ENS-023"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                        <div>
                            <label for="ens_statut" class="font-bold text-foreground">Statut RH (Ressources Humaines) *</label>
                            <select id="ens_statut"
                                    name="statut"
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="permanent" @selected(($oldEns ? old('statut', 'permanent') : 'permanent') === 'permanent')>Permanent — Titulaire UTT-LOKO (éligible CAMES)</option>
                                <option value="vacataire" @selected($oldEns && old('statut') === 'vacataire')>Vacataire — Intervenant externe (rémunéré à l’heure)</option>
                                <option value="associe" @selected($oldEns && old('statut') === 'associe')>Associé — Enseignant partenaire / détaché</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="ens_civ" class="font-bold text-foreground">Civilité *</label>
                            <select id="ens_civ"
                                    name="civilite"
                                    required
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                @foreach (['M.', 'Mme', 'Dr', 'Pr'] as $civ)
                                    <option value="{{ $civ }}" @selected(($oldEns ? old('civilite', 'M.') : 'M.') === $civ)>{{ $civ }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="ens_nom" class="font-bold text-foreground">Nom *</label>
                            <input id="ens_nom"
                                   name="nom"
                                   value="{{ $oldEns ? old('nom') : '' }}"
                                   required
                                   maxlength="100"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div>
                        <label for="ens_prenoms" class="font-bold text-foreground">Prénoms (facultatif)</label>
                        <input id="ens_prenoms"
                               name="prenoms"
                               value="{{ $oldEns ? old('prenoms') : '' }}"
                               maxlength="120"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    <div class="space-y-2 rounded-xl border border-border-subtle bg-surface-subtle/60 p-3">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="ens_grade" class="font-bold text-foreground">Grade CAMES</label>
                                <select id="ens_grade"
                                        name="grade_cames"
                                        class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface px-3 py-1.5 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                    <option value="">— Aucun / Non concerné —</option>
                                    <option value="Assistant" @selected($oldEns && old('grade_cames') === 'Assistant')>Assistant (début de carrière universitaire)</option>
                                    <option value="MA" @selected($oldEns && old('grade_cames') === 'MA')>MA — Maître-Assistant (CAMES)</option>
                                    <option value="MC" @selected($oldEns && old('grade_cames') === 'MC')>MC — Maître de Conférences (CAMES)</option>
                                    <option value="PT" @selected($oldEns && old('grade_cames') === 'PT')>PT — Professeur Titulaire (CAMES)</option>
                                </select>
                            </div>
                            <div>
                                <label for="ens_cts" class="font-bold text-foreground">CTS CAMES (commission de spécialité)</label>
                                <select id="ens_cts"
                                        name="cts_cames"
                                        class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface px-3 py-1.5 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                    <option value="">— Non renseigné —</option>
                                    <option value="STI" @selected($oldEns && old('cts_cames') === 'STI')>STI — Sciences et Techniques de l’Ingénieur</option>
                                    <option value="MPC" @selected($oldEns && old('cts_cames') === 'MPC')>MPC — Mathématiques, Physique, Chimie</option>
                                    <option value="SEG" @selected($oldEns && old('cts_cames') === 'SEG')>SEG — Sciences Économiques et de Gestion</option>
                                    <option value="LSH" @selected($oldEns && old('cts_cames') === 'LSH')>LSH — Lettres et Sciences Humaines</option>
                                    <option value="SJP" @selected($oldEns && old('cts_cames') === 'SJP')>SJP — Sciences Juridiques et Politiques</option>
                                    <option value="SNV" @selected($oldEns && old('cts_cames') === 'SNV')>SNV — Sciences Naturelles et Agronomie</option>
                                </select>
                            </div>
                        </div>
                        <p class="text-[11px] text-muted-foreground">
                            Renseignez le grade et la commission CTS pour les enseignants permanents constituant un dossier d’évaluation ou d’avancement CAMES.
                        </p>
                    </div>

                    <div>
                        <label for="ens_fonction" class="font-bold text-foreground">Fonction actuelle (facultatif)</label>
                        <input id="ens_fonction"
                               name="fonction_actuelle"
                               value="{{ $oldEns ? old('fonction_actuelle') : '' }}"
                               maxlength="180"
                               placeholder="Ex. Enseignant-chercheur Informatique & Systèmes"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-enseignant')">Annuler</x-button>
                        <x-button type="submit">Enregistrer l’enseignant</x-button>
                    </div>
                </form>
            </x-modal>

        @elseif ($tab === 'maquettes')
            <x-card title="Maquettes pédagogiques UE / ECUE"
                    subtitle="Nomenclature officielle UTT-LOKO et volumes horaires CM / TD / TP"
                    :padded="false">
                <x-slot:actions>
                    <div class="flex flex-wrap gap-2">
                        <x-button type="button" variant="outline" size="sm" @click="$dispatch('open-modal', 'create-ue')">
                            + Nouvelle UE
                        </x-button>
                        <x-button type="button" size="sm" @click="openCreateEcue('')">
                            + Nouvel ECUE
                        </x-button>
                    </div>
                </x-slot:actions>

                <div class="flex flex-col gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher une UE, un ECUE ou un semestre…"
                               aria-label="Rechercher dans les maquettes"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrer par niveau">
                        @foreach (['all' => 'Tous niveaux', 'L1' => 'L1', 'L2' => 'L2', 'L3' => 'L3'] as $nKey => $nLabel)
                            <button type="button"
                                    @click="subFilter = '{{ $nKey }}'"
                                    :aria-pressed="subFilter === '{{ $nKey }}' ? 'true' : 'false'"
                                    :class="subFilter === '{{ $nKey }}' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                    class="min-h-9 cursor-pointer rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                {{ $nLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-3.5 p-4">
                    @foreach ($ues as $ue)
                        <article x-show="matches('{{ $ue->id }}')" class="overflow-hidden rounded-xl border border-border-subtle bg-surface">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle bg-surface-subtle/70 px-4 py-3">
                                <div>
                                    <span class="rounded bg-primary-muted px-1.5 py-0.5 font-mono text-xs font-bold text-primary">{{ $ue->code }}</span>
                                    <span class="ml-1.5 text-sm font-bold text-foreground">{{ $ue->intitule }}</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($ue->credits_cect)
                                        <x-badge variant="neutral">{{ $ue->credits_cect }} CECT</x-badge>
                                    @endif
                                    <x-badge>{{ $ue->niveau }} · {{ $ue->semestre }}</x-badge>
                                    @foreach ($ue->filiereCodes() as $fCode)
                                        @if ($fCode === 'TC_L1')
                                            <x-badge variant="info">TC_L1 · Tronc commun L1</x-badge>
                                        @elseif ($fCode === 'TC')
                                            <x-badge variant="warning">TC · Tronc commun L2</x-badge>
                                        @else
                                            <x-badge variant="info">{{ $fCode }}</x-badge>
                                        @endif
                                    @endforeach
                                    <button type="button"
                                            @click="openCreateEcue('{{ $ue->id }}')"
                                            class="cursor-pointer rounded-lg border border-border bg-surface px-2 py-1 text-[11px] font-semibold text-foreground hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                        + ECUE
                                    </button>
                                </div>
                            </div>
                            <div class="divide-y divide-border-subtle">
                                @forelse ($ue->ecues as $ecue)
                                    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-xs">
                                        <span class="min-w-0">
                                            <code class="font-mono font-bold text-foreground">{{ $ecue->code }}</code>
                                            <span class="ml-1 text-muted-foreground">{{ $ecue->intitule }}</span>
                                        </span>
                                        <div class="flex flex-wrap items-center gap-2 font-mono text-[11px] text-muted-foreground tabular-nums">
                                            <span>CM {{ $ecue->vh_cm }}h · TD {{ $ecue->vh_td }}h · TP {{ $ecue->vh_tp }}h</span>
                                            <span class="font-bold text-foreground">({{ $ecue->volumeHoraireTotal() }}h)</span>
                                            @if ($ecue->has_tp)
                                                <x-badge variant="success">TP actif</x-badge>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-xs text-muted-foreground">
                                        <span>Aucun ECUE rattaché à cette UE pour le moment.</span>
                                        <button type="button"
                                                @click="openCreateEcue('{{ $ue->id }}')"
                                                class="cursor-pointer font-semibold text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                            + Rattacher un premier ECUE
                                        </button>
                                    </div>
                                @endforelse
                            </div>
                        </article>
                    @endforeach

                    <div x-show="visibleCount() === 0" x-cloak class="p-6 text-center text-xs text-muted-foreground">
                        Aucune UE / ECUE ne correspond à votre recherche.
                    </div>
                </div>
            </x-card>

            <!-- Modale de création d'une UE -->
            <x-modal name="create-ue"
                     title="Ajouter une Unité d’Enseignement (UE)"
                     max-width="lg"
                     :default-open="$oldUe">
                <form method="POST"
                      action="{{ route('admin.referentiel.ues.store') }}"
                      x-data="{
                          niveau: @js($initUeNiveau),
                          semestre: @js($initUeSemestre),
                          filiereId: @js($initUeFiliere),
                          tcL1Id: @js((string) ($tcL1Filiere?->id ?? '')),
                          tcL2Id: @js((string) ($tcL2Filiere?->id ?? '')),
                          defaultL23FiliereId: @js((string) ($specialiteFilieres->first()?->id ?? $ueFilieresL23->first()?->id ?? '')),
                          syncNiveau() {
                              if (this.niveau === 'L1') {
                                  if (!['S1', 'S2'].includes(this.semestre)) this.semestre = 'S1';
                                  if (this.tcL1Id) this.filiereId = this.tcL1Id;
                              } else if (this.niveau === 'L2') {
                                  if (!['S3', 'S4'].includes(this.semestre)) this.semestre = 'S3';
                                  if (this.filiereId === this.tcL1Id && this.defaultL23FiliereId) this.filiereId = this.defaultL23FiliereId;
                              } else {
                                  if (!['S5', 'S6'].includes(this.semestre)) this.semestre = 'S5';
                                  if ([this.tcL1Id, this.tcL2Id].includes(String(this.filiereId)) && this.defaultL23FiliereId) {
                                      this.filiereId = this.defaultL23FiliereId;
                                  }
                              }
                          }
                      }"
                      class="space-y-4 text-xs">
                    @csrf
                    @if ($oldUe)
                        <x-alert variant="danger" title="Veuillez corriger les champs suivants">
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach ($errors->createUe->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="ue_code" class="font-bold text-foreground">Code UE *</label>
                            <input id="ue_code"
                                   name="code"
                                   value="{{ $oldUe ? old('code') : '' }}"
                                   required
                                   maxlength="10"
                                   placeholder="STII54"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm uppercase focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="ue_intitule" class="font-bold text-foreground">Intitulé de l’UE *</label>
                            <input id="ue_intitule"
                                   name="intitule"
                                   value="{{ $oldUe ? old('intitule') : '' }}"
                                   required
                                   maxlength="180"
                                   placeholder="Ex. Ingénierie Cloud et DevOps"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="ue_niveau" class="font-bold text-foreground">Niveau *</label>
                            <select id="ue_niveau"
                                    name="niveau"
                                    x-model="niveau"
                                    @change="syncNiveau()"
                                    required
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="L1">L1</option>
                                <option value="L2">L2</option>
                                <option value="L3">L3</option>
                            </select>
                        </div>
                        <div>
                            <label for="ue_semestre" class="font-bold text-foreground">Semestre *</label>
                            <select id="ue_semestre"
                                    name="semestre"
                                    x-model="semestre"
                                    required
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="S1" :disabled="niveau !== 'L1'">S1 (L1)</option>
                                <option value="S2" :disabled="niveau !== 'L1'">S2 (L1)</option>
                                <option value="S3" :disabled="niveau !== 'L2'">S3 (L2)</option>
                                <option value="S4" :disabled="niveau !== 'L2'">S4 (L2)</option>
                                <option value="S5" :disabled="niveau !== 'L3'">S5 (L3)</option>
                                <option value="S6" :disabled="niveau !== 'L3'">S6 (L3)</option>
                            </select>
                        </div>
                        <div>
                            <label for="ue_credits" class="font-bold text-foreground">Crédits CECT</label>
                            <input id="ue_credits"
                                   type="number"
                                   min="1"
                                   max="30"
                                   name="credits_cect"
                                   value="{{ $oldUe ? old('credits_cect') : '' }}"
                                   placeholder="6"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div>
                        <label for="ue_filiere" class="font-bold text-foreground">Filière / Tronc commun *</label>
                        <select id="ue_filiere"
                                name="filiere_id"
                                x-model="filiereId"
                                required
                                class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            @foreach ($filieres as $fil)
                                <option value="{{ $fil->id }}"
                                        :disabled="niveau === 'L1' ? '{{ $fil->code }}' !== 'TC_L1' : (niveau === 'L2' ? '{{ $fil->code }}' === 'TC_L1' : ['TC_L1', 'TC'].includes('{{ $fil->code }}'))">
                                    {{ $fil->code }} — {{ $fil->intitule }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-muted-foreground">
                            L1 : Tronc commun L1 (TC_L1). L2 : Tronc commun L2 (TC) ou filière (I, IMT, EEA). L3 : filières uniquement (I, IMT, EEA — aucun tronc commun en L3).
                        </p>
                    </div>

                    <div x-show="niveau === 'L3'" x-cloak class="rounded-xl border border-border-subtle bg-surface-subtle/70 p-3">
                        <p class="font-bold text-foreground">Autres filières L3 concernées (facultatif)</p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Si ce même code d’UE est également dispensé séparément dans d’autres classes de L3 (hors tronc commun), cochez-les ici :
                        </p>
                        <div class="mt-2 flex flex-wrap gap-3">
                            @foreach ($specialiteFilieres as $specFil)
                                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-foreground">
                                    <input type="checkbox"
                                           name="filieres_l3_ids[]"
                                           value="{{ $specFil->id }}"
                                           @checked($oldUe && in_array((string) $specFil->id, array_map('strval', (array) old('filieres_l3_ids', [])), true))
                                           class="h-4 w-4 rounded border-border accent-primary">
                                    <span>{{ $specFil->code }} — {{ $specFil->intitule }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-ue')">Annuler</x-button>
                        <x-button type="submit">Créer l’UE</x-button>
                    </div>
                </form>
            </x-modal>

            <!-- Modale de création d'un ECUE -->
            <x-modal name="create-ecue"
                     title="Ajouter un Élément Constitutif d’UE (ECUE)"
                     max-width="lg"
                     :default-open="$oldEcue">
                <form method="POST"
                      action="{{ route('admin.referentiel.ecues.store') }}"
                      x-data="{
                          vhCm: @js($oldEcue ? (int) old('vh_cm', 18) : 18),
                          vhTd: @js($oldEcue ? (int) old('vh_td', 8) : 8),
                          vhTp: @js($oldEcue ? (int) old('vh_tp', 0) : 0),
                          hasTp: @js($oldEcue ? (bool) old('has_tp', false) : false),
                          totalHeures() {
                              return (Number(this.vhCm) || 0) + (Number(this.vhTd) || 0) + (Number(this.vhTp) || 0);
                          }
                      }"
                      class="space-y-4 text-xs">
                    @csrf
                    @if ($oldEcue)
                        <x-alert variant="danger" title="Veuillez corriger les champs suivants">
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach ($errors->createEcue->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <div>
                        <label for="ecue_ue_id" class="font-bold text-foreground">UE de rattachement *</label>
                        <select id="ecue_ue_id"
                                name="ue_id"
                                x-model="selectedUeForEcue"
                                required
                                class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            <option value="">— Sélectionner une UE —</option>
                            @foreach ($ues as $ue)
                                <option value="{{ $ue->id }}">{{ $ue->code }} — {{ $ue->intitule }} ({{ $ue->niveau }} · {{ $ue->semestre }} · {{ implode('/', $ue->filiereCodes()) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="ecue_code" class="font-bold text-foreground">Code ECUE *</label>
                            <input id="ecue_code"
                                   name="code"
                                   value="{{ $oldEcue ? old('code') : '' }}"
                                   required
                                   maxlength="12"
                                   placeholder="STII541"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm uppercase focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="ecue_intitule" class="font-bold text-foreground">Intitulé de l’ECUE *</label>
                            <input id="ecue_intitule"
                                   name="intitule"
                                   value="{{ $oldEcue ? old('intitule') : '' }}"
                                   required
                                   maxlength="180"
                                   placeholder="Ex. Conteneurisation et Orchestration"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div>
                            <label for="ecue_vh_cm" class="font-bold text-foreground">Volume CM (h) *</label>
                            <input id="ecue_vh_cm"
                                   type="number"
                                   min="0"
                                   max="300"
                                   name="vh_cm"
                                   x-model.number="vhCm"
                                   required
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                        <div>
                            <label for="ecue_vh_td" class="font-bold text-foreground">Volume TD (h) *</label>
                            <input id="ecue_vh_td"
                                   type="number"
                                   min="0"
                                   max="300"
                                   name="vh_td"
                                   x-model.number="vhTd"
                                   required
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                        <div>
                            <label for="ecue_vh_tp" class="font-bold text-foreground">Volume TP (h) *</label>
                            <input id="ecue_vh_tp"
                                   type="number"
                                   min="0"
                                   max="300"
                                   name="vh_tp"
                                   x-model.number="vhTp"
                                   @input="hasTp = Number(vhTp) > 0"
                                   required
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                        <div>
                            <label for="ecue_credits" class="font-bold text-foreground">Crédits CECT</label>
                            <input id="ecue_credits"
                                   type="number"
                                   min="1"
                                   max="30"
                                   name="credits_cect"
                                   value="{{ $oldEcue ? old('credits_cect') : '' }}"
                                   placeholder="3"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border-subtle bg-surface-subtle p-3">
                        <label class="flex cursor-pointer items-center gap-2 font-semibold text-foreground">
                            <input type="hidden" name="has_tp" value="0">
                            <input type="checkbox"
                                   name="has_tp"
                                   value="1"
                                   x-model="hasTp"
                                   class="h-4 w-4 rounded border-border accent-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            <span>Activer les questions d’évaluation Travaux Pratiques (salles / labos campus)</span>
                        </label>
                        <span class="rounded-lg bg-surface px-2.5 py-1 font-mono text-[11px] font-bold text-foreground tabular-nums"
                              x-text="'Total : ' + totalHeures() + 'h'"></span>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-ecue')">Annuler</x-button>
                        <x-button type="submit">Ajouter l’ECUE</x-button>
                    </div>
                </form>
            </x-modal>

        @elseif ($tab === 'salles')
            <x-card title="Salles du campus Marcory Zone 4C"
                    subtitle="Inventaire des salles de cours, laboratoires et amphithéâtres"
                    :padded="false">
                <x-slot:actions>
                    <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-salle')">
                        + Nouvelle salle
                    </x-button>
                </x-slot:actions>

                <div class="border-b border-border-subtle bg-surface-subtle/60 p-4">
                    <input type="search"
                           x-model="query"
                           placeholder="Rechercher une salle ou un bâtiment…"
                           aria-label="Rechercher une salle"
                           class="min-h-9.5 w-full rounded-lg border border-border bg-surface px-3 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Code</th>
                                <th class="px-3 py-2.5">Intitulé</th>
                                <th class="px-3 py-2.5">Bâtiment / Zone</th>
                                <th class="px-4 py-2.5 text-right">Capacité</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($salles as $salle)
                                <tr x-show="matches('{{ $salle->id }}')" class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-2.5 font-mono font-bold text-primary">{{ $salle->code }}</td>
                                    <td class="px-3 py-2.5 font-medium text-foreground">{{ $salle->intitule }}</td>
                                    <td class="px-3 py-2.5 text-muted-foreground">{{ $salle->batiment_ou_zone ?? 'Campus Marcory Zone 4C' }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono tabular-nums">{{ $salle->capacite ? $salle->capacite.' places' : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-6 text-center text-xs text-muted-foreground">
                    Aucune salle ne correspond à votre recherche.
                </div>
            </x-card>

            <x-modal name="create-salle"
                     title="Ajouter une salle du campus Marcory"
                     max-width="md"
                     :default-open="$oldSalle">
                <form method="POST" action="{{ route('admin.referentiel.salles.store') }}" class="space-y-4 text-xs">
                    @csrf
                    @if ($oldSalle)
                        <x-alert variant="danger" title="Veuillez corriger les champs suivants">
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach ($errors->createSalle->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif
                    <div>
                        <label for="salle_code" class="font-bold text-foreground">Code de la salle *</label>
                        <input id="salle_code"
                               name="code"
                               value="{{ $oldSalle ? old('code') : '' }}"
                               required
                               maxlength="24"
                               placeholder="SALLE B21"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                    <div>
                        <label for="salle_intitule" class="font-bold text-foreground">Intitulé *</label>
                        <input id="salle_intitule"
                               name="intitule"
                               value="{{ $oldSalle ? old('intitule') : '' }}"
                               required
                               maxlength="120"
                               placeholder="Salle de TD Informatique"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label for="salle_zone" class="font-bold text-foreground">Bâtiment / zone</label>
                            <input id="salle_zone"
                                   name="batiment_ou_zone"
                                   value="{{ $oldSalle ? old('batiment_ou_zone', 'Bâtiment B — Marcory Zone 4C') : 'Bâtiment B — Marcory Zone 4C' }}"
                                   maxlength="120"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                        <div>
                            <label for="salle_cap" class="font-bold text-foreground">Capacité</label>
                            <input id="salle_cap"
                                   type="number"
                                   min="1"
                                   max="1000"
                                   name="capacite"
                                   value="{{ $oldSalle ? old('capacite') : '' }}"
                                   placeholder="40"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-salle')">Annuler</x-button>
                        <x-button type="submit">Ajouter la salle</x-button>
                    </div>
                </form>
            </x-modal>

        @else
            <x-card title="Classes / groupes du département ITER"
                    subtitle="Les effectifs attendus sont saisis lors de la création de chaque campagne d’évaluation"
                    :padded="false">
                <x-slot:actions>
                    <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-classe')">
                        + Nouvelle classe
                    </x-button>
                </x-slot:actions>

                <div class="flex flex-col gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher une classe, une filière ou une zone…"
                               aria-label="Rechercher une classe"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrer par niveau">
                        @foreach (['all' => 'Tous niveaux', 'L1' => 'L1', 'L2' => 'L2', 'L3' => 'L3'] as $cKey => $cLabel)
                            <button type="button"
                                    @click="subFilter = '{{ $cKey }}'"
                                    :aria-pressed="subFilter === '{{ $cKey }}' ? 'true' : 'false'"
                                    :class="subFilter === '{{ $cKey }}' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                    class="min-h-9 cursor-pointer rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                {{ $cLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Code</th>
                                <th class="px-3 py-2.5">Intitulé complet</th>
                                <th class="px-3 py-2.5">Niveau</th>
                                <th class="px-3 py-2.5">Filière</th>
                                <th class="px-3 py-2.5">Année</th>
                                <th class="px-4 py-2.5">Campus / Zone</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($classes as $cl)
                                <tr x-show="matches('{{ $cl->id }}')" class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-2.5 font-mono font-bold text-primary">{{ $cl->code }}</td>
                                    <td class="px-3 py-2.5 font-medium text-foreground">{{ $cl->intitule }}</td>
                                    <td class="px-3 py-2.5 font-mono text-muted-foreground">{{ $cl->niveau }}</td>
                                    <td class="px-3 py-2.5"><x-badge variant="info">{{ $cl->filiere->code }}</x-badge></td>
                                    <td class="px-3 py-2.5 font-mono text-muted-foreground">{{ $cl->anneeAcademique?->libelle ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-muted-foreground">{{ $cl->batiment_ou_zone ?? 'Campus Marcory Zone 4C' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-6 text-center text-xs text-muted-foreground">
                    Aucune classe ne correspond à votre recherche.
                </div>
            </x-card>

            <!-- Modale de création d'une classe -->
            <x-modal name="create-classe"
                     title="Ajouter une classe / groupe ITER"
                     max-width="lg"
                     :default-open="$oldClasse">
                <form method="POST"
                      action="{{ route('admin.referentiel.classes.store') }}"
                      x-data="{
                          niveau: @js($initClasseNiveau),
                          filiereId: @js($initClasseFiliere),
                          tcL1Id: @js((string) ($tcL1Filiere?->id ?? '')),
                          defaultSpecialiteId: @js((string) ($specialiteFilieres->first()?->id ?? '')),
                          syncNiveau() {
                              if (this.niveau === 'L1') {
                                  if (this.tcL1Id) this.filiereId = this.tcL1Id;
                              } else {
                                  const specIds = @js($specialiteFilieres->pluck('id')->map(fn ($id): string => (string) $id)->values()->all());
                                  if (!specIds.includes(String(this.filiereId)) && this.defaultSpecialiteId) {
                                      this.filiereId = this.defaultSpecialiteId;
                                  }
                              }
                          }
                      }"
                      class="space-y-4 text-xs">
                    @csrf
                    @if ($oldClasse)
                        <x-alert variant="danger" title="Veuillez corriger les champs suivants">
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach ($errors->createClasse->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="classe_annee" class="font-bold text-foreground">Année académique *</label>
                            <select id="classe_annee"
                                    name="annee_academique_id"
                                    required
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                @foreach ($annees as $annee)
                                    <option value="{{ $annee->id }}" @selected(($oldClasse ? (string) old('annee_academique_id') : $defaultAnneeId) === (string) $annee->id)>
                                        {{ $annee->libelle }}{{ $annee->is_courante ? ' (courante)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="classe_niveau" class="font-bold text-foreground">Niveau *</label>
                            <select id="classe_niveau"
                                    name="niveau"
                                    x-model="niveau"
                                    @change="syncNiveau()"
                                    required
                                    class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="L1">L1 — Tronc commun (TC_L1)</option>
                                <option value="L2">L2 — Filière (I, IMT, EEA) + cours de Tronc commun L2</option>
                                <option value="L3">L3 — Filière uniquement (I, IMT, EEA · sans tronc commun)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="classe_filiere" class="font-bold text-foreground">Filière *</label>
                        <select id="classe_filiere"
                                name="filiere_id"
                                x-model="filiereId"
                                required
                                class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            @foreach ($filieres as $fil)
                                <option value="{{ $fil->id }}"
                                        :disabled="niveau === 'L1' ? '{{ $fil->code }}' !== 'TC_L1' : ['TC_L1', 'TC'].includes('{{ $fil->code }}')">
                                    {{ $fil->code }} — {{ $fil->intitule }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-muted-foreground">
                            En L1, chaque groupe relève obligatoirement de TC_L1. En L2 et L3, sélectionnez I, IMT ou EEA.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="classe_code" class="font-bold text-foreground">Code classe *</label>
                            <input id="classe_code"
                                   name="code"
                                   value="{{ $oldClasse ? old('code') : '' }}"
                                   required
                                   maxlength="20"
                                   placeholder="L1-G4"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm uppercase focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="classe_intitule" class="font-bold text-foreground">Intitulé complet *</label>
                            <input id="classe_intitule"
                                   name="intitule"
                                   value="{{ $oldClasse ? old('intitule') : '' }}"
                                   required
                                   maxlength="150"
                                   placeholder="Ex. Licence 1 ITER — Groupe 4 (Tronc commun)"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div>
                        <label for="classe_zone" class="font-bold text-foreground">Bâtiment / zone</label>
                        <input id="classe_zone"
                               name="batiment_ou_zone"
                               value="{{ $oldClasse ? old('batiment_ou_zone', 'Campus Marcory Zone 4C') : 'Campus Marcory Zone 4C' }}"
                               maxlength="120"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-classe')">Annuler</x-button>
                        <x-button type="submit">Créer la classe</x-button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
@endsection
