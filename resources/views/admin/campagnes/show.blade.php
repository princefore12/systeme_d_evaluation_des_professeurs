@extends('layouts.admin')
@section('title', $campagne->titre)
@section('header', $campagne->titre)
@section('subheader', $campagne->anneeAcademique->libelle.' · Semestre '.$campagne->semestre)

@section('content')
    @php
        $showItems = $campagne->affectations->map(fn ($aff): array => [
            'id' => $aff->id,
            'search' => implode(' ', array_filter([
                $aff->ecue->code,
                $aff->ecue->intitule,
                $aff->classe->code,
                $aff->enseignant?->nom_affiche_edt,
            ])),
        ])->values()->all();
    @endphp

    <div x-data="campagneShowManager({ items: @js($showItems) })" class="space-y-6">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('admin.campagnes.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring rounded">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/></svg>
                <span>Retour aux campagnes</span>
            </a>
        </div>

        <!-- Bandeau exécutif de campagne -->
        <section class="bg-authority-panel anim-enter rounded-2xl border border-white/10 p-5 text-white shadow-[var(--shadow-card)] sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($campagne->statut === 'ouverte')
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-success-border/40 bg-success/25 px-2.5 py-0.5 text-xs font-semibold text-success-muted">
                                <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                Campagne ouverte
                            </span>
                        @elseif ($campagne->statut === 'cloturee')
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-white">
                                Clôturée (coupons expirés)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-accent-gold-bright/40 bg-accent-gold/25 px-2.5 py-0.5 text-xs font-semibold text-accent-gold-border">
                                Brouillon
                            </span>
                        @endif
                        <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-white">
                            k-anonymat : N ≥ {{ $campagne->seuil_k_anonymat }}
                        </span>
                        <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-white">
                            Alerte &lt; {{ $campagne->seuil_alerte_participation_pct }} %
                        </span>
                        <span class="inline-flex items-center rounded-full border border-accent-gold-bright/35 bg-accent-gold/20 px-2.5 py-0.5 text-xs font-semibold text-accent-gold-border">
                            Plafond CAMES : {{ $campagne->plafond_echantillon_cames }}
                        </span>
                    </div>

                    <p class="text-xs text-sidebar-muted">
                        Périmètre : <strong class="text-white">{{ $campagne->estEligibleCames() ? 'Corps permanent CAMES' : 'Ensemble des enseignants' }}</strong>
                        · Volet B : <strong class="text-white">{{ $campagne->inclure_volet_semestriel ? 'Activé' : 'Désactivé' }}</strong>
                        @if ($campagne->date_ouverture) · Ouverte le {{ $campagne->date_ouverture->format('d/m/Y') }} @endif
                        @if ($campagne->statut === 'cloturee' && $campagne->date_cloture)
                            · Clôturée le {{ $campagne->date_cloture->format('d/m/Y') }}
                        @elseif ($campagne->date_cloture)
                            · Clôture automatique le {{ $campagne->date_cloture->format('d/m/Y') }} à 23h59
                        @else
                            · Clôture manuelle
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if ($campagne->statut !== 'cloturee')
                        <button type="button"
                                @click="$dispatch('open-modal', 'edit-date-fin')"
                                class="inline-flex min-h-9 cursor-pointer items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                            Date de fin
                        </button>
                    @endif
                    @if ($campagne->statut === 'brouillon')
                        @if (Route::has('admin.campagnes.edit'))
                            <a href="{{ route('admin.campagnes.edit', $campagne) }}"
                               class="inline-flex min-h-9 items-center justify-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/20">
                                Modifier le brouillon
                            </a>
                        @endif
                        <form method="POST" action="{{ route('admin.campagnes.ouvrir', $campagne) }}">
                            @csrf
                            <x-button type="submit" variant="success" size="sm">Ouvrir la campagne</x-button>
                        </form>
                    @elseif ($campagne->statut === 'ouverte')
                        <x-button type="button"
                                  variant="danger"
                                  size="sm"
                                  @click="$dispatch('open-modal', 'confirm-cloture')">
                            Clôturer la campagne
                        </x-button>
                    @endif
                    <x-button :href="route('admin.resultats.index', $campagne)" variant="gold" size="sm">Consulter les résultats</x-button>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <!-- Classes participantes & Coupons PDF/QR -->
            <x-card title="Classes participantes & Coupons PDF/QR"
                    subtitle="Impression de jetons jetables sans nom ni numéro matricule">
                <div class="space-y-3.5">
                    @foreach ($campagne->classes as $cl)
                        @php
                            $jStat = $jetonsStats->get($cl->id);
                            $totalJetons = (int) ($jStat->total ?? 0);
                            $epuisesJetons = (int) ($jStat->epuises ?? 0);
                            $effectifAttendu = (int) $cl->pivot->effectif_attendu;
                            $margeRemplacement = \App\Models\Campagne::margeRemplacementJetons($effectifAttendu);
                            $plafondJetons = \App\Models\Campagne::plafondEmissionJetons($effectifAttendu);
                            $restantJetons = max(0, $plafondJetons - $totalJetons);
                            $maxParTirage = $totalJetons < $effectifAttendu
                                ? ($effectifAttendu - $totalJetons)
                                : $restantJetons;
                            $quantiteSuggeree = $totalJetons === 0
                                ? min($effectifAttendu, $maxParTirage)
                                : ($totalJetons < $effectifAttendu
                                    ? $maxParTirage
                                    : min(1, $maxParTirage));
                            $ratio = $totalJetons > 0 ? number_format($epuisesJetons / $totalJetons, 4, '.', '') : '0';
                            $pct = $totalJetons > 0 ? (int) round(($epuisesJetons / $totalJetons) * 100) : 0;
                        @endphp
                        <div class="rounded-xl border border-border-subtle bg-surface-subtle/60 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-foreground">
                                        <span class="font-mono text-primary">{{ $cl->code }}</span> — {{ $cl->intitule }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-muted-foreground tabular-nums">
                                        Effectif attendu : <strong class="text-foreground">{{ $effectifAttendu }}</strong>
                                        · Émis : <strong class="text-foreground">{{ $totalJetons }}</strong>
                                        · Utilisés : <strong class="text-success">{{ $epuisesJetons }}</strong>
                                    </p>
                                    <p class="mt-1 text-[11px] text-muted-foreground tabular-nums">
                                        Urne bloquée à <strong class="text-foreground">{{ $effectifAttendu }}</strong> répondant(s) max
                                        · Marge perte : <strong class="text-foreground">+{{ $margeRemplacement }}</strong>
                                        ({{ $restantJetons }} restant(s) sur {{ $plafondJetons }})
                                    </p>
                                </div>

                                @if ($campagne->estOuverte() && (auth()->user()->isDirection() || auth()->user()->filiere_id === null || $cl->filiere_id === auth()->user()->filiere_id))
                                    @if ($restantJetons > 0)
                                        <form method="POST" action="{{ route('admin.campagnes.coupons', [$campagne, $cl]) }}" class="flex items-center gap-2">
                                            @csrf
                                            <label for="qte_{{ $cl->id }}" class="sr-only">Quantité de coupons pour {{ $cl->code }}</label>
                                            <input id="qte_{{ $cl->id }}"
                                                   type="number"
                                                   name="quantite"
                                                   min="1"
                                                   max="{{ min($maxParTirage, 1000) }}"
                                                   value="{{ $quantiteSuggeree }}"
                                                   class="min-h-8.5 w-18 rounded-lg border border-border bg-surface px-2.5 py-1 text-center font-mono text-xs font-semibold">
                                            <x-button type="submit" size="sm">{{ $totalJetons < $effectifAttendu ? 'Coupons PDF' : 'Secours PDF' }}</x-button>
                                        </form>
                                    @else
                                        <x-badge variant="neutral">Plafond d’émission atteint ({{ $plafondJetons }}/{{ $plafondJetons }})</x-badge>
                                    @endif
                                @endif
                            </div>

                            <div class="mt-3">
                                <div class="mb-1 flex items-center justify-between text-[11px] font-semibold text-muted-foreground tabular-nums">
                                    <span>Taux d’utilisation des jetons émis</span>
                                    <span>{{ $pct }} %</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                    <div class="progress-fill-gpu h-full w-full rounded-full {{ $pct >= 50 ? 'bg-success' : 'bg-primary' }}"
                                         style="transform: scaleX({{ $ratio }});"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <!-- Enseignements inclus & contextes -->
            <x-card title="Enseignements (ECUE) inclus"
                    subtitle="{{ $campagne->affectations->count() }} affectation(s) rattachée(s) à la campagne"
                    :padded="false">
                <div class="border-b border-border-subtle bg-surface-subtle/60 p-3.5">
                    <input type="search"
                           x-model="query"
                           placeholder="Rechercher un ECUE, une classe ou un enseignant…"
                           aria-label="Rechercher dans les enseignements de la campagne"
                           class="min-h-9 w-full rounded-lg border border-border bg-surface px-3 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                </div>

                <div class="max-h-104 divide-y divide-border-subtle overflow-y-auto text-xs">
                    @foreach ($campagne->affectations as $aff)
                        <div x-show="matches({{ $aff->id }})" class="flex flex-col gap-2.5 p-4 hover:bg-surface-subtle/70 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded bg-primary-muted px-1.5 py-0.5 font-mono text-[11px] font-bold text-primary">{{ $aff->ecue->code }}</span>
                                    <span class="font-semibold text-foreground">{{ $aff->ecue->intitule }}</span>
                                </div>
                                <p class="text-muted-foreground">
                                    <span class="font-mono font-semibold">{{ $aff->classe->code }}</span>
                                    · {{ $aff->enseignant?->nom_affiche_edt ?? 'Non affecté' }}
                                </p>
                                @if ($aff->contexte_notes)
                                    <p class="rounded-lg border border-info-border bg-info-muted/60 px-2.5 py-1 text-[11px] text-foreground">
                                        <strong>Contexte :</strong> {{ $aff->contexte_notes }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if ($aff->ficheSequence && $aff->ficheSequence->statut_depot === 'deposee_a_temps')
                                    <x-badge variant="success" :dot="true">À temps</x-badge>
                                @elseif ($aff->ficheSequence && $aff->ficheSequence->statut_depot === 'deposee_retard')
                                    <x-badge variant="warning" :dot="true">En retard</x-badge>
                                @else
                                    <x-badge variant="danger" :dot="true">Fiche manquante</x-badge>
                                @endif

                                <button type="button"
                                        @click="openContexte(@js([
                                            'url' => route('admin.campagnes.contexte', [$campagne, $aff]),
                                            'code' => $aff->ecue->code,
                                            'intitule' => $aff->ecue->intitule,
                                            'classe' => $aff->classe->code,
                                            'notes' => $aff->contexte_notes ?? '',
                                        ]))"
                                        class="cursor-pointer rounded-lg border border-border bg-surface px-2.5 py-1 text-[11px] font-semibold text-foreground hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                    Contexte
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div x-show="visibleCount() === 0" x-cloak class="p-6 text-center text-xs text-muted-foreground">
                    Aucun enseignement ne correspond à votre recherche.
                </div>
            </x-card>
        </div>

        <!-- Modale de programmation / modification de la date de fin -->
        @if ($campagne->statut !== 'cloturee')
            <x-modal name="edit-date-fin" title="Date de fin & clôture automatique" max-width="md" :default-open="$errors->has('date_fin')">
                <form method="POST" action="{{ route('admin.campagnes.date-fin', $campagne) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    @if ($errors->has('date_fin'))
                        <x-alert variant="danger">{{ $errors->first('date_fin') }}</x-alert>
                    @endif
                    <div>
                        <label for="modal_date_fin" class="block text-xs font-bold text-foreground">Date de fin programmée (facultatif)</label>
                        <input id="modal_date_fin"
                               type="date"
                               name="date_fin"
                               min="{{ now()->toDateString() }}"
                               value="{{ old('date_fin', $campagne->date_cloture?->toDateString()) }}"
                               class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 font-mono text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            À cette date (23h59), la campagne passera automatiquement à l’état <strong>Clôturée</strong> et tous les coupons restants seront expirés. Laissez vide pour revenir à une clôture manuelle.
                        </p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'edit-date-fin')">Annuler</x-button>
                        <x-button type="submit">Enregistrer la date</x-button>
                    </div>
                </form>
            </x-modal>
        @endif

        <!-- Modale de confirmation de clôture -->
        @if ($campagne->statut === 'ouverte')
            <x-modal name="confirm-cloture" title="Confirmer la clôture définitive" max-width="md">
                <div class="space-y-3 text-sm text-foreground">
                    <p>
                        Vous êtes sur le point de clôturer la campagne <strong>{{ $campagne->titre }}</strong>.
                    </p>
                    <x-alert variant="warning" title="Action irréversible">
                        Tous les coupons encore non utilisés seront immédiatement expirés afin de figer les résultats avant la publication des notes d’examen.
                    </x-alert>
                </div>
                <x-slot:footer>
                    <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'confirm-cloture')">Annuler</x-button>
                    <form method="POST" action="{{ route('admin.campagnes.cloturer', $campagne) }}">
                        @csrf
                        <x-button type="submit" variant="danger">Oui, clôturer définitivement</x-button>
                    </form>
                </x-slot:footer>
            </x-modal>
        @endif

        <!-- Modale d'édition du contexte pédagogique d'un cours -->
        <x-modal name="edit-contexte" title="Contexte pédagogique de l’enseignement" max-width="lg">
            <form method="POST" :action="editingContexte.url" class="space-y-4">
                @csrf
                <div class="rounded-xl border border-border-subtle bg-surface-subtle p-3 text-xs">
                    <span class="font-mono font-bold text-primary" x-text="editingContexte.code"></span>
                    <span class="font-semibold text-foreground" x-text="editingContexte.intitule"></span>
                    <span class="ml-1 text-muted-foreground" x-text="'· ' + editingContexte.classe"></span>
                </div>
                <div>
                    <label for="contexte_notes" class="block text-xs font-bold text-foreground">Notes de contexte (conditions matérielles, reports, effectif particulier)</label>
                    <textarea id="contexte_notes"
                              name="contexte_notes"
                              rows="4"
                              maxlength="2000"
                              x-model="editingContexte.notes"
                              placeholder="Ex. Salle climatisée en maintenance en semaine 4, rattrapage programmé avec la filière…"
                              class="mt-1.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'edit-contexte')">Annuler</x-button>
                    <x-button type="submit">Enregistrer le contexte</x-button>
                </div>
            </form>
        </x-modal>
    </div>
@endsection
