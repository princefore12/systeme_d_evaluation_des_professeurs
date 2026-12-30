@extends('layouts.admin')
@section('title', 'Fiches de séquence '.$affectation->ecue->code)
@section('header', 'Fiches de séquence — '.$affectation->ecue->code)
@section('subheader', $affectation->ecue->intitule.' · '.$affectation->classe->code.' · '.($affectation->classe->filiere->intitule ?? ''))

@section('content')
    @php
        $ratio = $vhPrevuActuel > 0 ? number_format(min(1, $totalMinutes / ($vhPrevuActuel * 60)), 4, '.', '') : '0';
        $defaultIntervenant = $affectation->enseignant?->nomComplet() ?? '';
        $rawOldId = (string) old('edit_seance_id', '');
        $oldEditId = (ctype_digit($rawOldId) && (int) $rawOldId > 0) ? (int) $rawOldId : null;
        $oldEditUrl = $oldEditId !== null ? route('admin.fiches-sequences.seances.update', [$affectation, $oldEditId]) : '';
    @endphp

    <div class="space-y-6"
         x-data="seanceSequenceManager({
             baseMinutes: {{ (int) $totalMinutes }},
             prevuMinutes: {{ (int) ($vhPrevuActuel * 60) }},
             createStart: @js($errors->createSeance->any() ? old('heure_debut', '08:00') : '08:00'),
             createEnd: @js($errors->createSeance->any() ? old('heure_fin', '11:00') : '11:00'),
             oldEditId: @js($oldEditId),
             oldEditUrl: @js($oldEditUrl),
             oldEditDate: @js($errors->editSeance->any() ? old('date_seance', '') : ''),
             oldEditStart: @js($errors->editSeance->any() ? old('heure_debut', '08:00') : '08:00'),
             oldEditEnd: @js($errors->editSeance->any() ? old('heure_fin', '11:00') : '11:00'),
             oldEditIntervenant: @js($errors->editSeance->any() ? old('intervenant_nom_complet', '') : ''),
             oldEditSignee: @js($errors->editSeance->any() ? (bool) old('est_signee') : true),
             oldEditContenu: @js($errors->editSeance->any() ? old('contenu', '') : ''),
             oldEditEvent: @js($errors->editSeance->any() ? old('evenement_perturbateur', '') : ''),
         })">

        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('admin.fiches-sequences.index') }}"
               class="inline-flex items-center gap-1.5 rounded text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/></svg>
                <span>Retour au suivi des fiches de séquence</span>
            </a>
        </div>

        <!-- Bandeau d'autorité du cours (reprend les champs d'en-tête UTT-LOKO) -->
        <section class="bg-authority-panel anim-enter rounded-2xl border border-white/10 p-5 text-white shadow-[var(--shadow-card)] sm:p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md border border-accent-gold-bright/40 bg-accent-gold/25 px-2.5 py-0.5 font-mono text-xs font-bold text-accent-gold-border">
                            {{ $affectation->ecue->code }}
                        </span>
                        <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-white">
                            Filière : {{ $affectation->classe->filiere->code ?? '—' }}
                        </span>
                        <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 font-mono text-xs font-semibold text-white">
                            Classe : {{ $affectation->classe->code }}
                        </span>
                        @if ($progressionPct >= 100 && $vhPrevuActuel > 0)
                            <span class="rounded-full border border-success-border/40 bg-success/25 px-2.5 py-0.5 text-xs font-semibold text-success-muted">
                                Volume horaire terminé
                            </span>
                        @endif
                    </div>

                    <h2 class="font-display text-xl font-extrabold text-white sm:text-2xl">{{ $affectation->ecue->intitule }}</h2>
                    <p class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-sidebar-muted">
                        <span>Intervenant : <strong class="text-white">{{ $defaultIntervenant !== '' ? $defaultIntervenant : 'Non affecté' }}</strong></span>
                        <span>Volume maquette : <strong class="font-mono text-white">{{ $vhPrevuDefaut }}h</strong> (CM {{ $affectation->ecue->vh_cm }}h · TD {{ $affectation->ecue->vh_td }}h · TP {{ $affectation->ecue->vh_tp }}h)</span>
                        @if ($affectation->salle)
                            <span>Salle : <strong class="font-mono text-white">{{ $affectation->salle->code }}</strong></span>
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.fiches-sequences.pdf-vierge', $affectation) }}"
                       class="inline-flex min-h-9.5 items-center justify-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-gold-bright">
                        Imprimer fiche pré-remplie (PDF)
                    </a>
                    <x-button type="button" variant="gold" size="sm" @click="$dispatch('open-modal', 'create-seance')">
                        + Enregistrer une séance
                    </x-button>
                </div>
            </div>

            <!-- Jauge de progression globale vers la fin des heures -->
            <div class="mt-5 rounded-xl border border-white/10 bg-white/[0.05] p-3.5">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs font-semibold">
                    <span class="text-sidebar-muted">Progression des séances enregistrées vers le volume horaire prévu</span>
                    <span class="font-mono text-white tabular-nums">
                        {{ $cumulFormate }} / {{ $vhPrevuActuel }}h ({{ $progressionPct }} %)
                        @if ($resteMinutes > 0)
                            <span class="ml-1.5 text-accent-gold-border">· Reste {{ $resteFormate }}</span>
                        @endif
                    </span>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-white/15">
                    <div class="progress-fill-gpu h-full w-full rounded-full {{ $progressionPct >= 100 ? 'bg-success' : 'bg-accent-gold-bright' }}"
                         style="transform: scaleX({{ $ratio }});"></div>
                </div>
            </div>
        </section>

        <!-- 4 cartes KPI -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Séances enregistrées" :value="$seances->count()" hint="Fiches signées archivées" accent="primary" />
            <x-stat-card label="Heures effectuées" :value="$cumulFormate" :hint="'Sur '.$vhPrevuActuel.'h prévues au cours'" accent="success" />
            <x-stat-card label="Heures restantes" :value="$resteFormate" :hint="$resteMinutes === 0 && $vhPrevuActuel > 0 ? 'Enseignement achevé' : 'À couvrir jusqu’à clôture'" accent="info" />
            <x-stat-card label="Événements signalés" :value="$incidentsCount" hint="Disciplinaire ou perturbateur" :accent="$incidentsCount > 0 ? 'warning' : 'secondary'" />
        </div>

        <!-- Journal chronologique des fiches de séance -->
        <x-card title="Journal des fiches de séance (modèle officiel UTT-LOKO)"
                subtitle="Chaque fiche papier remplie et signée en salle s’ajoute automatiquement au cumul d’heures du cours"
                :padded="$seances->isEmpty()">
            <x-slot:actions>
                <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-seance')">+ Nouvelle séance</x-button>
            </x-slot:actions>

            @if ($seances->isEmpty())
                <x-empty-state title="Aucune séance enregistrée pour le moment"
                               description="Imprimez une fiche vierge pré-remplie pour la salle ou saisissez la première fiche de séquence signée par l’intervenant.">
                    <x-slot:action>
                        <x-button type="button" size="sm" @click="$dispatch('open-modal', 'create-seance')">Enregistrer la 1re séance</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="divide-y divide-border-subtle">
                    @foreach ($seances as $index => $seance)
                        <article class="space-y-3 py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-primary-muted px-2 py-0.5 font-mono text-[11px] font-bold text-primary">
                                            Séance #{{ $index + 1 }}
                                        </span>
                                        <span class="font-mono text-xs font-bold text-foreground">
                                            {{ $seance->date_seance->format('d/m/Y') }}
                                        </span>
                                        <span class="font-mono text-xs text-muted-foreground">
                                            {{ $seance->plage_horaire }}
                                        </span>
                                        <x-badge variant="info">+{{ $seance->dureeFormatee() }}</x-badge>
                                        @if ($seance->est_signee)
                                            <x-badge variant="success" :dot="true">Signée</x-badge>
                                        @else
                                            <x-badge variant="warning" :dot="true">Signature en attente</x-badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        Intervenant : <strong class="text-foreground">{{ $seance->intervenant_nom_complet }}</strong>
                                        @if ($seance->saisiPar)
                                            · Saisi par {{ $seance->saisiPar->nom_complet }}
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($seance->scan_seance_path)
                                        <x-button :href="route('admin.fiches-sequences.seances.scan', $seance)" variant="ghost" size="sm">Scan signé</x-button>
                                    @endif
                                    <x-button :href="route('admin.fiches-sequences.seances.pdf', $seance)" variant="ghost" size="sm">PDF</x-button>
                                    <button type="button"
                                            @click="openEdit(@js([
                                                'id' => $seance->id,
                                                'url' => route('admin.fiches-sequences.seances.update', [$affectation, $seance]),
                                                'date_seance' => $seance->date_seance->toDateString(),
                                                'heure_debut' => $seance->heure_debut,
                                                'heure_fin' => $seance->heure_fin,
                                                'intervenant_nom_complet' => $seance->intervenant_nom_complet,
                                                'est_signee' => $seance->est_signee,
                                                'contenu' => $seance->contenu,
                                                'evenement_perturbateur' => $seance->evenement_perturbateur ?? '',
                                            ]))"
                                            class="cursor-pointer rounded-lg border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-foreground hover:bg-muted">
                                        Modifier
                                    </button>
                                    <button type="button"
                                            @click="openDelete(@js([
                                                'url' => route('admin.fiches-sequences.seances.destroy', [$affectation, $seance]),
                                                'label' => 'Séance du '.$seance->date_seance->format('d/m/Y').' ('.$seance->plage_horaire.', +'.$seance->dureeFormatee().')',
                                            ]))"
                                            class="cursor-pointer rounded-lg border border-danger-border bg-danger-muted/60 px-2.5 py-1 text-xs font-semibold text-danger hover:bg-danger-muted">
                                        Supprimer
                                    </button>
                                </div>
                            </div>

                            <div class="rounded-xl border border-border-subtle bg-surface-subtle/60 p-3.5 text-xs">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Contenu dispensé</p>
                                <p class="mt-1 whitespace-pre-line leading-relaxed text-foreground">{{ $seance->contenu }}</p>
                            </div>

                            @if ($seance->hasEvenementPerturbateur())
                                <div class="rounded-xl border border-warning-border bg-warning-muted/60 p-3.5 text-xs">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-warning">Événement disciplinaire et/ou autre perturbateur</p>
                                    <p class="mt-1 whitespace-pre-line leading-relaxed text-foreground">{{ $seance->evenement_perturbateur }}</p>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </x-card>

        <!-- Accordéon : bilan global / ajustement administratif manuel -->
        <details class="overflow-hidden rounded-2xl border border-border bg-surface shadow-[var(--shadow-card)]">
            <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4 text-sm font-bold text-foreground hover:bg-surface-subtle [&::-webkit-details-marker]:hidden">
                <span>Bilan administratif global &amp; ajustement manuel</span>
                <span class="text-xs font-normal text-muted-foreground">Synchronisé automatiquement avec les séances</span>
            </summary>

            <form method="POST"
                  action="{{ route('admin.fiches-sequences.update', $affectation) }}"
                  enctype="multipart/form-data"
                  x-data="{ fileName: '' }"
                  class="space-y-4 border-t border-border-subtle p-5 text-xs">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="statut_depot" class="block font-bold text-foreground">Statut de dépôt *</label>
                        <select id="statut_depot" name="statut_depot" class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 text-sm">
                            @foreach (['non_deposee' => 'Non déposée', 'deposee_retard' => 'Déposée en retard', 'deposee_a_temps' => 'Déposée à temps'] as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('statut_depot', $fiche?->statut_depot ?? 'non_deposee') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="date_depot" class="block font-bold text-foreground">Date de dépôt global</label>
                        <input id="date_depot" type="date" name="date_depot" value="{{ old('date_depot', $fiche?->date_depot?->toDateString()) }}"
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 text-sm">
                    </div>
                    <div>
                        <label for="qualite_remplissage" class="block font-bold text-foreground">Complétude des fiches</label>
                        <select id="qualite_remplissage" name="qualite_remplissage" class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 text-sm">
                            <option value="">— Non évaluée —</option>
                            @foreach (['incomplet' => 'Incomplet', 'partiel' => 'Partiel', 'complet' => 'Complet'] as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('qualite_remplissage', $fiche?->qualite_remplissage) === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="vh_prevu_total" class="block font-bold text-foreground">Volume horaire prévu (h) *</label>
                        <input id="vh_prevu_total" type="number" min="0" max="500" name="vh_prevu_total" value="{{ old('vh_prevu_total', $vhPrevuActuel) }}" required
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono text-sm">
                    </div>
                    <div>
                        <label for="vh_realise_total" class="block font-bold text-foreground">Volume horaire réalisé (h) *</label>
                        <input id="vh_realise_total" type="number" min="0" max="500" name="vh_realise_total" value="{{ old('vh_realise_total', $fiche?->vh_realise_total ?? 0) }}" required
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono text-sm">
                    </div>
                    <div>
                        <label for="couverture_notions" class="block font-bold text-foreground">Couverture des notions</label>
                        <select id="couverture_notions" name="couverture_notions" class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 text-sm">
                            <option value="">— Non évaluée —</option>
                            @foreach (['non' => 'Non couverte', 'partielle' => 'Partielle', 'complete' => 'Complète'] as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('couverture_notions', $fiche?->couverture_notions) === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="observations_direction" class="block font-bold text-foreground">Observations administratives</label>
                    <textarea id="observations_direction" name="observations_direction" rows="2" maxlength="2000"
                              class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm">{{ old('observations_direction', $fiche?->observations_direction) }}</textarea>
                </div>

                <div>
                    @if ($fiche?->scan_fiche_path)
                        <div class="mb-2 flex items-center justify-between rounded-lg border border-success-border bg-success-muted/60 px-3 py-2 text-success">
                            <span>Un scan consolidé est archivé pour ce cours.</span>
                            <a href="{{ route('admin.fiches-sequences.scan', $fiche) }}" class="font-bold underline underline-offset-2">Télécharger</a>
                        </div>
                    @endif
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-surface-subtle px-4 py-3 font-semibold text-foreground hover:border-primary/50 focus-within:ring-2 focus-within:ring-ring/25">
                        <span x-text="fileName ? 'Fichier prêt : ' + fileName : 'Joindre un scan consolidé (.pdf, .jpg, .png — max 5 Mo)'"></span>
                        <input type="file" name="scan_fiche" accept=".pdf,.jpg,.jpeg,.png" @change="fileName = $event.target.files[0]?.name || ''" class="sr-only">
                    </label>
                </div>

                <div class="flex justify-end">
                    <x-button type="submit" variant="secondary" size="sm">Enregistrer l’ajustement global</x-button>
                </div>
            </form>
        </details>

        <!-- Modale : Enregistrer une fiche de séance UTT-LOKO -->
        <x-modal name="create-seance" title="Enregistrer une fiche de séquence (séance)" max-width="lg" :default-open="$errors->createSeance->any()">
            <form method="POST"
                  action="{{ route('admin.fiches-sequences.seances.store', $affectation) }}"
                  enctype="multipart/form-data"
                  class="space-y-4 text-xs">
                @csrf
                @if ($errors->createSeance->any())
                    <x-alert variant="danger">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($errors->createSeance->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <div class="grid grid-cols-1 gap-2 rounded-xl border border-border-subtle bg-surface-subtle p-3 sm:grid-cols-2">
                    <p><span class="text-muted-foreground">Filière :</span> <strong class="text-foreground">{{ $affectation->classe->filiere->intitule ?? '—' }}</strong></p>
                    <p><span class="text-muted-foreground">Classe :</span> <strong class="font-mono text-foreground">{{ $affectation->classe->code }}</strong></p>
                    <p class="sm:col-span-2"><span class="text-muted-foreground">Discipline :</span> <strong class="text-foreground">{{ $affectation->ecue->code }} — {{ $affectation->ecue->intitule }}</strong></p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="cs_date" class="block font-bold text-foreground">Date *</label>
                        <input id="cs_date" type="date" name="date_seance" required
                               value="{{ $errors->createSeance->any() ? old('date_seance', now()->toDateString()) : now()->toDateString() }}"
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono text-xs">
                    </div>
                    <div>
                        <label for="cs_debut" class="block font-bold text-foreground">Heure début *</label>
                        <input id="cs_debut" type="time" name="heure_debut" x-model="createStart" required
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono text-xs">
                    </div>
                    <div>
                        <label for="cs_fin" class="block font-bold text-foreground">Heure fin *</label>
                        <input id="cs_fin" type="time" name="heure_fin" x-model="createEnd" required
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono text-xs">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-info-border bg-info-muted/50 px-3 py-2 font-mono text-[11px] tabular-nums">
                    <span>Durée séance : <strong class="text-primary" x-text="formatMinutes(createDuration())"></strong></span>
                    <span>Cumul après ajout : <strong class="text-foreground" x-text="formatMinutes(projectedCumul()) + ' / {{ $vhPrevuActuel }}h'"></strong></span>
                    <span>Reste : <strong class="text-success" x-text="formatMinutes(projectedReste())"></strong></span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="cs_intervenant" class="block font-bold text-foreground">Intervenant (Nom &amp; Prénom)</label>
                        <input id="cs_intervenant" type="text" name="intervenant_nom_complet" maxlength="150"
                               value="{{ $errors->createSeance->any() ? old('intervenant_nom_complet', $defaultIntervenant) : $defaultIntervenant }}"
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 text-xs">
                    </div>
                    <div class="flex items-end">
                        <label class="flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg border border-border bg-surface-subtle px-3 font-semibold text-foreground">
                            <input type="hidden" name="est_signee" value="0">
                            <input type="checkbox" name="est_signee" value="1"
                                   @checked($errors->createSeance->any() ? old('est_signee') === '1' : true)
                                   class="h-4 w-4 rounded border-border text-primary">
                            <span>Fiche signée</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="cs_contenu" class="block font-bold text-foreground">Contenu dispensé *</label>
                    <textarea id="cs_contenu" name="contenu" rows="4" required maxlength="4000"
                              placeholder="Notions traitées, chapitres, exercices TD ou manipulations TP effectués…"
                              class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs">{{ $errors->createSeance->any() ? old('contenu') : '' }}</textarea>
                </div>

                <div>
                    <label for="cs_event" class="block font-bold text-foreground">Événement disciplinaire et/ou autre perturbateur de cette séquence</label>
                    <textarea id="cs_event" name="evenement_perturbateur" rows="2" maxlength="2000"
                              placeholder="Facultatif — retard, panne de vidéoprojecteur, incident disciplinaire, coupure électrique…"
                              class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs">{{ $errors->createSeance->any() ? old('evenement_perturbateur') : '' }}</textarea>
                </div>

                <div>
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-surface-subtle px-4 py-3 font-semibold text-foreground hover:border-primary/50 focus-within:ring-2 focus-within:ring-ring/25">
                        <span x-text="createFileName ? 'Scan prêt : ' + createFileName : 'Joindre le scan de la fiche papier signée (facultatif, max 5 Mo)'"></span>
                        <input type="file" name="scan_seance" accept=".pdf,.jpg,.jpeg,.png" @change="createFileName = $event.target.files[0]?.name || ''" class="sr-only">
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'create-seance')">Annuler</x-button>
                    <x-button type="submit">Enregistrer la séance</x-button>
                </div>
            </form>
        </x-modal>

        <!-- Modale : Modifier une fiche de séance -->
        <x-modal name="edit-seance" title="Modifier la fiche de séquence" max-width="lg" :default-open="$errors->editSeance->any()">
            <form method="POST" :action="editing.url" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                @method('PUT')
                <input type="hidden" name="edit_seance_id" x-model="editing.id">
                @if ($errors->editSeance->any())
                    <x-alert variant="danger">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($errors->editSeance->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="es_date" class="block font-bold text-foreground">Date *</label>
                        <input id="es_date" type="date" name="date_seance" x-model="editing.date_seance" required
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono text-xs">
                    </div>
                    <div>
                        <label for="es_debut" class="block font-bold text-foreground">Heure début *</label>
                        <input id="es_debut" type="time" name="heure_debut" x-model="editing.heure_debut" required
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono text-xs">
                    </div>
                    <div>
                        <label for="es_fin" class="block font-bold text-foreground">Heure fin *</label>
                        <input id="es_fin" type="time" name="heure_fin" x-model="editing.heure_fin" required
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 font-mono text-xs">
                    </div>
                </div>

                <p class="font-mono text-[11px] text-muted-foreground">
                    Durée recalculée : <strong class="text-primary" x-text="formatMinutes(editDuration())"></strong>
                </p>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="es_intervenant" class="block font-bold text-foreground">Intervenant (Nom &amp; Prénom) *</label>
                        <input id="es_intervenant" type="text" name="intervenant_nom_complet" x-model="editing.intervenant_nom_complet" maxlength="150" required
                               class="mt-1 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 text-xs">
                    </div>
                    <div class="flex items-end">
                        <label class="flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg border border-border bg-surface-subtle px-3 font-semibold text-foreground">
                            <input type="hidden" name="est_signee" value="0">
                            <input type="checkbox" name="est_signee" value="1" x-model="editing.est_signee" class="h-4 w-4 rounded border-border text-primary">
                            <span>Fiche signée</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="es_contenu" class="block font-bold text-foreground">Contenu dispensé *</label>
                    <textarea id="es_contenu" name="contenu" x-model="editing.contenu" rows="4" required maxlength="4000"
                              class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs"></textarea>
                </div>

                <div>
                    <label for="es_event" class="block font-bold text-foreground">Événement disciplinaire et/ou autre perturbateur</label>
                    <textarea id="es_event" name="evenement_perturbateur" x-model="editing.evenement_perturbateur" rows="2" maxlength="2000"
                              class="mt-1 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs"></textarea>
                </div>

                <div>
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-surface-subtle px-4 py-3 font-semibold text-foreground hover:border-primary/50 focus-within:ring-2 focus-within:ring-ring/25">
                        <span x-text="editFileName ? 'Nouveau scan : ' + editFileName : 'Remplacer le scan signé (facultatif)'"></span>
                        <input type="file" name="scan_seance" accept=".pdf,.jpg,.jpeg,.png" @change="editFileName = $event.target.files[0]?.name || ''" class="sr-only">
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'edit-seance')">Annuler</x-button>
                    <x-button type="submit">Enregistrer les modifications</x-button>
                </div>
            </form>
        </x-modal>

        <!-- Modale : Supprimer une fiche de séance -->
        <x-modal name="delete-seance" title="Supprimer la fiche de séance" max-width="md">
            <p class="text-sm text-foreground">
                Voulez-vous supprimer cette séance ? Le cumul d’heures du cours sera automatiquement recalculé.
            </p>
            <p class="mt-2 rounded-lg border border-border-subtle bg-surface-subtle px-3 py-2 text-xs text-muted-foreground" x-text="deleting.label"></p>
            <x-slot:footer>
                <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'delete-seance')">Annuler</x-button>
                <form method="POST" :action="deleting.url">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger">Oui, supprimer</x-button>
                </form>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection
