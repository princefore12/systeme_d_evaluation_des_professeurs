@extends('layouts.admin')
@section('title', 'Synthèses CAMES')
@section('header', 'Fiches Synthèses CAMES (CCI 2024–2028)')
@section('subheader', '25 lignes réglementaires (hors CAMES-04) · 5 garde-fous Note 139.2025 · Remise en entretien humain (Q18)')

@section('content')
    <x-card title="Synthèses en cours et archivées">
        @if ($syntheses->isEmpty())
            <p class="text-sm text-muted-foreground">Aucune synthèse CAMES créée. Ouvrez les résultats d’une campagne et cliquez sur « CAMES » sur un cours éligible.</p>
        @else
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border bg-muted uppercase text-muted-foreground">
                    <tr>
                        <th class="px-2 py-2">ECUE / Classe</th>
                        <th class="px-2 py-2">Titulaire</th>
                        <th class="px-2 py-2">Échantillon</th>
                        <th class="px-2 py-2">Statut</th>
                        <th class="px-2 py-2">Empreinte SHA-256</th>
                        <th class="px-2 py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($syntheses as $s)
                        <tr>
                            <td class="px-2 py-2"><span class="font-mono font-bold text-primary">{{ $s->affectation->ecue->code }}</span> ({{ $s->affectation->classe->code }})</td>
                            <td class="px-2 py-2">{{ $s->affectation->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</td>
                            <td class="px-2 py-2 font-mono">N = {{ $s->effectif_echantillon_retenu }}</td>
                            <td class="px-2 py-2">
                                <x-badge :variant="$s->statut === 'brouillon' ? 'warning' : 'success'">{{ $s->statut }}</x-badge>
                            </td>
                            <td class="px-2 py-2 font-mono text-[10px]">{{ $s->pdf_sha256 ? substr($s->pdf_sha256, 0, 16).'…' : '—' }}</td>
                            <td class="px-2 py-2 text-right">
                                <x-button :href="route('admin.syntheses.edit', [$s->campagne_id, $s->affectation_id])" variant="outline" size="sm">Ouvrir</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-card>
@endsection
