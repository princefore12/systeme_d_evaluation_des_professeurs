<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\Question;
use App\Models\ReponseDetail;
use App\Models\SoumissionAnonyme;
use App\Services\StatisticalAggregationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Calculs : moyenne, écart-type, alertes, k-anonymat et plafond N <= 50. */
class StatisticalFormulaTest extends TestCase
{
    use RefreshDatabase;

    private Campagne $campagne;

    private Affectation $affectation;

    private Question $question;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $classe = Classe::where('code', 'L3-INFO')->firstOrFail();
        $this->affectation = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $this->question = Question::voletEcue(true)
            ->where('type_reponse', Question::TYPE_LIKERT)
            ->firstOrFail();

        $this->campagne = Campagne::create([
            'annee_academique_id' => AnneeAcademique::courante()->firstOrFail()->id,
            'departement_id' => Departement::where('code', 'ITER')->firstOrFail()->id,
            'titre' => 'Campagne test statistiques',
            'semestre' => 'S5',
            'statut' => Campagne::STATUT_OUVERTE,
        ])->fresh();
        $this->campagne->classes()->attach($classe->id, ['effectif_attendu' => 20]);
    }

    public function test_moyenne_et_ecart_type_excluent_les_sans_objet(): void
    {
        $this->votes([4, 4, 2, 2, 4, null]);

        $stat = $this->agregat()['questions'][0];

        // 5 notes : moyenne = 16/5 = 3,2 ; sigma = racine(4,8/5) = 0,98
        $this->assertSame(5, $stat['nq']);
        $this->assertSame(1, $stat['na']);
        $this->assertEqualsWithDelta(3.2, $stat['moyenne'], 0.001);
        $this->assertEqualsWithDelta(0.98, $stat['ecart_type'], 0.001);
        $this->assertFalse($stat['alerte_dispersion']);
    }

    public function test_alerte_si_ecart_type_superieur_a_1(): void
    {
        $this->votes([1, 1, 4, 4, 4]);

        $stat = $this->agregat()['questions'][0];

        $this->assertEqualsWithDelta(1.47, $stat['ecart_type'], 0.001);
        $this->assertTrue($stat['alerte_dispersion']);
    }

    public function test_alerte_si_participation_inferieure_a_35_pour_cent(): void
    {
        $this->votes([3, 3, 3, 3, 3]); // 5/20 = 25 %
        $this->assertTrue($this->agregat()['alerte_participation']);

        $this->votes([3, 3]); // 7/20 = 35 %, limite non alertée
        $this->assertFalse($this->agregat()['alerte_participation']);
    }

    public function test_k_anonymat_masque_les_resultats_sous_cinq_repondants(): void
    {
        $this->votes([4, 4, 4, 4]);
        $resultat = $this->agregat();
        $this->assertTrue($resultat['masque_k_anonymat']);
        $this->assertSame([], $resultat['questions']);
        $this->assertNull($resultat['moyenne_globale']);

        $this->votes([4]);
        $this->assertFalse($this->agregat()['masque_k_anonymat']);
    }

    public function test_echantillon_cames_plafonne_a_50(): void
    {
        $this->votes(array_fill(0, 51, 3));

        $resultat = app(StatisticalAggregationService::class)
            ->agregerPourCames($this->campagne, $this->affectation);

        $this->assertSame(51, $resultat['n_total']);
        $this->assertSame(50, $resultat['n_retenu']);
    }

    /** @param list<int|null> $notes */
    private function votes(array $notes): void
    {
        foreach ($notes as $note) {
            $soumission = SoumissionAnonyme::create([
                'uuid' => (string) Str::uuid(),
                'campagne_id' => $this->campagne->id,
                'type_volet' => 'ecue',
                'affectation_id' => $this->affectation->id,
                'classe_id' => $this->affectation->classe_id,
                'filiere_id' => $this->affectation->classe->filiere_id,
                'submitted_date' => '2026-12-01',
                'suspect_uniforme' => false,
            ]);
            ReponseDetail::create([
                'soumission_id' => $soumission->id,
                'question_id' => $this->question->id,
                'valeur_numerique' => $note,
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function agregat(): array
    {
        return app(StatisticalAggregationService::class)
            ->agregerAffectation($this->campagne, $this->affectation);
    }
}
