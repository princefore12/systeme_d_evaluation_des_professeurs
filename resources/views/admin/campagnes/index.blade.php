@extends('layouts.admin')
@section('title', 'Campagnes & Jetons')
@section('header', 'Campagnes d’évaluation & Coupons jetables')
@section('subheader', 'Lancement à la demande, ciblage du corps permanent CAMES et effectifs saisis par classe')

@section('content')
    @php
        $totalCampagnes = $campagnes->count();
        $ouvertesCount = $campagnes->where('statut', 'ouverte')->count();
        $brouillonsCount = $campagnes->where('statut', 'brouillon')->count();
        $clotureesCount = $campagnes->where('statut', 'cloturee')->count();

        $campagnesMeta = $campagnes->map(fn ($camp): array => [
            'id' => $camp->id,
            'status' => $camp->statut,
            'search' => implode(' ', array_filter([
                $camp->titre,
                $camp->semestre,
                $camp->anneeAcademique->libelle,
                $camp->classes->pluck('code')->implode(' '),
            ])),
        ])->values()->all();
    @endphp

    <div x-data="campagneListFilter({ items: @js($campagnesMeta) })" class="space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total campagnes" :value="$totalCampagnes" hint="Historique du département ITER" accent="primary" />
            <x-stat-card label="Ouvertes" :value="$ouvertesCount" hint="Collecte anonyme en cours" accent="success" />
            <x-stat-card label="En brouillon" :value="$brouillonsCount" hint="En attente de validation / ouverture" accent="gold" />
            <x-stat-card label="Clôturées" :value="$clotureesCount" hint="Jetons définitivement expirés" accent="secondary" />
        </div>

        <x-card title="Liste des campagnes"
                subtitle="Cliquez sur « Gérer » pour ouvrir, clôturer ou imprimer les coupons PDF/QR par classe"
                :padded="$campagnes->isEmpty()">
            <x-slot:actions>
                <x-button :href="route('admin.campagnes.create')" size="sm">Nouvelle campagne</x-button>
            </x-slot:actions>

            @if ($campagnes->isEmpty())
                <x-empty-state title="Aucune campagne enregistrée"
                               description="Créez votre première campagne d’évaluation afin de sélectionner les enseignements et imprimer les coupons anonymes.">
                    <x-slot:action>
                        <x-button :href="route('admin.campagnes.create')" size="sm">Créer une campagne</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="flex flex-col gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher par titre, semestre ou classe…"
                               aria-label="Rechercher une campagne"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pr-16 pl-9 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        <button type="button"
                                x-show="query !== ''"
                                x-cloak
                                @click="query = ''"
                                class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded px-2 py-0.5 text-xs font-semibold text-muted-foreground hover:bg-muted hover:text-foreground">
                            Effacer
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrer par statut">
                        @foreach (['all' => 'Toutes', 'ouverte' => 'Ouvertes', 'brouillon' => 'Brouillons', 'cloturee' => 'Clôturées'] as $key => $label)
                            <button type="button"
                                    @click="status = '{{ $key }}'"
                                    :aria-pressed="status === '{{ $key }}' ? 'true' : 'false'"
                                    :class="status === '{{ $key }}' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                    class="min-h-9 cursor-pointer rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-border bg-surface-subtle text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Campagne</th>
                                <th class="px-3 py-2.5">Année / Sem.</th>
                                <th class="px-3 py-2.5">Classes</th>
                                <th class="px-3 py-2.5">ECUE</th>
                                <th class="px-3 py-2.5">Jetons</th>
                                <th class="px-3 py-2.5">Bulletins</th>
                                <th class="px-3 py-2.5">Statut</th>
                                <th class="px-4 py-2.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($campagnes as $camp)
                                <tr x-show="matches({{ $camp->id }})" class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-foreground">{{ $camp->titre }}</p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ $camp->estEligibleCames() ? 'Corps permanent CAMES' : 'Ensemble des enseignants' }}
                                            @if ($camp->inclure_volet_semestriel) · Volet B inclus @endif
                                        </p>
                                    </td>
                                    <td class="px-3 py-3 font-mono text-xs text-muted-foreground">{{ $camp->anneeAcademique->libelle }} · {{ $camp->semestre }}</td>
                                    <td class="px-3 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($camp->classes->take(3) as $cl)
                                                <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] font-semibold text-foreground">{{ $cl->code }}</span>
                                            @endforeach
                                            @if ($camp->classes->count() > 3)
                                                <span class="rounded bg-muted px-1.5 py-0.5 text-[11px] font-semibold text-muted-foreground">+{{ $camp->classes->count() - 3 }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 font-mono text-xs tabular-nums">{{ $camp->affectations_count }}</td>
                                    <td class="px-3 py-3 font-mono text-xs tabular-nums">{{ $camp->jetons_count }}</td>
                                    <td class="px-3 py-3 font-mono text-xs tabular-nums">{{ $camp->soumissions_count }}</td>
                                    <td class="px-3 py-3">
                                        @if ($camp->statut === 'ouverte')
                                            <x-badge variant="success" :dot="true">Ouverte</x-badge>
                                        @elseif ($camp->statut === 'cloturee')
                                            <x-badge variant="neutral" :dot="true">Clôturée</x-badge>
                                        @else
                                            <x-badge variant="warning" :dot="true">Brouillon</x-badge>
                                        @endif
                                        @if ($camp->date_cloture)
                                            <p class="mt-1 font-mono text-[11px] text-muted-foreground tabular-nums">
                                                {{ $camp->statut === 'cloturee' ? 'Clôturée le '.$camp->date_cloture->format('d/m/Y') : 'Fin auto. : '.$camp->date_cloture->format('d/m/Y') }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <x-button :href="route('admin.campagnes.show', $camp)" variant="outline" size="sm">Gérer</x-button>
                                            @if (Route::has('admin.campagnes.edit') && $camp->statut === 'brouillon')
                                                <x-button :href="route('admin.campagnes.edit', $camp)" variant="ghost" size="sm">Modifier</x-button>
                                            @endif
                                            <x-button :href="route('admin.resultats.index', $camp)" variant="secondary" size="sm">Résultats</x-button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-8 text-center">
                    <p class="text-sm font-bold text-foreground">Aucune campagne ne correspond à votre filtre</p>
                    <div class="mt-3">
                        <x-button type="button" variant="outline" size="sm" @click="reset()">Réinitialiser les filtres</x-button>
                    </div>
                </div>
            @endif
        </x-card>
    </div>
@endsection
