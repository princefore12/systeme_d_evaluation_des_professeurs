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
    @endphp

    <div class="mb-4">
        <a href="{{ route('evaluer.tableau') }}" class="text-xs font-semibold text-primary underline underline-offset-2">&larr; Retour à la liste des volets</a>
    </div>

    <div class="mb-5 rounded-lg border border-border bg-surface p-5">
        @if ($typeVolet === 'ecue')
            <p class="font-mono text-xs font-bold text-primary">{{ $affectation->ecue->code }} · {{ $affectation->ecue->ue->code }}</p>
            <h1 class="mt-1 font-serif text-xl font-bold text-foreground">{{ $affectation->ecue->intitule }}</h1>
            <p class="mt-1 text-xs text-muted-foreground">
                {{ $affectation->enseignant?->nom_affiche_edt ?? 'Enseignant non précisé' }} · {{ $classe->code }}
                @if ($affectation->ecue->requiertBlocTp())
                    — <strong>Inclut les 3 critères Travaux Pratiques (TP)</strong>
                @endif
            </p>
        @else
            <p class="text-xs font-bold uppercase tracking-wide text-info">Volet B Semestriel</p>
            <h1 class="mt-1 font-serif text-xl font-bold text-foreground">Organisation des cours &amp; Infrastructures</h1>
            <p class="mt-1 text-xs text-muted-foreground">Campus Marcory Zone 4C · {{ $classe->intitule }} (rempli une seule fois par campagne)</p>
        @endif
    </div>

    <form method="POST" action="{{ $submitUrl }}"
          x-data="voteForm({
              storageKey: @js($storageKey),
              purge: false,
              totalLikert: {{ $questionsLikert->count() }},
              initialAnswers: @js((object) $initialAnswers),
              initialTexts: @js((object) $initialTexts),
          })"
          @submit="handleSubmit($event)"
          class="space-y-4">
        @csrf
        <input type="hidden" name="duration_seconds" :value="durationSeconds">

        <!-- Barre de progression locale -->
        <div class="sticky top-0 z-10 rounded-lg border border-border bg-surface px-4 py-3">
            <div class="flex items-center justify-between text-xs font-semibold text-foreground">
                <span>Progression : <span x-text="answeredCount()"></span> / {{ $questionsLikert->count() }} critères</span>
                <span x-text="progressPercent() + ' %'"></span>
            </div>
            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-muted">
                <div class="h-full bg-primary transition-all motion-reduce:transition-none" :style="'width:' + progressPercent() + '%'"></div>
            </div>
        </div>

        @php $currentRubrique = null; @endphp
        @foreach ($questionsLikert as $q)
            @if ($q->rubrique_cames !== $currentRubrique)
                @php $currentRubrique = $q->rubrique_cames; @endphp
                <h2 class="pt-3 text-xs font-extrabold uppercase tracking-wider text-primary">{{ $currentRubrique }}</h2>
            @endif

            <fieldset class="rounded-lg border border-border bg-surface p-4">
                <legend class="text-sm font-semibold text-foreground">
                    <span class="mr-1.5 font-mono text-xs text-muted-foreground">{{ $q->code }}</span>
                    {{ $q->libelle }}
                </legend>
                <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-5">
                    @foreach ($echelle as $val => $lbl)
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border px-2.5 py-2 text-xs font-medium transition-colors focus-within:ring-2 focus-within:ring-ring motion-reduce:transition-none"
                               :class="answers['{{ $q->id }}'] === '{{ $val }}' ? 'border-primary bg-primary-muted text-primary font-semibold' : 'border-border bg-background text-foreground hover:bg-muted'">
                            <input type="radio"
                                   name="q[{{ $q->id }}]"
                                   value="{{ $val }}"
                                   x-model="answers['{{ $q->id }}']"
                                   required
                                   class="h-3.5 w-3.5 border-border text-primary focus-visible:ring-ring">
                            <span>{{ $lbl }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach

        @if ($questionsOuvertes->isNotEmpty())
            <h2 class="pt-3 text-xs font-extrabold uppercase tracking-wider text-primary">Questions ouvertes (facultatives)</h2>
            @foreach ($questionsOuvertes as $qo)
                <div class="rounded-lg border border-border bg-surface p-4">
                    <label for="t_{{ $qo->id }}" class="block text-sm font-semibold text-foreground">
                        <span class="mr-1.5 font-mono text-xs text-muted-foreground">{{ $qo->code }}</span>
                        {{ $qo->libelle }}
                    </label>
                    <textarea id="t_{{ $qo->id }}" name="t[{{ $qo->id }}]" rows="3" maxlength="2000"
                              x-model="texts['{{ $qo->id }}']"
                              placeholder="Réponse libre et facultative (restez factuel et constructif)."
                              class="mt-2 w-full rounded-md border border-border bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"></textarea>
                </div>
            @endforeach
        @endif

        <div x-show="showSpeedWarning" x-cloak class="rounded-lg border border-warning-border bg-warning-muted p-4 text-sm text-warning">
            <p class="font-bold">Vérification rapide (non bloquante)</p>
            <p class="mt-1 text-xs text-foreground">Vous avez rempli ce formulaire très rapidement avec la même note sur tous les critères. Cliquez de nouveau sur « Envoyer mon évaluation anonyme » si ces réponses reflètent bien votre avis.</p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <p class="text-xs text-muted-foreground">Brouillon sauvegardé automatiquement sur votre appareil puis effacé à l’envoi.</p>
            <x-button type="submit" size="lg" x-bind:disabled="submitting">
                <span x-show="!submitting">Envoyer mon évaluation anonyme</span>
                <span x-show="submitting" x-cloak>Enregistrement...</span>
            </x-button>
        </div>
    </form>
@endsection
