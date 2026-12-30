<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\DesignationEvaluateur;
use App\Models\Enseignant;
use App\Models\SoumissionAnonyme;
use App\Models\SyntheseCames;
use App\Models\User;
use App\Services\CamesComplianceValidator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Les 5 règles de la Note CAMES 139.2025, testées une par une. */
class CamesComplianceValidatorTest extends TestCase
{
    use RefreshDatabase;

    private Campagne $campagne;

    private Affectation $affectation;

    private SyntheseCames $synthese;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classe = Classe::where('code', 'L3-INFO')->firstOrFail();
        $this->affectation = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();

        $this->campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Campagne test CAMES',
            'semestre' => 'S5',
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $this->campagne->classes()->attach($classe->id, ['effectif_attendu' => 20]);

        $designation = DesignationEvaluateur::create([
            'user_id' => User::where('username', 'resp.info')->firstOrFail()->id,
            'departement_id' => $dept->id,
            'annee_academique_id' => $annee->id,
            'reference_lettre' => 'TEST/001',
            'date_signature_lettre' => '2026-11-01',
            'autorite_signataire' => 'Direction',
        ]);

        $this->repondants(5);

        // Point de départ : une synthèse entièrement conforme.
        $this->synthese = SyntheseCames::create([
            'campagne_id' => $this->campagne->id,
            'affectation_id' => $this->affectation->id,
            'designation_evaluateur_id' => $designation->id,
            'evaluateur_pedagogique_nom' => 'Prof. Externe',
            'encadre_forts' => 'Cours clair',
            'encadre_ameliorer' => 'Plus de TP',
            'encadre_remarques' => 'RAS',
            'code_ethique_cames_accepte' => true,
            'date_fiche_synthese' => '2026-12-15',
        ]);
    }

    public function test_une_synthese_complete_est_conforme(): void
    {
        $this->assertSame([], $this->erreurs());
    }

    public function test_regle_1_un_vacataire_est_refuse(): void
    {
        $this->affectation->enseignant->update(['statut' => Enseignant::STATUT_VACATAIRE]);

        $this->assertStringContainsString('Contrôle 1', implode(' ', $this->erreurs()));
    }

    public function test_regle_2_moins_de_cinq_repondants_est_refuse(): void
    {
        SoumissionAnonyme::query()->firstOrFail()->delete();

        $this->assertStringContainsString('Contrôle 2', implode(' ', $this->erreurs()));
    }

    public function test_regle_3_la_lettre_doit_etre_strictement_anterieure(): void
    {
        // Cas limite : lettre signée le même jour que la fiche.
        $this->synthese->update(['date_fiche_synthese' => '2026-11-01']);

        $this->assertStringContainsString('Contrôle 3', implode(' ', $this->erreurs()));
    }

    public function test_regle_4_egalite_stricte_des_noms(): void
    {
        $titulaire = Enseignant::where('matricule_interne', 'ENS-006')->firstOrFail();
        $this->affectation->update(['enseignant_id' => $titulaire->id]);
        $titulaire->update(['statut' => Enseignant::STATUT_PERMANENT, 'nom' => "N'GUESSAN"]);

        // Nom proche mais différent : pas de conflit.
        $this->synthese->update(['evaluateur_pedagogique_nom' => "M. N'GUESSAN BI"]);
        $this->assertStringNotContainsString('Conflit', implode(' ', $this->erreurs()));

        // Même nom : conflit d'intérêts.
        $this->synthese->update(['evaluateur_pedagogique_nom' => "M. N'GUESSAN"]);
        $this->assertStringContainsString('Conflit', implode(' ', $this->erreurs()));
    }

    public function test_regle_5_encadres_et_code_d_ethique_obligatoires(): void
    {
        $this->synthese->update(['encadre_forts' => '   ', 'code_ethique_cames_accepte' => false]);

        $erreurs = implode(' ', $this->erreurs());
        $this->assertStringContainsString('Complétude qualitative', $erreurs);
        $this->assertStringContainsString('Déontologie CAMES', $erreurs);
    }

    private function repondants(int $nombre): void
    {
        for ($i = 0; $i < $nombre; $i++) {
            SoumissionAnonyme::create([
                'uuid' => (string) Str::uuid(),
                'campagne_id' => $this->campagne->id,
                'type_volet' => 'ecue',
                'affectation_id' => $this->affectation->id,
                'classe_id' => $this->affectation->classe_id,
                'filiere_id' => $this->affectation->classe->filiere_id,
                'submitted_date' => '2026-12-01',
                'suspect_uniforme' => false,
            ]);
        }
    }

    /** @return list<string> */
    private function erreurs(): array
    {
        return app(CamesComplianceValidator::class)->verifier($this->synthese->fresh());
    }
}
