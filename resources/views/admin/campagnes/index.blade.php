@extends('layouts.admin')
@section('title', 'Campagnes & Jetons')
@section('header', 'Campagnes d’évaluation & Coupons jetables')
@section('subheader', 'Lancement à la demande (Q4), ciblage permanents CAMES (Q27) et effectifs saisis par classe')

@section('content')
    <x-card title="Liste des campagnes">
        @if (auth()->user()->isDirection())
            <x-slot:actions>
                <x-button :href="route('admin.campagnes.create')" size="sm">Nouvelle campagne</x-button>
            </x-slot:actions>
        @endif

        @if ($campagnes->isEmpty())
            <p class="text-sm text-muted-foreground">Aucune campagne enregistrée pour le moment.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-3 py-2">Campagne</th>
                            <th class="px-3 py-2">Année / Sem.</th>
                            <th class="px-3 py-2">ECUE</th>
                            <th class="px-3 py-2">Jetons</th>
                            <th class="px-3 py-2">Bulletins</th>
                            <th class="px-3 py-2">Statut</th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($campagnes as $camp)
                            <tr>
                                <td class="px-3 py-2.5">
                                    <p class="font-semibold text-foreground">{{ $camp->titre }}</p>
                                    <p class="text-xs text-muted-foreground">{{ $camp->estEligibleCames() ? 'Permanents CAMES (Q27)' : 'Tous les enseignants (Q7)' }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-xs">{{ $camp->anneeAcademique->libelle }} · {{ $camp->semestre }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs">{{ $camp->affectations_count }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs">{{ $camp->jetons_count }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs">{{ auth()->user()->isAdminScolarite() ? '—' : $camp->soumissions_count }}</td>
                                <td class="px-3 py-2.5">
                                    @if ($camp->statut === 'ouverte')
                                        <x-badge variant="success">Ouverte</x-badge>
                                    @elseif ($camp->statut === 'cloturee')
                                        <x-badge variant="neutral">Clôturée</x-badge>
                                    @else
                                        <x-badge variant="warning">Brouillon</x-badge>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-button :href="route('admin.campagnes.show', $camp)" variant="outline" size="sm">Gérer</x-button>
                                        @if (! auth()->user()->isAdminScolarite())
                                            <x-button :href="route('admin.resultats.index', $camp)" variant="secondary" size="sm">Résultats</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
@endsection
