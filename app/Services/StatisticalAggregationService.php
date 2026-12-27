<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Affectation;
use App\Models\Campagne;
use App\Models\EmargementJeton;
use App\Models\Question;
use App\Models\ReponseDetail;
use App\Models\SoumissionAnonyme;
use Illuminate\Support\Collection;

/**
 * Moteur statistique officiel (CAMES CCI 2024–2028, MESRS/DGQE & ARTCI) :
 * - Taux de participation T_part = (N / effectif_attendu) * 100 (alerte < 35 %)
 * - k-anonymat strict (N < seuil_k_anonymat -> masquage complet des scores & verbatims)
 * - Exclusion des Sans objet (NULL) du dénominateur N_q
 * - Écart-type sigma (alerte > 1.0 : écart Bac vs passerelles BTS)
 * - Plafond CAMES N <= 50 via tirage reproductible à graine sur UUID
 */
class StatisticalAggregationService
{
    /**
     * @return array{
     *     n_repondants: int,
     *     effectif_attendu: int,
     *     taux_participation: float,
     *     alerte_participation: bool,
     *     masque_k_anonymat: bool,
     *     seuil_k: int,
     *     questions: list<array<string, mixed>>,
     *     verbatims: array<string, list<array{id: int, texte: string, masquer_impression: bool}>>,
     *     moyenne_globale: float|null,
     *     suspect_count: int
     * }
     */
    public function agregerAffectation(Campagne $campagne, Affectation $affectation, bool $includeMaskedVerbatims = true): array
    {
        $effectifAttendu = $campagne->effectifAttenduPourClasse($affectation->classe_id);
        $soumissions = SoumissionAnonyme::query()
            ->where('campagne_id', $campagne->id)
            ->where('type_volet', EmargementJeton::VOLET_ECUE)
            ->where('affectation_id', $affectation->id)
            ->get(['id', 'uuid', 'suspect_uniforme']);

        $questions = Question::voletEcue($affectation->ecue->requiertBlocTp())->get();

        return $this->computeStats($campagne, $soumissions, $questions, $effectifAttendu, $includeMaskedVerbatims);
    }

    /**
     * Agrégation réglementaire pour la Fiche Synthèse CAMES (25 lignes exactement, sans CAMES-04, N <= 50).
     *
     * @return array{
     *     n_total: int,
     *     n_retenu: int,
     *     effectif_attendu: int,
     *     taux_participation: float,
     *     graine: string|null,
     *     rubriques: array<string, list<array<string, mixed>>>,
     *     lignes_count: int
     * }
     */
    public function agregerPourCames(Campagne $campagne, Affectation $affectation, ?string $graine = null): array
    {
        $effectifAttendu = $campagne->effectifAttenduPourClasse($affectation->classe_id);
        $soumissions = SoumissionAnonyme::query()
            ->where('campagne_id', $campagne->id)
            ->where('type_volet', EmargementJeton::VOLET_ECUE)
            ->where('affectation_id', $affectation->id)
            ->get(['id', 'uuid']);

        $nTotal = $soumissions->count();
        $plafond = $campagne->plafond_echantillon_cames;
        $usedSeed = null;

        if ($nTotal > $plafond) {
            $usedSeed = $graine ?: sprintf('CAMES-%d-%d-%s', $campagne->id, $affectation->id, now()->format('Ymd'));
            $soumissions = $soumissions
                ->sortBy(fn (SoumissionAnonyme $s): string => hash('sha256', $usedSeed.':'.$s->uuid))
                ->take($plafond)
                ->values();
        }

        $questions = Question::pourFicheCames()->get();
        $ids = $soumissions->pluck('id')->all();
        $details = $ids === []
            ? collect()
            : ReponseDetail::whereIn('soumission_id', $ids)
                ->whereIn('question_id', $questions->pluck('id')->all())
                ->get()
                ->groupBy('question_id');

        $rubriques = [];
        $count = 0;

        foreach ($questions as $q) {
            $qRows = $details->get($q->id, collect());
            $stat = $this->computeSingleLikert($q, $qRows, true);
            $rub = $q->rubrique_cames ?: 'AUTRE';
            $rubriques[$rub][] = $stat;
            $count++;
        }

        $taux = $effectifAttendu > 0 ? round(($nTotal / $effectifAttendu) * 100, 1) : 0.0;

        return [
            'n_total' => $nTotal,
            'n_retenu' => $soumissions->count(),
            'effectif_attendu' => $effectifAttendu,
            'taux_participation' => $taux,
            'graine' => $usedSeed,
            'rubriques' => $rubriques,
            'lignes_count' => $count,
        ];
    }

    /**
     * Agrégation du Volet B (Organisation & Infrastructures) sur toute la campagne ou une filière.
     *
     * @return array<string, mixed>
     */
    public function agregerVoletSemestriel(Campagne $campagne, ?int $filiereId = null): array
    {
        $classes = $filiereId === null
            ? $campagne->classes()->get()
            : $campagne->classes()->where('classes.filiere_id', $filiereId)->get();

        $effectifAttendu = (int) $classes->sum(fn ($c): int => (int) ($c->pivot->effectif_attendu ?? 0));

        $query = SoumissionAnonyme::query()
            ->where('campagne_id', $campagne->id)
            ->where('type_volet', EmargementJeton::VOLET_SEMESTRIEL);

        if ($filiereId !== null) {
            $query->where('filiere_id', $filiereId);
        }

        $soumissions = $query->get(['id', 'uuid', 'filiere_id', 'suspect_uniforme']);

        // Protection anti-differencing k-anonymat : en vue consolidée, exclure les filières ayant 0 < N < k
        if ($filiereId === null) {
            $seuilK = $campagne->seuil_k_anonymat;
            $countsByFiliere = $soumissions->groupBy('filiere_id')->map->count();
            $allowedFilieres = $countsByFiliere->filter(fn (int $cnt): bool => $cnt >= $seuilK)->keys()->all();
            $soumissions = $soumissions->whereIn('filiere_id', $allowedFilieres)->values();
        }

        $questions = Question::voletSemestriel()->get();

        return $this->computeStats($campagne, $soumissions, $questions, $effectifAttendu, true);
    }

