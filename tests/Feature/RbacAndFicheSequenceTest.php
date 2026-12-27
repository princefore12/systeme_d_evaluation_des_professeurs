<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\FicheSequence;
use App\Models\PlanActionPdca;
use App\Models\Question;
use App\Models\ReponseDetail;
use App\Models\Salle;
use App\Models\SoumissionAnonyme;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RbacAndFicheSequenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_teacher_login_routes_do_not_exist(): void
    {
        $this->get('/teacher/login')->assertNotFound();
        $this->get('/teacher/dashboard')->assertNotFound();
        $this->get('/enseignant/login')->assertNotFound();
        $this->get('/enseignants/login')->assertNotFound();
    }

    public function test_rbac_isolation_across_all_four_backoffice_roles(): void
    {
        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classeInfo = Classe::where('code', 'L3-INFO')->firstOrFail();
        $classeEea = Classe::where('code', 'L3-EEA')->firstOrFail();
        $affInfo = Affectation::where('classe_id', $classeInfo->id)->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))->firstOrFail();
        $affEea = Affectation::where('classe_id', $classeEea->id)->whereHas('ecue', fn ($q) => $q->where('code', 'STEA561'))->firstOrFail();

        $campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Campagne RBAC',
            'semestre' => 'S5',
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagne->classes()->attach([$classeInfo->id => ['effectif_attendu' => 20], $classeEea->id => ['effectif_attendu' => 20]]);
        $campagne->affectations()->attach([$affInfo->id, $affEea->id]);

        $admin = User::where('username', 'admin.scolarite')->firstOrFail();
        $direction = User::where('username', 'direction.iter')->firstOrFail();
        $respInfo = User::where('username', 'resp.info')->firstOrFail();
        $ciaq = User::where('username', 'ciaq.utt')->firstOrFail();

        // admin_scolarite : référentiel OK, résultats & synthèses INTERDITS (403)
        $this->actingAs($admin)->get(route('admin.referentiel.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.imports.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.resultats.index', $campagne))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.syntheses.index'))->assertForbidden();

        // evaluateur_responsable (I) : peut voir STII531 (I) mais PAS STEA561 (EEA)
        $this->actingAs($respInfo)->get(route('admin.resultats.affectation', [$campagne, $affInfo]))->assertOk();
        $this->actingAs($respInfo)->get(route('admin.resultats.affectation', [$campagne, $affEea]))->assertForbidden();

        // ciaq : accès résultats & exports & PDCA, interdit création campagne & synthèses CAMES
        $this->actingAs($ciaq)->get(route('admin.resultats.index', $campagne))->assertOk();
        $this->actingAs($ciaq)->get(route('admin.campagnes.create'))->assertForbidden();
        $this->actingAs($ciaq)->get(route('admin.syntheses.index'))->assertForbidden();

        // Workflow FicheSequence (contrôle administratif M. CAMARA)
        $this->actingAs($direction)->put(route('admin.fiches-sequences.update', $affInfo), [
            'statut_depot' => FicheSequence::DEPOT_A_TEMPS,
            'date_depot' => '2026-12-20',
            'qualite_remplissage' => FicheSequence::QUALITE_COMPLET,
            'vh_prevu_total' => 40,
            'vh_realise_total' => 38,
            'couverture_notions' => FicheSequence::COUVERTURE_COMPLETE,
            'observations_direction' => 'Fiche complète et signée.',
        ])->assertRedirect(route('admin.fiches-sequences.index'));

        $this->assertDatabaseHas('fiches_sequences', [
            'affectation_id' => $affInfo->id,
            'statut_depot' => FicheSequence::DEPOT_A_TEMPS,
            'vh_realise_total' => 38,
        ]);

        // Workflow PDCA relié à une salle réelle (SALLE B13)
        $salleB13 = Salle::where('code', 'SALLE B13')->firstOrFail();
        $this->actingAs($ciaq)->post(route('admin.pdca.store'), [
            'campagne_id' => $campagne->id,
            'salle_id' => $salleB13->id,
            'axe_concerne' => 'infrastructure',
            'constat' => 'Vidéoprojecteur vieillissant en SALLE B13.',
            'action_decidee' => 'Remplacement du vidéoprojecteur.',
        ])->assertRedirect(route('admin.pdca.index'));

        $this->assertDatabaseHas('plans_actions_pdca', [
            'campagne_id' => $campagne->id,
            'salle_id' => $salleB13->id,
            'statut' => PlanActionPdca::STATUT_PLANIFIE,
        ]);

        // Exports PDF CIAQ, Coupons PDF/QR et Excel (.xlsx)
        $this->actingAs($ciaq)->get(route('admin.resultats.export-ciaq', $campagne))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($ciaq)->get(route('admin.resultats.export-excel', $campagne))
            ->assertOk();

        $this->actingAs($admin)->post(route('admin.campagnes.coupons', [$campagne, $classeInfo]), ['quantite' => 3])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Anti-IDOR : resp.info (I) reçoit 403 s'il tente de masquer un verbatim appartenant à EEA
        $qOuverte = Question::where('code', 'CAMES-QO1')->firstOrFail();
        $soumEea = SoumissionAnonyme::create([
            'uuid' => (string) Str::uuid(),
            'campagne_id' => $campagne->id,
            'type_volet' => 'ecue',
            'affectation_id' => $affEea->id,
            'classe_id' => $classeEea->id,
            'filiere_id' => $classeEea->filiere_id,
            'submitted_date' => now()->toDateString(),
            'suspect_uniforme' => false,
        ]);
        $verbatimEea = ReponseDetail::create([
            'soumission_id' => $soumEea->id,
            'question_id' => $qOuverte->id,
            'valeur_numerique' => null,
            'valeur_texte' => 'Commentaire filière EEA',
            'masquer_impression' => false,
        ]);

        $this->actingAs($respInfo)->post(route('admin.reponses.masquer', $verbatimEea))
            ->assertForbidden();
        $this->actingAs($direction)->post(route('admin.reponses.masquer', $verbatimEea))
            ->assertRedirect();
        $this->assertTrue($verbatimEea->fresh()->masquer_impression);

        // Fail-closed : un evaluateur_responsable sans filiere_id reçoit 403
        $evalSansFiliere = User::create([
            'username' => 'eval.orphelin',
            'email' => 'eval.orphelin@utt-loko.local',
            'password' => 'Test-Pass-2026!',
            'nom_complet' => 'Evaluateur Sans Filière',
            'role' => User::ROLE_EVALUATEUR,
            'filiere_id' => null,
            'is_actif' => true,
        ]);
        $this->actingAs($evalSansFiliere)->get(route('admin.resultats.index', $campagne))->assertForbidden();
        $this->actingAs($evalSansFiliere)->get(route('admin.resultats.semestriel', $campagne))->assertForbidden();
        $this->actingAs($evalSansFiliere)->get(route('admin.resultats.export-ciaq', $campagne))->assertForbidden();
        $this->actingAs($evalSansFiliere)->get(route('admin.resultats.export-excel', $campagne))->assertForbidden();
        $this->actingAs($evalSansFiliere)->get(route('admin.fiches-sequences.index'))->assertForbidden();
    }
}
