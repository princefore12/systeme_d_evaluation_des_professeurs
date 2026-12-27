@extends('layouts.admin')
@section('title', 'Synthèse CAMES '.$affectation->ecue->code)
@section('header', 'Fiche Synthèse CAMES — '.$affectation->ecue->code)
@section('subheader', $affectation->ecue->intitule.' · '.($affectation->enseignant?->nom_affiche_edt ?? 'Non affecté').' · N = '.$agg['n_repondants'])

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.syntheses.index') }}" class="text-xs font-semibold text-primary underline underline-offset-2">&larr; Retour aux synthèses</a>
    </div>

    @if (! empty($anomalies))
        <x-alert variant="warning" class="mb-4">
            <p class="font-bold">Points bloquants avant export PDF officiel (Note CAMES 139.2025) :</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                @foreach ($anomalies as $an)
                    <li>{{ $an }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <x-card title="Rédaction des 3 encadrés qualitatifs &amp; engagement éthique">
        <form method="POST" action="{{ route('admin.syntheses.save', [$campagne, $affectation]) }}" class="space-y-4 text-sm">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold">Lettre de désignation *</label>
                    <select name="designation_evaluateur_id" @disabled($synthese?->estVerrouillee()) required class="mt-1 w-full rounded border border-border px-2.5 py-2 text-sm">
                        <option value="">— Choisir —</option>
                        @foreach ($designations as $d)
                            <option value="{{ $d->id }}" @selected(old('designation_evaluateur_id', $synthese?->designation_evaluateur_id) == $d->id)>
                                {{ $d->reference_lettre }} — {{ $d->user->nom_complet }} ({{ $d->date_signature_lettre->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold">Évaluateur pédagogique (personne distincte) *</label>
                    <input name="evaluateur_pedagogique_nom" @disabled($synthese?->estVerrouillee()) required
                           value="{{ old('evaluateur_pedagogique_nom', $synthese?->evaluateur_pedagogique_nom) }}"
                           class="mt-1 w-full rounded border border-border px-2.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold">Date de la Fiche Synthèse *</label>
                    <input type="date" name="date_fiche_synthese" @disabled($synthese?->estVerrouillee()) required
                           value="{{ old('date_fiche_synthese', $synthese?->date_fiche_synthese?->toDateString() ?? now()->toDateString()) }}"
                           class="mt-1 w-full rounded border border-border px-2.5 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold">Encadré 1 — Récapitulatif des points forts cités par les étudiants *</label>
                <textarea name="encadre_forts" rows="3" @disabled($synthese?->estVerrouillee()) required class="mt-1 w-full rounded border border-border px-3 py-2 text-sm">{{ old('encadre_forts', $synthese?->encadre_forts) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold">Encadré 2 — Synthèse des aspects du cours à améliorer *</label>
                <textarea name="encadre_ameliorer" rows="3" @disabled($synthese?->estVerrouillee()) required class="mt-1 w-full rounded border border-border px-3 py-2 text-sm">{{ old('encadre_ameliorer', $synthese?->encadre_ameliorer) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold">Encadré 3 — Remarques, précisions et suggestions complémentaires *</label>
                <textarea name="encadre_remarques" rows="3" @disabled($synthese?->estVerrouillee()) required class="mt-1 w-full rounded border border-border px-3 py-2 text-sm">{{ old('encadre_remarques', $synthese?->encadre_remarques) }}</textarea>
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold">
                <input type="checkbox" name="code_ethique_cames_accepte" value="1" @disabled($synthese?->estVerrouillee())
                       @checked(old('code_ethique_cames_accepte', $synthese?->code_ethique_cames_accepte)) class="h-4 w-4 rounded border-border text-primary">
                Je déclare respecter le Code d’Éthique et de Déontologie du CAMES.
            </label>

            @if (! $synthese?->estVerrouillee())
                <div class="flex justify-end">
                    <x-button type="submit">Enregistrer le brouillon</x-button>
                </div>
            @endif
        </form>

        @if ($synthese && auth()->user()->isDirection())
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                <div class="text-xs text-muted-foreground">
                    Statut actuel : <strong>{{ $synthese->statut }}</strong>
                    @if ($synthese->pdf_sha256)
                        · SHA-256 : <code class="font-mono text-[11px]">{{ $synthese->pdf_sha256 }}</code>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.syntheses.export-pdf', $synthese) }}">
                        @csrf
                        <x-button type="submit" variant="secondary" size="sm">
                            {{ $synthese->estVerrouillee() ? 'Télécharger PDF scellé (SHA-256)' : 'Exporter PDF CAMES (25 lignes + SHA-256)' }}
                        </x-button>
                    </form>
                    @if ($synthese->statut === 'validee')
                        <form method="POST" action="{{ route('admin.syntheses.remettre', $synthese) }}">
                            @csrf
                            <x-button type="submit" variant="success" size="sm">Marquer remise en entretien (Q18)</x-button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </x-card>
@endsection
