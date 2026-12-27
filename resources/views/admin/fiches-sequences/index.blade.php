@extends('layouts.admin')
@section('title', 'Fiches de séquence')
@section('header', 'Contrôle des fiches de séquence')
@section('subheader', 'Double regard sur l’enseignement (cadrage M. CAMARA) — pointage administratif sans login enseignant')

@section('content')
    <x-card title="Suivi des fiches déposées en fin de cours">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border bg-muted uppercase text-muted-foreground">
                    <tr>
                        <th class="px-2 py-2">Classe</th>
                        <th class="px-2 py-2">ECUE</th>
                        <th class="px-2 py-2">Enseignant</th>
                        <th class="px-2 py-2">Dépôt</th>
                        <th class="px-2 py-2">Complétude</th>
                        <th class="px-2 py-2">Heures (réal./prév.)</th>
                        <th class="px-2 py-2">Notions</th>
                        <th class="px-2 py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($affectations as $aff)
                        @php $fs = $aff->ficheSequence; @endphp
                        <tr>
                            <td class="px-2 py-2 font-mono font-semibold">{{ $aff->classe->code }}</td>
                            <td class="px-2 py-2"><span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span> {{ $aff->ecue->intitule }}</td>
                            <td class="px-2 py-2">{{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</td>
                            <td class="px-2 py-2">
                                @if ($fs && $fs->statut_depot === 'deposee_a_temps')
                                    <x-badge variant="success">À temps</x-badge>
                                @elseif ($fs && $fs->statut_depot === 'deposee_retard')
                                    <x-badge variant="warning">En retard</x-badge>
                                @else
                                    <x-badge variant="danger">Non déposée</x-badge>
                                @endif
                            </td>
                            <td class="px-2 py-2">{{ $fs?->qualite_remplissage ?? '—' }}</td>
                            <td class="px-2 py-2 font-mono">{{ $fs ? $fs->vh_realise_total.'h / '.$fs->vh_prevu_total.'h' : '— / '.$aff->ecue->volumeHoraireTotal().'h' }}</td>
                            <td class="px-2 py-2">{{ $fs?->couverture_notions ?? '—' }}</td>
                            <td class="px-2 py-2 text-right">
                                <x-button :href="route('admin.fiches-sequences.edit', $aff)" variant="outline" size="sm">Contrôler</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
