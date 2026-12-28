@extends('layouts.admin')
@section('title', 'Plans d’action PDCA')
@section('header', 'Plans d’action & suivi PDCA (DGQE C.1.4.6.5)')
@section('subheader', 'Suivi interne Direction ITER & Responsable de Filière — relié aux 19 salles réelles du campus Marcory')

@section('content')
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <x-card title="Actions correctives" class="lg:col-span-2">
            @if ($plans->isEmpty())
                <p class="text-sm text-muted-foreground">Aucune action corrective enregistrée.</p>
            @else
                <div class="space-y-3">
                    @foreach ($plans as $p)
                        <div class="rounded-md border border-border-subtle p-3 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-badge variant="info">{{ $axes[$p->axe_concerne] ?? $p->axe_concerne }}</x-badge>
                                    @if ($p->salle) <x-badge>{{ $p->salle->code }}</x-badge> @endif
                                    @if ($p->filiere) <x-badge variant="primary">{{ $p->filiere->code }}</x-badge> @endif
                                </div>
                                <x-badge :variant="$p->statut === 'realise' ? 'success' : ($p->statut === 'en_cours' ? 'warning' : 'neutral')">{{ $p->statut }}</x-badge>
                            </div>
                            <p class="mt-2"><strong>Constat :</strong> {{ $p->constat }}</p>
                            <p class="mt-1"><strong>Action décidée :</strong> {{ $p->action_decidee }}</p>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-muted-foreground">
                                <span>Échéance : {{ $p->echeance?->format('d/m/Y') ?? '—' }} · Resp. : {{ $p->responsable?->nom_complet ?? '—' }}</span>
                                @if (auth()->user()->hasRole('direction_iter', 'evaluateur_responsable'))
                                    <form method="POST" action="{{ route('admin.pdca.update', $p) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="statut" onchange="this.form.submit()" class="rounded border border-border px-2 py-0.5 text-xs">
                                            @foreach (['planifie' => 'Planifié', 'en_cours' => 'En cours', 'realise' => 'Réalisé'] as $k => $lbl)
                                                <option value="{{ $k }}" @selected($p->statut === $k)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        @if (auth()->user()->hasRole('direction_iter', 'evaluateur_responsable'))
            <x-card title="Nouvelle action PDCA">
                <form method="POST" action="{{ route('admin.pdca.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="font-semibold">Campagne *</label>
                        <select name="campagne_id" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                            @foreach ($campagnes as $camp)
                                <option value="{{ $camp->id }}">{{ $camp->titre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="font-semibold">Axe concerné *</label>
                        <select name="axe_concerne" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                            @foreach ($axes as $k => $lbl)
                                <option value="{{ $k }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="font-semibold">Filière</label>
                            <select name="filiere_id" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                                <option value="">Toutes</option>
                                @foreach ($filieres as $fil)
                                    <option value="{{ $fil->id }}">{{ $fil->code }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="font-semibold">Salle (facult.)</label>
                            <select name="salle_id" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                                <option value="">—</option>
                                @foreach ($salles as $sal)
                                    <option value="{{ $sal->id }}">{{ $sal->code }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="font-semibold">Constat *</label>
                        <textarea name="constat" rows="2" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5"></textarea>
                    </div>
                    <div>
                        <label class="font-semibold">Action décidée *</label>
                        <textarea name="action_decidee" rows="2" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5"></textarea>
                    </div>
                    <div>
                        <label class="font-semibold">Échéance</label>
                        <input type="date" name="echeance" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                    </div>
                    <x-button type="submit" size="sm" class="w-full">Créer l’action</x-button>
                </form>
            </x-card>
        @endif
    </div>
@endsection
