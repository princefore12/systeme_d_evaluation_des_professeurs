@extends('layouts.admin')
@section('title', 'Synthèse CAMES '.$affectation->ecue->code)
@section('header', 'Fiche Synthèse CAMES — '.$affectation->ecue->code)
@section('subheader', $affectation->ecue->intitule.' · '.($affectation->enseignant?->nom_affiche_edt ?? 'Non affecté').' · '.$affectation->classe->code)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('admin.syntheses.index') }}"
           class="inline-flex items-center gap-1.5 rounded text-xs font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M11 6l-6 6 6 6"/></svg>
            <span>Retour aux synthèses CAMES</span>
        </a>
        <x-button :href="route('admin.resultats.affectation', [$campagne, $affectation])" variant="outline" size="sm">Voir l’analyse complète</x-button>
    </div>

    @if (session('integrity_check'))
        @php $ic = session('integrity_check'); @endphp
        <x-alert :variant="$ic['intact'] ? 'success' : 'danger'"
                 :title="$ic['intact'] ? 'Empreinte SHA-256 intacte' : 'Écart d’intégrité détecté'"
                 class="mb-5">
            <p class="text-xs">Vérifié le {{ $ic['verifie_le'] }}. <code class="font-mono break-all">{{ $ic['calculee'] ?? 'Fichier absent' }}</code></p>
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Colonne gauche : Garde-fous Note 139.2025 + données de référence -->
        <div class="space-y-5 lg:col-span-5">
            <x-card title="Conformité Note CAMES 139.2025"
                    subtitle="Les 5 garde-fous doivent être verts avant le scellement officiel PDF"
                    accent="gold">
                <ul class="space-y-2.5 text-xs">
                    @foreach ($guardrails as $gr)
                        <li class="flex items-start gap-2.5 rounded-xl border p-3 {{ $gr['ok'] ? 'border-success-border bg-success-muted/50' : 'border-warning-border bg-warning-muted/50' }}">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $gr['ok'] ? 'bg-success text-white' : 'bg-accent-gold-bright text-white' }}" aria-hidden="true">
                                {{ $gr['ok'] ? '✓' : '!' }}
                            </span>
                            <div class="min-w-0">
                                <p class="font-bold text-foreground">{{ $gr['num'] }}. {{ $gr['title'] }}</p>
                                <p class="mt-0.5 text-muted-foreground">{{ $gr['detail'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if (! empty($anomalies))
                    <x-alert variant="warning" title="Points bloquants détaillés" class="mt-4">
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs">
                            @foreach ($anomalies as $an)
                                <li>{{ $an }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif
            </x-card>

            @if ($camesPreview)
                <details open class="overflow-hidden rounded-2xl border border-border bg-surface shadow-[var(--shadow-card)]">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-xs font-bold text-foreground hover:bg-surface-subtle [&::-webkit-details-marker]:hidden">
                        <span>Référence : 25 critères officiels ({{ $camesPreview['lignes_count'] }} lignes)</span>
                        <span class="font-mono text-primary tabular-nums">N = {{ $camesPreview['n_retenu'] }} / {{ $camesPreview['n_total'] }}</span>
                    </summary>
                    <div class="max-h-80 overflow-y-auto border-t border-border-subtle">
                        <table class="w-full text-left text-[11px]">
                            <thead class="sticky top-0 bg-surface-subtle text-muted-foreground">
                                <tr>
                                    <th class="px-3 py-1.5">Code</th>
                                    <th class="px-2 py-1.5">Critère</th>
                                    <th class="px-2 py-1.5 text-right">Sat.</th>
                                    <th class="px-3 py-1.5 text-right">Moy.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-subtle">
                                @foreach ($camesPreview['rubriques'] as $rubItems)
                                    @foreach ($rubItems as $item)
                                        <tr>
                                            <td class="px-3 py-1.5 font-mono font-semibold text-primary">{{ $item['code'] }}</td>
                                            <td class="px-2 py-1.5 text-foreground">{{ $item['libelle'] }}</td>
                                            <td class="px-2 py-1.5 text-right font-mono tabular-nums">{{ $item['satisfaction_pct'] }} %</td>
                                            <td class="px-3 py-1.5 text-right font-mono font-semibold tabular-nums">{{ $item['moyenne'] !== null ? number_format($item['moyenne'], 2, ',', ' ') : '—' }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>

                <details class="overflow-hidden rounded-2xl border border-border bg-surface shadow-[var(--shadow-card)]">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-xs font-bold text-foreground hover:bg-surface-subtle [&::-webkit-details-marker]:hidden">
                        <span>Commentaires étudiants retenus</span>
                        <span class="text-muted-foreground">{{ collect($agg['verbatims'])->flatten(1)->count() }} note(s)</span>
                    </summary>
                    <div class="max-h-72 space-y-2 overflow-y-auto border-t border-border-subtle p-4 text-xs">
                        @forelse ($agg['verbatims'] as $qCode => $items)
                            @foreach ($items as $item)
                                <div class="rounded-lg border border-border-subtle bg-surface-subtle/60 p-2.5">
                                    <span class="font-mono text-[10px] font-bold text-primary">{{ $qCode }}</span>
                                    <p class="mt-0.5 leading-relaxed text-foreground">{{ $item['texte'] }}</p>
                                </div>
                            @endforeach
                        @empty
                            <p class="text-muted-foreground">Aucun commentaire non masqué pour cet enseignement.</p>
                        @endforelse
                    </div>
                </details>
            @else
                <x-alert variant="info" title="Aperçu statistique en attente">
                    Les 25 lignes chiffrées et les verbatims seront affichés ici dès que le seuil de k-anonymat (N ≥ {{ $campagne->seuil_k_anonymat }}) sera atteint.
                </x-alert>
            @endif
        </div>

        <!-- Colonne droite : Rédaction des 3 encadrés + scellement SHA-256 -->
        <div class="space-y-5 lg:col-span-7">
            <x-card title="Rédaction des 3 encadrés qualitatifs & engagement éthique"
                    subtitle="{{ $synthese?->estVerrouillee() ? 'Document verrouillé et scellé — lecture seule' : 'Enregistrez en brouillon avant scellement officiel par le Directeur ITER' }}">
                <form method="POST"
                      action="{{ route('admin.syntheses.save', [$campagne, $affectation]) }}"
                      x-data="{
                          forts: @js(old('encadre_forts', $synthese?->encadre_forts ?? '')),
                          ameliorer: @js(old('encadre_ameliorer', $synthese?->encadre_ameliorer ?? '')),
                          remarques: @js(old('encadre_remarques', $synthese?->encadre_remarques ?? '')),
                      }"
                      class="space-y-4 text-sm">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div class="md:col-span-2">
                            <label for="designation_evaluateur_id" class="block text-xs font-bold text-foreground">Lettre de désignation *</label>
                            <select id="designation_evaluateur_id"
                                    name="designation_evaluateur_id"
                                    @disabled($synthese?->estVerrouillee())
                                    required
                                    class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                                <option value="">— Choisir une lettre signée —</option>
                                @foreach ($designations as $d)
                                    <option value="{{ $d->id }}" @selected(old('designation_evaluateur_id', $synthese?->designation_evaluateur_id) == $d->id)>
                                        {{ $d->reference_lettre }} — {{ $d->user->nom_complet }} ({{ $d->date_signature_lettre->format('d/m/Y') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="date_fiche_synthese" class="block text-xs font-bold text-foreground">Date de la synthèse *</label>
                            <input id="date_fiche_synthese"
                                   type="date"
                                   name="date_fiche_synthese"
                                   @disabled($synthese?->estVerrouillee())
                                   required
                                   value="{{ old('date_fiche_synthese', $synthese?->date_fiche_synthese?->toDateString() ?? now()->toDateString()) }}"
                                   class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 font-mono text-xs text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                        </div>
                    </div>

                    <div>
                        <label for="evaluateur_pedagogique_nom" class="block text-xs font-bold text-foreground">Évaluateur pédagogique (personne distincte du titulaire et de l’évaluateur désigné) *</label>
                        <input id="evaluateur_pedagogique_nom"
                               name="evaluateur_pedagogique_nom"
                               @disabled($synthese?->estVerrouillee())
                               required
                               placeholder="Ex. Prof. KOUASSI — Évaluateur pédagogique"
                               value="{{ old('evaluateur_pedagogique_nom', $synthese?->evaluateur_pedagogique_nom) }}"
                               class="mt-1.5 min-h-10 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25">
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="encadre_forts" class="text-xs font-bold text-foreground">Encadré 1 — Points forts cités par les étudiants *</label>
                            <span class="font-mono text-[11px] text-muted-foreground tabular-nums" x-text="forts.length + ' / 4000'"></span>
                        </div>
                        <textarea id="encadre_forts"
                                  name="encadre_forts"
                                  rows="4"
                                  maxlength="4000"
                                  x-model="forts"
                                  @disabled($synthese?->estVerrouillee())
                                  required
                                  class="mt-1.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25"></textarea>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="encadre_ameliorer" class="text-xs font-bold text-foreground">Encadré 2 — Aspects du cours à améliorer *</label>
                            <span class="font-mono text-[11px] text-muted-foreground tabular-nums" x-text="ameliorer.length + ' / 4000'"></span>
                        </div>
                        <textarea id="encadre_ameliorer"
                                  name="encadre_ameliorer"
                                  rows="4"
                                  maxlength="4000"
                                  x-model="ameliorer"
                                  @disabled($synthese?->estVerrouillee())
                                  required
                                  class="mt-1.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25"></textarea>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="encadre_remarques" class="text-xs font-bold text-foreground">Encadré 3 — Remarques et suggestions complémentaires *</label>
                            <span class="font-mono text-[11px] text-muted-foreground tabular-nums" x-text="remarques.length + ' / 4000'"></span>
                        </div>
                        <textarea id="encadre_remarques"
                                  name="encadre_remarques"
                                  rows="3"
                                  maxlength="4000"
                                  x-model="remarques"
                                  @disabled($synthese?->estVerrouillee())
                                  required
                                  class="mt-1.5 w-full rounded-lg border border-border bg-surface-subtle px-3 py-2 text-sm text-foreground focus:border-primary focus:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25"></textarea>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-accent-gold-border bg-accent-gold-muted/50 px-3.5 py-2.5 text-xs font-semibold text-foreground">
                        <input type="checkbox"
                               name="code_ethique_cames_accepte"
                               value="1"
                               @disabled($synthese?->estVerrouillee())
                               @checked(old('code_ethique_cames_accepte', $synthese?->code_ethique_cames_accepte))
                               class="h-4 w-4 rounded border-border text-primary focus-visible:ring-ring">
                        <span>Je déclare respecter le Code d’Éthique et de Déontologie du CAMES.</span>
                    </label>

                    @if (! $synthese?->estVerrouillee())
                        <div class="flex justify-end pt-1">
                            <x-button type="submit">Enregistrer le brouillon</x-button>
                        </div>
                    @endif
                </form>
            </x-card>

            @if ($synthese)
                <x-card title="Signature numérique SHA-256 & remise officielle"
                        subtitle="Actions de scellement réservées au Directeur ITER">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border-subtle bg-surface-subtle/60 p-3.5 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-muted-foreground">Statut :</span>
                                @if ($synthese->statut === 'remise_entretien')
                                    <x-badge variant="info" :dot="true">Remise en entretien le {{ $synthese->date_remise_entretien?->format('d/m/Y') }}</x-badge>
                                @elseif ($synthese->statut === 'validee')
                                    <x-badge variant="success" :dot="true">Validée &amp; scellée (SHA-256)</x-badge>
                                @else
                                    <x-badge variant="warning" :dot="true">Brouillon</x-badge>
                                @endif
                            </div>
                            @if ($synthese->estVerrouillee())
                                <form method="POST" action="{{ route('admin.syntheses.verify', $synthese) }}">
                                    @csrf
                                    <x-button type="submit" variant="outline" size="sm">Vérifier l’intégrité SHA-256</x-button>
                                </form>
                            @endif
                        </div>

                        @if ($synthese->pdf_sha256)
                            <div class="rounded-xl border border-border-subtle bg-surface p-3 text-xs">
                                <p class="font-bold text-foreground">Empreinte SHA-256 officielle :</p>
                                <code class="mt-1 block break-all font-mono text-[11px] text-primary">{{ $synthese->pdf_sha256 }}</code>
                            </div>
                        @endif

                        @if (auth()->user()->isDirection())
                            <div class="flex flex-wrap justify-end gap-2.5">
                                @if ($synthese->estVerrouillee())
                                    <x-button :href="route('admin.syntheses.download-pdf', $synthese)" variant="secondary" size="sm">
                                        Télécharger le PDF scellé
                                    </x-button>
                                @else
                                    <x-button type="button"
                                              variant="secondary"
                                              size="sm"
                                              @click="$dispatch('open-modal', 'confirm-seal-cames')">
                                        Sceller &amp; exporter PDF CAMES
                                    </x-button>
                                @endif

                                @if ($synthese->statut === 'validee')
                                    <x-button type="button"
                                              variant="success"
                                              size="sm"
                                              @click="$dispatch('open-modal', 'confirm-remise-cames')">
                                        Marquer remise en entretien
                                    </x-button>
                                @endif
                            </div>
                        @endif
                    </div>
                </x-card>
            @endif
        </div>
    </div>

    @if ($synthese && auth()->user()->isDirection() && ! $synthese->estVerrouillee())
        <x-modal name="confirm-seal-cames" title="Confirmer le scellement officiel SHA-256" max-width="md">
            <div class="space-y-3 text-sm text-foreground">
                <p>Le PDF officiel à 25 lignes va être généré, signé par empreinte <strong>SHA-256</strong> et archivé.</p>
                <x-alert variant="warning" title="Verrouillage définitif">
                    Une fois scellée, cette Fiche Synthèse CAMES ne pourra plus être modifiée ni écrasée (conformité Loi n° 2013-546).
                </x-alert>
            </div>
            <x-slot:footer>
                <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'confirm-seal-cames')">Annuler</x-button>
                <form method="POST" action="{{ route('admin.syntheses.export-pdf', $synthese) }}">
                    @csrf
                    <x-button type="submit" variant="secondary">Oui, sceller et exporter</x-button>
                </form>
            </x-slot:footer>
        </x-modal>
    @endif

    @if ($synthese && auth()->user()->isDirection() && $synthese->statut === 'validee')
        <x-modal name="confirm-remise-cames" title="Confirmer la remise en entretien individuel" max-width="md">
            <p class="text-sm text-foreground">
                Confirmez-vous que le PDF officiel scellé a été remis physiquement à <strong>{{ $affectation->enseignant?->nom_affiche_edt }}</strong> lors de son entretien pédagogique ?
            </p>
            <x-slot:footer>
                <x-button type="button" variant="outline" @click="$dispatch('close-modal', 'confirm-remise-cames')">Annuler</x-button>
                <form method="POST" action="{{ route('admin.syntheses.remettre', $synthese) }}">
                    @csrf
                    <x-button type="submit" variant="success">Oui, enregistrer la remise</x-button>
                </form>
            </x-slot:footer>
        </x-modal>
    @endif
@endsection
