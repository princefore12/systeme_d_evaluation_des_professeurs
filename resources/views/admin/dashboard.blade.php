@extends('layouts.admin')
@section('title', 'Tableau de bord')
@section('header', 'Tableau de bord — Département ITER')
@section('subheader', 'Pilotage qualitatif des enseignements, fiches de séquence et conformité CAMES 2024–2028')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Enseignants réels" :value="$counts['enseignants']" :hint="$counts['enseignants_permanents'].' permanents CAMES · zéro login en ligne'" accent="primary"/>
        <x-stat-card label="Maquette UE / ECUE" :value="$counts['ues'].' / '.$counts['ecues']" :hint="$counts['ecues_tp'].' ECUE avec bloc TP actif'" accent="secondary"/>
        <x-stat-card label="Affectations (N:M)" :value="$counts['affectations']" :hint="$counts['affectations_vacantes'].' sans enseignant (ex. STIM511)'" accent="info"/>
        <x-stat-card label="Classes &amp; Salles" :value="$counts['classes'].' / '.$counts['salles']" hint="Campus Marcory Zone 4C" accent="success"/>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <x-card title="Répartition des affectations par classe" subtitle="Référentiel 2026–2027 (L1 tronc commun + L2/L3 I, IMT, EEA)" class="lg:col-span-2">
            <canvas data-chart-config='@json($chartConfig)' height="115" aria-label="Graphique des affectations par classe"></canvas>
        </x-card>

        <x-card title="Indicateurs de pilotage" subtitle="Synthèse en temps réel">
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between border-b border-border-subtle pb-2">
                    <dt class="text-muted-foreground">Campagnes ouvertes</dt>
                    <dd class="font-bold text-foreground">{{ $counts['campagnes_ouvertes'] }}</dd>
                </div>
                <div class="flex items-center justify-between border-b border-border-subtle pb-2">
                    <dt class="text-muted-foreground">Fiches de séquence déposées</dt>
                    <dd class="font-bold text-foreground">{{ $counts['fiches_deposees'] }} / {{ $counts['affectations'] }}</dd>
                </div>
                @if (! $user->isAdminScolarite())
                    <div class="flex items-center justify-between border-b border-border-subtle pb-2">
                        <dt class="text-muted-foreground">Bulletins anonymes recueillis</dt>
                        <dd class="font-bold text-success">{{ $counts['soumissions_total'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-border-subtle pb-2">
                        <dt class="text-muted-foreground">Synthèses CAMES</dt>
                        <dd class="font-bold text-primary">{{ $counts['syntheses_cames'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-muted-foreground">Actions PDCA actives</dt>
                        <dd class="font-bold text-warning">{{ $counts['pdca_ouverts'] }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>
    </div>

    <div class="mt-5">
        <x-card title="Campagnes récentes" subtitle="Ouverture à la demande (Q4) et ciblage enseignants permanents (Q27)">
            @if ($user->isDirection())
                <x-slot:actions>
                    <x-button :href="route('admin.campagnes.create')" size="sm">Nouvelle campagne</x-button>
                </x-slot:actions>
            @endif

            @if ($campagnesRecentes->isEmpty())
                <p class="text-sm text-muted-foreground">
                    Aucune campagne n’a encore été créée.
                    @if ($user->isDirection())
                        Cliquez sur « Nouvelle campagne » pour lancer une collecte par coupons jetables.
                    @endif
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-border text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-3">Titre</th>
                                <th class="py-2 pr-3">Semestre</th>
                                <th class="py-2 pr-3">Cible</th>
                                <th class="py-2 pr-3">Statut</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($campagnesRecentes as $camp)
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold text-foreground">{{ $camp->titre }}</td>
                                    <td class="py-2.5 pr-3">{{ $camp->semestre }}</td>
                                    <td class="py-2.5 pr-3 text-xs">{{ $camp->estEligibleCames() ? 'Permanents (CAMES)' : 'Tous' }}</td>
                                    <td class="py-2.5 pr-3">
                                        @if ($camp->statut === 'ouverte')
                                            <x-badge variant="success">Ouverte</x-badge>
                                        @elseif ($camp->statut === 'cloturee')
                                            <x-badge variant="neutral">Clôturée</x-badge>
                                        @else
                                            <x-badge variant="warning">Brouillon</x-badge>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <x-button :href="route('admin.campagnes.show', $camp)" variant="outline" size="sm">Ouvrir</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
@endsection
