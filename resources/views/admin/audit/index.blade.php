@extends('layouts.admin')
@section('title', 'Journal Audit (Art. 41)')
@section('header', 'Journal d’audit administratif (Art. 41 Loi n° 2013-450)')
@section('subheader', 'Actions back-office uniquement — aucune requête anonyme /evaluer/* n’est journalisée')

@section('content')
    <x-card title="Événements enregistrés">
        <form method="GET" class="mb-4 flex gap-2">
            <input name="action" value="{{ $actionFilter }}" placeholder="Filtrer par action (ex. import_scolarite)"
                   class="w-full max-w-xs rounded-md border border-border px-3 py-1.5 text-sm">
            <x-button type="submit" variant="secondary" size="sm">Filtrer</x-button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border bg-muted uppercase text-muted-foreground">
                    <tr>
                        <th class="px-2 py-2">Date</th>
                        <th class="px-2 py-2">Utilisateur</th>
                        <th class="px-2 py-2">Action</th>
                        <th class="px-2 py-2">Cible</th>
                        <th class="px-2 py-2">Détails</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($logs as $log)
                        <tr>
                            <td class="px-2 py-2 font-mono whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-2 py-2">{{ $log->user?->username ?? 'Système' }}</td>
                            <td class="px-2 py-2 font-mono font-bold text-primary">{{ $log->action }}</td>
                            <td class="px-2 py-2 font-mono">{{ $log->cible_type ? class_basename($log->cible_type).' #'.$log->cible_id : '—' }}</td>
                            <td class="px-2 py-2 font-mono text-[11px] text-muted-foreground">{{ $log->details_json ? json_encode($log->details_json, JSON_UNESCAPED_UNICODE) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </x-card>
@endsection
