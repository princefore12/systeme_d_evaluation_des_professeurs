@extends('layouts.admin')
@section('title', 'Contrôle '.$affectation->ecue->code)
@section('header', 'Contrôler la fiche de séquence — '.$affectation->ecue->code)
@section('subheader', $affectation->ecue->intitule.' · '.$affectation->classe->code)

@section('content')
    <div class="mx-auto max-w-4xl space-y-5">
        <div>
            <a href="{{ route('admin.fiches-sequences.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring rounded">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/></svg>
                <span>Retour au suivi des fiches de séquence</span>
            </a>
        </div>

        <!-- Récapitulatif du cours -->
        <section class="bg-authority-panel anim-enter rounded-2xl border border-white/10 p-5 text-white shadow-[var(--shadow-card)] sm:p-6">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-md border border-accent-gold-bright/40 bg-accent-gold/25 px-2 py-0.5 font-mono text-xs font-bold text-accent-gold-border">
                    {{ $affectation->ecue->code }}
                </span>
                <span class="font-mono text-xs text-sidebar-muted">{{ $affectation->ecue->ue->code }} · {{ $affectation->classe->code }}</span>
            </div>
            <h2 class="font-display mt-2 text-xl font-extrabold text-white">{{ $affectation->ecue->intitule }}</h2>
            <p class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-sidebar-muted">
                <span>Enseignant : <strong class="text-white">{{ $affectation->enseignant?->nom_affiche_edt ?? 'Non affecté' }}</strong></span>
                <span>Volume maquette : <strong class="font-mono text-white">{{ $vhPrevuDefaut }}h</strong> (CM {{ $affectation->ecue->vh_cm }}h · TD {{ $affectation->ecue->vh_td }}h · TP {{ $affectation->ecue->vh_tp }}h)</span>
                @if ($fiche?->date_controle)
                    <span>Dernier contrôle le <strong class="text-white">{{ $fiche->date_controle->format('d/m/Y') }}</strong></span>
                @endif
            </p>
        </section>

        <form method="POST"
              action="{{ route('admin.fiches-sequences.update', $affectation) }}"
              enctype="multipart/form-data"
              x-data="{
                  prevu: {{ (int) old('vh_prevu_total', $fiche?->vh_prevu_total ?? $vhPrevuDefaut) }},
                  realise: {{ (int) old('vh_realise_total', $fiche?->vh_realise_total ?? 0) }},
                  fileName: '',
                  pct() {
                      const p = Number(this.prevu) || 0;
                      const r = Number(this.realise) || 0;
                      if (p <= 0) return 0;
                      return Math.max(0, Math.round((r / p) * 100));
                  },
                  ratio() {
                      return Math.min(1, this.pct() / 100);
                  }
              }"
              class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="1. Réception &amp; complétude administrative">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="statut_depot" class="block text-xs font-bold text-foreground">Statut de dépôt *</label>
                        <select id="statut_depot" name="statut_depot"
                                class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            @foreach (['non_deposee' => 'Non déposée', 'deposee_retard' => 'Déposée en retard', 'deposee_a_temps' => 'Déposée à temps'] as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('statut_depot', $fiche?->statut_depot ?? 'non_deposee') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="date_depot" class="block text-xs font-bold text-foreground">Date de dépôt</label>
                        <input id="date_depot" type="date" name="date_depot" value="{{ old('date_depot', $fiche?->date_depot?->toDateString()) }}"
                               class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                    <div>
                        <label for="qualite_remplissage" class="block text-xs font-bold text-foreground">Complétude des champs</label>
                        <select id="qualite_remplissage" name="qualite_remplissage"
                                class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            <option value="">— Non évaluée —</option>
                            @foreach (['incomplet' => 'Incomplet', 'partiel' => 'Partiel', 'complet' => 'Complet'] as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('qualite_remplissage', $fiche?->qualite_remplissage) === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </x-card>

            <x-card title="2. Exécution du volume horaire &amp; couverture des notions">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="vh_prevu_total" class="block text-xs font-bold text-foreground">Volume horaire prévu (h) *</label>
                        <input id="vh_prevu_total" type="number" min="0" max="500" name="vh_prevu_total" x-model.number="prevu" required
                               class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 font-mono text-sm font-semibold focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                    <div>
                        <label for="vh_realise_total" class="block text-xs font-bold text-foreground">Volume horaire réalisé (h) *</label>
                        <input id="vh_realise_total" type="number" min="0" max="500" name="vh_realise_total" x-model.number="realise" required
                               class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 font-mono text-sm font-semibold focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>
                    <div>
                        <label for="couverture_notions" class="block text-xs font-bold text-foreground">Couverture des notions</label>
                        <select id="couverture_notions" name="couverture_notions"
                                class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                            <option value="">— Non évaluée —</option>
                            @foreach (['non' => 'Non couverte', 'partielle' => 'Partielle', 'complete' => 'Complète'] as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('couverture_notions', $fiche?->couverture_notions) === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Jauge de réalisation horaire calculée en direct -->
                <div class="mt-4 rounded-xl border border-border-subtle bg-surface-subtle p-4">
                    <div class="mb-2 flex items-center justify-between text-xs font-bold">
                        <span class="text-foreground">Taux d’exécution horaire</span>
                        <span class="font-mono tabular-nums" :class="pct() >= 80 ? 'text-success' : (pct() >= 40 ? 'text-warning' : 'text-destructive')" x-text="pct() + ' %'">0 %</span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-muted">
                        <div class="progress-fill-gpu h-full w-full rounded-full"
                             :class="pct() >= 80 ? 'bg-success' : (pct() >= 40 ? 'bg-accent-gold-bright' : 'bg-destructive')"
                             :style="'transform: scaleX(' + ratio() + ')'"></div>
                    </div>
                </div>
            </x-card>

            <x-card title="3. Observations &amp; pièce justificative numérisée">
                <div class="space-y-4">
                    <div>
                        <label for="observations_direction" class="block text-xs font-bold text-foreground">Observations de la Direction ITER / Responsable de filière</label>
                        <textarea id="observations_direction" name="observations_direction" rows="3" maxlength="2000"
                                  placeholder="Précisez les chapitres restants, séances de rattrapage ou constats administratifs…"
                                  class="mt-1.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">{{ old('observations_direction', $fiche?->observations_direction) }}</textarea>
                    </div>

                    <div>
                        <span class="block text-xs font-bold text-foreground">Scan PDF / Image de la fiche signée (facultatif, max 5 Mo)</span>
                        @if ($fiche?->scan_fiche_path)
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-success-border bg-success-muted/60 px-3 py-2 text-xs text-success">
                                <span>Une pièce justificative numérisée est déjà archivée pour ce cours.</span>
                                @if (Route::has('admin.fiches-sequences.scan'))
                                    <a href="{{ route('admin.fiches-sequences.scan', $fiche) }}" class="font-bold underline underline-offset-2">Télécharger le scan</a>
                                @endif
                            </div>
                        @endif

                        <label class="mt-2 flex cursor-pointer items-center justify-center gap-2.5 rounded-xl border border-dashed border-border bg-surface-subtle px-4 py-4 text-xs font-semibold text-foreground transition-colors hover:border-primary/50 hover:bg-primary-muted/25 focus-within:border-primary focus-within:ring-2 focus-within:ring-ring/25">
                            <svg class="h-4.5 w-4.5 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>
                            </svg>
                            <span x-text="fileName ? fileName : 'Joindre ou remplacer un scan (.pdf, .jpg, .png)'">Joindre ou remplacer un scan (.pdf, .jpg, .png)</span>
                            <input id="scan_fiche" type="file" name="scan_fiche" accept=".pdf,.jpg,.jpeg,.png"
                                   @change="fileName = $event.target.files[0]?.name || ''"
                                   class="sr-only">
                        </label>
                    </div>
                </div>
            </x-card>

            <div class="flex flex-wrap justify-end gap-2.5">
                <x-button :href="route('admin.fiches-sequences.index')" variant="outline">Annuler</x-button>
                <x-button type="submit" size="lg">Enregistrer le contrôle</x-button>
            </div>
        </form>
    </div>
@endsection
