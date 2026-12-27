@extends('layouts.admin')
@section('title', 'Contrôle '.$affectation->ecue->code)
@section('header', 'Contrôler la fiche de séquence — '.$affectation->ecue->code)
@section('subheader', $affectation->ecue->intitule.' · '.$affectation->classe->code.' · '.($affectation->enseignant?->nom_affiche_edt ?? 'Non affecté'))

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.fiches-sequences.index') }}" class="text-xs font-semibold text-primary underline underline-offset-2">&larr; Retour à la liste</a>
    </div>

    <x-card title="Grille de contrôle administratif (Direction ITER / RF)">
        <form method="POST" action="{{ route('admin.fiches-sequences.update', $affectation) }}" enctype="multipart/form-data" class="space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="statut_depot" class="block text-xs font-semibold">Statut de dépôt *</label>
                    <select id="statut_depot" name="statut_depot" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">
                        @foreach (['non_deposee' => 'Non déposée', 'deposee_retard' => 'Déposée en retard', 'deposee_a_temps' => 'Déposée à temps'] as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('statut_depot', $fiche?->statut_depot ?? 'non_deposee') === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date_depot" class="block text-xs font-semibold">Date de dépôt</label>
                    <input id="date_depot" type="date" name="date_depot" value="{{ old('date_depot', $fiche?->date_depot?->toDateString()) }}"
                           class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="qualite_remplissage" class="block text-xs font-semibold">Complétude des champs</label>
                    <select id="qualite_remplissage" name="qualite_remplissage" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">
                        <option value="">— Non évaluée —</option>
                        @foreach (['incomplet' => 'Incomplet', 'partiel' => 'Partiel', 'complet' => 'Complet'] as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('qualite_remplissage', $fiche?->qualite_remplissage) === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="vh_prevu_total" class="block text-xs font-semibold">Volume horaire prévu (h) *</label>
                    <input id="vh_prevu_total" type="number" min="0" name="vh_prevu_total" value="{{ old('vh_prevu_total', $fiche?->vh_prevu_total ?? $vhPrevuDefaut) }}" required
                           class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label for="vh_realise_total" class="block text-xs font-semibold">Volume horaire réalisé (h) *</label>
                    <input id="vh_realise_total" type="number" min="0" name="vh_realise_total" value="{{ old('vh_realise_total', $fiche?->vh_realise_total ?? 0) }}" required
                           class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label for="couverture_notions" class="block text-xs font-semibold">Couverture des notions</label>
                    <select id="couverture_notions" name="couverture_notions" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">
                        <option value="">— Non évaluée —</option>
                        @foreach (['non' => 'Non couverte', 'partielle' => 'Partielle', 'complete' => 'Complète'] as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('couverture_notions', $fiche?->couverture_notions) === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="observations_direction" class="block text-xs font-semibold">Observations de la Direction ITER / RF</label>
                <textarea id="observations_direction" name="observations_direction" rows="3" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm">{{ old('observations_direction', $fiche?->observations_direction) }}</textarea>
            </div>

            <div>
                <label for="scan_fiche" class="block text-xs font-semibold">Scan PDF / Image (facultatif, max 5 Mo)</label>
                <input id="scan_fiche" type="file" name="scan_fiche" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-xs">
            </div>

            <div class="flex justify-end gap-2">
                <x-button :href="route('admin.fiches-sequences.index')" variant="outline">Annuler</x-button>
                <x-button type="submit">Enregistrer le contrôle</x-button>
            </div>
        </form>
    </x-card>
@endsection
