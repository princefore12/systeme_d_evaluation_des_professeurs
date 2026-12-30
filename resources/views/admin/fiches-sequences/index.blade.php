@extends('layouts.admin')
@section('title', 'Fiches de séquence')
@section('header', 'Suivi des fiches de séquence UTT-LOKO')
@section('subheader', 'Saisie séance par séance jusqu’à épuisement du volume horaire, événements perturbateurs et modèles PDF pré-remplis')

@section('content')
    @php
        $totalAff = $affectations->count();
        $aTempsCount = $affectations->filter(fn ($a): bool => $a->ficheSequence?->statut_depot === 'deposee_a_temps')->count();
        $retardCount = $affectations->filter(fn ($a): bool => $a->ficheSequence?->statut_depot === 'deposee_retard')->count();
        $nonDeposeeCount = $totalAff - $aTempsCount - $retardCount;
        $totalSeances = (int) $affectations->sum('seances_sequences_count');
        $totalIncidents = (int) $affectations->sum('incidents_count');

        $fsItems = $affectations->map(function ($aff): array {
            $statut = $aff->ficheSequence?->statut_depot ?? 'non_deposee';

            return [
                'id' => $aff->id,
                'status' => $statut,
                'search' => implode(' ', array_filter([
                    $aff->classe->code,
                    $aff->ecue->code,
                    $aff->ecue->intitule,
                    $aff->enseignant?->nom_affiche_edt,
                ])),
            ];
        })->values()->all();
    @endphp

    <div x-data="ficheSequenceListFilter({ items: @js($fsItems) })" class="space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Enseignements suivis" :value="$totalAff" :hint="$totalSeances.' séance(s) archivée(s)'" accent="primary" />
            <x-stat-card label="Déposées à temps" :value="$aTempsCount" hint="Fiches enregistrées et conformes" accent="success" />
            <x-stat-card label="Incidents signalés" :value="$totalIncidents" :hint="$retardCount.' cours en retard de dépôt'" accent="gold" />
            <x-stat-card label="Non déposées" :value="$nonDeposeeCount" hint="Aucune fiche encore saisie" accent="warning" />
        </div>

        <x-card title="Suivi des fiches de séquence par enseignement"
                subtitle="Cliquez sur « Saisir / Suivre » pour enregistrer chaque séance signée ou sur « PDF » pour imprimer la fiche officielle pré-remplie"
                :padded="false">
            <div class="flex flex-col gap-3 border-b border-border-subtle bg-surface-subtle/60 p-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher classe, ECUE ou enseignant…"
                               aria-label="Rechercher une fiche de séquence"
                               class="min-h-9.5 w-full rounded-lg border border-border bg-surface pl-9 pr-3 text-sm focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    @if (auth()->user()->filiere_id === null)
                        <form method="GET" action="{{ route('admin.fiches-sequences.index') }}">
                            <select name="filiere_id"
                                    aria-label="Filtrer par filière"
                                    onchange="this.form.submit()"
                                    class="min-h-9.5 rounded-lg border border-border bg-surface px-3 text-xs font-semibold text-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="">Toutes les filières</option>
                                @foreach ($filieres as $fil)
                                    <option value="{{ $fil->id }}" @selected((string) $filiereId === (string) $fil->id)>{{ $fil->code }} — {{ $fil->intitule }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>

                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrer par statut de dépôt">
                    @foreach (['all' => 'Toutes', 'non_deposee' => 'Non déposées', 'deposee_retard' => 'En retard', 'deposee_a_temps' => 'À temps'] as $stKey => $stLabel)
                        <button type="button"
                                @click="status = '{{ $stKey }}'"
                                :aria-pressed="status === '{{ $stKey }}' ? 'true' : 'false'"
                                :class="status === '{{ $stKey }}' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                class="min-h-9 cursor-pointer rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            {{ $stLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border bg-surface-subtle uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2.5">Classe</th>
                            <th class="px-3 py-2.5">ECUE / Intervenant</th>
                            <th class="px-3 py-2.5">Séances</th>
                            <th class="px-3 py-2.5">Dépôt</th>
                            <th class="min-w-44 px-3 py-2.5">Progression horaire</th>
                            <th class="px-4 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($affectations as $aff)
                            @php
                                $fs = $aff->ficheSequence;
                                $vhPrevu = $fs?->vh_prevu_total ?: $aff->ecue->volumeHoraireTotal();
                                $seancesMin = (int) ($aff->seances_minutes_sum ?? 0);
                                $realiseMin = $aff->seances_sequences_count > 0 ? $seancesMin : (($fs?->vh_realise_total ?? 0) * 60);
                                $resteMin = max(0, ($vhPrevu * 60) - $realiseMin);
                                $pct = $vhPrevu > 0 ? (int) min(100, round(($realiseMin / ($vhPrevu * 60)) * 100)) : 0;
                                $ratio = $vhPrevu > 0 ? number_format(min(1, $realiseMin / ($vhPrevu * 60)), 4, '.', '') : '0';
                            @endphp
                            <tr x-show="matches({{ $aff->id }})" class="transition-colors hover:bg-surface-subtle">
                                <td class="px-4 py-3 font-mono font-bold text-foreground">{{ $aff->classe->code }}</td>
                                <td class="px-3 py-3">
                                    <div>
                                        <span class="font-mono font-bold text-primary">{{ $aff->ecue->code }}</span>
                                        <span class="font-medium text-foreground">{{ $aff->ecue->intitule }}</span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-muted-foreground">{{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap items-center gap-1">
                                        <x-badge :variant="$aff->seances_sequences_count > 0 ? 'info' : 'neutral'">
                                            {{ $aff->seances_sequences_count }} séance(s)
                                        </x-badge>
                                        @if ($aff->incidents_count > 0)
                                            <x-badge variant="warning" :dot="true">{{ $aff->incidents_count }} incident(s)</x-badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    @if ($fs && $fs->statut_depot === 'deposee_a_temps')
                                        <x-badge variant="success" :dot="true">À temps</x-badge>
                                    @elseif ($fs && $fs->statut_depot === 'deposee_retard')
                                        <x-badge variant="warning" :dot="true">En retard</x-badge>
                                    @else
                                        <x-badge variant="danger" :dot="true">Non déposée</x-badge>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="mb-1 flex items-center justify-between gap-2 font-mono text-[11px] tabular-nums">
                                        <span class="font-semibold text-foreground">{{ \App\Models\FicheSequence::formatMinutes($realiseMin) }} / {{ $vhPrevu }}h</span>
                                        <span class="{{ $pct >= 100 ? 'font-bold text-success' : 'text-muted-foreground' }}">
                                            {{ $pct >= 100 ? 'Terminé' : 'Reste '.\App\Models\FicheSequence::formatMinutes($resteMin) }}
                                        </span>
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                        <div class="progress-fill-gpu h-full w-full rounded-full {{ $pct >= 80 ? 'bg-success' : ($pct >= 40 ? 'bg-accent-gold-bright' : 'bg-border') }}"
                                             style="transform: scaleX({{ $ratio }});"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <x-button :href="route('admin.fiches-sequences.pdf-vierge', $aff)" variant="ghost" size="sm" title="Imprimer la fiche officielle UTT-LOKO pré-remplie">PDF</x-button>
                                        <x-button :href="route('admin.fiches-sequences.edit', $aff)" variant="outline" size="sm">Saisir / Suivre</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div x-show="visibleCount() === 0" x-cloak class="border-t border-border-subtle p-8 text-center">
                <p class="text-sm font-bold text-foreground">Aucune fiche ne correspond à votre filtre</p>
                <div class="mt-3">
                    <x-button type="button" variant="outline" size="sm" @click="reset()">Réinitialiser les filtres</x-button>
                </div>
            </div>
        </x-card>
    </div>
@endsection
