<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\FicheSequence;
use App\Models\Filiere;
use App\Models\SeanceSequence;
use App\Services\AuditLoggerService;
use App\Services\FicheSequencePdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Contrôle administratif des fiches de séquence UTT-LOKO (séance par séance + cumul horaire).
 * Zéro compte enseignant : saisie et suivi par Directeur ITER et RF ITER.
 */
class FicheSequenceController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
        private readonly FicheSequencePdfService $pdfService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $rawFiliereId = (string) $request->query('filiere_id', '');
        $filiereId = ($rawFiliereId !== '' && ctype_digit($rawFiliereId)) ? $rawFiliereId : null;

        $query = Affectation::with(['classe.filiere', 'filiere', 'ecue.ue', 'enseignant', 'salle', 'ficheSequence.controlePar'])
            ->withCount([
                'seancesSequences',
                'seancesSequences as incidents_count' => fn ($q) => $q
                    ->whereNotNull('evenement_perturbateur')
                    ->where('evenement_perturbateur', '!=', ''),
            ])
            ->withSum('seancesSequences as seances_minutes_sum', 'duree_minutes')
            ->orderBy('classe_id')
            ->orderBy('ecue_id');

        if ($user->isEvaluateur() && $user->filiere_id !== null) {
            $query->where(function ($q) use ($user): void {
                $q->where('filiere_id', $user->filiere_id)
                    ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', $user->filiere_id));
            });
        } elseif ($filiereId !== null) {
            $query->where(function ($q) use ($filiereId): void {
                $q->where('filiere_id', (int) $filiereId)
                    ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', (int) $filiereId));
            });
        }

        return view('admin.fiches-sequences.index', [
            'affectations' => $query->get(),
            'filieres' => Filiere::orderBy('code')->get(),
            'filiereId' => $filiereId,
        ]);
    }

    public function edit(Request $request, Affectation $affectation): View
    {
        $user = $request->user();
        abort_unless($user->canAccessAffectation($affectation), 403);

        $affectation->load([
            'classe.filiere',
            'filiere',
            'ecue.ue',
            'enseignant',
            'salle',
            'ficheSequence.controlePar',
            'seancesSequences.saisiPar',
        ]);

        $vhPrevuDefaut = $affectation->ecue->volumeHoraireTotal();
        $vhPrevuActuel = $affectation->ficheSequence?->vh_prevu_total ?: $vhPrevuDefaut;
        $totalMinutes = (int) $affectation->seancesSequences->sum('duree_minutes');
        $resteMinutes = max(0, ($vhPrevuActuel * 60) - $totalMinutes);
        $incidentsCount = $affectation->seancesSequences->filter(
            fn (SeanceSequence $s): bool => $s->hasEvenementPerturbateur()
        )->count();

        return view('admin.fiches-sequences.edit', [
            'affectation' => $affectation,
            'fiche' => $affectation->ficheSequence,
            'seances' => $affectation->seancesSequences,
            'vhPrevuDefaut' => $vhPrevuDefaut,
            'vhPrevuActuel' => $vhPrevuActuel,
            'totalMinutes' => $totalMinutes,
            'resteMinutes' => $resteMinutes,
            'cumulFormate' => FicheSequence::formatMinutes($totalMinutes),
            'resteFormate' => FicheSequence::formatMinutes($resteMinutes),
            'incidentsCount' => $incidentsCount,
            'progressionPct' => $vhPrevuActuel > 0
                ? (int) min(100, round(($totalMinutes / ($vhPrevuActuel * 60)) * 100))
                : 0,
        ]);
    }

    public function update(Request $request, Affectation $affectation): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canAccessAffectation($affectation), 403);

        $data = $request->validate([
            'statut_depot' => ['required', 'in:non_deposee,deposee_retard,deposee_a_temps'],
            'date_depot' => ['nullable', 'date'],
            'qualite_remplissage' => ['nullable', 'in:incomplet,partiel,complet'],
            'vh_prevu_total' => ['required', 'integer', 'min:0', 'max:500'],
            'vh_realise_total' => ['required', 'integer', 'min:0', 'max:500'],
            'couverture_notions' => ['nullable', 'in:non,partielle,complete'],
            'observations_direction' => ['nullable', 'string', 'max:2000'],
            'scan_fiche' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $payload = [
            'statut_depot' => $data['statut_depot'],
            'date_depot' => $data['date_depot'] ?: null,
            'qualite_remplissage' => $data['qualite_remplissage'] ?: null,
            'vh_prevu_total' => (int) $data['vh_prevu_total'],
            'vh_realise_total' => (int) $data['vh_realise_total'],
            'couverture_notions' => $data['couverture_notions'] ?: null,
            'observations_direction' => $data['observations_direction'] ?: null,
            'controle_par_user_id' => $user->id,
            'date_controle' => now()->toDateString(),
        ];

        $newScanPath = $request->hasFile('scan_fiche')
            ? $request->file('scan_fiche')->store('fiches_sequences', 'local')
            : null;
        if ($newScanPath !== null) {
            $payload['scan_fiche_path'] = $newScanPath;
        }

        $oldScan = FicheSequence::where('affectation_id', $affectation->id)->value('scan_fiche_path');

        try {
            $fiche = DB::transaction(function () use ($affectation, $payload, $user, $request, $newScanPath): FicheSequence {
                $fiche = FicheSequence::updateOrCreate(
                    ['affectation_id' => $affectation->id],
                    $payload,
                );

                $this->auditLogger->log(
                    'update_fiche_sequence',
                    $user,
                    FicheSequence::class,
                    $fiche->id,
                    [
                        'affectation_id' => $affectation->id,
                        'statut_depot' => $fiche->statut_depot,
                        'vh_prevu_total' => $fiche->vh_prevu_total,
                        'vh_realise_total' => $fiche->vh_realise_total,
                        'scan_updated' => $newScanPath !== null,
                    ],
                    $request,
                );

                return $fiche;
            });
        } catch (\Throwable $e) {
            $this->deleteLocalScan($newScanPath, 'fiches_sequences');
            throw $e;
        }

        if ($newScanPath !== null) {
            $this->deleteLocalScan($oldScan, 'fiches_sequences');
        }

        return redirect()->route('admin.fiches-sequences.index')
            ->with('success', "Fiche de séquence {$affectation->ecue->code} ({$affectation->classe->code}) mise à jour.");
    }

    public function storeSeance(Request $request, Affectation $affectation): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canAccessAffectation($affectation), 403);

        $affectation->loadMissing(['enseignant', 'ecue', 'classe']);

        $validator = Validator::make($request->all(), [
            'date_seance' => ['required', 'date'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i'],
            'intervenant_nom_complet' => ['nullable', 'string', 'max:150'],
            'est_signee' => ['nullable', 'boolean'],
            'contenu' => ['required', 'string', 'max:4000'],
            'evenement_perturbateur' => ['nullable', 'string', 'max:2000'],
            'scan_seance' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'heure_debut.date_format' => 'L’heure de début doit être au format HH:MM.',
            'heure_fin.date_format' => 'L’heure de fin doit être au format HH:MM.',
            'contenu.required' => 'Veuillez renseigner le contenu dispensé durant la séance.',
        ]);

        $dureeMinutes = $this->computeDurationMinutes(
            (string) $request->input('heure_debut', ''),
            (string) $request->input('heure_fin', ''),
        );

        $validator->after(function ($v) use ($dureeMinutes): void {
            if ($dureeMinutes === null || $dureeMinutes < 15 || $dureeMinutes > 720) {
                $v->errors()->add('heure_fin', 'La plage horaire est invalide (durée comprise entre 15 minutes et 12 heures, fin strictement après le début).');
            }
        });

        $data = $validator->validateWithBag('createSeance');
        $plageHoraire = $this->formatPlageHoraire($data['heure_debut'], $data['heure_fin']);
        $intervenant = trim((string) ($data['intervenant_nom_complet'] ?? ''));
        if ($intervenant === '') {
            $intervenant = $affectation->enseignant?->nomComplet() ?? 'Intervenant non renseigné';
        }

        $scanPath = $request->hasFile('scan_seance')
            ? $request->file('scan_seance')->store('fiches_sequences/seances', 'local')
            : null;

        try {
            [$seance, $fiche, $totalMinutes] = DB::transaction(function () use ($affectation, $data, $plageHoraire, $dureeMinutes, $intervenant, $scanPath, $user, $request): array {
                $seance = SeanceSequence::create([
                    'affectation_id' => $affectation->id,
                    'date_seance' => $data['date_seance'],
                    'heure_debut' => $data['heure_debut'],
                    'heure_fin' => $data['heure_fin'],
                    'plage_horaire' => $plageHoraire,
                    'duree_minutes' => (int) $dureeMinutes,
                    'intervenant_nom_complet' => $intervenant,
                    'est_signee' => (bool) ($data['est_signee'] ?? false),
                    'contenu' => trim($data['contenu']),
                    'evenement_perturbateur' => trim((string) ($data['evenement_perturbateur'] ?? '')) ?: null,
                    'scan_seance_path' => $scanPath,
                    'saisi_par_user_id' => $user->id,
                ]);

                $fiche = FicheSequence::synchroniserDepuisSeances($affectation, $user);
                $totalMinutes = (int) SeanceSequence::where('affectation_id', $affectation->id)->sum('duree_minutes');

                $this->auditLogger->log(
                    'create_seance_sequence',
                    $user,
                    SeanceSequence::class,
                    $seance->id,
                    [
                        'affectation_id' => $affectation->id,
                        'date_seance' => $seance->date_seance->toDateString(),
                        'duree_minutes' => $seance->duree_minutes,
                        'cumul_minutes' => $totalMinutes,
                    ],
                    $request,
                );

                return [$seance, $fiche, $totalMinutes];
            });
        } catch (\Throwable $e) {
            $this->deleteLocalScan($scanPath, 'fiches_sequences/seances');
            throw $e;
        }

        $cumulTxt = FicheSequence::formatMinutes($totalMinutes);

        return redirect()->route('admin.fiches-sequences.edit', $affectation)
            ->with('success', "Fiche de séance enregistrée (+{$seance->dureeFormatee()}). Cumul actualisé : {$cumulTxt} / {$fiche->vh_prevu_total}h.");
    }

    public function updateSeance(Request $request, Affectation $affectation, SeanceSequence $seance): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canAccessAffectation($affectation), 403);
        abort_unless($seance->affectation_id === $affectation->id, 404);

        $validator = Validator::make($request->all(), [
            'date_seance' => ['required', 'date'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i'],
            'intervenant_nom_complet' => ['required', 'string', 'max:150'],
            'est_signee' => ['nullable', 'boolean'],
            'contenu' => ['required', 'string', 'max:4000'],
            'evenement_perturbateur' => ['nullable', 'string', 'max:2000'],
            'scan_seance' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'heure_debut.date_format' => 'L’heure de début doit être au format HH:MM.',
            'heure_fin.date_format' => 'L’heure de fin doit être au format HH:MM.',
        ]);

        $dureeMinutes = $this->computeDurationMinutes(
            (string) $request->input('heure_debut', ''),
            (string) $request->input('heure_fin', ''),
        );

        $validator->after(function ($v) use ($dureeMinutes): void {
            if ($dureeMinutes === null || $dureeMinutes < 15 || $dureeMinutes > 720) {
                $v->errors()->add('heure_fin', 'La plage horaire est invalide (durée comprise entre 15 minutes et 12 heures, fin strictement après le début).');
            }
        });

        $data = $validator->validateWithBag('editSeance');

        $payload = [
            'date_seance' => $data['date_seance'],
            'heure_debut' => $data['heure_debut'],
            'heure_fin' => $data['heure_fin'],
            'plage_horaire' => $this->formatPlageHoraire($data['heure_debut'], $data['heure_fin']),
            'duree_minutes' => (int) $dureeMinutes,
            'intervenant_nom_complet' => trim($data['intervenant_nom_complet']),
            'est_signee' => (bool) ($data['est_signee'] ?? false),
            'contenu' => trim($data['contenu']),
            'evenement_perturbateur' => trim((string) ($data['evenement_perturbateur'] ?? '')) ?: null,
        ];

        $oldScan = $seance->scan_seance_path;
        $newScanPath = $request->hasFile('scan_seance')
            ? $request->file('scan_seance')->store('fiches_sequences/seances', 'local')
            : null;
        if ($newScanPath !== null) {
            $payload['scan_seance_path'] = $newScanPath;
        }

        try {
            [$fiche, $totalMinutes] = DB::transaction(function () use ($seance, $payload, $affectation, $user, $request, $dureeMinutes, $newScanPath): array {
                $seance->update($payload);
                $fiche = FicheSequence::synchroniserDepuisSeances($affectation, $user);
                $totalMinutes = (int) SeanceSequence::where('affectation_id', $affectation->id)->sum('duree_minutes');

                $this->auditLogger->log(
                    'update_seance_sequence',
                    $user,
                    SeanceSequence::class,
                    $seance->id,
                    [
                        'affectation_id' => $affectation->id,
                        'duree_minutes' => (int) $dureeMinutes,
                        'cumul_minutes' => $totalMinutes,
                        'scan_updated' => $newScanPath !== null,
                    ],
                    $request,
                );

                return [$fiche, $totalMinutes];
            });
        } catch (\Throwable $e) {
            $this->deleteLocalScan($newScanPath, 'fiches_sequences/seances');
            throw $e;
        }

        if ($newScanPath !== null) {
            $this->deleteLocalScan($oldScan, 'fiches_sequences/seances');
        }

        $cumulTxt = FicheSequence::formatMinutes($totalMinutes);

        return redirect()->route('admin.fiches-sequences.edit', $affectation)
            ->with('success', "Fiche de séance mise à jour. Cumul actualisé : {$cumulTxt} / {$fiche->vh_prevu_total}h.");
    }

    public function destroySeance(Request $request, Affectation $affectation, SeanceSequence $seance): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canAccessAffectation($affectation), 403);
        abort_unless($seance->affectation_id === $affectation->id, 404);

        $id = $seance->id;
        $scanPath = $seance->scan_seance_path;

        [$fiche, $totalMinutes] = DB::transaction(function () use ($seance, $affectation, $user, $request, $id): array {
            $seance->delete();
            $fiche = FicheSequence::synchroniserDepuisSeances($affectation, $user);
            $totalMinutes = (int) SeanceSequence::where('affectation_id', $affectation->id)->sum('duree_minutes');

            $this->auditLogger->log(
                'delete_seance_sequence',
                $user,
                SeanceSequence::class,
                $id,
                ['affectation_id' => $affectation->id, 'cumul_minutes' => $totalMinutes],
                $request,
            );

            return [$fiche, $totalMinutes];
        });

        $this->deleteLocalScan($scanPath, 'fiches_sequences/seances');

        $cumulTxt = FicheSequence::formatMinutes($totalMinutes);

        return redirect()->route('admin.fiches-sequences.edit', $affectation)
            ->with('success', "Fiche de séance supprimée. Cumul recalculé : {$cumulTxt} / {$fiche->vh_prevu_total}h.");
    }

    public function exportModelePdf(Request $request, Affectation $affectation): Response
    {
        $user = $request->user();
        abort_unless($user->canAccessAffectation($affectation), 403);

        $pdf = $this->pdfService->renderPdf($affectation, null);

        $this->auditLogger->log(
            'export_pdf_modele_fiche_sequence',
            $user,
            Affectation::class,
            $affectation->id,
            ['filename' => $pdf['filename']],
            $request,
        );

        return response($pdf['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function exportSeancePdf(Request $request, SeanceSequence $seance): Response
    {
        $seance->loadMissing('affectation.classe');
        $user = $request->user();
        abort_unless($user->canAccessAffectation($seance->affectation), 403);

        $pdf = $this->pdfService->renderPdf($seance->affectation, $seance);

        $this->auditLogger->log(
            'export_pdf_seance_sequence',
            $user,
            SeanceSequence::class,
            $seance->id,
            ['affectation_id' => $seance->affectation_id],
            $request,
        );

        return response($pdf['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    private function deleteLocalScan(?string $path, string $expectedDir): void
    {
        $expected = rtrim($expectedDir, '/');
        if (
            $path !== null
            && $path !== ''
            && str_starts_with($path, $expected.'/')
            && dirname($path) === $expected
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && Storage::disk('local')->exists($path)
        ) {
            Storage::disk('local')->delete($path);
        }
    }

    private function computeDurationMinutes(string $start, string $end): ?int
    {
        if (preg_match('/^(\d{2}):(\d{2})$/', $start, $m1) !== 1 || preg_match('/^(\d{2}):(\d{2})$/', $end, $m2) !== 1) {
            return null;
        }

        $startMin = ((int) $m1[1] * 60) + (int) $m1[2];
        $endMin = ((int) $m2[1] * 60) + (int) $m2[2];

        if ($endMin <= $startMin) {
            return null;
        }

        return $endMin - $startMin;
    }

    private function formatPlageHoraire(string $start, string $end): string
    {
        return str_replace(':', 'h', $start).' - '.str_replace(':', 'h', $end);
    }
}
