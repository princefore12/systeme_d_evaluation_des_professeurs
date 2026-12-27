<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Affectation;
use App\Models\Campagne;
use App\Models\Enseignant;
use App\Models\SyntheseCames;
use Illuminate\Validation\ValidationException;

/**
 * Vérifie les 5 garde-fous bloquants de la Note CAMES 139.2025 & du Guide CCI 2024–2028.
 */
class CamesComplianceValidator
{
    public function __construct(
        private readonly StatisticalAggregationService $stats,
    ) {}

    /**
     * @return list<string> Liste des anomalies bloquantes (vide = conforme).
     */
    public function verifier(SyntheseCames $synthese, ?bool $strictPermanent = true): array
    {
        $synthese->loadMissing([
            'campagne',
            'affectation.enseignant',
            'affectation.ecue',
            'affectation.classe',
            'designationEvaluateur.user.enseignantLie',
        ]);

        $errors = [];
        $affectation = $synthese->affectation;
        $enseignant = $affectation?->enseignant;
        $campagne = $synthese->campagne;
        $designation = $synthese->designationEvaluateur;
        $evaluateurUser = $designation?->user;

        // 1. Enseignant renseigné et statut permanent (Q27 + Guide CAMES p. 24)
        if ($enseignant === null) {
            $errors[] = 'Contrôle 1 (Enseignant) : aucun enseignant n’est affecté à cet ECUE (cas STIM511). Affectez un enseignant permanent avant d’exporter la Fiche Synthèse CAMES.';
        } elseif ($strictPermanent && ! $enseignant->isPermanentCames()) {
            $errors[] = sprintf(
                'Contrôle 1 (Statut CAMES) : %s a le statut « %s ». Seuls les enseignants permanents sont éligibles aux dossiers CAMES CCI.',
                $enseignant->nomComplet(),
                $enseignant->statut,
            );
        }

        // 2. k-anonymat minimal (N >= seuil_k_anonymat, défaut 5)
        $agg = ($campagne instanceof Campagne && $affectation instanceof Affectation)
            ? $this->stats->agregerAffectation($campagne, $affectation)
            : ['n_repondants' => 0];
        $seuilK = $campagne?->seuil_k_anonymat ?? 5;
        if (($agg['n_repondants'] ?? 0) < $seuilK) {
            $errors[] = sprintf(
                'Contrôle 2 (k-anonymat) : %d répondant(s) enregistré(s), inférieur au seuil minimal requis (%d).',
                (int) ($agg['n_repondants'] ?? 0),
                $seuilK,
            );
        }

        // 3. Antériorité stricte & cohérence d'année de la lettre de désignation (Note CAMES 139.2025)
        if ($designation === null) {
            $errors[] = 'Contrôle 3 (Note CAMES 139.2025) : aucune lettre de désignation d’évaluateur n’est rattachée à cette synthèse.';
        } else {
            if ($campagne !== null && $designation->annee_academique_id !== $campagne->annee_academique_id) {
                $errors[] = 'Contrôle 3 (Note CAMES 139.2025) : la lettre de désignation ne correspond pas à l’année académique de la campagne.';
            }
            if ($synthese->date_fiche_synthese === null || ! $designation->estAnterieureA($synthese->date_fiche_synthese)) {
                $errors[] = sprintf(
                    'Contrôle 3 (Note CAMES 139.2025) : la date de signature de la lettre (%s) doit être strictement antérieure à la date de la Fiche Synthèse (%s).',
                    $designation->date_signature_lettre?->format('d/m/Y') ?? 'absente',
                    $synthese->date_fiche_synthese?->format('d/m/Y') ?? 'absente',
                );
            }
        }

        // 4. Séparation stricte des 3 personnes (Évaluateur enseignements != Évaluateur pédagogique != Titulaire évalué)
        $evalPedagNorm = $this->normalizeName((string) $synthese->evaluateur_pedagogique_nom);
        $evalEnsNorm = $this->normalizeName((string) ($evaluateurUser?->nom_complet ?? ''));
        $ensNomNorm = $enseignant instanceof Enseignant ? $this->normalizeName($enseignant->nom) : '';
        $ensCompletNorm = $enseignant instanceof Enseignant ? $this->normalizeName($enseignant->nomComplet()) : '';
        $ensEdtNorm = $enseignant instanceof Enseignant ? $this->normalizeName($enseignant->nom_affiche_edt) : '';

        if ($evalPedagNorm === '') {
            $errors[] = 'Contrôle 4 (Indépendance) : le nom de l’évaluateur pédagogique est obligatoire pour garantir la séparation des fonctions.';
        }

        if ($enseignant !== null && $evaluateurUser !== null) {
            if ($evaluateurUser->enseignant_lie_id !== null && $evaluateurUser->enseignant_lie_id === $enseignant->id) {
                $errors[] = 'Contrôle 4 (Conflit d’intérêts) : l’évaluateur désigné ne peut pas évaluer son propre enseignement.';
            } elseif ($this->namesOverlap($evalEnsNorm, $ensNomNorm, $ensCompletNorm, $ensEdtNorm)) {
                $errors[] = 'Contrôle 4 (Conflit d’intérêts) : l’identité de l’évaluateur désigné correspond à celle de l’enseignant titulaire.';
            }
        }

        if ($evalPedagNorm !== '' && $evalEnsNorm !== '' && $evalPedagNorm === $evalEnsNorm) {
            $errors[] = 'Contrôle 4 (Note CAMES 139.2025) : l’évaluateur des enseignements doit être une personne différente de l’évaluateur pédagogique.';
        }

        if ($evalPedagNorm !== '' && $enseignant !== null && $this->namesOverlap($evalPedagNorm, $ensNomNorm, $ensCompletNorm, $ensEdtNorm)) {
            $errors[] = 'Contrôle 4 (Conflit d’intérêts) : l’évaluateur pédagogique ne peut pas être l’enseignant évalué lui-même.';
        }

        // 5. Complétude des 3 encadrés qualitatifs & engagement Code d'Éthique CAMES
        if (
            trim((string) $synthese->encadre_forts) === ''
            || trim((string) $synthese->encadre_ameliorer) === ''
            || trim((string) $synthese->encadre_remarques) === ''
        ) {
            $errors[] = 'Contrôle 5 (Complétude qualitative) : les 3 encadrés (points forts, aspects à améliorer, remarques) doivent être renseignés.';
        }

        if (! $synthese->code_ethique_cames_accepte) {
            $errors[] = 'Contrôle 5 (Déontologie CAMES) : l’engagement de respect du Code d’Éthique et de Déontologie du CAMES doit être coché.';
        }

        return $errors;
    }

    public function assertConforme(SyntheseCames $synthese): void
    {
        $errors = $this->verifier($synthese);
        if ($errors !== []) {
            throw ValidationException::withMessages([
                'cames' => $errors,
            ]);
        }
    }

    private function normalizeName(string $raw): string
    {
        $s = mb_strtolower($raw);
        $s = (string) preg_replace('/\b(m\.?|mr\.?|mme\.?|dr\.?|prof\.?|pr\.?)\b/u', '', $s);
        $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
        $s = (string) preg_replace('/[^a-z0-9]+/', ' ', $s);

        return trim($s);
    }

    private function namesOverlap(string $candidate, string $nom, string $complet, string $edt): bool
    {
        if ($candidate === '') {
            return false;
        }

        // Égalité stricte des formes normalisées (évite les faux positifs type N'GUESSAN vs N'GUESSAN BI)
        return $candidate === $complet
            || $candidate === $edt
            || ($nom !== '' && $candidate === $nom);
    }
}
