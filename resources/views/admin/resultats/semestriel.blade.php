@extends('layouts.admin')
@section('title', 'Volet B — Organisation & Infrastructures')
@section('header', 'Volet B — Organisation & Infrastructures (Marcory)')
@section('subheader', $campagne->titre.' · Retours transversaux sur les salles, équipements et l’organisation pédagogique')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.resultats.index', [$campagne, 'filiere_id' => $filiereId]) }}"
           class="inline-flex items-center gap-1.5 rounded text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/></svg>
            <span>Retour aux résultats</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if (auth()->user()->filiere_id === null)
                <form method="GET" action="{{ route('admin.resultats.semestriel', $campagne) }}">
                    <select name="filiere_id"
                            aria-label="Filtrer par filière"
                            onchange="this.form.submit()"
                            class="min-h-9 rounded-lg border border-border bg-surface px-3 text-xs font-semibold text-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        <option value="">Toutes les filières ITER</option>
                        @foreach ($filieres as $fil)
                            <option value="{{ $fil->id }}" @selected((string) $filiereId === (string) $fil->id)>{{ $fil->code }} — {{ $fil->intitule }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            <x-button :href="route('admin.pdca.index')" variant="outline" size="sm">Plans d’action PDCA</x-button>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Bulletins Volet B" :value="$agg['n_repondants'].' / '.$agg['effectif_attendu']" hint="Réponses anonymes semestrielles" accent="primary" />
        <x-stat-card label="Participation" :value="$agg['taux_participation'].' %'" :hint="$agg['alerte_participation'] ? 'En dessous du seuil d’alerte' : 'Niveau satisfaisant'" :accent="$agg['alerte_participation'] ? 'warning' : 'success'" />
        <x-stat-card label="Moyenne transversale"
                     :value="$agg['masque_k_anonymat'] ? 'Masqué' : ($agg['moyenne_globale'] !== null ? number_format($agg['moyenne_globale'], 2, ',', ' ').' / 4' : '—')"
                     :hint="$agg['masque_k_anonymat'] ? 'Seuil k-anonymat N < '.$agg['seuil_k'] : 'Organisation & Infrastructures'"
                     accent="gold" />
    </div>

    @if ($agg['masque_k_anonymat'])
        <x-alert variant="warning" title="Protection k-anonymat active">
            Résultats masqués tant que le nombre de bulletins anonymes ({{ $agg['n_repondants'] }}) reste inférieur au seuil minimal requis ({{ $agg['seuil_k'] }}).
        </x-alert>
    @else
        <div class="space-y-6">
            @if ($chartSemestrielConfig)
                <x-card title="Satisfaction par critère (Organisation & Infrastructures)"
                        subtitle="Bordeaux : Organisation pédagogique · Or : Infrastructures & salles Marcory">
                    <div class="relative h-72 w-full">
                        <canvas data-dashboard-chart="semestriel"
                                data-chart-config='@json($chartSemestrielConfig)'
                                aria-label="Graphique de satisfaction sur l’organisation et les infrastructures"></canvas>
                    </div>
                </x-card>
            @endif

            <x-card title="Indicateurs transversaux semestriels" :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Code</th>
                                <th class="px-3 py-2.5">Critère</th>
                                <th class="min-w-40 px-3 py-2.5">Répartition (1 → 4)</th>
                                <th class="px-2 py-2.5 text-center">n1</th>
                                <th class="px-2 py-2.5 text-center">n2</th>
                                <th class="px-2 py-2.5 text-center">n3</th>
                                <th class="px-2 py-2.5 text-center">n4</th>
                                <th class="px-2 py-2.5 text-center">Sat. %</th>
                                <th class="px-4 py-2.5 text-center">Moy. /4</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($agg['questions'] as $q)
                                <tr class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-3 font-mono font-bold text-primary">{{ $q['code'] }}</td>
                                    <td class="px-3 py-3 text-foreground">
                                        <span class="font-medium">{{ $q['libelle'] }}</span>
                                        <x-badge :variant="$q['volet'] === 'infra' ? 'gold' : 'neutral'" class="ml-1.5">
                                            {{ $q['volet'] === 'infra' ? 'Infrastructures' : 'Organisation' }}
                                        </x-badge>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-muted" role="img" aria-label="Pas du tout {{ $q['p1'] }} %, Peu {{ $q['p2'] }} %, Satisfaisant {{ $q['p3'] }} %, Très satisfaisant {{ $q['p4'] }} %">
                                            @if ($q['p1'] > 0)<span class="h-full bg-primary" style="width: {{ $q['p1'] }}%;"></span>@endif
                                            @if ($q['p2'] > 0)<span class="h-full bg-accent-gold-bright" style="width: {{ $q['p2'] }}%;"></span>@endif
                                            @if ($q['p3'] > 0)<span class="h-full bg-info" style="width: {{ $q['p3'] }}%;"></span>@endif
                                            @if ($q['p4'] > 0)<span class="h-full bg-success" style="width: {{ $q['p4'] }}%;"></span>@endif
                                        </div>
                                    </td>
                                    <td class="px-2 py-3 text-center font-mono tabular-nums">{{ $q['n1'] }}</td>
                                    <td class="px-2 py-3 text-center font-mono tabular-nums">{{ $q['n2'] }}</td>
                                    <td class="px-2 py-3 text-center font-mono tabular-nums">{{ $q['n3'] }}</td>
                                    <td class="px-2 py-3 text-center font-mono tabular-nums">{{ $q['n4'] }}</td>
                                    <td class="px-2 py-3 text-center font-mono font-bold tabular-nums">{{ $q['satisfaction_pct'] }} %</td>
                                    <td class="px-4 py-3 text-center font-mono font-semibold tabular-nums">{{ $q['moyenne'] !== null ? number_format($q['moyenne'], 2, ',', ' ') : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center gap-4 border-t border-border-subtle bg-surface-subtle/50 px-4 py-2.5 text-[11px] text-muted-foreground">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary" aria-hidden="true"></span>n1 Pas du tout</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-accent-gold-bright" aria-hidden="true"></span>n2 Peu</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-info" aria-hidden="true"></span>n3 Satisfaisant</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-success" aria-hidden="true"></span>n4 Très satisfaisant</span>
                </div>
            </x-card>

            <x-card title="Commentaires anonymes sur l’organisation et les salles">
                @forelse ($agg['verbatims'] as $qCode => $items)
                    <div class="mb-5 last:mb-0">
                        <div class="flex items-center justify-between border-b border-border-subtle pb-1.5">
                            <h3 class="font-mono text-xs font-bold uppercase tracking-wider text-primary">{{ $qCode }}</h3>
                            <span class="text-[11px] font-semibold text-muted-foreground tabular-nums">{{ count($items) }} commentaire(s)</span>
                        </div>
                        @if ($items === [])
                            <p class="mt-2 text-xs text-muted-foreground">Aucun commentaire saisi.</p>
                        @else
                            <ul class="mt-2.5 space-y-2">
                                @foreach ($items as $item)
                                    <li class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-border-subtle p-3.5 text-xs {{ $item['masquer_impression'] ? 'bg-muted/70 text-muted-foreground' : 'bg-surface-subtle/50 text-foreground' }}">
                                        <p class="max-w-3xl leading-relaxed">{{ $item['texte'] }}</p>
                                        <form method="POST" action="{{ route('admin.reponses.masquer', $item['id']) }}">
                                            @csrf
                                            <x-button type="submit" variant="ghost" size="sm">
                                                {{ $item['masquer_impression'] ? 'Réafficher' : 'Masquer à l’impression' }}
                                            </x-button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @empty
                    <x-empty-state title="Aucun commentaire libre enregistré" description="Aucun retour textuel n’a été transmis sur le Volet B." />
                @endforelse
            </x-card>
        </div>
    @endif
@endsection
