@extends('layouts.admin')
@section('title', 'Volet B — Organisation & Infrastructures')
@section('header', 'Volet B — Organisation & Infrastructures (Marcory)')
@section('subheader', $campagne->titre.' · N = '.$agg['n_repondants'].' / '.$agg['effectif_attendu'])

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.resultats.index', $campagne) }}" class="text-xs font-semibold text-primary underline underline-offset-2">&larr; Retour aux résultats</a>
    </div>

    @if ($agg['masque_k_anonymat'])
        <x-alert variant="warning">Résultats masqués (k-anonymat : N = {{ $agg['n_repondants'] }} &lt; {{ $agg['seuil_k'] }}).</x-alert>
    @else
        <x-card title="Indicateurs transversaux semestriels (Axes 3 &amp; 4)">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-muted uppercase text-muted-foreground">
                        <tr>
                            <th class="px-2 py-2">Code</th>
                            <th class="px-2 py-2">Critère</th>
                            <th class="px-2 py-2 text-center">n1</th>
                            <th class="px-2 py-2 text-center">n2</th>
                            <th class="px-2 py-2 text-center">n3</th>
                            <th class="px-2 py-2 text-center">n4</th>
                            <th class="px-2 py-2 text-center">Sat. %</th>
                            <th class="px-2 py-2 text-center">Moy. /4</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($agg['questions'] as $q)
                            <tr>
                                <td class="px-2 py-2 font-mono font-semibold">{{ $q['code'] }}</td>
                                <td class="px-2 py-2">{{ $q['libelle'] }}</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['n1'] }}</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['n2'] }}</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['n3'] }}</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['n4'] }}</td>
                                <td class="px-2 py-2 text-center font-mono font-bold">{{ $q['satisfaction_pct'] }} %</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['moyenne'] !== null ? number_format($q['moyenne'], 2, ',', ' ') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
@endsection
