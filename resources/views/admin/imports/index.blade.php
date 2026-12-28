@extends('layouts.admin')
@section('title', 'Imports CSV / Excel')
@section('header', 'Imports Scolarité CSV / Excel')
@section('subheader', 'Gabarits transactionnels officiels — aucune liste nominative d’étudiants n’est jamais importée')

@section('content')
    <!-- Bandeau d'ordre recommandé -->
    <section class="bg-authority-panel anim-enter mb-6 rounded-2xl border border-white/10 p-5 text-white shadow-[var(--shadow-card)] sm:p-6">
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent-gold-border">Ordre d’importation recommandé</p>
        <ol class="mt-3 grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2 lg:grid-cols-4">
            <li class="flex items-center gap-2.5 rounded-xl border border-white/12 bg-white/8 px-3 py-2.5">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-accent-gold/25 font-mono font-bold text-accent-gold-border">1</span>
                <span><strong>Salles</strong> du campus</span>
            </li>
            <li class="flex items-center gap-2.5 rounded-xl border border-white/12 bg-white/8 px-3 py-2.5">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-accent-gold/25 font-mono font-bold text-accent-gold-border">2</span>
                <span><strong>Enseignants</strong> ITER</span>
            </li>
            <li class="flex items-center gap-2.5 rounded-xl border border-white/12 bg-white/8 px-3 py-2.5">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-accent-gold/25 font-mono font-bold text-accent-gold-border">3</span>
                <span><strong>Maquettes UE / ECUE</strong></span>
            </li>
            <li class="flex items-center gap-2.5 rounded-xl border border-white/12 bg-white/8 px-3 py-2.5">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-accent-gold/25 font-mono font-bold text-accent-gold-border">4</span>
                <span><strong>Affectations</strong> de cours</span>
            </li>
        </ol>
        <p class="mt-3 text-[11px] text-sidebar-muted">
            Formats acceptés : <strong>.csv (UTF-8)</strong> et <strong>.xlsx</strong> (max 10 Mo). Les réimports sont idempotents et mis à jour sans créer de doublons.
        </p>
    </section>

    @if (session('import_report'))
        @php $rep = session('import_report'); @endphp
        <x-card title="Rapport du dernier import ({{ $rep['type'] }})" class="mb-6" accent="gold">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-xl border border-success-border bg-success-muted/60 p-3 text-center">
                    <p class="font-display text-2xl font-extrabold text-success tabular-nums">{{ $rep['created'] }}</p>
                    <p class="text-xs font-semibold text-foreground">Créées</p>
                </div>
                <div class="rounded-xl border border-info-border bg-info-muted/60 p-3 text-center">
                    <p class="font-display text-2xl font-extrabold text-info tabular-nums">{{ $rep['updated'] }}</p>
                    <p class="text-xs font-semibold text-foreground">Mises à jour</p>
                </div>
                <div class="rounded-xl border border-warning-border bg-warning-muted/60 p-3 text-center">
                    <p class="font-display text-2xl font-extrabold text-warning tabular-nums">{{ count($rep['warnings']) }}</p>
                    <p class="text-xs font-semibold text-foreground">Avertissements</p>
                </div>
                <div class="rounded-xl border border-destructive-border bg-destructive-muted/60 p-3 text-center">
                    <p class="font-display text-2xl font-extrabold text-destructive tabular-nums">{{ count($rep['errors']) }}</p>
                    <p class="text-xs font-semibold text-foreground">Erreurs</p>
                </div>
            </div>
            @if (! empty($rep['warnings']))
                <details class="mt-4 rounded-xl border border-warning-border bg-warning-muted/40 p-3" open>
                    <summary class="cursor-pointer text-xs font-bold text-warning">Détail des avertissements ({{ count($rep['warnings']) }})</summary>
                    <ul class="mt-2 list-disc space-y-0.5 pl-5 text-xs text-foreground">
                        @foreach (array_slice($rep['warnings'], 0, 20) as $w)
                            <li>{{ $w }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif
            @if (! empty($rep['errors']))
                <details class="mt-3 rounded-xl border border-destructive-border bg-destructive-muted/40 p-3" open>
                    <summary class="cursor-pointer text-xs font-bold text-destructive">Détail des erreurs ({{ count($rep['errors']) }})</summary>
                    <ul class="mt-2 list-disc space-y-0.5 pl-5 text-xs text-foreground">
                        @foreach (array_slice($rep['errors'], 0, 20) as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </x-card>
    @endif

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        @php $stepIndex = 1; @endphp
        @foreach ($types as $type => $label)
            <x-card :title="$stepIndex++.'. '.$label">
                <x-slot:actions>
                    <x-button :href="route('admin.imports.template', $type)" variant="outline" size="sm">
                        Modèle .xlsx
                    </x-button>
                </x-slot:actions>

                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-muted-foreground">Colonnes attendues</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($headersMap[$type] as $col)
                            <span class="rounded-md border border-border-subtle bg-surface-subtle px-2 py-0.5 font-mono text-[11px] font-semibold text-foreground">{{ $col }}</span>
                        @endforeach
                    </div>
                </div>

                <form method="POST"
                      action="{{ route('admin.imports.store', $type) }}"
                      enctype="multipart/form-data"
                      x-data="{ fileName: '' }"
                      class="mt-4 space-y-3">
                    @csrf
                    <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-border bg-surface-subtle px-4 py-5 text-center transition-colors hover:border-primary/50 hover:bg-primary-muted/25 focus-within:border-primary focus-within:ring-2 focus-within:ring-ring/25">
                        <svg class="h-6 w-6 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>
                        </svg>
                        <span class="mt-2 text-xs font-semibold text-foreground" x-text="fileName ? fileName : 'Choisir un fichier .csv ou .xlsx'">
                            Choisir un fichier .csv ou .xlsx
                        </span>
                        <span class="mt-0.5 text-[11px] text-muted-foreground">Taille maximale : 10 Mo</span>
                        <input type="file"
                               name="fichier"
                               accept=".csv,.txt,.xlsx"
                               required
                               @change="fileName = $event.target.files[0]?.name || ''"
                               class="sr-only">
                    </label>

                    <div class="flex justify-end">
                        <x-button type="submit" size="sm">Lancer l’importation</x-button>
                    </div>
                </form>
            </x-card>
        @endforeach
    </div>
@endsection
