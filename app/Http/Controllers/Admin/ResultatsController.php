<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\Campagne;
use App\Models\Filiere;
use App\Models\ReponseDetail;
use App\Services\AuditLoggerService;
use App\Services\CiaqReportPdfService;
use App\Services\StatisticalAggregationService;
use App\Services\StatisticalExcelExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResultatsController extends Controller
{
    public function __construct(
        private readonly StatisticalAggregationService $stats,
        private readonly CiaqReportPdfService $ciaqPdf,
        private readonly StatisticalExcelExportService $excelExport,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request, Campagne $campagne): View
    {
        Campagne::cloturerCampagnesExpirees();
        $campagne->refresh();

        $user = $request->user();
        $campagne->load(['anneeAcademique', 'classes']);
        $filieres = Filiere::orderBy('code')->get();
        $rawFiliereId = (string) $request->query('filiere_id', '');
        $filiereId = ($rawFiliereId !== '' && ctype_digit($rawFiliereId)) ? $rawFiliereId : null;

        $affQuery = $campagne->affectations()
            ->with(['classe.filiere', 'filiere', 'ecue.ue', 'enseignant', 'salle', 'ficheSequence'])
            ->orderBy('affectations.classe_id')
            ->orderBy('affectations.ecue_id');

        if ($user->isEvaluateur() && $user->filiere_id !== null) {
            $affQuery->where(function ($q) use ($user): void {
                $q->where('affectations.filiere_id', $user->filiere_id)
                    ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', $user->filiere_id));
            });
            $filiereId = $user->filiere_id;
        } elseif ($filiereId) {
            $affQuery->where(function ($q) use ($filiereId): void {
                $q->where('affectations.filiere_id', (int) $filiereId)
                    ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', (int) $filiereId));
            });
        }

        $rows = [];
        $coursPublies = 0;
        $coursMasquesK = 0;
        $alertesParticipation = 0;
        $fichesDeposees = 0;

        foreach ($affQuery->get() as $aff) {
            $st = $this->stats->agregerAffectation($campagne, $aff, false);
            $rows[] = [
                'affectation' => $aff,
                'stats' => $st,
            ];

            if ($st['masque_k_anonymat']) {
                $coursMasquesK++;
            } else {
                $coursPublies++;
            }

            if ($st['alerte_participation']) {
                $alertesParticipation++;
            }

            if ($aff->ficheSequence && $aff->ficheSequence->statut_depot !== 'non_deposee') {
                $fichesDeposees++;
            }
        }

        $rubriquesStats = $this->stats->agregerParRubrique($campagne, $filiereId ? (int) $filiereId : null);
        $chartRubriquesConfig = null;
        if ($rubriquesStats['rubriques'] !== []) {
            $chartRubriquesConfig = [
                'type' => 'bar',
                'data' => [
                    'labels' => collect($rubriquesStats['rubriques'])->pluck('libelle')->all(),
                    'datasets' => [[
                        'label' => 'Satisfaction positive (%)',
                        'data' => collect($rubriquesStats['rubriques'])->pluck('satisfaction_pct')->all(),
                        'backgroundColor' => collect($rubriquesStats['rubriques'])
                            ->map(fn (array $r): string => $r['satisfaction_pct'] >= 75 ? '#166534' : ($r['satisfaction_pct'] >= 50 ? '#D97706' : '#7F1D1D'))
                            ->all(),
                        'borderRadius' => 5,
                        'maxBarThickness' => 38,
                    ]],
                ],
                'options' => [
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'plugins' => [
                        'legend' => ['display' => false],
                    ],
                    'scales' => [
                        'x' => ['grid' => ['display' => false]],
                        'y' => ['beginAtZero' => true, 'max' => 100],
                    ],
                ],
            ];
        }

        $voletB = $campagne->inclure_volet_semestriel
            ? $this->stats->agregerVoletSemestriel($campagne, $filiereId ? (int) $filiereId : null)
            : null;

        return view('admin.resultats.index', [
            'campagne' => $campagne,
            'filieres' => $filieres,
            'filiereId' => $filiereId,
            'rows' => $rows,
            'voletB' => $voletB,
            'rubriquesStats' => $rubriquesStats,
            'chartRubriquesConfig' => $chartRubriquesConfig,
            'kpis' => [
                'total_cours' => count($rows),
                'cours_publies' => $coursPublies,
                'cours_masques_k' => $coursMasquesK,
                'alertes_participation' => $alertesParticipation,
                'fiches_deposees' => $fichesDeposees,
            ],
        ]);
    }

    public function showAffectation(Request $request, Campagne $campagne, Affectation $affectation): View
    {
        abort_unless($campagne->affectations()->where('affectations.id', $affectation->id)->exists(), 404);

        $user = $request->user();
        abort_unless($user->canAccessAffectation($affectation), 403, 'Accès restreint à votre filière.');

        $affectation->load(['classe.filiere', 'filiere', 'ecue.ue', 'enseignant', 'salle', 'ficheSequence.controlePar']);
        $agg = $this->stats->agregerAffectation($campagne, $affectation, true);

        $chartConfig = null;
        if (! $agg['masque_k_anonymat'] && $agg['questions'] !== []) {
            $chartConfig = [
                'type' => 'bar',
                'data' => [
                    'labels' => collect($agg['questions'])->pluck('code')->all(),
                    'datasets' => [[
                        'label' => 'Satisfaction positive (%)',
                        'data' => collect($agg['questions'])->pluck('satisfaction_pct')->all(),
                        'backgroundColor' => collect($agg['questions'])
                            ->map(fn (array $q): string => $q['satisfaction_pct'] >= 75 ? '#166534' : ($q['satisfaction_pct'] >= 50 ? '#D97706' : '#7F1D1D'))
                            ->all(),
                        'borderRadius' => 4,
                        'maxBarThickness' => 28,
                    ]],
                ],
                'options' => [
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'plugins' => ['legend' => ['display' => false]],
                    'scales' => [
                        'x' => ['grid' => ['display' => false]],
                        'y' => ['beginAtZero' => true, 'max' => 100],
                    ],
                ],
            ];
        }

        return view('admin.resultats.affectation', [
            'campagne' => $campagne,
            'affectation' => $affectation,
            'agg' => $agg,
            'chartConfig' => $chartConfig,
        ]);
    }

    public function showSemestriel(Request $request, Campagne $campagne): View
    {
        $user = $request->user();
        if ($user->isEvaluateur() && $user->filiere_id !== null) {
            $filiereId = $user->filiere_id;
        } else {
            $raw = (string) $request->query('filiere_id', '');
            $filiereId = ($raw !== '' && ctype_digit($raw)) ? (int) $raw : null;
        }
        $agg = $this->stats->agregerVoletSemestriel($campagne, $filiereId);

        $chartSemestrielConfig = null;
        if (! $agg['masque_k_anonymat'] && $agg['questions'] !== []) {
            $chartSemestrielConfig = [
                'type' => 'bar',
                'data' => [
                    'labels' => collect($agg['questions'])->pluck('code')->all(),
                    'datasets' => [[
                        'label' => 'Satisfaction positive (%)',
                        'data' => collect($agg['questions'])->pluck('satisfaction_pct')->all(),
                        'backgroundColor' => collect($agg['questions'])
                            ->map(fn (array $q): string => $q['volet'] === 'infra' ? '#B45309' : '#7F1D1D')
                            ->all(),
                        'borderRadius' => 4,
                        'maxBarThickness' => 30,
                    ]],
                ],
                'options' => [
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'plugins' => ['legend' => ['display' => false]],
                    'scales' => [
                        'x' => ['grid' => ['display' => false]],
                        'y' => ['beginAtZero' => true, 'max' => 100],
                    ],
                ],
            ];
        }

        return view('admin.resultats.semestriel', [
            'campagne' => $campagne,
            'filieres' => Filiere::orderBy('code')->get(),
            'filiereId' => $filiereId,
            'agg' => $agg,
            'chartSemestrielConfig' => $chartSemestrielConfig,
        ]);
    }

    public function toggleMasquerImpression(Request $request, ReponseDetail $reponseDetail): RedirectResponse
    {
        $user = $request->user();
        $reponseDetail->loadMissing('soumission.affectation.classe');
        $soumission = $reponseDetail->soumission;

        if ($soumission->affectation !== null) {
            abort_unless($user->canAccessAffectation($soumission->affectation), 403, 'Accès restreint à votre filière.');
        } else {
            abort_unless(
                $user->isDirection() || ($user->isEvaluateur() && ($user->filiere_id === null || $soumission->filiere_id === $user->filiere_id)),
                403,
                'Accès restreint à votre filière.'
            );
        }

        $reponseDetail->update([
            'masquer_impression' => ! $reponseDetail->masquer_impression,
        ]);

        $this->auditLogger->log(
            'toggle_masquer_verbatim',
            $request->user(),
            ReponseDetail::class,
            $reponseDetail->id,
            ['masquer_impression' => $reponseDetail->masquer_impression],
            $request,
        );

        return back()->with('success', $reponseDetail->masquer_impression
            ? 'Commentaire masqué à l’impression (conservé en base).'
            : 'Commentaire réactivé pour l’impression.');
    }

    public function exportCiaqPdf(Request $request, Campagne $campagne): Response
    {
        $user = $request->user();
        if ($user->isEvaluateur() && $user->filiere_id !== null) {
            $filiereId = $user->filiere_id;
        } else {
            $filiereId = $request->query('filiere_id') ? (int) $request->query('filiere_id') : null;
        }
        $filiere = $filiereId ? Filiere::find($filiereId) : null;

        $pdf = $this->ciaqPdf->renderPdf($campagne, $filiere, $user);

        return response($pdf['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf['filename'].'"',
        ]);
    }

    public function exportExcel(Request $request, Campagne $campagne): BinaryFileResponse
    {
        $user = $request->user();
        if ($user->isEvaluateur() && $user->filiere_id !== null) {
            $filiereId = $user->filiere_id;
        } else {
            $filiereId = $request->query('filiere_id') ? (int) $request->query('filiere_id') : null;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'utt_stats_').'.xlsx';
        $this->excelExport->exportXlsx($campagne, $tmpFile, $filiereId, $user);

        return response()
            ->download($tmpFile, "statistiques-anonymisees-campagne-{$campagne->id}.xlsx")
            ->deleteFileAfterSend(true);
    }
}
