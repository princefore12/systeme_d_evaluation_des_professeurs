@extends('layouts.evaluer')
@section('title', $typeVolet === 'ecue' ? $affectation->ecue->code : 'Volet B')

@section('content')
    @php
        $initialAnswers = old('q', []);
        $initialTexts = old('t', []);
        $echelle = [
            '1' => 'Pas du tout satisfaisant',
            '2' => 'Peu satisfaisant',
            '3' => 'Satisfaisant',
            '4' => 'Très satisfaisant',
            'na' => 'Non concerné',
        ];

        $shortRubriqueLabel = static function (string $title): string {
            $cleaned = preg_replace('/\s*\([^)]*\)/u', '', $title) ?? $title;

            return match (mb_strtoupper(trim($cleaned))) {
                '1. CONTENU' => '1. Contenu',
                '2. DÉROULEMENT' => '2. Déroulement',
                '3. ACTIVITÉS' => '3. Activités',
                '4. PRÉSENTATION ET INTERACTION' => '4. Interaction',
                '5. APPRÉCIATION GLOBALE' => '5. Global',
                'COMPLÉMENTS ITER' => 'ITER',
                'TRAVAUX PRATIQUES' => 'TP',
                'ORGANISATION DES COURS' => 'Organisation',
                'INFRASTRUCTURES PÉDAGOGIQUES' => 'Infrastructures',
                default => mb_convert_case(mb_strtolower(trim($cleaned)), MB_CASE_TITLE, 'UTF-8'),
            };
        };

        $rubriques = [];
        $grouped = $questionsLikert->groupBy(fn ($q): string => (string) ($q->rubrique_cames ?: 'CRITÈRES'));
        $rubIndex = 1;
        $globalNum = 1;

        foreach ($grouped as $title => $qs) {
            $numbered = [];
            foreach ($qs as $q) {
                $numbered[] = [
                    'number' => $globalNum++,
                    'model' => $q,
                ];
            }

            $rubriques[] = [
                'id' => 'rubrique-'.$rubIndex++,
                'title' => $title,
                'shortLabel' => $shortRubriqueLabel($title),
                'questionIds' => $qs->pluck('id')->map(fn ($id): string => (string) $id)->values()->all(),
                'questions' => $numbered,
            ];
        }

        $rubriquesMeta = array_map(fn (array $r): array => [
            'id' => $r['id'],
            'shortLabel' => $r['shortLabel'],
            'questionIds' => $r['questionIds'],
        ], $rubriques);

        $questionOrder = $questionsLikert->pluck('id')->map(fn ($id): string => (string) $id)->values()->all();
    @endphp

    <div class="mb-4">
        <a href="{{ route('evaluer.tableau') }}"
           class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-1 text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/>
            </svg>
            <span>Retour aux volets de ma classe · brouillon sauvegardé automatiquement</span>
        </a>
    </div>

    <!-- En-tête contextuel du formulaire -->
    <section class="anim-enter mb-5 rounded-3xl bg-surface/75 p-1.5 shadow-[var(--shadow-card)] ring-1 ring-border/80">
        <div class="rounded-[20px] border border-border-subtle bg-surface p-5 sm:p-6">
            <div class="flex flex-wrap items-center gap-2">
                @if ($typeVolet === 'ecue')
                    <x-badge variant="primary" :dot="true">Volet A · Enseignement</x-badge>
                    <span class="rounded-md bg-primary-muted px-2 py-0.5 font-mono text-xs font-bold text-primary">
                        {{ $affectation->ecue->code }}
                    </span>
                    <span class="font-mono text-xs font-semibold text-muted-foreground">
                        {{ $affectation->ecue->ue->code }}
                    </span>
                    @if ($affectation->ecue->requiertBlocTp())
                        <x-badge variant="info" :dot="true">Inclut les 3 critères TP</x-badge>
                    @endif
                @else
                    <x-badge variant="gold" :dot="true">Volet B · Semestriel</x-badge>
                    <span class="font-mono text-xs font-semibold text-muted-foreground">{{ $classe->code }}</span>
                @endif
            </div>

            @if ($typeVolet === 'ecue')
                <h1 class="font-display mt-3 text-balance text-2xl font-extrabold leading-tight text-foreground sm:text-[1.7rem]">
                    {{ $affectation->ecue->intitule }}
                </h1>
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                    <span>{{ $affectation->enseignant?->nom_affiche_edt ?? 'Enseignant non précisé' }}</span>
                    <span>{{ $classe->intitule }}</span>
                    @if ($affectation->salle)
                        <span class="font-mono">{{ $affectation->salle->code }}</span>
                    @endif
                </p>
            @else
                <h1 class="font-display mt-3 text-balance text-2xl font-extrabold leading-tight text-foreground sm:text-[1.7rem]">
                    Organisation des cours &amp; Infrastructures
                </h1>
                <p class="mt-2 text-xs text-muted-foreground">
                    Campus Marcory Zone 4C · {{ $classe->intitule }} (rempli une seule fois par campagne)
                </p>
            @endif
        </div>
    </section>

    <form method="POST"
          action="{{ $submitUrl }}"
          novalidate
          x-data="voteForm({
              storageKey: @js($storageKey),
              purge: false,
              totalLikert: {{ $questionsLikert->count() }},
              rubriques: @js($rubriquesMeta),
              questionOrder: @js($questionOrder),
              initialAnswers: @js((object) $initialAnswers),
              initialTexts: @js((object) $initialTexts),
          })"
          @submit="handleSubmit($event)"
          class="space-y-6">
        @csrf
        <input type="hidden" name="duration_seconds" :value="durationSeconds">

        <!-- Barre de progression GPU & ruban cliquable des rubriques CAMES -->
        <div class="sticky-translucent sticky top-[65px] z-10 rounded-2xl border border-border/80 bg-surface/92 px-3.5 py-3 shadow-[var(--shadow-card)] backdrop-blur-md sm:px-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-bold text-foreground tabular-nums">
                        <span x-text="answeredCount()">0</span> / {{ $questionsLikert->count() }} critères
                    </span>
                    <span class="rounded-full bg-primary-muted px-2 py-0.5 font-mono text-[11px] font-bold text-primary tabular-nums"
                          x-text="progressPercent() + ' %'">0 %</span>
                    <span x-show="draftSaved"
                          x-cloak
                          class="hidden items-center gap-1 rounded-full border border-success-border bg-success-muted px-2 py-0.5 text-[11px] font-semibold text-success sm:inline-flex">
                        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                        Brouillon local sauvegardé
                    </span>
                </div>

                <button type="button"
                        x-show="answeredCount() < totalLikert"
                        @click="scrollToFirstUnanswered()"
                        class="inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-lg border border-border bg-surface px-2.5 py-1 text-[11px] font-semibold text-primary transition-colors hover:bg-primary-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                    <span>Prochain non rempli</span>
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M6 13l6 6 6-6"/>
                    </svg>
                </button>
                <span x-show="answeredCount() >= totalLikert"
                      x-cloak
                      class="inline-flex items-center gap-1 rounded-full border border-success-border bg-success-muted px-2.5 py-1 text-[11px] font-bold text-success">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Tous les critères sont remplis
                </span>
            </div>

            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-muted"
                 role="progressbar"
                 :aria-valuenow="progressPercent()"
                 aria-valuemin="0"
                 aria-valuemax="100"
                 aria-label="Avancement du questionnaire">
                <div class="progress-fill-gpu h-full w-full rounded-full bg-primary"
                     :style="'transform: scaleX(' + (progressPercent() / 100) + ')'"
                     style="transform: scaleX(0)"></div>
            </div>

            <!-- Sommaire rapide par rubrique CAMES -->
            <nav data-rubrique-nav
                 aria-label="Navigation par rubrique"
                 class="no-scrollbar mt-2.5 flex items-center gap-1.5 overflow-x-auto pb-0.5">
                @foreach ($rubriques as $rub)
                    <button type="button"
                            @click="scrollToSection('{{ $rub['id'] }}')"
                            :class="isRubriqueComplete(@js($rub['questionIds']))
                                ? 'border-success-border bg-success-muted text-success'
                                : (rubriqueAnsweredCount(@js($rub['questionIds'])) > 0
                                    ? 'border-primary-border bg-primary-muted text-primary'
                                    : 'border-border-subtle bg-surface-subtle text-muted-foreground hover:bg-muted hover:text-foreground')"
                            class="inline-flex min-h-8 shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-1 text-[11px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                        <svg x-show="isRubriqueComplete(@js($rub['questionIds']))"
                             x-cloak
                             class="h-3 w-3 shrink-0"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2.7"
                             aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>{{ $rub['shortLabel'] }}</span>
                        <span class="font-mono text-[10px] opacity-85 tabular-nums"
                              x-text="rubriqueAnsweredCount(@js($rub['questionIds'])) + '/{{ count($rub['questionIds']) }}'">0/{{ count($rub['questionIds']) }}</span>
                    </button>
                @endforeach

                @if ($questionsOuvertes->isNotEmpty())
                    <button type="button"
                            @click="scrollToSection('rubrique-ouvertes')"
                            class="inline-flex min-h-8 shrink-0 cursor-pointer items-center gap-1 whitespace-nowrap rounded-full border border-border-subtle bg-surface-subtle px-2.5 py-1 text-[11px] font-semibold text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                        <span>Commentaires</span>
                        <span class="text-[10px]">(facultatif)</span>
                    </button>
                @endif
            </nav>
        </div>

        <!-- Sections groupées par rubrique CAMES -->
        @foreach ($rubriques as $rub)
            <section id="{{ $rub['id'] }}" class="scroll-mt-52 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-2">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-primary sm:text-[15px]">
                        {{ $rub['title'] }}
                    </h2>
                    <span :class="isRubriqueComplete(@js($rub['questionIds'])) ? 'border-success-border bg-success-muted text-success' : 'border-border-subtle bg-surface text-muted-foreground'"
                          class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 font-mono text-xs font-bold tabular-nums transition-colors">
                        <span x-text="rubriqueAnsweredCount(@js($rub['questionIds']))">0</span> / {{ count($rub['questionIds']) }}
                    </span>
                </div>

                <div class="space-y-3.5">
                    @foreach ($rub['questions'] as $entry)
                        @php $q = $entry['model']; @endphp
                        <fieldset id="critere-{{ $q->id }}"
                                  aria-labelledby="critere-label-{{ $q->id }}"
                                  class="scroll-mt-52 rounded-2xl border p-4 shadow-[var(--shadow-card)] transition-colors sm:p-5"
                                  :class="missingQuestionId === '{{ $q->id }}'
                                      ? 'border-destructive bg-destructive-muted/35 ring-2 ring-destructive/20'
                                      : (isAnswered('{{ $q->id }}') ? 'border-primary-border/80 bg-surface' : 'border-border bg-surface')">
                            <div class="flex w-full items-start justify-between gap-3 text-sm font-semibold leading-snug text-foreground">
                                <span id="critere-label-{{ $q->id }}" class="flex items-start gap-2.5">
                                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-muted font-mono text-xs font-extrabold text-secondary tabular-nums">
                                        {{ $entry['number'] }}
                                    </span>
                                    <span>
                                        <span class="mr-1.5 font-mono text-[11px] font-bold text-muted-foreground">{{ $q->code }}</span>
                                        {{ $q->libelle }}
                                    </span>
                                </span>
                                <span x-show="isAnswered('{{ $q->id }}')"
                                      x-cloak
                                      aria-hidden="true"
                                      class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-success-muted text-success">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                            </div>

                            <p x-show="missingQuestionId === '{{ $q->id }}'"
                               x-cloak
                               role="alert"
                               class="mt-2 text-xs font-semibold text-destructive">
                                Veuillez sélectionner une réponse pour ce critère avant d’envoyer.
                            </p>

                            <!-- Grille tactile 2×2 + Non concerné sur mobile / 5 colonnes alignées sur PC -->
                            <div class="mt-3.5 grid grid-cols-2 gap-2 sm:grid-cols-5">
                                @foreach ($echelle as $val => $lbl)
                                    @php $isNa = $val === 'na'; @endphp
                                    <label class="choice-tile relative flex cursor-pointer flex-col justify-between gap-1.5 rounded-xl border p-2.5 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring has-[:focus-visible]:ring-offset-1 {{ $isNa ? 'col-span-2 min-h-11 sm:col-span-1 sm:min-h-13' : 'min-h-13' }}"
                                           :class="answers['{{ $q->id }}'] === '{{ $val }}'
                                               ? '{{ $isNa ? 'border-secondary bg-muted text-foreground ring-1 ring-secondary/30 shadow-2xs' : 'border-primary bg-primary-muted text-primary ring-1 ring-primary/25 shadow-2xs' }}'
                                               : 'border-border-subtle bg-surface-subtle text-foreground'">
                                        <input type="radio"
                                               name="q[{{ $q->id }}]"
                                               value="{{ $val }}"
                                               x-model="answers['{{ $q->id }}']"
                                               required
                                               class="sr-only">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-md px-1.5 font-mono text-xs font-extrabold tabular-nums"
                                                  :class="answers['{{ $q->id }}'] === '{{ $val }}'
                                                      ? '{{ $isNa ? 'bg-secondary text-white' : 'bg-primary text-primary-foreground' }}'
                                                      : 'bg-surface text-muted-foreground ring-1 ring-border-subtle'">
                                                {{ $isNa ? 'N/A' : $val }}
                                            </span>
                                            <span x-show="answers['{{ $q->id }}'] === '{{ $val }}'"
                                                  x-cloak
                                                  aria-hidden="true"
                                                  class="flex h-4.5 w-4.5 shrink-0 items-center justify-center rounded-full {{ $isNa ? 'bg-secondary text-white' : 'bg-primary text-primary-foreground' }}">
                                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </span>
                                        </div>
                                        <span class="text-xs font-semibold leading-snug">
                                            {{ $lbl }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            </section>
        @endforeach

        <!-- Questions ouvertes facultatives -->
        @if ($questionsOuvertes->isNotEmpty())
            <section id="rubrique-ouvertes" class="scroll-mt-52 space-y-3.5 pt-2">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-2">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-primary sm:text-[15px]">
                        Questions ouvertes
                    </h2>
                    <x-badge variant="neutral">Facultatif</x-badge>
                </div>

                <p class="rounded-xl border border-info-border bg-info-muted px-4 py-2.5 text-xs leading-relaxed text-foreground">
                    Pour préserver votre anonymat, ne mentionnez aucun nom propre, numéro de téléphone ni information permettant de vous identifier.
                </p>

                <div class="space-y-3.5">
                    @foreach ($questionsOuvertes as $qo)
                        <div class="rounded-2xl border border-border bg-surface p-4 shadow-[var(--shadow-card)] sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <label for="t_{{ $qo->id }}" class="text-sm font-semibold leading-snug text-foreground">
                                    <span class="mr-1.5 font-mono text-[11px] font-bold text-muted-foreground">{{ $qo->code }}</span>
                                    {{ $qo->libelle }}
                                </label>
                                <span class="font-mono text-[11px] font-semibold text-muted-foreground tabular-nums">
                                    <span x-text="textLength('{{ $qo->id }}')">0</span> / 2000
                                </span>
                            </div>
                            <textarea id="t_{{ $qo->id }}"
                                      name="t[{{ $qo->id }}]"
                                      rows="3"
                                      maxlength="2000"
                                      x-model="texts['{{ $qo->id }}']"
                                      placeholder="Réponse libre et facultative (restez factuel et constructif)."
                                      class="mt-3 w-full rounded-xl border border-border bg-surface-subtle px-3.5 py-2.5 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25"></textarea>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Alerte anti-biais de vitesse non bloquante -->
        <div x-show="showSpeedWarning"
             x-cloak
             role="alert"
             class="rounded-2xl border border-warning-border border-l-4 border-l-warning bg-warning-muted p-4 text-sm">
            <p class="font-bold text-warning">Vérification rapide (non bloquante)</p>
            <p class="mt-1 text-xs leading-relaxed text-foreground">
                Vous avez rempli ce formulaire très rapidement avec la même note sur tous les critères. Cliquez de nouveau sur « Envoyer mon évaluation anonyme » si ces réponses reflètent bien votre avis.
            </p>
        </div>

        <!-- Pied de soumission -->
        <div class="rounded-2xl border border-border bg-surface p-4 shadow-[var(--shadow-card)] sm:flex sm:items-center sm:justify-between sm:gap-4 sm:p-5">
            <p class="text-xs leading-relaxed text-muted-foreground">
                Brouillon enregistré uniquement sur cet appareil, puis supprimé définitivement dès l’envoi anonyme.
            </p>
            <x-button type="submit" size="lg" x-bind:disabled="submitting" class="mt-3 min-h-12 w-full sm:mt-0 sm:w-auto">
                <span x-show="!submitting" class="inline-flex items-center gap-2">
                    <span>Envoyer mon évaluation anonyme</span>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </span>
                <span x-show="submitting" x-cloak class="inline-flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                    </svg>
                    <span>Enregistrement…</span>
                </span>
            </x-button>
        </div>
    </form>
@endsection
