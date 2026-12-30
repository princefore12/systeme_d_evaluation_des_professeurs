@extends('layouts.admin')
@section('title', 'Plans d’action PDCA')
@section('header', 'Plans d’action & suivi PDCA (DGQE C.1.4.6.5)')
@section('subheader', 'Suivi interne Direction ITER & Responsable de Filière — relié aux salles du campus Marcory et aux ECUE')

@section('content')
    @php
        $today = now()->toDateString();
    @endphp

    <div x-data="pdcaManager()" class="space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total actions" :value="$kpis['total']" :hint="$kpis['en_retard'].' échéance(s) dépassée(s)'" accent="primary" />
            <x-stat-card label="Planifiées" :value="$kpis['planifie']" hint="En attente de démarrage" accent="secondary" />
            <x-stat-card label="En cours" :value="$kpis['en_cours']" hint="Déploiement actif" accent="gold" />
            <x-stat-card label="Réalisées" :value="$kpis['realise']" hint="Clôturées avec preuve qualité" accent="success" />
        </div>

        <x-card title="Actions correctives"
                subtitle="Reliez chaque constat aux salles Marcory, aux ECUE et aux échéances de suivi"
                :padded="false">
            <x-slot:actions>
                <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-pdca')">Nouvelle action corrective</x-button>
            </x-slot:actions>

            <form method="GET" action="{{ route('admin.pdca.index') }}" class="flex flex-wrap items-end gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 text-xs">
                <div>
                    <label for="f_axe" class="block font-semibold text-muted-foreground">Axe</label>
                    <select id="f_axe" name="axe_concerne" class="mt-1 min-h-9 rounded-lg border border-border bg-surface px-2.5 text-xs">
                        <option value="">Tous les axes</option>
                        @foreach ($axes as $k => $lbl)
                            <option value="{{ $k }}" @selected($filters['axe_concerne'] === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f_statut" class="block font-semibold text-muted-foreground">Statut</label>
                    <select id="f_statut" name="statut" class="mt-1 min-h-9 rounded-lg border border-border bg-surface px-2.5 text-xs">
                        <option value="">Tous les statuts</option>
                        <option value="planifie" @selected($filters['statut'] === 'planifie')>Planifié</option>
                        <option value="en_cours" @selected($filters['statut'] === 'en_cours')>En cours</option>
                        <option value="realise" @selected($filters['statut'] === 'realise')>Réalisé</option>
                    </select>
                </div>
                <div>
                    <label for="f_filiere" class="block font-semibold text-muted-foreground">Filière</label>
                    <select id="f_filiere" name="filiere_id" class="mt-1 min-h-9 rounded-lg border border-border bg-surface px-2.5 text-xs">
                        <option value="">Toutes</option>
                        @foreach ($filieres as $fil)
                            <option value="{{ $fil->id }}" @selected($filters['filiere_id'] === (string) $fil->id)>{{ $fil->code }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="inline-flex min-h-9 cursor-pointer items-center gap-2 rounded-lg border border-border bg-surface px-3 font-semibold text-foreground">
                    <input type="checkbox" name="retard" value="1" @checked($filters['retard']) class="h-4 w-4 rounded border-border text-primary">
                    <span>Échéances dépassées</span>
                </label>
                <div class="flex gap-2">
                    <x-button type="submit" variant="secondary" size="sm">Filtrer</x-button>
                    @if ($filters['statut'] !== '' || $filters['axe_concerne'] !== '' || $filters['filiere_id'] !== '' || $filters['retard'])
                        <x-button :href="route('admin.pdca.index')" variant="ghost" size="sm">Réinitialiser</x-button>
                    @endif
                </div>
            </form>

            @if ($plans->isEmpty())
                <div class="p-6">
                    <x-empty-state title="Aucune action corrective trouvée"
                                   description="Ajoutez une action corrective ou modifiez les filtres sélectionnés.">
                        <x-slot:action>
                            <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-pdca')">Créer une action</x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="divide-y divide-border-subtle">
                    @foreach ($plans as $p)
                        @php
                            $estEnRetard = $p->statut !== 'realise' && $p->echeance !== null && $p->echeance->toDateString() < $today;
                        @endphp
                        <article class="space-y-2.5 p-4 text-xs transition-colors hover:bg-surface-subtle/60 sm:p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-badge variant="info">{{ $axes[$p->axe_concerne] ?? $p->axe_concerne }}</x-badge>
                                    @if ($p->salle)
                                        <x-badge variant="neutral">{{ $p->salle->code }}</x-badge>
                                    @endif
                                    @if ($p->filiere)
                                        <x-badge variant="primary">{{ $p->filiere->code }}</x-badge>
                                    @endif
                                    @if ($p->affectation?->ecue)
                                        <x-badge variant="gold">{{ $p->affectation->ecue->code }}</x-badge>
                                    @endif
                                    @if ($estEnRetard)
                                        <x-badge variant="danger" :dot="true">Échéance dépassée</x-badge>
                                    @endif
                                </div>

                                @if ($p->statut === 'realise')
                                    <x-badge variant="success" :dot="true">Réalisé</x-badge>
                                @elseif ($p->statut === 'en_cours')
                                    <x-badge variant="warning" :dot="true">En cours</x-badge>
                                @else
                                    <x-badge variant="neutral" :dot="true">Planifié</x-badge>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                                <p class="leading-relaxed text-foreground"><strong>Constat :</strong> {{ $p->constat }}</p>
                                <p class="leading-relaxed text-foreground"><strong>Action décidée :</strong> {{ $p->action_decidee }}</p>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1 text-muted-foreground">
                                <p>
                                    Campagne : <strong class="text-foreground">{{ $p->campagne?->titre ?? '—' }}</strong>
                                    · Échéance : <strong class="{{ $estEnRetard ? 'text-danger' : 'text-foreground' }} font-mono">{{ $p->echeance?->format('d/m/Y') ?? '—' }}</strong>
                                    · Responsable : <strong class="text-foreground">{{ $p->responsable?->nom_complet ?? '—' }}</strong>
                                </p>

                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('admin.pdca.update', $p) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="statut"
                                                aria-label="Changer le statut de l’action PDCA"
                                                onchange="this.form.submit()"
                                                class="min-h-8 rounded-lg border border-border bg-surface px-2.5 text-xs font-semibold text-foreground focus:border-primary">
                                            @foreach (['planifie' => 'Planifié', 'en_cours' => 'En cours', 'realise' => 'Réalisé'] as $k => $lbl)
                                                <option value="{{ $k }}" @selected($p->statut === $k)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <button type="button"
                                            @click="openEdit(@js([
                                                'url' => route('admin.pdca.update', $p),
                                                'campagne_id' => $p->campagne_id,
                                                'filiere_id' => $p->filiere_id,
                                                'affectation_id' => $p->affectation_id,
                                                'salle_id' => $p->salle_id,
                                                'axe_concerne' => $p->axe_concerne,
                                                'constat' => $p->constat,
                                                'action_decidee' => $p->action_decidee,
                                                'responsable_user_id' => $p->responsable_user_id,
                                                'echeance' => $p->echeance?->toDateString() ?? '',
                                                'statut' => $p->statut,
                                            ]))"
                                            class="cursor-pointer rounded-lg border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-foreground hover:bg-muted">
                                        Modifier
                                    </button>
                                    <button type="button"
                                            @click="openDelete(@js([
                                                'url' => route('admin.pdca.destroy', $p),
                                                'label' => ($axes[$p->axe_concerne] ?? $p->axe_concerne).' — '.Str::limit($p->constat, 60),
                                            ]))"
                                            class="cursor-pointer rounded-lg border border-danger-border bg-danger-muted/60 px-2.5 py-1 text-xs font-semibold text-danger hover:bg-danger-muted">
                                        Supprimer
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-card>

        <!-- Modale de création -->
        <x-modal name="create-pdca" title="Nouvelle action corrective PDCA" max-width="lg" :default-open="$errors->createPdca->any()">
            <form method="POST" action="{{ route('admin.pdca.store') }}" class="space-y-4 text-xs">
                @csrf
                @if ($errors->createPdca->any())
                    <x-alert variant="danger">{{ $errors->createPdca->first() }}</x-alert>
                @endif
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="c_campagne" class="block font-bold text-foreground">Campagne *</label>
                        <select id="c_campagne" name="campagne_id" required class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            @foreach ($campagnes as $camp)
                                <option value="{{ $camp->id }}" @selected(old('campagne_id') == $camp->id)>{{ $camp->titre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="c_axe" class="block font-bold text-foreground">Axe concerné *</label>
                        <select id="c_axe" name="axe_concerne" required class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            @foreach ($axes as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('axe_concerne') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="c_filiere" class="block font-bold text-foreground">Filière (facultatif)</label>
                        <select id="c_filiere" name="filiere_id" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="">Toutes les filières</option>
                            @foreach ($filieres as $fil)
                                <option value="{{ $fil->id }}" @selected(old('filiere_id') == $fil->id)>{{ $fil->code }} — {{ $fil->intitule }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="c_salle" class="block font-bold text-foreground">Salle Marcory (facultatif)</label>
                        <select id="c_salle" name="salle_id" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="">—</option>
                            @foreach ($salles as $sal)
                                <option value="{{ $sal->id }}" @selected(old('salle_id') == $sal->id)>{{ $sal->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="c_aff" class="block font-bold text-foreground">Enseignement ECUE (facultatif)</label>
                        <select id="c_aff" name="affectation_id" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="">—</option>
                            @foreach ($affectations as $aff)
                                <option value="{{ $aff->id }}" @selected(old('affectation_id') == $aff->id)>{{ $aff->classe->code }} · {{ $aff->ecue->code }} — {{ $aff->ecue->intitule }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="c_resp" class="block font-bold text-foreground">Responsable</label>
                        <select id="c_resp" name="responsable_user_id" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="">Non assigné</option>
                            @foreach ($responsables as $resp)
                                <option value="{{ $resp->id }}" @selected(old('responsable_user_id') == $resp->id)>{{ $resp->nom_complet }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="c_constat" class="block font-bold text-foreground">Constat *</label>
                    <textarea id="c_constat" name="constat" rows="2" required class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2">{{ old('constat') }}</textarea>
                </div>
                <div>
                    <label for="c_action" class="block font-bold text-foreground">Action décidée *</label>
                    <textarea id="c_action" name="action_decidee" rows="2" required class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2">{{ old('action_decidee') }}</textarea>
                </div>
                <div class="max-w-xs">
                    <label for="c_echeance" class="block font-bold text-foreground">Échéance</label>
                    <input id="c_echeance" type="date" name="echeance" value="{{ old('echeance') }}" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-pdca')">Annuler</x-button>
                    <x-button type="submit">Créer l’action</x-button>
                </div>
            </form>
        </x-modal>

        <!-- Modale d'édition complète -->
        <x-modal name="edit-pdca" title="Modifier l’action corrective PDCA" max-width="lg" :default-open="$errors->editPdca->any()">
            <form method="POST" :action="editing.url" class="space-y-4 text-xs">
                @csrf
                @method('PATCH')
                <input type="hidden" name="edit_mode" value="full">
                @if ($errors->editPdca->any())
                    <x-alert variant="danger">{{ $errors->editPdca->first() }}</x-alert>
                @endif
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="e_campagne" class="block font-bold text-foreground">Campagne *</label>
                        <select id="e_campagne" name="campagne_id" x-model="editing.campagne_id" required class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            @foreach ($campagnes as $camp)
                                <option value="{{ $camp->id }}">{{ $camp->titre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="e_axe" class="block font-bold text-foreground">Axe concerné *</label>
                        <select id="e_axe" name="axe_concerne" x-model="editing.axe_concerne" required class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            @foreach ($axes as $k => $lbl)
                                <option value="{{ $k }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="e_filiere" class="block font-bold text-foreground">Filière</label>
                        <select id="e_filiere" name="filiere_id" x-model="editing.filiere_id" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="">Toutes</option>
                            @foreach ($filieres as $fil)
                                <option value="{{ $fil->id }}">{{ $fil->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="e_salle" class="block font-bold text-foreground">Salle Marcory</label>
                        <select id="e_salle" name="salle_id" x-model="editing.salle_id" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="">—</option>
                            @foreach ($salles as $sal)
                                <option value="{{ $sal->id }}">{{ $sal->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="e_aff" class="block font-bold text-foreground">Enseignement ECUE</label>
                        <select id="e_aff" name="affectation_id" x-model="editing.affectation_id" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="">—</option>
                            @foreach ($affectations as $aff)
                                <option value="{{ $aff->id }}">{{ $aff->classe->code }} · {{ $aff->ecue->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="e_resp" class="block font-bold text-foreground">Responsable</label>
                        <select id="e_resp" name="responsable_user_id" x-model="editing.responsable_user_id" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="">Non assigné</option>
                            @foreach ($responsables as $resp)
                                <option value="{{ $resp->id }}">{{ $resp->nom_complet }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="e_constat" class="block font-bold text-foreground">Constat *</label>
                    <textarea id="e_constat" name="constat" x-model="editing.constat" rows="2" required class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2"></textarea>
                </div>
                <div>
                    <label for="e_action" class="block font-bold text-foreground">Action décidée *</label>
                    <textarea id="e_action" name="action_decidee" x-model="editing.action_decidee" rows="2" required class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2"></textarea>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="e_echeance" class="block font-bold text-foreground">Échéance</label>
                        <input id="e_echeance" type="date" name="echeance" x-model="editing.echeance" class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono">
                    </div>
                    <div>
                        <label for="e_statut" class="block font-bold text-foreground">Statut *</label>
                        <select id="e_statut" name="statut" x-model="editing.statut" required class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface-subtle px-3">
                            <option value="planifie">Planifié</option>
                            <option value="en_cours">En cours</option>
                            <option value="realise">Réalisé</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'edit-pdca')">Annuler</x-button>
                    <x-button type="submit">Enregistrer les modifications</x-button>
                </div>
            </form>
        </x-modal>

        <!-- Modale de confirmation de suppression -->
        <x-modal name="delete-pdca" title="Supprimer l’action corrective PDCA" max-width="md">
            <p class="text-sm text-foreground">
                Voulez-vous vraiment supprimer cette action corrective ?
            </p>
            <p class="mt-2 rounded-lg border border-border-subtle bg-surface-subtle px-3 py-2 text-xs text-muted-foreground" x-text="deleting.label"></p>
            <x-slot:footer>
                <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'delete-pdca')">Annuler</x-button>
                <form method="POST" :action="deleting.url">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger">Oui, supprimer</x-button>
                </form>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection
