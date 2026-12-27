@extends('layouts.admin')
@section('title', 'Imports CSV / Excel')
@section('header', 'Imports Scolarité CSV / Excel (Q8)')
@section('subheader', '4 gabarits transactionnels null-safe — zéro import de liste nominative d’étudiants')

@section('content')
    @if (session('import_report'))
        @php $rep = session('import_report'); @endphp
        <x-card title="Rapport du dernier import ({{ $rep['type'] }})" class="mb-5">
            <div class="flex flex-wrap gap-3 text-xs">
                <x-badge variant="success">Créées : {{ $rep['created'] }}</x-badge>
                <x-badge variant="info">Mises à jour : {{ $rep['updated'] }}</x-badge>
                <x-badge variant="warning">Avertissements : {{ count($rep['warnings']) }}</x-badge>
                <x-badge variant="danger">Erreurs : {{ count($rep['errors']) }}</x-badge>
            </div>
            @if (! empty($rep['warnings']))
                <ul class="mt-3 list-disc space-y-0.5 pl-5 text-xs text-warning">
                    @foreach (array_slice($rep['warnings'], 0, 15) as $w)
                        <li>{{ $w }}</li>
                    @endforeach
                </ul>
            @endif
            @if (! empty($rep['errors']))
                <ul class="mt-3 list-disc space-y-0.5 pl-5 text-xs text-destructive">
                    @foreach (array_slice($rep['errors'], 0, 15) as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        @foreach ($types as $type => $label)
            <x-card :title="$label">
                <x-slot:actions>
                    <x-button :href="route('admin.imports.template', $type)" variant="outline" size="sm">Modèle .xlsx</x-button>
                </x-slot:actions>

                <p class="text-xs text-muted-foreground">
                    Colonnes attendues :
                    <span class="font-mono text-[11px] text-foreground">{{ implode(', ', $headersMap[$type]) }}</span>
                </p>

                <form method="POST" action="{{ route('admin.imports.store', $type) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                    @csrf
                    <input type="file" name="fichier" accept=".csv,.txt,.xlsx" required
                           class="block w-full rounded-md border border-border bg-background px-3 py-2 text-xs text-foreground file:mr-3 file:rounded file:border-0 file:bg-secondary file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white">
                    <x-button type="submit" size="sm">Importer ce fichier</x-button>
                </form>
            </x-card>
        @endforeach
    </div>
@endsection
