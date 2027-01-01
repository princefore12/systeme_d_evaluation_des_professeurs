@extends('layouts.evaluer')
@section('title', 'Volets à évaluer')

@section('content')
    @php
        $campagne = $status['campagne'];
        $classe = $status['classe'];
        $affectations = $status['affectations'];
        $semestrielOuvert = (bool) $status['volet_semestriel_ouvert'];
        $semestrielEvalue = (bool) $status['volet_semestriel_evalue'];
        $semestrielQuota = (bool) ($status['volet_semestriel_quota_atteint'] ?? false);
        $semestrielStorageKey = "utt_iter_draft_{$campagne->id}_semestriel";

        $totalVolets = $affectations->count() + ($semestrielOuvert ? 1 : 0);
        $completedVolets = max(0, $totalVolets - (int) $status['volets_restants']);
        $progressPct = $totalVolets > 0 ? (int) round(($completedVolets / $totalVolets) * 100) : 0;
        $progressRatio = $totalVolets > 0 ? number_format($completedVolets / $totalVolets, 4, '.', '') : '0';

        $jsItems = $affectations->map(function (array $item) use ($campagne): array {
            $aff = $item['affectation'];
            $searchParts = [
                $aff->ecue->code,
                $aff->ecue->ue?->code,
                $aff->ecue->intitule,
                $aff->enseignant?->nom_affiche_edt,
                $aff->salle?->code,
            ];

            return [
                'id' => $aff->id,
                'done' => (bool) ($item['deja_evalue'] || ($item['quota_atteint'] ?? false)),
                'storageKey' => "utt_iter_draft_{$campagne->id}_ecue_{$aff->id}",
                'search' => implode(' ', array_filter($searchParts)),
            ];
        })->values()->all();

        $doneEcueCount = $affectations->where('deja_evalue', true)->count();
        $quotaEcueCount = $affectations->filter(fn (array $item): bool => ! $item['deja_evalue'] && ! empty($item['quota_atteint']))->count();
        $todoEcueCount = max(0, $affectations->count() - $doneEcueCount - $quotaEcueCount);
    @endphp

    <div data-tableau-volets
         x-data="tableauVolets({ items: @js($jsItems), semestrielKey: @js($semestrielStorageKey) })"
         class="space-y-7">

        <!-- En-tête institutionnel à double biseau avec jauge de progression globale -->
        <section class="anim-enter rounded-3xl bg-surface/75 p-1.5 shadow-[var(--shadow-elevated)] ring-1 ring-border/80">
            <div class="bg-authority-panel overflow-hidden rounded-[20px] p-5 text-white sm:p-7">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-accent-gold-bright/40 bg-accent-gold/20 px-2.5 py-0.5 text-xs font-semibold text-accent-gold-border">
                                {{ $campagne->semestre }}
                            </span>
                            <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 font-mono text-xs font-bold text-white">
                                {{ $classe->code }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-success-border/35 bg-success/25 px-2.5 py-0.5 text-xs font-semibold text-success-muted">
                                <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                Urne anonyme active
                            </span>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-accent-gold-border">
                                {{ $campagne->titre }}
                            </p>
                            <h1 class="font-display mt-1 text-balance text-2xl font-extrabold leading-tight text-white sm:text-3xl">
                                Classe : {{ $classe->intitule }}
                            </h1>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('evaluer.quitter') }}" data-clear-drafts="true" class="shrink-0">
                        @csrf
                        <button type="submit"
                                class="inline-flex min-h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright sm:w-auto">
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/>
                            </svg>
                            <span>Changer de coupon</span>
                        </button>
                    </form>
                </div>

                <!-- Jauge de progression globale du coupon -->
                <div class="mt-6 rounded-2xl border border-white/12 bg-white/8 p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                        <span class="font-semibold text-white">
                            <span class="font-mono tabular-nums">{{ $completedVolets }} / {{ $totalVolets }}</span>
                            volet(s) complété(s)
                        </span>
                        <span class="font-mono text-sm font-extrabold text-accent-gold-border tabular-nums">
                            {{ $progressPct }} %
                        </span>
                    </div>
                    <div class="mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-white/15"
                         role="progressbar"
                         aria-valuenow="{{ $progressPct }}"
                         aria-valuemin="0"
                         aria-valuemax="100"
                         aria-label="Progression globale du coupon">
                        <div class="progress-fill-gpu h-full w-full rounded-full bg-accent-gold-bright"
                             style="transform: scaleX({{ $progressRatio }});"></div>
                    </div>
                    <p class="mt-2.5 text-xs leading-relaxed text-sidebar-muted">
                        @if ($status['volets_restants'] > 0)
                            Il reste <strong class="text-white">{{ $status['volets_restants'] }}</strong> volet(s) à soumettre avant la désactivation définitive et irréversible de ce coupon.
                        @else
                            Tous les volets prévus sont complétés.
                        @endif
                    </p>
                </div>
            </div>
        </section>

        <!-- Section Volet A — Enseignements par matière (ECUE) -->
        <section class="anim-enter anim-delay-1 space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-primary">Volet A</p>
                    <h2 class="font-display text-xl font-bold text-foreground">
                        Enseignements à évaluer
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Chaque matière est évaluée indépendamment et de manière anonyme.
                    </p>
                </div>
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-border bg-surface px-3 py-1 text-xs font-semibold text-foreground shadow-2xs tabular-nums">
                    <span class="h-1.5 w-1.5 rounded-full bg-primary" aria-hidden="true"></span>
                    {{ $doneEcueCount }} / {{ $affectations->count() }} ECUE évalué(s)
                </span>
            </div>

            @if ($affectations->count() >= 3)
                <div class="flex flex-col gap-3 rounded-2xl border border-border-subtle bg-surface p-3 shadow-[var(--shadow-card)] sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               x-model="query"
                               placeholder="Rechercher ECUE, UE ou prof…"
                               aria-label="Rechercher un enseignement"
                               class="min-h-10 w-full rounded-xl border border-border bg-surface-subtle pr-16 pl-9 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        <button type="button"
                                x-show="query !== ''"
                                x-cloak
                                @click="query = ''"
                                class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded-lg px-2 py-1 text-xs font-semibold text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            Effacer
                        </button>
                    </div>

                    <div class="grid grid-cols-3 gap-1.5 sm:flex sm:shrink-0" role="group" aria-label="Filtrer les enseignements">
                        <button type="button"
                                @click="filter = 'all'"
                                :aria-pressed="filter === 'all' ? 'true' : 'false'"
                                :class="filter === 'all' ? 'border-primary bg-primary text-primary-foreground shadow-2xs' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                class="min-h-10 cursor-pointer rounded-xl border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            Tous ({{ $affectations->count() }})
                        </button>
                        <button type="button"
                                @click="filter = 'todo'"
                                :aria-pressed="filter === 'todo' ? 'true' : 'false'"
                                :class="filter === 'todo' ? 'border-primary bg-primary text-primary-foreground shadow-2xs' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                class="min-h-10 cursor-pointer rounded-xl border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            À faire ({{ $todoEcueCount }})
                        </button>
                        <button type="button"
                                @click="filter = 'done'"
                                :aria-pressed="filter === 'done' ? 'true' : 'false'"
                                :class="filter === 'done' ? 'border-success bg-success text-white shadow-2xs' : 'border-border bg-surface text-foreground hover:bg-muted'"
                                class="min-h-10 cursor-pointer rounded-xl border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            Évalués ({{ $doneEcueCount }})
                        </button>
                    </div>
                </div>
            @endif

            @if ($affectations->isEmpty())
                <x-empty-state
                    title="Aucun enseignement ouvert"
                    description="Aucun ECUE n’est rattaché à votre classe dans cette campagne pour le moment." />
            @else
                <div class="space-y-3">
                    @foreach ($affectations as $item)
                        @php
                            $aff = $item['affectation'];
                            $done = (bool) $item['deja_evalue'];
                            $quotaAtteint = (bool) ($item['quota_atteint'] ?? false);
                            $ecueStorageKey = "utt_iter_draft_{$campagne->id}_ecue_{$aff->id}";
                        @endphp
                        <article x-show="matchesItem({{ $aff->id }})"
                                 class="step-card-hover overflow-hidden rounded-2xl border border-l-4 shadow-[var(--shadow-card)] {{ $done ? 'border-border-subtle border-l-success bg-surface-subtle/90' : ($quotaAtteint ? 'border-border-subtle border-l-border bg-surface-subtle/80' : 'border-border border-l-primary bg-surface') }}">
                            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md bg-primary-muted px-2 py-0.5 font-mono text-xs font-bold text-primary">
                                            {{ $aff->ecue->code }}
                                        </span>
                                        @if ($aff->ecue->ue)
                                            <span class="font-mono text-[11px] font-semibold text-muted-foreground">
                                                {{ $aff->ecue->ue->code }}
                                            </span>
                                        @endif
                                        @if ($classe->niveau === 'L2' && $aff->ecue->ue)
                                            @if ($aff->ecue->ue->isTroncCommunL2())
                                                <x-badge variant="warning">Tronc commun L2</x-badge>
                                            @else
                                                <x-badge variant="neutral">Filière {{ $classe->filiere?->code }}</x-badge>
                                            @endif
                                        @endif
                                        @if ($aff->ecue->requiertBlocTp())
                                            <x-badge variant="info" :dot="true">Inclut bloc TP</x-badge>
                                        @endif
                                        @if (! $done && ! $quotaAtteint)
                                            <span x-show="draftCount('{{ $ecueStorageKey }}') > 0"
                                                  x-cloak
                                                  class="inline-flex items-center gap-1.5 rounded-full border border-warning-border bg-warning-muted px-2.5 py-0.5 text-xs font-semibold text-warning">
                                                <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                                <span>Brouillon en cours (<span class="tabular-nums" x-text="draftCount('{{ $ecueStorageKey }}')"></span> rép.)</span>
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="text-base font-bold leading-snug text-foreground">
                                        {{ $aff->ecue->intitule }}
                                    </h3>

                                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 20a8 8 0 0116 0"/>
                                            </svg>
                                            <span>{{ $aff->enseignant?->nom_affiche_edt ?? 'Enseignant non précisé' }}</span>
                                        </span>
                                        @if ($aff->salle)
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>
                                                </svg>
                                                <span class="font-mono font-medium">{{ $aff->salle->code }}</span>
                                            </span>
                                        @endif
                                    </p>
                                </div>

                                <div class="shrink-0 sm:pl-4">
                                    @if ($done)
                                        <x-badge variant="success" :dot="true" class="min-h-9 px-3 text-xs">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Évalué</span>
                                        </x-badge>
                                    @elseif ($quotaAtteint)
                                        <x-badge variant="neutral" :dot="true" class="min-h-9 px-3 text-xs">
                                            <span>Effectif atteint</span>
                                        </x-badge>
                                    @else
                                        <x-button :href="route('evaluer.ecue.form', $aff)" class="min-h-11 w-full sm:w-auto">
                                            <span x-text="draftCount('{{ $ecueStorageKey }}') > 0 ? 'Reprendre' : 'Évaluer'">Évaluer</span>
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/>
                                            </svg>
                                        </x-button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- État vide dynamique lorsque la recherche/filtre ne renvoie rien -->
                <div x-show="visibleCount() === 0"
                     x-cloak
                     class="rounded-2xl border border-dashed border-border bg-surface p-8 text-center">
                    <p class="text-sm font-bold text-foreground">Aucun enseignement ne correspond à votre filtre</p>
                    <p class="mt-1 text-xs text-muted-foreground">Modifiez le mot-clé saisi ou affichez l’ensemble des matières de votre classe.</p>
                    <div class="mt-4">
                        <x-button type="button" variant="outline" size="sm" @click="resetFilters()">
                            Réinitialiser la recherche
                        </x-button>
                    </div>
                </div>
            @endif
        </section>

        <!-- Section Volet B — Organisation & Infrastructures du campus Marcory -->
        @if ($semestrielOuvert)
            <section class="anim-enter anim-delay-2 space-y-3">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-accent-gold">Volet B</p>
                    <h2 class="font-display text-xl font-bold text-foreground">
                        Organisation &amp; Infrastructures du campus
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        À compléter une seule fois par campagne pour l’ensemble de votre filière.
                    </p>
                </div>

                <article class="overflow-hidden rounded-2xl border border-l-4 shadow-[var(--shadow-card)] {{ $semestrielEvalue ? 'border-border-subtle border-l-success bg-surface-subtle/90' : 'border-accent-gold-border border-l-accent-gold-bright bg-accent-gold-muted/45' }}">
                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div class="flex items-start gap-3.5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $semestrielEvalue ? 'bg-success-muted text-success' : 'bg-surface text-accent-gold ring-1 ring-accent-gold-border' }}" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1m-6 4h1m4 0h1m-4 8v-4h2v4"/>
                                </svg>
                            </span>
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge variant="{{ $semestrielEvalue ? 'success' : 'gold' }}" :dot="true">
                                        1 fois par campagne
                                    </x-badge>
                                    @if (! $semestrielEvalue && ! $semestrielQuota)
                                        <span x-show="draftCount('{{ $semestrielStorageKey }}') > 0"
                                              x-cloak
                                              class="inline-flex items-center gap-1.5 rounded-full border border-warning-border bg-warning-muted px-2.5 py-0.5 text-xs font-semibold text-warning">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                            <span>Brouillon en cours (<span class="tabular-nums" x-text="draftCount('{{ $semestrielStorageKey }}')"></span> rép.)</span>
                                        </span>
                                    @endif
                                </div>
                                <h3 class="text-base font-bold text-foreground">
                                    Organisation des cours &amp; Infrastructures — Campus Marcory Zone 4C
                                </h3>
                                <p class="text-xs leading-relaxed text-muted-foreground">
                                    14 critères rapides et 2 commentaires facultatifs (emploi du temps, coordination CM/TD/TP, salles, Wi-Fi, laboratoires et propreté).
                                </p>
                            </div>
                        </div>

                        <div class="shrink-0 sm:pl-4">
                            @if ($semestrielEvalue)
                                <x-badge variant="success" :dot="true" class="min-h-9 px-3 text-xs">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>Soumis</span>
                                </x-badge>
                            @elseif ($semestrielQuota)
                                <x-badge variant="neutral" :dot="true" class="min-h-9 px-3 text-xs">
                                    <span>Effectif atteint</span>
                                </x-badge>
                            @else
                                <x-button :href="route('evaluer.semestriel.form')" variant="gold" class="min-h-11 w-full sm:w-auto">
                                    <span x-text="draftCount('{{ $semestrielStorageKey }}') > 0 ? 'Reprendre le Volet B' : 'Compléter le Volet B'">Compléter le Volet B</span>
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/>
                                    </svg>
                                </x-button>
                            @endif
                        </div>
                    </div>
                </article>
            </section>
        @endif
    </div>
@endsection
