@extends('layouts.admin')
@section('title', 'Analyse '.$affectation->ecue->code)
@section('header', $affectation->ecue->code.' — '.$affectation->ecue->intitule)
@section('subheader', $affectation->classe->code.' · '.($affectation->enseignant?->nom_affiche_edt ?? 'Non affecté').' · '.($affectation->salle?->code ?? 'Salle non définie'))

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('admin.resultats.index', $campagne) }}"
           class="inline-flex items-center gap-1.5 rounded text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/></svg>
            <span>Retour aux résultats</span>
        </a>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('admin.fiches-sequences.edit', $affectation)" variant="outline" size="sm">Fiche de séquence</x-button>
            @if (auth()->user()->canEvaluateForCames($affectation))
                <x-button :href="route('admin.syntheses.edit', [$campagne, $affectation])" size="sm">Rédiger Synthèse CAMES</x-button>
            @endif
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Participation"
                     :value="$agg['taux_participation'].' %'"
                     :hint="$agg['n_repondants'].' / '.$agg['effectif_attendu'].' répondants anonymes'"
                     :accent="$agg['alerte_participation'] ? 'warning' : 'success'" />
        <x-stat-card label="Moyenne globale"
                     :value="$agg['masque_k_anonymat'] ? 'Masqué' : ($agg['moyenne_globale'] !== null ? number_format($agg['moyenne_globale'], 2, ',', ' ').' / 4' : '—')"
                     :hint="$agg['masque_k_anonymat'] ? 'k-anonymat N < '.$agg['seuil_k'] : 'Calculée hors Sans objet'"
                     accent="primary" />
        <x-stat-card label="Fiche de séquence"
                     :value="$affectation->ficheSequence?->statutLabel() ?? 'Non déposée'"
                     :hint="$affectation->ficheSequence ? $affectation->ficheSequence->vh_realise_total.'h / '.$affectation->ficheSequence->vh_prevu_total.'h réalisées' : 'Aucun contrôle saisi'"
                     accent="info" />
        <x-stat-card label="Saisies uniformes rapides"
                     :value="$agg['suspect_count']"
                     hint="Indicateur informatif (Art. 25)"
                     accent="secondary" />
    </div>

    @if ($agg['masque_k_anonymat'])
        <x-alert variant="warning" title="Protection k-anonymat active">
            Cet enseignement compte actuellement <strong>{{ $agg['n_repondants'] }} répondant(s)</strong>, inférieur au seuil minimal requis (<strong>{{ $agg['seuil_k'] }}</strong>). Les moyennes détaillées et les commentaires libres sont masqués jusqu’à atteinte du seuil.
        </x-alert>
    @else
        <div class="space-y-6">
            @if ($chartConfig)
                <x-card title="Taux de satisfaction positive (%) par critère"
                        subtitle="Vert : ≥ 75 % · Ambre : 50–74 % · Bordeaux : < 50 %">
                    <div class="relative h-72 w-full">
                        <canvas data-dashboard-chart="affectation"
                                data-chart-config='@json($chartConfig)'
                                aria-label="Graphique de satisfaction positive par critère pédagogique"></canvas>
                    </div>
                </x-card>
            @endif

            <x-card title="Détail statistique (échelle officielle CAMES 4 niveaux + Non concerné)"
                    subtitle="La barre empilée montre la répartition proportionnelle des avis exprimés"
                    :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Code</th>
                                <th class="px-3 py-2.5">Critère</th>
                                <th class="min-w-44 px-3 py-2.5">Répartition (1 → 4)</th>
                                <th class="px-2 py-2.5 text-center">n1</th>
                                <th class="px-2 py-2.5 text-center">n2</th>
                                <th class="px-2 py-2.5 text-center">n3</th>
                                <th class="px-2 py-2.5 text-center">n4</th>
                                <th class="px-2 py-2.5 text-center">N/A</th>
                                <th class="px-2 py-2.5 text-center">Sat. %</th>
                                <th class="px-2 py-2.5 text-center">Moy.</th>
                                <th class="px-4 py-2.5 text-center">&sigma;</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($agg['questions'] as $q)
                                <tr class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-3 font-mono font-bold text-primary">{{ $q['code'] }}</td>
                                    <td class="px-3 py-3 text-foreground">
                                        <span class="font-medium">{{ $q['libelle'] }}</span>
                                        @if (! $q['inclure_cames'] && str_starts_with($q['code'], 'CAMES-'))
                                            <x-badge variant="gold" class="ml-1.5">Suivi interne ITER</x-badge>
                                        @endif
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
                                    <td class="px-2 py-3 text-center font-mono text-muted-foreground tabular-nums">{{ $q['na'] }}</td>
                                    <td class="px-2 py-3 text-center font-mono font-bold tabular-nums">{{ $q['satisfaction_pct'] }} %</td>
                                    <td class="px-2 py-3 text-center font-mono font-semibold tabular-nums">{{ $q['moyenne'] !== null ? number_format($q['moyenne'], 2, ',', ' ') : '—' }}</td>
                                    <td class="px-4 py-3 text-center font-mono tabular-nums">
                                        @if ($q['alerte_dispersion'])
                                            <x-badge variant="warning" title="Forte dispersion des réponses (σ > 1,0)">{{ number_format($q['ecart_type'], 2, ',', ' ') }}</x-badge>
                                        @else
                                            {{ $q['ecart_type'] !== null ? number_format($q['ecart_type'], 2, ',', ' ') : '—' }}
                                        @endif
                                    </td>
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

            <x-card title="Commentaires anonymes des étudiants"
                    subtitle="Affichage interne réservé à la Direction ITER et au Responsable de Filière">
                @forelse ($agg['verbatims'] as $qCode => $items)
                    <div class="mb-5 last:mb-0">
                        <div class="flex items-center justify-between gap-2 border-b border-border-subtle pb-1.5">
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
                                        <div class="flex shrink-0 items-center gap-2">
                                            @if ($item['masquer_impression'])
                                                <x-badge variant="neutral">Masqué à l’impression</x-badge>
                                            @endif
                                            <form method="POST" action="{{ route('admin.reponses.masquer', $item['id']) }}">
                                                @csrf
                                                <x-button type="submit" variant="ghost" size="sm">
                                                    {{ $item['masquer_impression'] ? 'Réafficher' : 'Masquer à l’impression' }}
                                                </x-button>
                                            </form>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @empty
                    <x-empty-state title="Aucun commentaire libre enregistré" description="Les étudiants n’ont laissé aucune remarque textuelle pour cet enseignement." />
                @endforelse
            </x-card>
        </div>
    @endif
@endsection
