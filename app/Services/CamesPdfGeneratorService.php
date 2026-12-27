<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SyntheseCames;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Génère la Fiche Synthèse Officielle CAMES CCI 2024–2028 (25 lignes exactes, sans CAMES-04)
 * avec double signature, engagement Code d'Éthique et empreinte SHA-256 (Loi n° 2013-546).
 */
class CamesPdfGeneratorService
{
    public function __construct(
        private readonly CamesComplianceValidator $validator,
        private readonly StatisticalAggregationService $stats,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @return array{path: string, sha256: string, binary: string, n_retenu: int}
     */
    public function generateAndSeal(SyntheseCames $synthese, ?User $actor = null): array
    {
        return DB::transaction(function () use ($synthese, $actor): array {
            /** @var SyntheseCames $locked */
            $locked = SyntheseCames::whereKey($synthese->id)->lockForUpdate()->firstOrFail();

            // Immutabilité documentaire (Loi n° 2013-546) : un PDF scellé n'est jamais écrasé
            if ($locked->estVerrouillee() && $locked->pdf_path && Storage::disk('local')->exists($locked->pdf_path)) {
                return [
                    'path' => $locked->pdf_path,
                    'sha256' => (string) $locked->pdf_sha256,
                    'binary' => (string) Storage::disk('local')->get($locked->pdf_path),
                    'n_retenu' => $locked->effectif_echantillon_retenu,
                ];
            }

            $this->validator->assertConforme($locked);

            $locked->loadMissing([
                'campagne.anneeAcademique',
                'campagne.departement',
                'affectation.enseignant',
                'affectation.ecue.ue',
                'affectation.classe.filiere',
                'designationEvaluateur.user',
            ]);

            $camesData = $this->stats->agregerPourCames(
                $locked->campagne,
                $locked->affectation,
                $locked->graine_echantillonnage,
            );

            $logoPath = public_path('images/utt_loko_logo.png');
            $logoDataUri = is_file($logoPath)
                ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
                : null;

            $referenceDoc = sprintf(
                'UTT-ITER-CAMES-%d-%d-%s',
                $locked->campagne_id,
                $locked->affectation_id,
                $locked->date_fiche_synthese->format('Ymd'),
            );

            // Rendu PDF UTF-8 puis empreinte SHA-256 du binaire final
            $binary = Pdf::loadView('pdf.fiche-synthese-cames', [
                'synthese' => $locked,
                'campagne' => $locked->campagne,
                'affectation' => $locked->affectation,
                'enseignant' => $locked->affectation->enseignant,
                'designation' => $locked->designationEvaluateur,
                'camesData' => $camesData,
                'logoDataUri' => $logoDataUri,
                'referenceDoc' => $referenceDoc,
            ])->setPaper('a4', 'portrait')->output();

            $sha256 = hash('sha256', $binary);
            $relativePath = sprintf('syntheses_cames/%s.pdf', $referenceDoc);

            Storage::disk('local')->put($relativePath, $binary);

            $locked->update([
                'effectif_echantillon_retenu' => $camesData['n_retenu'],
                'graine_echantillonnage' => $camesData['graine'],
                'statut' => SyntheseCames::STATUT_VALIDEE,
                'pdf_path' => $relativePath,
                'pdf_sha256' => $sha256,
            ]);

            $this->auditLogger->log(
                action: 'export_pdf_cames',
                user: $actor,
                cibleType: SyntheseCames::class,
                cibleId: $locked->id,
                details: [
                    'reference_doc' => $referenceDoc,
                    'n_total' => $camesData['n_total'],
                    'n_retenu' => $camesData['n_retenu'],
                    'graine' => $camesData['graine'],
                    'lignes_cames' => $camesData['lignes_count'],
                    'sha256' => $sha256,
                ],
            );

            return [
                'path' => $relativePath,
                'sha256' => $sha256,
                'binary' => $binary,
                'n_retenu' => $camesData['n_retenu'],
            ];
        });
    }
}
