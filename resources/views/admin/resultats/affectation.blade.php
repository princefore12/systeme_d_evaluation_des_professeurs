@extends('layouts.admin')
@section('title', 'Détail '.$affectation->ecue->code)
@section('header', $affectation->ecue->code.' — '.$affectation->ecue->intitule)
@section('subheader', $affectation->classe->code.' · '.($affectation->enseignant?->nom_affiche_edt ?? 'Non affecté').' · N = '.$agg['n_repondants'].' / '.$agg['effectif_attendu'])

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('admin.resultats.index', $campagne) }}" class="text-xs font-semibold text-primary underline underline-offset-2">&larr; Retour aux résultats</a>
        @if (auth()->user()->canEvaluateForCames($affectation))
            <x-button :href="route('admin.syntheses.edit', [$campagne, $affectation])" size="sm">Rédiger / Exporter Fiche Synthèse CAMES</x-button>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4 mb-5">
        <x-stat-card label="Participation" :value="$agg['taux_participation'].' %'" :hint="$agg['n_repondants'].' / '.$agg['effectif_attendu'].' répondants'" :accent="$agg['alerte_participation'] ? 'warning' : 'success'"/>
        <x-stat-card label="Moyenne globale" :value="$agg['masque_k_anonymat'] ? 'Masqué' : ($agg['moyenne_globale'] !== null ? number_format($agg['moyenne_globale'], 2, ',', ' ').' / 4' : '—')" :hint="$agg['masque_k_anonymat'] ? 'k-anonymat N < '.$agg['seuil_k'] : 'Hors Sans objet (NULL)'"/>
        <x-stat-card label="Fiche de séquence" :value="$affectation->ficheSequence?->statutLabel() ?? 'Non déposée'" :hint="$affectation->ficheSequence ? $affectation->ficheSequence->vh_realise_total.'h / '.$affectation->ficheSequence->vh_prevu_total.'h' : 'Aucun contrôle saisi'" accent="info"/>
        <x-stat-card label="Saisies uniformes rapides" :value="$agg['suspect_count']" hint="Indicateur informatif (Art. 25)" accent="secondary"/>
    </div>

    @if ($agg['masque_k_anonymat'])
        <x-alert variant="warning">
            <strong>Protection k-anonymat active :</strong> cet enseignement compte <strong>{{ $agg['n_repondants'] }} répondant(s)</strong> (seuil minimal requis : <strong>{{ $agg['seuil_k'] }}</strong>). Les moyennes détaillées et les verbatims sont masqués jusqu’à atteinte du seuil.
        </x-alert>
    @else
        @if ($chartConfig)
            <x-card title="Taux de satisfaction positive (%) par critère" class="mb-5">
                <canvas data-chart-config='@json($chartConfig)' height="95"></canvas>
            </x-card>
        @endif

        <x-card title="Détail statistique (échelle officielle CAMES 4 niveaux + Sans objet)" class="mb-5">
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
                            <th class="px-2 py-2 text-center">N/A</th>
                            <th class="px-2 py-2 text-center">Sat. %</th>
                            <th class="px-2 py-2 text-center">Moy.</th>
                            <th class="px-2 py-2 text-center">&sigma;</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($agg['questions'] as $q)
                            <tr>
                                <td class="px-2 py-2 font-mono font-semibold">{{ $q['code'] }}</td>
                                <td class="px-2 py-2">
                                    {{ $q['libelle'] }}
                                    @if (! $q['inclure_cames'] && str_starts_with($q['code'], 'CAMES-'))
                                        <x-badge variant="warning">CIAQ seul</x-badge>
                                    @endif
                                </td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['n1'] }}</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['n2'] }}</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['n3'] }}</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['n4'] }}</td>
                                <td class="px-2 py-2 text-center font-mono text-muted-foreground">{{ $q['na'] }}</td>
                                <td class="px-2 py-2 text-center font-mono font-bold">{{ $q['satisfaction_pct'] }} %</td>
                                <td class="px-2 py-2 text-center font-mono">{{ $q['moyenne'] !== null ? number_format($q['moyenne'], 2, ',', ' ') : '—' }}</td>
                                <td class="px-2 py-2 text-center font-mono">
                                    @if ($q['alerte_dispersion'])
                                        <x-badge variant="warning">{{ number_format($q['ecart_type'], 2, ',', ' ') }}</x-badge>
                                    @else
                                        {{ $q['ecart_type'] !== null ? number_format($q['ecart_type'], 2, ',', ' ') : '—' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Verbatims anonymes (affichage direct Direction ITER — Q16)">
            @forelse ($agg['verbatims'] as $qCode => $items)
                <div class="mb-4 last:mb-0">
                    <h3 class="text-xs font-bold uppercase text-primary">{{ $qCode }}</h3>
                    @if ($items === [])
                        <p class="mt-1 text-xs text-muted-foreground">Aucun commentaire saisi.</p>
                    @else
                        <ul class="mt-2 space-y-2">
                            @foreach ($items as $item)
                                <li class="flex flex-wrap items-start justify-between gap-2 rounded border border-border-subtle p-2.5 text-xs {{ $item['masquer_impression'] ? 'bg-muted opacity-70' : 'bg-background' }}">
                                    <span>{{ $item['texte'] }}</span>
                                    @if (auth()->user()->hasRole('direction_iter', 'evaluateur_responsable'))
                                        <form method="POST" action="{{ route('admin.reponses.masquer', $item['id']) }}">
                                            @csrf
                                            <x-button type="submit" variant="ghost" size="sm">
                                                {{ $item['masquer_impression'] ? 'Réafficher' : 'Masquer à l’impression' }}
                                            </x-button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <p class="text-xs text-muted-foreground">Aucun commentaire libre enregistré.</p>
            @endforelse
        </x-card>
    @endif
@endsection
