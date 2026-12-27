@extends('layouts.admin')
@section('title', 'Référentiel ITER')
@section('header', 'Référentiel pédagogique ITER (2026–2027)')
@section('subheader', 'Classes, salles, maquettes UE/ECUE, enseignants (sans login) et affectations N:M')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['affectations' => 'Affectations ('.$affectations->count().')', 'enseignants' => 'Enseignants ('.$enseignants->count().')', 'maquettes' => 'UE / ECUE ('.$ues->count().')', 'salles' => 'Salles ('.$salles->count().')', 'classes' => 'Classes ('.$classes->count().')'] as $key => $lbl)
            <a href="{{ route('admin.referentiel.index', ['tab' => $key]) }}"
               class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $tab === $key ? 'border-primary bg-primary text-white' : 'border-border bg-surface text-foreground hover:bg-muted' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    @if ($tab === 'affectations')
        <x-card title="Affectations Classe × ECUE × Enseignant" subtitle="Pivot N:M (Q6) — supporte enseignant_id et salle_id nullables (ex. STIM511)">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-muted text-muted-foreground uppercase">
                        <tr>
                            <th class="px-2 py-2">Classe</th>
                            <th class="px-2 py-2">Sem.</th>
                            <th class="px-2 py-2">ECUE</th>
                            <th class="px-2 py-2">Enseignant</th>
                            <th class="px-2 py-2">Salle</th>
                            <th class="px-2 py-2">Créneau EDT</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($affectations as $aff)
                            <tr>
                                <td class="px-2 py-2 font-mono font-semibold">{{ $aff->classe->code }}</td>
                                <td class="px-2 py-2">{{ $aff->semestre }}</td>
                                <td class="px-2 py-2">
                                    <span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span>
                                    — {{ $aff->ecue->intitule }}
                                    @if ($aff->ecue->has_tp) <x-badge variant="info">TP</x-badge> @endif
                                </td>
                                <td class="px-2 py-2">
                                    @if ($aff->enseignant)
                                        {{ $aff->enseignant->nom_affiche_edt }}
                                    @else
                                        <x-badge variant="warning">Non affecté</x-badge>
                                    @endif
                                </td>
                                <td class="px-2 py-2">{{ $aff->salle?->code ?? '—' }}</td>
                                <td class="px-2 py-2 text-muted-foreground">{{ $aff->creneau_edt ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @elseif ($tab === 'enseignants')
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <x-card title="Enseignants réels ITER" subtitle="Entités métier pures — aucun accès en ligne (Q19)" class="lg:col-span-2">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-muted text-muted-foreground uppercase">
                            <tr>
                                <th class="px-2 py-2">Matricule</th>
                                <th class="px-2 py-2">Nom affiché EDT</th>
                                <th class="px-2 py-2">Statut</th>
                                <th class="px-2 py-2">Grade / CTS</th>
                                <th class="px-2 py-2 text-right">Cours</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($enseignants as $ens)
                                <tr>
                                    <td class="px-2 py-2 font-mono">{{ $ens->matricule_interne }}</td>
                                    <td class="px-2 py-2 font-semibold">{{ $ens->nom_affiche_edt }}</td>
                                    <td class="px-2 py-2">
                                        <x-badge :variant="$ens->isPermanentCames() ? 'primary' : 'neutral'">{{ $ens->statut }}</x-badge>
                                    </td>
                                    <td class="px-2 py-2">{{ $ens->grade_cames ?? '—' }} {{ $ens->cts_cames ? '/ '.$ens->cts_cames : '' }}</td>
                                    <td class="px-2 py-2 text-right font-mono">{{ $ens->affectations_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card title="Ajouter un enseignant">
                <form method="POST" action="{{ route('admin.referentiel.enseignants.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="font-semibold">Matricule interne *</label>
                        <input name="matricule_interne" value="{{ old('matricule_interne') }}" required placeholder="ENS-023" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="font-semibold">Civilité</label>
                            <input name="civilite" value="{{ old('civilite', 'M.') }}" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                        </div>
                        <div class="col-span-2">
                            <label class="font-semibold">Nom *</label>
                            <input name="nom" value="{{ old('nom') }}" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                        </div>
                    </div>
                    <div>
                        <label class="font-semibold">Prénoms (facultatif)</label>
                        <input name="prenoms" value="{{ old('prenoms') }}" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="font-semibold">Statut RH *</label>
                        <select name="statut" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                            <option value="permanent">Permanent (éligible CAMES)</option>
                            <option value="vacataire">Vacataire</option>
                            <option value="associe">Associé</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="font-semibold">Grade CAMES</label>
                            <input name="grade_cames" value="{{ old('grade_cames') }}" placeholder="MA / MC / PT" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="font-semibold">CTS</label>
                            <input name="cts_cames" value="{{ old('cts_cames') }}" placeholder="STI / MPC" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                        </div>
                    </div>
                    <x-button type="submit" size="sm" class="w-full">Enregistrer</x-button>
                </form>
            </x-card>
        </div>
    @elseif ($tab === 'maquettes')
        <x-card title="Maquettes pédagogiques UE / ECUE" subtitle="Nomenclature officielle STxxSU → STxxSUE">
            <div class="space-y-3">
                @foreach ($ues as $ue)
                    <div class="rounded-md border border-border-subtle p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-bold text-primary">{{ $ue->code }}</span>
                                <span class="ml-1 text-sm font-semibold">{{ $ue->intitule }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <x-badge>{{ $ue->niveau }} · {{ $ue->semestre }}</x-badge>
                                <x-badge variant="info">{{ $ue->filiere->code }}</x-badge>
                            </div>
                        </div>
                        <ul class="mt-2 space-y-1 pl-3 text-xs">
                            @foreach ($ue->ecues as $ecue)
                                <li class="flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle pt-1">
                                    <span>
                                        <code class="font-mono font-semibold text-foreground">{{ $ecue->code }}</code>
                                        {{ $ecue->intitule }}
                                    </span>
                                    <span class="text-muted-foreground">
                                        CM {{ $ecue->vh_cm }}h · TD {{ $ecue->vh_td }}h · TP {{ $ecue->vh_tp }}h
                                        @if ($ecue->has_tp) <x-badge variant="success">TP actif</x-badge> @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </x-card>
    @elseif ($tab === 'salles')
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <x-card title="Salles du campus Marcory Zone 4C" class="lg:col-span-2">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($salles as $salle)
                        <div class="rounded-md border border-border-subtle p-3 text-xs">
                            <p class="font-mono font-bold text-primary">{{ $salle->code }}</p>
                            <p class="text-foreground">{{ $salle->intitule }}</p>
                            <p class="text-muted-foreground">{{ $salle->batiment_ou_zone ?? 'Campus Marcory' }}</p>
                        </div>
                    @endforeach
                </div>
            </x-card>
            <x-card title="Ajouter une salle">
                <form method="POST" action="{{ route('admin.referentiel.salles.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="font-semibold">Code *</label>
                        <input name="code" value="{{ old('code') }}" required placeholder="SALLE B21" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="font-semibold">Intitulé *</label>
                        <input name="intitule" value="{{ old('intitule') }}" required class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="font-semibold">Bâtiment / zone</label>
                        <input name="batiment_ou_zone" value="{{ old('batiment_ou_zone', 'Bâtiment B — Marcory Zone 4C') }}" class="mt-1 w-full rounded border border-border px-2.5 py-1.5">
                    </div>
                    <x-button type="submit" size="sm" class="w-full">Ajouter la salle</x-button>
                </form>
            </x-card>
        </div>
    @else
        <x-card title="Classes / groupes ITER" subtitle="Les effectifs attendus sont saisis manuellement à chaque campagne (campagne_classes)">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border bg-muted text-muted-foreground uppercase">
                    <tr>
                        <th class="px-2 py-2">Code</th>
                        <th class="px-2 py-2">Intitulé</th>
                        <th class="px-2 py-2">Niveau</th>
                        <th class="px-2 py-2">Filière</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($classes as $cl)
                        <tr>
                            <td class="px-2 py-2 font-mono font-bold text-primary">{{ $cl->code }}</td>
                            <td class="px-2 py-2">{{ $cl->intitule }}</td>
                            <td class="px-2 py-2">{{ $cl->niveau }}</td>
                            <td class="px-2 py-2"><x-badge variant="info">{{ $cl->filiere->code }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    @endif
@endsection
