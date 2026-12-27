@extends('layouts.evaluer')
@section('title', 'Volets à évaluer')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface p-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-primary">{{ $status['campagne']->titre }}</p>
            <h1 class="font-serif text-xl font-bold text-foreground">Classe : {{ $status['classe']->intitule }}</h1>
            <p class="mt-0.5 text-xs text-muted-foreground">
                Il reste <strong>{{ $status['volets_restants'] }}</strong> volet(s) à compléter avant la clôture définitive de ce coupon.
            </p>
        </div>
        <form method="POST" action="{{ route('evaluer.quitter') }}" data-clear-drafts="true">
            @csrf
            <x-button type="submit" variant="outline" size="sm">Changer de coupon</x-button>
        </form>
    </div>

    <div class="space-y-3">
        <h2 class="text-sm font-bold uppercase tracking-wide text-muted-foreground">Volet A — Enseignements (par matière / ECUE)</h2>
        @forelse ($status['affectations'] as $item)
            @php $aff = $item['affectation']; @endphp
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface p-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-bold text-primary">{{ $aff->ecue->code }}</span>
                        @if ($aff->ecue->requiertBlocTp())
                            <x-badge variant="info">Inclut bloc TP</x-badge>
                        @endif
                    </div>
                    <p class="mt-1 font-semibold text-foreground">{{ $aff->ecue->intitule }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ $aff->enseignant?->nom_affiche_edt ?? 'Enseignant non précisé' }}
                        @if ($aff->salle) · {{ $aff->salle->code }} @endif
                    </p>
                </div>
                @if ($item['deja_evalue'])
                    <x-badge variant="success">Évalué</x-badge>
                @else
                    <x-button :href="route('evaluer.ecue.form', $aff)" size="sm">Évaluer</x-button>
                @endif
            </div>
        @empty
            <x-alert variant="info">Aucun ECUE n’est ouvert pour votre classe dans cette campagne.</x-alert>
        @endforelse
    </div>

    @if ($status['volet_semestriel_ouvert'])
        <div class="mt-6 space-y-3">
            <h2 class="text-sm font-bold uppercase tracking-wide text-muted-foreground">Volet B — Organisation &amp; Infrastructures (1 fois par campagne)</h2>
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-info-border bg-info-muted p-4">
                <div>
                    <p class="font-semibold text-foreground">Organisation des cours &amp; Infrastructures du campus Marcory</p>
                    <p class="text-xs text-muted-foreground">14 critères rapides + 2 commentaires facultatifs (emploi du temps, salles, Wi-Fi, laboratoires).</p>
                </div>
                @if ($status['volet_semestriel_evalue'])
                    <x-badge variant="success">Soumis</x-badge>
                @else
                    <x-button :href="route('evaluer.semestriel.form')" variant="secondary" size="sm">Compléter</x-button>
                @endif
            </div>
        </div>
    @endif
@endsection