    /**
     * @param  Collection<int, SoumissionAnonyme>  $soumissions
     * @param  Collection<int, Question>  $questions
     * @return array<string, mixed>
     */
    private function computeStats(
        Campagne $campagne,
        Collection $soumissions,
        Collection $questions,
        int $effectifAttendu,
        bool $includeMaskedVerbatims,
    ): array {
        $n = $soumissions->count();
        $taux = $effectifAttendu > 0 ? round(($n / $effectifAttendu) * 100, 1) : 0.0;
        $seuilK = $campagne->seuil_k_anonymat;
        $masque = $n < $seuilK;
        $alertePart = $effectifAttendu > 0 && $taux < $campagne->seuil_alerte_participation_pct;

        if ($masque) {
            return [
                'n_repondants' => $n,
                'effectif_attendu' => $effectifAttendu,
                'taux_participation' => $taux,
                'alerte_participation' => $alertePart,
                'masque_k_anonymat' => true,
                'seuil_k' => $seuilK,
                'questions' => [],
                'verbatims' => [],
                'moyenne_globale' => null,
                'suspect_count' => $soumissions->where('suspect_uniforme', true)->count(),
            ];
        }

        $ids = $soumissions->pluck('id')->all();
        $details = ReponseDetail::whereIn('soumission_id', $ids)->get()->groupBy('question_id');

        $questionStats = [];
        $verbatims = [];
        $moyennes = [];

        foreach ($questions as $q) {
            $qRows = $details->get($q->id, collect());
            if ($q->type_reponse === Question::TYPE_LIKERT) {
                $st = $this->computeSingleLikert($q, $qRows, false);
                $questionStats[] = $st;
                if ($st['moyenne'] !== null) {
                    $moyennes[] = $st['moyenne'];
                }
            } else {
                $items = [];
                foreach ($qRows as $row) {
                    $txt = trim((string) ($row->valeur_texte ?? ''));
                    if ($txt === '') {
                        continue;
                    }
                    if (! $includeMaskedVerbatims && $row->masquer_impression) {
                        continue;
                    }
                    $items[] = [
                        'id' => $row->id,
                        'texte' => $txt,
                        'masquer_impression' => $row->masquer_impression,
                    ];
                }
                $verbatims[$q->code] = $items;
            }
        }

        $moyenneGlobale = $moyennes !== [] ? round(array_sum($moyennes) / count($moyennes), 2) : null;

        return [
            'n_repondants' => $n,
            'effectif_attendu' => $effectifAttendu,
            'taux_participation' => $taux,
            'alerte_participation' => $alertePart,
            'masque_k_anonymat' => false,
            'seuil_k' => $seuilK,
            'questions' => $questionStats,
            'verbatims' => $verbatims,
            'moyenne_globale' => $moyenneGlobale,
            'suspect_count' => $soumissions->where('suspect_uniforme', true)->count(),
        ];
    }

    /**
     * @param  Collection<int, ReponseDetail>  $rows
     * @return array<string, mixed>
     */
    private function computeSingleLikert(Question $q, Collection $rows, bool $useCamesLabel): array
    {
        $n = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $na = 0;

        foreach ($rows as $r) {
            if ($r->valeur_numerique === null) {
                $na++;
            } elseif (isset($n[$r->valeur_numerique])) {
                $n[$r->valeur_numerique]++;
            }
        }

        $nq = $n[1] + $n[2] + $n[3] + $n[4];
        $pct = [];
        foreach ([1, 2, 3, 4] as $m) {
            $pct[$m] = $nq > 0 ? round(($n[$m] / $nq) * 100, 1) : 0.0;
        }

        $moyenne = null;
        $ecartType = null;
        if ($nq > 0) {
            $moyenneRaw = (1 * $n[1] + 2 * $n[2] + 3 * $n[3] + 4 * $n[4]) / $nq;
            $variance = 0.0;
            foreach ([1, 2, 3, 4] as $m) {
                $variance += $n[$m] * (($m - $moyenneRaw) ** 2);
            }
            $moyenne = round($moyenneRaw, 2);
            $ecartType = round(sqrt($variance / $nq), 2);
        }

        return [
            'code' => $q->code,
            'volet' => $q->volet,
            'rubrique_cames' => $q->rubrique_cames,
            'libelle' => $useCamesLabel && $q->libelle_synthese_cames ? $q->libelle_synthese_cames : $q->libelle,
            'n1' => $n[1],
            'n2' => $n[2],
            'n3' => $n[3],
            'n4' => $n[4],
            'na' => $na,
            'nq' => $nq,
            'p1' => $pct[1],
            'p2' => $pct[2],
            'p3' => $pct[3],
            'p4' => $pct[4],
            'satisfaction_pct' => $nq > 0 ? round($pct[3] + $pct[4], 1) : 0.0,
            'moyenne' => $moyenne,
            'ecart_type' => $ecartType,
            'alerte_dispersion' => $ecartType !== null && $ecartType > 1.0,
            'inclure_cames' => $q->inclure_fiche_synthese_cames,
        ];
    }
}
