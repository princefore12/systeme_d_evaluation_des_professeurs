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
     * pour impression PDF/QR immédiate. Seul le SHA-256 est stocké en base.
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

        $lotRef = 'LOT-'.$campagne->id.'-'.strtoupper(Str::slug($classe->code, '')).'-'.now()->format('YmdHis');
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
     *     affectations: Collection<int, array{affectation: Affectation, deja_evalue: bool}>,
     *     volet_semestriel_ouvert: bool,
     *     volet_semestriel_evalue: bool,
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

        $hash = JetonEvaluation::hashCode($normalized);
        $jeton = JetonEvaluation::with(['campagne', 'classe.filiere', 'emargements'])
            ->where('token_hash', $hash)
            ->first();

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

        return $this->buildJetonStatus($jeton);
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

        $hash = JetonEvaluation::hashCode($this->normalizeCode($rawCode));
        $today = now()->toDateString();
        $campagneIdHint = JetonEvaluation::where('token_hash', $hash)->value('campagne_id');
        if ($campagneIdHint === null) {
            throw ValidationException::withMessages(['code' => 'Coupon invalide.']);
        }

        return DB::transaction(function () use ($hash, $campagneIdHint, $typeVolet, $affectationId, $reponsesNumeriques, $reponsesTextes, $durationSeconds, $today): array {
            // Ordre de verrouillage unifié (campagnes -> jetons_evaluation) pour éviter tout deadlock / TOCTOU
            /** @var Campagne $campagne */
            $campagne = Campagne::whereKey($campagneIdHint)->lockForUpdate()->firstOrFail();
            if (! $campagne->estOuverte()) {
                throw ValidationException::withMessages(['code' => 'Cette campagne n’est plus ouverte.']);
            }

            /** @var JetonEvaluation|null $jeton */
            $jeton = JetonEvaluation::where('token_hash', $hash)->lockForUpdate()->first();
            if (! $jeton || $jeton->campagne_id !== $campagne->id) {
                throw ValidationException::withMessages(['code' => 'Coupon invalide.']);
            }

            if ($jeton->is_epuise) {
                throw ValidationException::withMessages(['code' => 'Ce coupon a déjà été entièrement utilisé.']);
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

            foreach ($detailsToInsert as &$row) {
                $row['soumission_id'] = $soumission->id;
            }
            unset($row);

            if ($detailsToInsert !== []) {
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
     *     affectations: Collection<int, array{affectation: Affectation, deja_evalue: bool}>,
     *     volet_semestriel_ouvert: bool,
     *     volet_semestriel_evalue: bool,
     *     volets_restants: int
     * }
     */
    private function buildJetonStatus(JetonEvaluation $jeton): array
    {
        $campagne = $jeton->campagne;
        $emargements = $jeton->emargements;

        $ecuesDone = $emargements
            ->where('type_volet', EmargementJeton::VOLET_ECUE)
            ->pluck('affectation_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->all();

        $affectationsList = $campagne->affectations()
            ->with(['ecue.ue', 'enseignant', 'salle'])
            ->where('affectations.classe_id', $jeton->classe_id)
            ->orderBy('affectations.id')
            ->get()
            ->map(fn (Affectation $aff): array => [
                'affectation' => $aff,
                'deja_evalue' => in_array($aff->id, $ecuesDone, true),
            ]);

        $semestrielOuvert = $campagne->inclure_volet_semestriel;
        $semestrielDone = $emargements
            ->where('type_volet', EmargementJeton::VOLET_SEMESTRIEL)
            ->isNotEmpty();

        $restants = $affectationsList->where('deja_evalue', false)->count()
            + (($semestrielOuvert && ! $semestrielDone) ? 1 : 0);

        return [
            'jeton' => $jeton,
            'campagne' => $campagne,
            'classe' => $jeton->classe,
            'affectations' => $affectationsList,
            'volet_semestriel_ouvert' => $semestrielOuvert,
            'volet_semestriel_evalue' => $semestrielDone,
            'volets_restants' => $restants,
        ];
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
