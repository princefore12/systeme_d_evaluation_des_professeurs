@extends('layouts.admin')
@section('title', 'Désignations CAMES 139.2025')
@section('header', 'Lettres de désignation des évaluateurs')
@section('subheader', 'Exigence Note CAMES 139.2025 : date de signature strictement antérieure à la Fiche Synthèse')

@section('content')
    @php
        $totalLettres = $designations->count();
        $evaluateursCount = $designations->pluck('user_id')->unique()->count();
        $scansCount = $designations->whereNotNull('fichier_lettre_path')->count();

        $desItems = $designations->map(fn ($d): array => [
            'id' => $d->id,
            'search' => implode(' ', array_filter([
                $d->reference_lettre,
                $d->user->nom_complet,
                $d->autorite_signataire,
                $d->anneeAcademique->libelle,
            ])),
        ])->values()->all();
    @endphp

    <div x-data="designationListFilter({ items: @js($desItems) })" class="space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card label="Lettres officielles" :value="$totalLettres" hint="Archivées pour le département ITER" accent="primary" />
            <x-stat-card label="Évaluateurs désignés" :value="$evaluateursCount" hint="Comptes back-office habilités" accent="gold" />
            <x-stat-card label="Justificatifs scannés" :value="$scansCount" hint="Stockés sur disque privé sécurisé" accent="success" />
        </div>

        <x-card title="Registre des lettres de désignation"
                subtitle="Réservé au Directeur ITER — téléchargement privé des scans signés"
                :padded="$designations->isEmpty()">
            <x-slot:actions>
                <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-designation')">Enregistrer une lettre</x-button>
            </x-slot:actions>

            @if ($designations->isEmpty())
                <x-empty-state title="Aucune lettre de désignation enregistrée"
                               description="Enregistrez une lettre officielle signée avant la date de rédaction des Fiches Synthèses CAMES.">
                    <x-slot:action>
                        <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-designation')">Ajouter une première lettre</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="border-b border-border-subtle bg-surface-subtle/60 p-4">
                    <div class="relative max-w-md">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher référence, évaluateur ou signataire…"
                               aria-label="Rechercher une lettre de désignation"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Référence</th>
                                <th class="px-3 py-2.5">Année</th>
                                <th class="px-3 py-2.5">Évaluateur désigné</th>
                                <th class="px-3 py-2.5">Signature</th>
                                <th class="px-3 py-2.5">Autorité signataire</th>
                                <th class="px-3 py-2.5 text-center">Synthèses</th>
                                <th class="px-4 py-2.5 text-right">Scan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($designations as $d)
                                <tr x-show="matches({{ $d->id }})" class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-3 font-mono font-bold text-primary">{{ $d->reference_lettre }}</td>
                                    <td class="px-3 py-3 font-mono text-muted-foreground">{{ $d->anneeAcademique->libelle }}</td>
                                    <td class="px-3 py-3 font-semibold text-foreground">{{ $d->user->nom_complet }}</td>
                                    <td class="px-3 py-3 font-mono tabular-nums">{{ $d->date_signature_lettre->format('d/m/Y') }}</td>
                                    <td class="px-3 py-3 text-foreground">{{ $d->autorite_signataire }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <x-badge variant="neutral">{{ $d->syntheses_cames_count }}</x-badge>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($d->fichier_lettre_path)
                                            <x-button :href="route('admin.designations.lettre', $d)" variant="outline" size="sm">Télécharger le scan</x-button>
                                        @else
                                            <span class="text-muted-foreground">Aucun scan</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-8 text-center text-xs text-muted-foreground">
                    Aucune lettre ne correspond à votre recherche.
                </div>
            @endif
        </x-card>

        <x-modal name="create-designation" title="Enregistrer une lettre de désignation (Note 139.2025)" max-width="lg" :default-open="$errors->any()">
            <form method="POST" action="{{ route('admin.designations.store') }}" enctype="multipart/form-data" x-data="{ fileName: '' }" class="space-y-4 text-xs">
                @csrf
                @if ($errors->any())
                    <x-alert variant="danger">{{ $errors->first() }}</x-alert>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="des_user_id" class="block font-bold text-foreground">Évaluateur désigné *</label>
                        <select id="des_user_id" name="user_id" required class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs focus:border-primary focus:bg-surface">
                            @foreach ($evaluateurs as $ev)
                                <option value="{{ $ev->id }}" @selected(old('user_id') == $ev->id)>{{ $ev->nom_complet }} ({{ $ev->roleLabel() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="des_annee_id" class="block font-bold text-foreground">Année académique *</label>
                        <select id="des_annee_id" name="annee_academique_id" required class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs focus:border-primary focus:bg-surface">
                            @foreach ($annees as $an)
                                <option value="{{ $an->id }}" @selected(old('annee_academique_id', $an->is_courante ? $an->id : null) == $an->id)>{{ $an->libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="des_ref" class="block font-bold text-foreground">Référence officielle *</label>
                        <input id="des_ref" name="reference_lettre" value="{{ old('reference_lettre') }}" required placeholder="UTT-ITER/DIR/2026/014"
                               class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 font-mono text-xs focus:border-primary focus:bg-surface">
                    </div>
                    <div>
                        <label for="des_date" class="block font-bold text-foreground">Date de signature *</label>
                        <input id="des_date" type="date" name="date_signature_lettre" value="{{ old('date_signature_lettre') }}" required
                               class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 font-mono text-xs focus:border-primary focus:bg-surface">
                    </div>
                </div>

                <div>
                    <label for="des_autorite" class="block font-bold text-foreground">Autorité signataire *</label>
                    <input id="des_autorite" name="autorite_signataire" value="{{ old('autorite_signataire', 'M. GNENESSIO ROBERT — Directeur ITER') }}" required
                           class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs focus:border-primary focus:bg-surface">
                </div>

                <div>
                    <span class="block font-bold text-foreground">Scan de la lettre signée (PDF, JPG ou PNG — max. 5 Mo)</span>
                    <label for="fichier_lettre"
                           class="mt-1.5 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-border bg-surface-subtle px-4 py-5 text-center transition-colors hover:border-primary/60 focus-within:border-primary focus-within:ring-2 focus-within:ring-ring/25">
                        <input id="fichier_lettre"
                               type="file"
                               name="fichier_lettre"
                               accept=".pdf,.jpg,.jpeg,.png"
                               @change="fileName = $event.target.files[0]?.name || ''"
                               class="sr-only">
                        <span class="font-semibold text-foreground" x-text="fileName ? 'Fichier prêt : ' + fileName : 'Cliquez pour sélectionner le scan signé'"></span>
                        <span class="mt-1 text-[11px] text-muted-foreground">Stockage privé sécurisé (accès restreint au Directeur et au titulaire)</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-designation')">Annuler</x-button>
                    <x-button type="submit">Enregistrer la lettre</x-button>
                </div>
            </form>
        </x-modal>
    </div>
@endsection
