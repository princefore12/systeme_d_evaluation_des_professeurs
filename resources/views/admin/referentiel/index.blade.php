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
                    $ue->filiere->code,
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
    @endphp

    <div x-data="referentielManager({ items: @js($managerItems) })" class="space-y-5">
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
                    subtitle="Vue pleine largeur — modifiez l’enseignant, la salle ou le créneau EDT en un clic"
                    :padded="false">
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
                     :default-open="$errors->hasAny(['matricule_interne', 'civilite', 'nom', 'prenoms', 'statut', 'grade_cames', 'cts_cames', 'fonction_actuelle'])">
                <form method="POST" action="{{ route('admin.referentiel.enseignants.store') }}" class="space-y-4 text-xs">
                    @csrf
                    @if ($errors->hasAny(['matricule_interne', 'civilite', 'nom', 'prenoms', 'statut', 'grade_cames', 'cts_cames', 'fonction_actuelle']))
                        <x-alert variant="danger" title="Veuillez corriger les champs suivants">
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach (['matricule_interne', 'civilite', 'nom', 'prenoms', 'statut', 'grade_cames', 'cts_cames', 'fonction_actuelle'] as $field)
                                    @foreach ($errors->get($field) as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="ens_mat" class="font-bold text-foreground">Matricule interne *</label>
                            <input id="ens_mat" name="matricule_interne" value="{{ old('matricule_interne') }}" required placeholder="ENS-023"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm">
                        </div>
                        <div>
                            <label for="ens_statut" class="font-bold text-foreground">Statut RH *</label>
                            <select id="ens_statut" name="statut" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
                                <option value="permanent" @selected(old('statut') === 'permanent')>Permanent (éligible CAMES)</option>
                                <option value="vacataire" @selected(old('statut') === 'vacataire')>Vacataire</option>
                                <option value="associe" @selected(old('statut') === 'associe')>Associé</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="ens_civ" class="font-bold text-foreground">Civilité *</label>
                            <input id="ens_civ" name="civilite" value="{{ old('civilite', 'M.') }}" required
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="ens_nom" class="font-bold text-foreground">Nom *</label>
                            <input id="ens_nom" name="nom" value="{{ old('nom') }}" required
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="ens_prenoms" class="font-bold text-foreground">Prénoms (facultatif)</label>
                        <input id="ens_prenoms" name="prenoms" value="{{ old('prenoms') }}"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="ens_grade" class="font-bold text-foreground">Grade CAMES</label>
                            <input id="ens_grade" name="grade_cames" value="{{ old('grade_cames') }}" placeholder="MA / MC / PT"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="ens_cts" class="font-bold text-foreground">CTS CAMES</label>
                            <input id="ens_cts" name="cts_cames" value="{{ old('cts_cames') }}" placeholder="STI / MPC"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="ens_fonction" class="font-bold text-foreground">Fonction actuelle (facultatif)</label>
                        <input id="ens_fonction" name="fonction_actuelle" value="{{ old('fonction_actuelle') }}"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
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
                                <div class="flex items-center gap-1.5">
                                    <x-badge>{{ $ue->niveau }} · {{ $ue->semestre }}</x-badge>
                                    <x-badge variant="info">{{ $ue->filiere->code }}</x-badge>
                                </div>
                            </div>
                            <div class="divide-y divide-border-subtle">
                                @foreach ($ue->ecues as $ecue)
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
                                @endforeach
                            </div>
                        </article>
                    @endforeach

                    <div x-show="visibleCount() === 0" x-cloak class="p-6 text-center text-xs text-muted-foreground">
                        Aucune UE / ECUE ne correspond à votre recherche.
                    </div>
                </div>
            </x-card>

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
                     :default-open="$errors->hasAny(['code', 'intitule', 'batiment_ou_zone', 'capacite'])">
                <form method="POST" action="{{ route('admin.referentiel.salles.store') }}" class="space-y-4 text-xs">
                    @csrf
                    @if ($errors->hasAny(['code', 'intitule', 'batiment_ou_zone', 'capacite']))
                        <x-alert variant="danger" title="Veuillez corriger les champs suivants">
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach (['code', 'intitule', 'batiment_ou_zone', 'capacite'] as $field)
                                    @foreach ($errors->get($field) as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif
                    <div>
                        <label for="salle_code" class="font-bold text-foreground">Code de la salle *</label>
                        <input id="salle_code" name="code" value="{{ old('code') }}" required placeholder="SALLE B21"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm">
                    </div>
                    <div>
                        <label for="salle_intitule" class="font-bold text-foreground">Intitulé *</label>
                        <input id="salle_intitule" name="intitule" value="{{ old('intitule') }}" required placeholder="Salle de TD Informatique"
                               class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label for="salle_zone" class="font-bold text-foreground">Bâtiment / zone</label>
                            <input id="salle_zone" name="batiment_ou_zone" value="{{ old('batiment_ou_zone', 'Bâtiment B — Marcory Zone 4C') }}"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 text-sm">
                        </div>
                        <div>
                            <label for="salle_cap" class="font-bold text-foreground">Capacité</label>
                            <input id="salle_cap" type="number" min="1" max="1000" name="capacite" value="{{ old('capacite') }}" placeholder="40"
                                   class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-1.5 font-mono text-sm">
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
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Code</th>
                                <th class="px-3 py-2.5">Intitulé complet</th>
                                <th class="px-3 py-2.5">Niveau</th>
                                <th class="px-4 py-2.5">Filière</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($classes as $cl)
                                <tr class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-2.5 font-mono font-bold text-primary">{{ $cl->code }}</td>
                                    <td class="px-3 py-2.5 font-medium text-foreground">{{ $cl->intitule }}</td>
                                    <td class="px-3 py-2.5 font-mono text-muted-foreground">{{ $cl->niveau }}</td>
                                    <td class="px-4 py-2.5"><x-badge variant="info">{{ $cl->filiere->code }}</x-badge></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif
    </div>
@endsection
