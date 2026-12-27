@extends('layouts.admin')
@section('title', $campagne->titre)
@section('header', $campagne->titre)
@section('subheader', $campagne->anneeAcademique->libelle.' · '.$campagne->semestre.' · Statut : '.$campagne->statut)

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @if ($campagne->statut === 'ouverte')
                <x-badge variant="success">Campagne ouverte</x-badge>
            @elseif ($campagne->statut === 'cloturee')
                <x-badge variant="neutral">Clôturée (jetons expirés)</x-badge>
            @else
                <x-badge variant="warning">Brouillon</x-badge>
            @endif
            <x-badge variant="info">k-anonymat : N ≥ {{ $campagne->seuil_k_anonymat }}</x-badge>
            <x-badge variant="neutral">Alerte &lt; {{ $campagne->seuil_alerte_participation_pct }} %</x-badge>
            <x-badge variant="primary">Plafond CAMES : {{ $campagne->plafond_echantillon_cames }}</x-badge>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (auth()->user()->isDirection())
                @if ($campagne->statut === 'brouillon')
                    <form method="POST" action="{{ route('admin.campagnes.ouvrir', $campagne) }}">
                        @csrf
                        <x-button type="submit" variant="success" size="sm">Ouvrir la campagne</x-button>
                    </form>
                @elseif ($campagne->statut === 'ouverte')
                    <form method="POST" action="{{ route('admin.campagnes.cloturer', $campagne) }}">
                        @csrf
                        <x-button type="submit" variant="danger" size="sm">Clôturer (avant notes)</x-button>
                    </form>
                @endif
            @endif
            @if (! auth()->user()->isAdminScolarite())
                <x-button :href="route('admin.resultats.index', $campagne)" variant="secondary" size="sm">Voir les résultats</x-button>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <x-card title="Classes participantes &amp; Coupons PDF/QR" subtitle="Impression de jetons jetables sans nom ni matricule">
            <div class="space-y-3">
                @foreach ($campagne->classes as $cl)
                    @php $jStat = $jetonsStats->get($cl->id); @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-border-subtle p-3">
                        <div>
                            <p class="text-sm font-bold">{{ $cl->code }} — {{ $cl->intitule }}</p>
                            <p class="text-xs text-muted-foreground">
                                Effectif attendu (E) : <strong>{{ $cl->pivot->effectif_attendu }}</strong> ·
                                Jetons générés : {{ $jStat->total ?? 0 }} (épuisés : {{ $jStat->epuises ?? 0 }})
                            </p>
                        </div>
                        @if ($campagne->estOuverte() && auth()->user()->hasRole('admin_scolarite', 'direction_iter'))
                            <form method="POST" action="{{ route('admin.campagnes.coupons', [$campagne, $cl]) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="number" name="quantite" min="1" max="1000" value="{{ $cl->pivot->effectif_attendu }}"
                                       class="w-16 rounded border border-border px-2 py-1 text-xs font-mono">
                                <x-button type="submit" size="sm">Coupons PDF</x-button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card title="Enseignements (ECUE) inclus" subtitle="Total : {{ $campagne->affectations->count() }} affectation(s)">
            <div class="max-h-96 overflow-y-auto divide-y divide-border-subtle text-xs">
                @foreach ($campagne->affectations as $aff)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span>
                            <span class="font-semibold">{{ $aff->ecue->intitule }}</span>
                            <p class="text-muted-foreground">{{ $aff->classe->code }} · {{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</p>
                        </div>
                        @if ($aff->ficheSequence)
                            <x-badge variant="success">{{ $aff->ficheSequence->statutLabel() }}</x-badge>
                        @else
                            <x-badge variant="warning">Fiche non déposée</x-badge>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>
@endsection
