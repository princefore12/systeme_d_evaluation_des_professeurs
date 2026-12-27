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
        $user = $request->user();
        $campagne->load(['anneeAcademique', 'classes']);
        $filieres = Filiere::orderBy('code')->get();
        $filiereId = $request->query('filiere_id');

        $affQuery = $campagne->affectations()
            ->with(['classe.filiere', 'filiere', 'ecue.ue', 'enseignant', 'salle', 'ficheSequence'])
            ->orderBy('affectations.classe_id')
            ->orderBy('affectations.ecue_id');

        if ($user->isEvaluateur()) {
            abort_if($user->filiere_id === null, 403, 'Aucune filière n’est rattachée à votre compte évaluateur.');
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
        foreach ($affQuery->get() as $aff) {
            $rows[] = [
                'affectation' => $aff,
                'stats' => $this->stats->agregerAffectation($campagne, $aff, false),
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
        ]);
    }

    public function showAffectation(Request $request, Campagne $campagne, Affectation $affectation): View
    {
        abort_unless($campagne->affectations()->where('affectations.id', $affectation->id)->exists(), 404);

        $user = $request->user();
        abort_unless($user->canAccessAffectation($affectation), 403, 'Accès restreint à votre filière.');

        $affectation->load(['classe.filiere', 'filiere', 'ecue.ue', 'enseignant', 'salle', 'ficheSequence.controlePar']);
        $agg = $this->stats->agregerAffectation($campagne, $affectation, ! $user->isCiaq());

        $chartConfig = null;
        if (! $agg['masque_k_anonymat'] && $agg['questions'] !== []) {
            $chartConfig = [
                'type' => 'bar',
                'data' => [
                    'labels' => collect($agg['questions'])->pluck('code')->all(),
                    'datasets' => [[
                        'label' => 'Satisfaction positive (%)',
                        'data' => collect($agg['questions'])->pluck('satisfaction_pct')->all(),
                        'backgroundColor' => '#166534',
                        'borderRadius' => 3,
                    ]],
                ],
                'options' => [
                    'responsive' => true,
                    'plugins' => ['legend' => ['display' => false]],
                    'scales' => ['y' => ['beginAtZero' => true, 'max' => 100]],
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
        if ($user->isEvaluateur()) {
            abort_if($user->filiere_id === null, 403, 'Aucune filière n’est rattachée à votre compte évaluateur.');
            $filiereId = $user->filiere_id;
        } else {
            $filiereId = $request->query('filiere_id') ? (int) $request->query('filiere_id') : null;
        }
        $agg = $this->stats->agregerVoletSemestriel($campagne, $filiereId);

        return view('admin.resultats.semestriel', [
            'campagne' => $campagne,
            'filieres' => Filiere::orderBy('code')->get(),
            'filiereId' => $filiereId,
            'agg' => $agg,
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
            abort_unless($user->isDirection() || $soumission->filiere_id === $user->filiere_id, 403, 'Accès restreint à votre filière.');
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
        if ($user->isEvaluateur()) {
            abort_if($user->filiere_id === null, 403, 'Aucune filière n’est rattachée à votre compte évaluateur.');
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
        if ($user->isEvaluateur()) {
            abort_if($user->filiere_id === null, 403, 'Aucune filière n’est rattachée à votre compte évaluateur.');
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
