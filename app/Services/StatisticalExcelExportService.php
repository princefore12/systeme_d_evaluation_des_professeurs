<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Campagne;
use App\Models\User;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Export Excel (.xlsx) strictement anonymisé et protégé par k-anonymat (N >= seuil).
 */
class StatisticalExcelExportService
{
    public function __construct(
        private readonly StatisticalAggregationService $stats,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function exportXlsx(Campagne $campagne, string $outputPath, ?int $filiereId = null, ?User $actor = null): string
    {
        $campagne->loadMissing('classes');

        $affQuery = $campagne->affectations()
            ->with(['ecue.ue', 'classe', 'filiere', 'enseignant', 'ficheSequence'])
            ->orderBy('affectations.classe_id');

        if ($filiereId !== null) {
            $affQuery->where(function ($q) use ($filiereId): void {
                $q->where('affectations.filiere_id', $filiereId)
                    ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', $filiereId));
            });
        }

        $writer = new XlsxWriter;
        $writer->openToFile($outputPath);

        $writer->addRow($this->safeRow([
            'Campagne',
            'Classe',
            'Filière',
            'Code UE',
            'Code ECUE',
            'Intitulé ECUE',
            'Enseignant (EDT)',
            'Statut RH',
            'Répondants (N)',
            'Effectif attendu (E)',
            'Participation (%)',
            'Masqué k-anonymat',
            'Moyenne (/4)',
            'Dépôt fiche séquence',
            'Heures réalisées / prévues',
            'Code critère',
            'n1 (Pas du tout)',
            'n2 (Peu)',
            'n3 (Satisfaisant)',
            'n4 (Très)',
            'Sans objet (NULL)',
            'Satisfaction (%)',
            'Moyenne item (/4)',
            'Écart-type (sigma)',
        ]));

        foreach ($affQuery->get() as $aff) {
            $agg = $this->stats->agregerAffectation($campagne, $aff, false);
            $fs = $aff->ficheSequence;
            $heures = $fs ? "{$fs->vh_realise_total} / {$fs->vh_prevu_total}" : 'Non renseigné';

            if ($agg['masque_k_anonymat']) {
                $writer->addRow($this->safeRow([
                    $campagne->titre,
                    $aff->classe->code,
                    $aff->filiere->code,
                    $aff->ecue->ue->code,
                    $aff->ecue->code,
                    $aff->ecue->intitule,
                    $aff->enseignant?->nom_affiche_edt ?? 'Non affecté',
                    $aff->enseignant?->statut ?? 'vacant',
                    $agg['n_repondants'],
                    $agg['effectif_attendu'],
                    $agg['taux_participation'],
                    'OUI (N < '.$agg['seuil_k'].')',
                    '',
                    $fs?->statutLabel() ?? 'Non déposée',
                    $heures,
                    '', '', '', '', '', '', '', '', '',
                ]));

                continue;
            }

            foreach ($agg['questions'] as $q) {
                $writer->addRow($this->safeRow([
                    $campagne->titre,
                    $aff->classe->code,
                    $aff->filiere->code,
                    $aff->ecue->ue->code,
                    $aff->ecue->code,
                    $aff->ecue->intitule,
                    $aff->enseignant?->nom_affiche_edt ?? 'Non affecté',
                    $aff->enseignant?->statut ?? 'vacant',
                    $agg['n_repondants'],
                    $agg['effectif_attendu'],
                    $agg['taux_participation'],
                    'NON',
                    $agg['moyenne_globale'] ?? '',
                    $fs?->statutLabel() ?? 'Non déposée',
                    $heures,
                    $q['code'],
                    $q['n1'],
                    $q['n2'],
                    $q['n3'],
                    $q['n4'],
                    $q['na'],
                    $q['satisfaction_pct'],
                    $q['moyenne'] ?? '',
                    $q['ecart_type'] ?? '',
                ]));
            }
        }

        $writer->close();

        $this->auditLogger->log(
            action: 'export_excel_stats',
            user: $actor,
            cibleType: Campagne::class,
            cibleId: $campagne->id,
            details: ['filiere_id' => $filiereId],
        );

        return $outputPath;
    }

    /**
     * Neutralise toute injection de formule Excel (CWE-1236) et force la sérialisation texte.
     *
     * @param  list<mixed>  $values
     */
    private function safeRow(array $values): Row
    {
        $sanitized = array_map(static function (mixed $value): mixed {
            if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'".$value;
            }

            return $value;
        }, $values);

        return Row::fromValues($sanitized);
    }
}
