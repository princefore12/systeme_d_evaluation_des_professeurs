@extends('layouts.admin')
@section('title', 'Synthèses CAMES')
@section('header', 'Fiches Synthèses CAMES (CCI 2024–2028)')
@section('subheader', '25 critères réglementaires · 5 garde-fous Note 139.2025 · Scellement SHA-256 et remise en entretien humain')

@section('content')
    @php
        $totalSyn = $syntheses->count();
        $brouillonsCount = $syntheses->where('statut', 'brouillon')->count();
        $valideesCount = $syntheses->where('statut', 'validee')->count();
        $remisesCount = $syntheses->where('statut', 'remise_entretien')->count();

        $synMeta = $syntheses->map(fn ($s): array => [
            'id' => $s->id,
            'status' => $s->statut,
            'search' => implode(' ', array_filter([
                $s->affectation->ecue->code,
                $s->affectation->ecue->intitule,
                $s->affectation->classe->code,
                $s->affectation->enseignant?->nom_affiche_edt,
                $s->campagne->titre,
            ])),
        ])->values()->all();
    @endphp

    <div x-data="syntheseListFilter({ items: @js($synMeta) })" class="space-y-6">
        @if (session('integrity_check'))
            @php $ic = session('integrity_check'); @endphp
            <x-alert :variant="$ic['intact'] ? 'success' : 'danger'"
                     :title="$ic['intact'] ? 'Intégrité cryptographique confirmée ('.$ic['ecue_code'].' · '.$ic['classe_code'].')' : 'Alerte d’intégrité détectée ('.$ic['ecue_code'].' · '.$ic['classe_code'].')'">
                <p class="text-xs">
                    Vérification effectuée le {{ $ic['verifie_le'] }}.
                    @if (! $ic['fichier_present'])
                        Le fichier PDF scellé est introuvable sur le disque sécurisé.
                    @elseif ($ic['intact'])
                        L’empreinte SHA-256 recalculée correspond exactement à la signature officielle archivée.
                    @else
                        L’empreinte SHA-256 du fichier ne correspond plus à la signature officielle enregistrée.
                    @endif
                </p>
                <div class="mt-2 space-y-1 font-mono text-[11px] break-all">
                    <p><strong>Archivée :</strong> {{ $ic['enregistree'] }}</p>
                    <p><strong>Calculée :</strong> {{ $ic['calculee'] ?? 'Fichier absent' }}</p>
                </div>
            </x-alert>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total synthèses" :value="$totalSyn" hint="Dossiers créés sur le département" accent="primary" />
            <x-stat-card label="Brouillons" :value="$brouillonsCount" hint="En cours de rédaction / contrôle" accent="gold" />
            <x-stat-card label="Validées & scellées" :value="$valideesCount" hint="Signature PDF SHA-256 verrouillée" accent="success" />
            <x-stat-card label="Remises en entretien" :value="$remisesCount" hint="Remise physique au titulaire" accent="info" />
        </div>

        <x-card title="Registre des synthèses CAMES"
                subtitle="Vérifiez à tout moment l’authenticité SHA-256 d’un PDF scellé"
                :padded="$syntheses->isEmpty()">
            @if ($syntheses->isEmpty())
                <x-empty-state title="Aucune synthèse CAMES créée"
                               description="Ouvrez les résultats d’une campagne et cliquez sur « Synthèse CAMES » sur un enseignement éligible." />
            @else
                <div class="flex flex-col gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher ECUE, classe, enseignant ou campagne…"
                               aria-label="Rechercher une synthèse CAMES"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrer par statut">
                        @foreach (['all' => 'Toutes', 'brouillon' => 'Brouillons', 'validee' => 'Validées', 'remise_entretien' => 'Remises'] as $k => $lbl)
                            <button type="button"
                                    @click="status = '{{ $k }}'"
                                    :aria-pressed="status === '{{ $k }}' ? 'true' : 'false'"
                                    :class="status === '{{ $k }}' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                    class="min-h-9 cursor-pointer rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                {{ $lbl }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">ECUE / Classe</th>
                                <th class="px-3 py-2.5">Titulaire</th>
                                <th class="px-3 py-2.5">Échantillon</th>
                                <th class="px-3 py-2.5">Statut</th>
                                <th class="px-3 py-2.5">Empreinte SHA-256</th>
                                <th class="px-4 py-2.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach ($syntheses as $s)
                                <tr x-show="matches({{ $s->id }})" class="transition-colors hover:bg-surface-subtle">
                                    <td class="px-4 py-3">
                                        <span class="font-mono font-bold text-primary">{{ $s->affectation->ecue->code }}</span>
                                        <span class="font-mono text-muted-foreground">({{ $s->affectation->classe->code }})</span>
                                        <p class="mt-0.5 text-[11px] text-muted-foreground">{{ $s->campagne->titre }}</p>
                                    </td>
                                    <td class="px-3 py-3 text-foreground">{{ $s->affectation->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</td>
                                    <td class="px-3 py-3 font-mono tabular-nums">N = {{ $s->effectif_echantillon_retenu }}</td>
                                    <td class="px-3 py-3">
                                        @if ($s->statut === 'remise_entretien')
                                            <x-badge variant="info" :dot="true">Remise en entretien</x-badge>
                                        @elseif ($s->statut === 'validee')
                                            <x-badge variant="success" :dot="true">Validée &amp; scellée</x-badge>
                                        @else
                                            <x-badge variant="warning" :dot="true">Brouillon</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        @if ($s->pdf_sha256)
                                            <div class="flex items-center gap-1.5">
                                                <code class="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] text-foreground">{{ substr($s->pdf_sha256, 0, 16) }}…</code>
                                                <button type="button"
                                                        @click="copySha(@js($s->pdf_sha256), {{ $s->id }})"
                                                        class="cursor-pointer rounded border border-border bg-surface px-1.5 py-0.5 text-[10px] font-semibold text-muted-foreground hover:bg-muted hover:text-foreground">
                                                    <span x-text="copiedId === {{ $s->id }} ? 'Copié' : 'Copier'">Copier</span>
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-muted-foreground">Non scellée</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            @if ($s->estVerrouillee())
                                                <form method="POST" action="{{ route('admin.syntheses.verify', $s) }}">
                                                    @csrf
                                                    <x-button type="submit" variant="ghost" size="sm">Vérifier SHA-256</x-button>
                                                </form>
                                                @if (auth()->user()->isDirection())
                                                    <x-button :href="route('admin.syntheses.download-pdf', $s)" variant="secondary" size="sm">PDF scellé</x-button>
                                                @endif
                                            @endif
                                            <x-button :href="route('admin.syntheses.edit', [$s->campagne_id, $s->affectation_id])" variant="outline" size="sm">Ouvrir</x-button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-8 text-center">
                    <p class="text-sm font-bold text-foreground">Aucune synthèse ne correspond à votre filtre</p>
                    <div class="mt-3">
                        <x-button type="button" variant="outline" size="sm" @click="reset()">Réinitialiser les filtres</x-button>
                    </div>
                </div>
            @endif
        </x-card>
    </div>
@endsection
