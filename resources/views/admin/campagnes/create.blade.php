@extends('layouts.admin')
@section('title', 'Nouvelle campagne')
@section('header', 'Créer une campagne d’évaluation')
@section('subheader', 'Sélectionnez les affectations (ECUE) et saisissez manuellement les effectifs attendus par classe')

@section('content')
    <form method="POST" action="{{ route('admin.campagnes.store') }}" class="space-y-5">
        @csrf
        <x-card title="1. Paramètres généraux">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label for="titre" class="block text-xs font-semibold">Titre de la campagne *</label>
                    <input id="titre" name="titre" value="{{ old('titre') }}" required placeholder="Ex. Évaluation S5 — Enseignants Permanents CAMES"
                           class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="annee_academique_id" class="block text-xs font-semibold">Année académique *</label>
                    <select id="annee_academique_id" name="annee_academique_id" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">
                        @foreach ($annees as $an)
                            <option value="{{ $an->id }}" @selected(old('annee_academique_id', $an->is_courante ? $an->id : null) == $an->id)>{{ $an->libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="semestre" class="block text-xs font-semibold">Semestre *</label>
                    <select id="semestre" name="semestre" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">
                        @foreach (['S1', 'S2', 'S3', 'S4', 'S5', 'S6'] as $s)
                            <option value="{{ $s }}" @selected(old('semestre', 'S5') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cible_enseignants" class="block text-xs font-semibold">Cible enseignants *</label>
                    <select id="cible_enseignants" name="cible_enseignants" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">
                        <option value="permanents_uniquement" @selected(old('cible_enseignants', 'permanents_uniquement') === 'permanents_uniquement')>Permanents uniquement (CAMES — Q27)</option>
                        <option value="tous" @selected(old('cible_enseignants') === 'tous')>Tous les enseignants (Q7)</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" name="inclure_volet_semestriel" value="1" @checked(old('inclure_volet_semestriel', '1')) class="h-4 w-4 rounded border-border text-primary">
                        Activer Volet B (Organisation &amp; Infrastructures)
                    </label>
                </div>
            </div>
        </x-card>

        <x-card title="2. Effectifs attendus par classe (dénominateur E et coupons PDF/QR)">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ($classes as $cl)
                    <div class="rounded-md border border-border-subtle p-3">
                        <label for="eff_{{ $cl->id }}" class="block text-xs font-bold text-foreground">{{ $cl->code }} <span class="font-normal text-muted-foreground">({{ $cl->filiere->code }})</span></label>
                        <input id="eff_{{ $cl->id }}" type="number" min="0" max="1000" name="effectifs[{{ $cl->id }}]" value="{{ old('effectifs.'.$cl->id, 0) }}"
                               class="mt-1 w-full rounded border border-border px-2.5 py-1.5 text-sm font-mono">
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card title="3. Sélection des enseignements (ECUE)">
            <div class="max-h-96 overflow-y-auto rounded border border-border-subtle">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 bg-muted text-muted-foreground uppercase">
                        <tr>
                            <th class="px-2 py-2 w-8"></th>
                            <th class="px-2 py-2">Classe</th>
                            <th class="px-2 py-2">Sem.</th>
                            <th class="px-2 py-2">ECUE</th>
                            <th class="px-2 py-2">Enseignant</th>
                            <th class="px-2 py-2">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($affectations as $aff)
                            <tr>
                                <td class="px-2 py-1.5">
                                    <input type="checkbox" name="affectation_ids[]" value="{{ $aff->id }}"
                                           @checked(in_array($aff->id, old('affectation_ids', [])))
                                           class="h-4 w-4 rounded border-border text-primary">
                                </td>
                                <td class="px-2 py-1.5 font-mono font-semibold">{{ $aff->classe->code }}</td>
                                <td class="px-2 py-1.5">{{ $aff->semestre }}</td>
                                <td class="px-2 py-1.5"><span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span> {{ $aff->ecue->intitule }}</td>
                                <td class="px-2 py-1.5">{{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</td>
                                <td class="px-2 py-1.5">{{ $aff->enseignant?->statut ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="flex justify-end gap-3">
            <x-button :href="route('admin.campagnes.index')" variant="outline">Annuler</x-button>
            <x-button type="submit">Créer la campagne (brouillon)</x-button>
        </div>
    </form>
@endsection
