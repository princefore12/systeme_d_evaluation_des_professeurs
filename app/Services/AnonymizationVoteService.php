<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Affectation;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\EmargementJeton;
use App\Models\JetonEvaluation;
use App\Models\Question;
use App\Models\ReponseDetail;
use App\Models\SoumissionAnonyme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Protocole d'anonymisation irréversible ARTCI (Loi n° 2013-450) :
 * - Aucun matricule ni table etudiants.
 * - Barrière physique « ZÉRO FK » entre jetons_evaluation/emargements_jeton et soumissions_anonymes.
 * - Dates tronquées à DATE (YYYY-MM-DD), UUID v4 aléatoire, zéro IP/User-Agent.
 */
class AnonymizationVoteService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Génère un lot de coupons jetables et retourne les codes en clair uniquement en mémoire
     * pour impression PDF/QR immédiate. Seul le HMAC-SHA256 poivré est stocké en base.
     *
     * @return array{lot_reference: string, codes: list<string>}
     */
    public function genererLotJetons(Campagne $campagne, Classe $classe, int $quantite): array
    {
        if ($quantite < 1 || $quantite > 2000) {
            throw ValidationException::withMessages([
                'quantite' => 'Le nombre de jetons doit être compris entre 1 et 2 000.',
            ]);
        }

        $classSlug = substr(strtoupper(Str::slug($classe->code, '')), 0, 10);
        $lotRef = 'LOT-'.$campagne->id.'-'.$classSlug.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
        $today = now()->toDateString();
        $plainCodes = [];
        $rows = [];
        $seenHashes = [];

        DB::transaction(function () use ($campagne, $classe, $quantite, $lotRef, $today, &$plainCodes, &$rows, &$seenHashes): void {
            while (count($plainCodes) < $quantite) {
                $raw = $this->generateReadableCode();
                $hash = JetonEvaluation::hashCode($raw);

                if (isset($seenHashes[$hash]) || JetonEvaluation::where('token_hash', $hash)->exists()) {
                    continue;
                }

                $seenHashes[$hash] = true;
                $plainCodes[] = $this->formatCode($raw);
                $rows[] = [
                    'token_hash' => $hash,
                    'is_hmac_peppered' => true,
                    'campagne_id' => $campagne->id,
                    'classe_id' => $classe->id,
                    'lot_reference' => $lotRef,
                    'is_epuise' => false,
                    'epuise_date' => null,
                    'created_date' => $today,
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                JetonEvaluation::insert($chunk);
            }
        });

        return [
            'lot_reference' => $lotRef,
            'codes' => $plainCodes,
        ];
    }

    /**
     * Vérifie un coupon et retourne l'état des volets ouverts pour la classe.
     *
     * @return array{
     *     jeton: JetonEvaluation,
     *     campagne: Campagne,
     *     classe: Classe,
     *     affectations: Collection<int, array{affectation: Affectation, deja_evalue: bool, quota_atteint: bool}>,
     *     volet_semestriel_ouvert: bool,
     *     volet_semestriel_evalue: bool,
     *     volet_semestriel_quota_atteint: bool,
     *     volets_restants: int
     * }
     */
    public function verifierJeton(string $rawCode): array
    {
        $normalized = $this->normalizeCode($rawCode);
        if (strlen($normalized) < 8) {
            throw ValidationException::withMessages([
                'code' => 'Le code saisi est incomplet. Un coupon ITER comporte 8 caractères (ex. ABCD-2345).',
            ]);
        }

        if (strlen($normalized) > 8) {
            throw ValidationException::withMessages([
                'code' => 'Le code saisi dépasse la limite de 8 caractères (format attendu : ABCD-2345).',
            ]);
        }

        Campagne::cloturerCampagnesExpirees();

        $jeton = JetonEvaluation::findByRawCode($normalized, ['campagne', 'classe.filiere', 'emargements']);

        if (! $jeton) {
            throw ValidationException::withMessages([
                'code' => 'Ce coupon n’existe pas ou ne correspond à aucune campagne.',
            ]);
        }

        if (! $jeton->campagne->estOuverte()) {
            throw ValidationException::withMessages([
                'code' => 'La campagne associée à ce coupon est clôturée ou pas encore ouverte.',
            ]);
        }

        if ($jeton->is_epuise) {
            throw ValidationException::withMessages([
                'code' => 'Ce coupon a déjà été entièrement utilisé et ne peut plus être réutilisé.',
            ]);
        }

        $effectifAttendu = $jeton->campagne->effectifAttenduPourClasse($jeton->classe_id);
        if ($this->isNewCouponBlockedByClassQuota($jeton->campagne, $jeton, $effectifAttendu)) {
            throw ValidationException::withMessages([
                'code' => sprintf(
                    'Le quota maximal de participants de la classe %s (%d évaluations attendues) est déjà atteint. Les coupons supplémentaires de remplacement ne sont plus acceptés.',
                    $jeton->classe->code,
                    $effectifAttendu,
                ),
            ]);
        }

        $status = $this->buildJetonStatus($jeton);
        if ($status['volets_restants'] === 0) {
            throw ValidationException::withMessages([
                'code' => sprintf(
                    'Le quota maximal d’évaluations attendu pour la classe %s (%d répondants) est déjà atteint.',
                    $jeton->classe->code,
                    $effectifAttendu,
                ),
            ]);
        }

        return $status;
    }

    /**
     * Transaction atomique : émargement du jeton, brûlage si épuisé, et dépôt anonyme sans FK.
     *
     * @param  array<string, mixed>  $reponsesNumeriques  Map [question_id => '1'|'2'|'3'|'4'|'na'|null]
     * @param  array<string, string|null>  $reponsesTextes  Map [question_id => texte]
     * @return array{campagne_id: int, jeton_epuise: bool, suspect_uniforme: bool}
     */
    public function soumettreVote(
        string $rawCode,
        string $typeVolet,
        ?int $affectationId,
        array $reponsesNumeriques,
        array $reponsesTextes,
        int $durationSeconds = 60,
    ): array {
        if (! in_array($typeVolet, [EmargementJeton::VOLET_ECUE, EmargementJeton::VOLET_SEMESTRIEL], true)) {
            throw ValidationException::withMessages([
                'type_volet' => 'Type de volet invalide.',
            ]);
        }

        // Exécuter la clôture automatique hors transaction pour qu'un rejet de vote ne la rollback pas
        Campagne::cloturerCampagnesExpirees();

        $normalized = $this->normalizeCode($rawCode);
        $today = now()->toDateString();
        $jetonHint = JetonEvaluation::findByRawCode($normalized);
        if ($jetonHint === null) {
            throw ValidationException::withMessages(['code' => 'Coupon invalide.']);
        }
        $campagneIdHint = $jetonHint->campagne_id;

        return DB::transaction(function () use ($normalized, $campagneIdHint, $typeVolet, $affectationId, $reponsesNumeriques, $reponsesTextes, $durationSeconds, $today): array {
            // Ordre de verrouillage unifié (campagnes -> jetons_evaluation) pour éviter tout deadlock / TOCTOU
            /** @var Campagne $campagne */
            $campagne = Campagne::whereKey($campagneIdHint)->lockForUpdate()->firstOrFail();
            if (! $campagne->estOuverte()) {
                throw ValidationException::withMessages(['code' => 'Cette campagne n’est plus ouverte.']);
            }

            /** @var JetonEvaluation|null $jeton */
            $jeton = JetonEvaluation::findByRawCode($normalized, [], true);
            if (! $jeton || $jeton->campagne_id !== $campagne->id) {
                throw ValidationException::withMessages(['code' => 'Coupon invalide.']);
            }

            if ($jeton->is_epuise) {
                throw ValidationException::withMessages(['code' => 'Ce coupon a déjà été entièrement utilisé.']);
            }

            $jeton->loadMissing('classe');
            $effectifAttendu = $campagne->effectifAttenduPourClasse($jeton->classe_id);

            // Garde 1 : empêcher tout nouveau coupon de remplacement dès que l'effectif attendu de participants est atteint
            if ($this->isNewCouponBlockedByClassQuota($campagne, $jeton, $effectifAttendu)) {
                throw ValidationException::withMessages([
                    'code' => sprintf(
                        'Le quota maximal de participants de la classe %s (%d évaluations attendues) est déjà atteint.',
                        $jeton->classe->code,
                        $effectifAttendu,
                    ),
                ]);
            }

            $affectation = null;
            if ($typeVolet === EmargementJeton::VOLET_ECUE) {
                $affectation = $campagne->affectations()
                    ->with(['ecue', 'classe.filiere'])
                    ->where('affectations.id', $affectationId)
                    ->where('affectations.classe_id', $jeton->classe_id)
                    ->first();

                if (! $affectation) {
                    throw ValidationException::withMessages([
                        'affectation_id' => 'Cet enseignement n’est pas ouvert pour votre classe dans cette campagne.',
                    ]);
                }

                $deja = EmargementJeton::where('jeton_id', $jeton->id)
                    ->where('type_volet', EmargementJeton::VOLET_ECUE)
                    ->where('affectation_id', $affectation->id)
                    ->exists();
                if ($deja) {
                    throw ValidationException::withMessages([
                        'affectation_id' => 'Vous avez déjà évalué cet enseignement avec ce coupon.',
                    ]);
                }

                // Garde 2 : plafond strict d'urne sur ce cours pour cette classe
                $nbVotesCours = SoumissionAnonyme::where('campagne_id', $campagne->id)
                    ->where('classe_id', $jeton->classe_id)
                    ->where('type_volet', EmargementJeton::VOLET_ECUE)
                    ->where('affectation_id', $affectation->id)
                    ->count();
                if ($effectifAttendu > 0 && $nbVotesCours >= $effectifAttendu) {
                    throw ValidationException::withMessages([
                        'quota' => sprintf(
                            'L’effectif maximal attendu pour la classe %s (%d répondants) est déjà atteint sur cet enseignement.',
                            $jeton->classe->code,
                            $effectifAttendu,
                        ),
                    ]);
                }

                $questions = Question::voletEcue($affectation->ecue->requiertBlocTp())->get();
            } else {
                if (! $campagne->inclure_volet_semestriel) {
                    throw ValidationException::withMessages([
                        'type_volet' => 'Le volet semestriel Organisation & Infrastructures n’est pas activé pour cette campagne.',
                    ]);
                }

                $deja = EmargementJeton::where('jeton_id', $jeton->id)
                    ->where('type_volet', EmargementJeton::VOLET_SEMESTRIEL)
                    ->whereNull('affectation_id')
                    ->exists();
                if ($deja) {
                    throw ValidationException::withMessages([
                        'type_volet' => 'Vous avez déjà soumis le volet Organisation & Infrastructures avec ce coupon.',
                    ]);
                }

                // Garde 2 : plafond strict d'urne sur le Volet B pour cette classe
                $nbVotesSem = SoumissionAnonyme::where('campagne_id', $campagne->id)
                    ->where('classe_id', $jeton->classe_id)
                    ->where('type_volet', EmargementJeton::VOLET_SEMESTRIEL)
                    ->count();
                if ($effectifAttendu > 0 && $nbVotesSem >= $effectifAttendu) {
                    throw ValidationException::withMessages([
                        'quota' => sprintf(
                            'L’effectif maximal attendu pour la classe %s (%d répondants) est déjà atteint sur le volet Organisation & Infrastructures.',
                            $jeton->classe->code,
                            $effectifAttendu,
                        ),
                    ]);
                }

                $questions = Question::voletSemestriel()->get();
            }

            // Valider toutes les questions fermées obligatoires (1..4 ou Sans objet)
            $detailsToInsert = [];
            $numericValues = [];
            $errors = [];

            foreach ($questions as $question) {
                $qKey = (string) $question->id;

                if ($question->type_reponse === Question::TYPE_LIKERT) {
                    if (! array_key_exists($qKey, $reponsesNumeriques) || $reponsesNumeriques[$qKey] === '' || $reponsesNumeriques[$qKey] === null) {
                        $errors["q.{$qKey}"] = "Veuillez répondre au critère {$question->code} (ou choisir « Non concerné »).";

                        continue;
                    }

                    $rawVal = (string) $reponsesNumeriques[$qKey];
                    if ($rawVal === 'na') {
                        $valNum = null;
                    } elseif (in_array($rawVal, ['1', '2', '3', '4'], true)) {
                        $valNum = (int) $rawVal;
                        $numericValues[] = $valNum;
                    } else {
                        $errors["q.{$qKey}"] = "Valeur non valide pour le critère {$question->code}.";

                        continue;
                    }

                    $detailsToInsert[] = [
                        'question_id' => $question->id,
                        'valeur_numerique' => $valNum,
                        'valeur_texte' => null,
                        'masquer_impression' => false,
                    ];
                } else {
                    $txt = trim((string) ($reponsesTextes[$qKey] ?? ''));
                    if ($txt !== '') {
                        $detailsToInsert[] = [
                            'question_id' => $question->id,
                            'valeur_numerique' => null,
                            'valeur_texte' => mb_substr($txt, 0, 2000),
                            'masquer_impression' => false,
                        ];
                    }
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            // Détection douce non bloquante (Art. 25 Loi 2013-450)
            $suspectUniforme = $durationSeconds < 20
                && count($numericValues) >= 10
                && count(array_unique($numericValues)) === 1;

            // 1. Zone émargement (anti-double-vote uniquement, sans heure fine)
            EmargementJeton::create([
                'jeton_id' => $jeton->id,
                'campagne_id' => $campagne->id,
                'type_volet' => $typeVolet,
                'affectation_id' => $affectation?->id,
                'emarge_date' => $today,
            ]);

            // 2. Brûler définitivement le jeton si tous les volets ouverts de la classe sont soumis
            $status = $this->buildJetonStatus($jeton->fresh(['campagne', 'classe.filiere', 'emargements']));
            $jetonEpuise = false;
            if ($status['volets_restants'] === 0) {
                $jeton->update([
                    'is_epuise' => true,
                    'epuise_date' => $today,
                ]);
                $jetonEpuise = true;
            }

            // 3. Zone Urne Anonyme (UUID v4, ZÉRO jeton_id, ZÉRO IP, date tronquée au jour)
            $classe = $jeton->classe;
            $soumission = SoumissionAnonyme::create([
                'uuid' => (string) Str::uuid(),
                'campagne_id' => $campagne->id,
                'type_volet' => $typeVolet,
                'affectation_id' => $affectation?->id,
                'classe_id' => $classe->id,
                'filiere_id' => $affectation?->filiere_id ?? $classe->filiere_id,
                'submitted_date' => $today,
                'suspect_uniforme' => $suspectUniforme,
            ]);

            if ($detailsToInsert !== []) {
                // Mélange cryptographique Fisher-Yates + PK aléatoires 53 bits (zéro ordre d'arrivée reconstructible)
                for ($i = count($detailsToInsert) - 1; $i > 0; $i--) {
                    $j = random_int(0, $i);
                    [$detailsToInsert[$i], $detailsToInsert[$j]] = [$detailsToInsert[$j], $detailsToInsert[$i]];
                }

                $randomDetailIds = ReponseDetail::generateUniqueRandomIds(count($detailsToInsert));
                foreach ($detailsToInsert as $idx => &$row) {
                    $row['id'] = $randomDetailIds[$idx];
                    $row['soumission_id'] = $soumission->id;
                }
                unset($row);

                ReponseDetail::insert($detailsToInsert);
            }

            return [
                'campagne_id' => $campagne->id,
                'jeton_epuise' => $jetonEpuise,
                'suspect_uniforme' => $suspectUniforme,
            ];
        });
    }

    /**
     * @return array{
     *     jeton: JetonEvaluation,
     *     campagne: Campagne,
     *     classe: Classe,
     *     affectations: Collection<int, array{affectation: Affectation, deja_evalue: bool, quota_atteint: bool}>,
     *     volet_semestriel_ouvert: bool,
     *     volet_semestriel_evalue: bool,
     *     volet_semestriel_quota_atteint: bool,
     *     volets_restants: int
     * }
     */
    private function buildJetonStatus(JetonEvaluation $jeton): array
    {
        $campagne = $jeton->campagne;
        $emargements = $jeton->emargements;
        $effectifAttendu = $campagne->effectifAttenduPourClasse($jeton->classe_id);

        $ecueCounts = SoumissionAnonyme::query()
            ->where('campagne_id', $campagne->id)
            ->where('classe_id', $jeton->classe_id)
            ->where('type_volet', EmargementJeton::VOLET_ECUE)
            ->selectRaw('affectation_id, COUNT(*) as total')
            ->groupBy('affectation_id')
            ->pluck('total', 'affectation_id');

        $semestrielCount = SoumissionAnonyme::query()
            ->where('campagne_id', $campagne->id)
            ->where('classe_id', $jeton->classe_id)
            ->where('type_volet', EmargementJeton::VOLET_SEMESTRIEL)
            ->count();

        $ecuesDone = $emargements
            ->where('type_volet', EmargementJeton::VOLET_ECUE)
            ->pluck('affectation_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->all();

        $affectationsList = $campagne->affectations()
            ->with(['ecue.ue.filiere', 'enseignant', 'salle'])
            ->where('affectations.classe_id', $jeton->classe_id)
            ->orderBy('affectations.id')
            ->get()
            ->map(function (Affectation $aff) use ($ecuesDone, $ecueCounts, $effectifAttendu): array {
                $dejaEvalue = in_array($aff->id, $ecuesDone, true);
                $quotaAtteint = ! $dejaEvalue
                    && $effectifAttendu > 0
                    && ((int) ($ecueCounts[$aff->id] ?? 0)) >= $effectifAttendu;

                return [
                    'affectation' => $aff,
                    'deja_evalue' => $dejaEvalue,
                    'quota_atteint' => $quotaAtteint,
                ];
            });

        $semestrielOuvert = $campagne->inclure_volet_semestriel;
        $semestrielDone = $emargements
            ->where('type_volet', EmargementJeton::VOLET_SEMESTRIEL)
            ->isNotEmpty();
        $semestrielQuotaAtteint = ! $semestrielDone
            && $semestrielOuvert
            && $effectifAttendu > 0
            && $semestrielCount >= $effectifAttendu;

        $restants = $affectationsList
            ->filter(fn (array $item): bool => ! $item['deja_evalue'] && ! $item['quota_atteint'])
            ->count()
            + (($semestrielOuvert && ! $semestrielDone && ! $semestrielQuotaAtteint) ? 1 : 0);

        return [
            'jeton' => $jeton,
            'campagne' => $campagne,
            'classe' => $jeton->classe,
            'affectations' => $affectationsList,
            'volet_semestriel_ouvert' => $semestrielOuvert,
            'volet_semestriel_evalue' => $semestrielDone,
            'volet_semestriel_quota_atteint' => $semestrielQuotaAtteint,
            'volets_restants' => $restants,
        ];
    }

    private function countEngagedCouponsForClass(int $campagneId, int $classeId): int
    {
        return (int) EmargementJeton::query()
            ->join('jetons_evaluation', 'jetons_evaluation.id', '=', 'emargements_jeton.jeton_id')
            ->where('emargements_jeton.campagne_id', $campagneId)
            ->where('jetons_evaluation.classe_id', $classeId)
            ->distinct()
            ->count('emargements_jeton.jeton_id');
    }

    private function isNewCouponBlockedByClassQuota(Campagne $campagne, JetonEvaluation $jeton, int $effectifAttendu): bool
    {
        if ($effectifAttendu <= 0) {
            return false;
        }

        if (EmargementJeton::where('jeton_id', $jeton->id)->exists()) {
            return false;
        }

        return $this->countEngagedCouponsForClass($campagne->id, $jeton->classe_id) >= $effectifAttendu;
    }

    private function generateReadableCode(): string
    {
        $len = strlen(self::ALPHABET);
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= self::ALPHABET[random_int(0, $len - 1)];
        }

        return $code;
    }

    private function formatCode(string $raw): string
    {
        return substr($raw, 0, 4).'-'.substr($raw, 4, 4);
    }

    private function normalizeCode(string $raw): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $raw));
    }
}
