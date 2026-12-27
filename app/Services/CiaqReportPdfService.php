<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Campagne;
use App\Models\Filiere;
use App\Models\PlanActionPdca;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Rapport Consolidé Interne Direction ITER / Filière & CIAQ (preuves DGQE C.1.4.6.4 & C.1.4.6.5).
 * Croise retours anonymes étudiants (Volet A + Volet B) et fiches de séquence contrôlées.
 */
class CiaqReportPdfService
{
    public function __construct(
        private readonly StatisticalAggregationService $stats,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @return array{binary: string, sha256: string, filename: string}
     */
    public function renderPdf(Campagne $campagne, ?Filiere $filiere = null, ?User $actor = null): array
    {
        $campagne->loadMissing(['anneeAcademique', 'departement', 'classes']);

        $affQuery = $campagne->affectations()
            ->with(['ecue.ue', 'classe', 'filiere', 'enseignant', 'salle', 'ficheSequence'])
            ->orderBy('affectations.classe_id')
            ->orderBy('affectations.ecue_id');

        if ($filiere !== null) {
            $affQuery->where(function ($q) use ($filiere): void {
                $q->where('affectations.filiere_id', $filiere->id)
                    ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', $filiere->id));
            });
        }

        $coursStats = [];
        foreach ($affQuery->get() as $aff) {
            $coursStats[] = [
                'affectation' => $aff,
                'stats' => $this->stats->agregerAffectation($campagne, $aff, false),
            ];
        }

        $voletB = $campagne->inclure_volet_semestriel
            ? $this->stats->agregerVoletSemestriel($campagne, $filiere?->id)
            : null;

        $pdcaQuery = PlanActionPdca::with(['filiere', 'salle', 'affectation.ecue', 'responsable'])
            ->where('campagne_id', $campagne->id)
            ->orderByDesc('created_at');
        if ($filiere !== null) {
            $pdcaQuery->where(fn ($q) => $q->where('filiere_id', $filiere->id)->orWhereNull('filiere_id'));
        }
        $plansPdca = $pdcaQuery->get();

        $logoPath = public_path('images/utt_loko_logo.png');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $binary = Pdf::loadView('pdf.rapport-ciaq', [
            'campagne' => $campagne,
            'filiere' => $filiere,
            'coursStats' => $coursStats,
            'voletB' => $voletB,
            'plansPdca' => $plansPdca,
            'logoDataUri' => $logoDataUri,
            'generatedAt' => now()->format('d/m/Y'),
        ])->setPaper('a4', 'landscape')->output();

        $sha256 = hash('sha256', $binary);
        $scope = $filiere ? $filiere->code : 'ITER';
        $filename = sprintf('rapport-ciaq-%s-campagne-%d.pdf', strtolower($scope), $campagne->id);

        $this->auditLogger->log(
            action: 'export_pdf_ciaq',
            user: $actor,
            cibleType: Campagne::class,
            cibleId: $campagne->id,
            details: [
                'filiere' => $scope,
                'sha256' => $sha256,
            ],
        );

        return [
            'binary' => $binary,
            'sha256' => $sha256,
            'filename' => $filename,
        ];
    }
}
