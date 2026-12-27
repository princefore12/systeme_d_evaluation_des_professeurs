@extends('layouts.admin')
@section('title', 'Désignations CAMES 139.2025')
@section('header', 'Lettres de désignation des évaluateurs')
@section('subheader', 'Exigence Note CAMES 139.2025 : date de signature strictement antérieure à la Fiche Synthèse')

@section('content')
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <x-card title="Lettres enregistrées" class="lg:col-span-2">
            @if ($designations->isEmpty())
                <p class="text-sm text-muted-foreground">Aucune lettre de désignation enregistrée.</p>
            @else
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-muted uppercase text-muted-foreground">
                        <tr>
                            <th class="px-2 py-2">Référence</th>
                            <th class="px-2 py-2">Évaluateur désigné</th>
                            <th class="px-2 py-2">Date signature</th>
                            <th class="px-2 py-2">Autorité</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($designations as $d)
                            <tr>
                                <td class="px-2 py-2 font-mono font-bold text-primary">{{ $d->reference_lettre }}</td>
                                <td class="px-2 py-2">{{ $d->user->nom_complet }}</td>
                                <td class="px-2 py-2 font-mono">{{ $d->date_signature_lettre->format('d/m/Y') }}</td>
                                <td class="px-2 py-2">{{ $d->autorite_signataire }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-card>

        <x-card title="Enregistrer une lettre">
            <form method="POST" action="{{ route('admin.designations.store') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="font-semibold">Évaluateur désigné *</label>
                    <select name="user_id" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                        @foreach ($evaluateurs as $ev)
                            <option value="{{ $ev->id }}">{{ $ev->nom_complet }} ({{ $ev->roleLabel() }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Année académique *</label>
                    <select name="annee_academique_id" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                        @foreach ($annees as $an)
                            <option value="{{ $an->id }}">{{ $an->libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Référence officielle *</label>
                    <input name="reference_lettre" value="{{ old('reference_lettre') }}" required placeholder="UTT-ITER/DIR/2026/014" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                </div>
                <div>
                    <label class="font-semibold">Date de signature *</label>
                    <input type="date" name="date_signature_lettre" value="{{ old('date_signature_lettre') }}" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                </div>
                <div>
                    <label class="font-semibold">Autorité signataire *</label>
                    <input name="autorite_signataire" value="{{ old('autorite_signataire', 'M. GNENESSIO ROBERT — Directeur ITER') }}" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                </div>
                <div>
                    <label class="font-semibold">Scan signé (PDF / image)</label>
                    <input type="file" name="fichier_lettre" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-xs">
                </div>
                <x-button type="submit" size="sm" class="w-full">Enregistrer</x-button>
            </form>
        </x-card>
    </div>
@endsection
