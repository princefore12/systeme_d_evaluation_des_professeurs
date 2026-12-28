@extends('layouts.admin')
@section('title', 'Résultats — '.$campagne->titre)
@section('header', 'Résultats croisés — '.$campagne->titre)
@section('subheader', 'Retours anonymes étudiants (k-anonymat N ≥ '.$campagne->seuil_k_anonymat.') & fiches de séquence')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @if ($voletB)
                <x-button :href="route('admin.resultats.semestriel', [$campagne, 'filiere_id' => $filiereId])" variant="outline" size="sm">Volet B (Org. &amp; Infra.)</x-button>
            @endif
            <x-button :href="route('admin.resultats.export-ciaq', [$campagne, 'filiere_id' => $filiereId])" variant="secondary" size="sm">Export PDF CIAQ</x-button>
            <x-button :href="route('admin.resultats.export-excel', [$campagne, 'filiere_id' => $filiereId])" variant="outline" size="sm">Export Excel (.xlsx)</x-button>
        </div>

        @if (auth()->user()->filiere_id === null)
            <form method="GET" class="flex items-center gap-2 text-xs">
                <select name="filiere_id" onchange="this.form.submit()" class="rounded-md border border-border bg-surface px-2.5 py-1.5">
                    <option value="">Toutes les filières ITER</option>
                    @foreach ($filieres as $fil)
                        <option value="{{ $fil->id }}" @selected((string) $filiereId === (string) $fil->id)>{{ $fil->code }} — {{ $fil->intitule }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <x-card title="Vue croisée par enseignement (ECUE)">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border bg-muted uppercase text-muted-foreground">
                    <tr>
                        <th class="px-2 py-2">Classe</th>
                        <th class="px-2 py-2">ECUE</th>
                        <th class="px-2 py-2">Enseignant</th>
                        <th class="px-2 py-2">Participation (N/E)</th>
                        <th class="px-2 py-2">Moy. /4</th>
                        <th class="px-2 py-2">Fiche séquence</th>
                        <th class="px-2 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($rows as $row)
                        @php
                            $aff = $row['affectation'];
                            $st = $row['stats'];
                            $fs = $aff->ficheSequence;
                        @endphp
                        <tr>
                            <td class="px-2 py-2 font-mono font-semibold">{{ $aff->classe->code }}</td>
                            <td class="px-2 py-2"><span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span> {{ $aff->ecue->intitule }}</td>
                            <td class="px-2 py-2">{{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</td>
                            <td class="px-2 py-2 font-mono">
                                {{ $st['n_repondants'] }} / {{ $st['effectif_attendu'] }} ({{ $st['taux_participation'] }} %)
                                @if ($st['alerte_participation']) <x-badge variant="warning">&lt; 35 %</x-badge> @endif
                            </td>
                            <td class="px-2 py-2">
                                @if ($st['masque_k_anonymat'])
                                    <x-badge variant="warning">Masqué (k={{ $st['seuil_k'] }})</x-badge>
                                @else
                                    <strong class="font-mono">{{ $st['moyenne_globale'] !== null ? number_format($st['moyenne_globale'], 2, ',', ' ') : '—' }}</strong>
                                @endif
                            </td>
                            <td class="px-2 py-2">
                                <x-badge :variant="($fs && $fs->statut_depot === 'deposee_a_temps') ? 'success' : 'neutral'">
                                    {{ $fs?->statutLabel() ?? 'Non déposée' }}
                                </x-badge>
                            </td>
                            <td class="px-2 py-2 text-right">
                                <div class="flex justify-end gap-1.5">
                                    <x-button :href="route('admin.resultats.affectation', [$campagne, $aff])" variant="outline" size="sm">Détail</x-button>
                                    @if (auth()->user()->canEvaluateForCames($aff))
                                        <x-button :href="route('admin.syntheses.edit', [$campagne, $aff])" size="sm">CAMES</x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
