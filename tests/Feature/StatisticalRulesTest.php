<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\EmargementJeton;
use App\Models\Question;
use App\Services\AnonymizationVoteService;
use App\Services\StatisticalAggregationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatisticalRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_k_anonymity_participation_alert_null_exclusion_and_cames_50_cap(): void
    {
        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classe = Classe::where('code', 'L3-INFO')->firstOrFail();
        $aff = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();

        $campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Test Stats',
            'semestre' => 'S5',
            'inclure_volet_semestriel' => false,
            'statut' => Campagne::STATUT_OUVERTE,
            'seuil_k_anonymat' => 5,
            'seuil_alerte_participation_pct' => 35,
            'plafond_echantillon_cames' => 50,
        ]);
        $campagne->classes()->attach($classe->id, ['effectif_attendu' => 100]);
        $campagne->affectations()->attach($aff->id);

        /** @var AnonymizationVoteService $voteService */
        $voteService = app(AnonymizationVoteService::class);
        /** @var StatisticalAggregationService $stats */
        $stats = app(StatisticalAggregationService::class);

        $questions = Question::voletEcue(true)->where('type_reponse', Question::TYPE_LIKERT)->get();
        $codes = $voteService->genererLotJetons($campagne, $classe, 55)['codes'];

        // 4 répondants -> k-anonymat MASQUÉ
        for ($i = 0; $i < 4; $i++) {
            $ans = $questions->mapWithKeys(fn (Question $q): array => [(string) $q->id => ($i < 2 ? '1' : '4')])->all();
            $voteService->soumettreVote($codes[$i], EmargementJeton::VOLET_ECUE, $aff->id, $ans, [], 60);
        }
        $agg4 = $stats->agregerAffectation($campagne, $aff);
        $this->assertTrue($agg4['masque_k_anonymat']);
        $this->assertTrue($agg4['alerte_participation']); // 4 / 100 = 4% < 35%
        $this->assertSame([], $agg4['questions']);

        // 5e répondant avec 'na' sur CAMES-01 -> déverrouillé, NA exclu du dénominateur, sigma > 1.0 (deux 1 et deux 4)
        $ans5 = $questions->mapWithKeys(fn (Question $q): array => [(string) $q->id => $q->code === 'CAMES-01' ? 'na' : '4'])->all();
        $voteService->soumettreVote($codes[4], EmargementJeton::VOLET_ECUE, $aff->id, $ans5, [], 60);

        $agg5 = $stats->agregerAffectation($campagne, $aff);
        $this->assertFalse($agg5['masque_k_anonymat']);
        $q1 = collect($agg5['questions'])->firstWhere('code', 'CAMES-01');
        $this->assertSame(4, $q1['nq']);
        $this->assertSame(1, $q1['na']);
        $this->assertSame(2.5, $q1['moyenne']);
        $this->assertTrue($q1['alerte_dispersion']);

        // Pousser jusqu'à 55 répondants -> plafond CAMES <= 50 avec tirage reproductible à graine
        for ($i = 5; $i < 55; $i++) {
            $ans = $questions->mapWithKeys(fn (Question $q): array => [(string) $q->id => ($i % 2 === 0 ? '3' : '4')])->all();
            $voteService->soumettreVote($codes[$i], EmargementJeton::VOLET_ECUE, $aff->id, $ans, [], 60);
        }

        $camesA = $stats->agregerPourCames($campagne, $aff, 'GRAINE-FIXE-2026');
        $camesB = $stats->agregerPourCames($campagne, $aff, 'GRAINE-FIXE-2026');

        $this->assertSame(55, $camesA['n_total']);
        $this->assertSame(50, $camesA['n_retenu']);
        $this->assertSame(25, $camesA['lignes_count'], 'La Fiche Synthèse CAMES doit contenir exactement 25 lignes.');
        $this->assertNull(collect($camesA['rubriques'])->flatten(1)->firstWhere('code', 'CAMES-04'));
        $this->assertSame($camesA['rubriques'], $camesB['rubriques'], 'Le tirage à graine fixe doit être reproductible.');
    }
}
