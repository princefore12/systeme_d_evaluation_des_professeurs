@extends('layouts.admin')
@section('title', 'Journal Audit (Art. 41)')
@section('header', 'Journal d’audit administratif (Art. 41 Loi n° 2013-450)')
@section('subheader', 'Traçabilité exclusive du back-office — aucune évaluation anonyme n’est enregistrée ici')

@section('content')
    <div class="space-y-6">
        <div class="bg-authority-panel anim-enter flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-white/10 p-5 text-white shadow-[var(--shadow-card)] sm:px-6">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-widest text-accent-gold-border">Conformité ARTCI · Loi n° 2013-450 (Art. 41)</p>
                <p class="mt-1 text-xs text-sidebar-muted">
                    Ce journal enregistre uniquement les actions effectuées par les comptes habilités de l’administration. L’urne anonyme des étudiants est physiquement isolée.
                </p>
            </div>
            <x-button :href="route('admin.audit.export-csv', array_filter($filters, fn (string $v): bool => $v !== ''))"
                      variant="gold"
                      size="sm">
                Exporter en CSV
            </x-button>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card label="Événements archivés" :value="$kpis['total']" hint="Total journalisé en base" accent="primary" />
            <x-stat-card label="Activité du jour" :value="$kpis['today']" hint="Opérations enregistrées aujourd’hui" accent="info" />
            <x-stat-card label="Événements CAMES" :value="$kpis['cames']" hint="Désignations, scellements & vérifications" accent="gold" />
        </div>

        <x-card title="Événements enregistrés"
                subtitle="Filtres combinables par action, compte back-office et période"
                :padded="false">
            <form method="GET" action="{{ route('admin.audit.index') }}" class="flex flex-wrap items-end gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 text-xs">
                <div class="min-w-44 flex-1">
                    <label for="audit_action" class="block font-semibold text-muted-foreground">Action</label>
                    <input id="audit_action"
                           name="action"
                           list="audit-actions-datalist"
                           value="{{ $filters['action'] }}"
                           placeholder="ex. export_pdf_cames"
                           class="mt-1 min-h-9.5 w-full rounded-lg border border-border bg-surface px-3 text-xs focus:border-primary">
                    <datalist id="audit-actions-datalist">
                        @foreach ($actionsList as $act)
                            <option value="{{ $act }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label for="audit_user" class="block font-semibold text-muted-foreground">Compte</label>
                    <select id="audit_user" name="user_id" class="mt-1 min-h-9.5 rounded-lg border border-border bg-surface px-3 text-xs">
                        <option value="">Tous les comptes</option>
                        @foreach ($users as $usr)
                            <option value="{{ $usr->id }}" @selected($filters['user_id'] === (string) $usr->id)>{{ $usr->username }} ({{ $usr->nom_complet }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="audit_debut" class="block font-semibold text-muted-foreground">Du</label>
                    <input id="audit_debut" type="date" name="date_debut" value="{{ $filters['date_debut'] }}" class="mt-1 min-h-9.5 rounded-lg border border-border bg-surface px-3 font-mono text-xs">
                </div>
                <div>
                    <label for="audit_fin" class="block font-semibold text-muted-foreground">Au</label>
                    <input id="audit_fin" type="date" name="date_fin" value="{{ $filters['date_fin'] }}" class="mt-1 min-h-9.5 rounded-lg border border-border bg-surface px-3 font-mono text-xs">
                </div>
                <div class="flex gap-2">
                    <x-button type="submit" variant="secondary" size="sm">Filtrer</x-button>
                    @if ($filters['action'] !== '' || $filters['user_id'] !== '' || $filters['date_debut'] !== '' || $filters['date_fin'] !== '')
                        <x-button :href="route('admin.audit.index')" variant="ghost" size="sm">Réinitialiser</x-button>
                    @endif
                </div>
            </form>

            @if ($logs->isEmpty())
                <div class="p-6">
                    <x-empty-state title="Aucun événement correspondant"
                                   description="Aucune trace d’audit ne correspond aux filtres appliqués." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Date</th>
                                <th class="px-3 py-2.5">Utilisateur</th>
                                <th class="px-3 py-2.5">Action</th>
                                <th class="px-3 py-2.5">Cible</th>
                                <th class="px-4 py-2.5">Détails</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($logs as $log)
                                @php
                                    $actionVariant = str_contains($log->action, 'delete') || str_contains($log->action, 'cloturer')
                                        ? 'danger'
                                        : (str_contains($log->action, 'cames') || str_contains($log->action, 'designation')
                                            ? 'gold'
                                            : (str_contains($log->action, 'export') || str_contains($log->action, 'download')
                                                ? 'info'
                                                : 'neutral'));
                                @endphp
                                <tr class="transition-colors hover:bg-surface-subtle">
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-muted-foreground tabular-nums">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                    <td class="px-3 py-3">
                                        <span class="font-semibold text-foreground">{{ $log->user?->username ?? 'Système' }}</span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <x-badge :variant="$actionVariant" class="font-mono">{{ $log->action }}</x-badge>
                                    </td>
                                    <td class="px-3 py-3 font-mono text-[11px] text-muted-foreground">
                                        {{ $log->cible_type ? class_basename($log->cible_type).' #'.$log->cible_id : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if (is_array($log->details_json) && $log->details_json !== [])
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($log->details_json as $dk => $dv)
                                                    <span class="rounded border border-border-subtle bg-surface-subtle px-1.5 py-0.5 font-mono text-[10px] text-foreground">
                                                        <strong class="text-muted-foreground">{{ $dk }}:</strong>
                                                        {{ is_scalar($dv) ? (is_bool($dv) ? ($dv ? 'oui' : 'non') : $dv) : json_encode($dv, JSON_UNESCAPED_UNICODE) }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-muted-foreground">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-border-subtle px-4 py-3">
                    {{ $logs->links() }}
                </div>
            @endif
        </x-card>
    </div>
@endsection
