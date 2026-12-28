<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\DesignationEvaluateur;
use App\Models\Enseignant;
use App\Models\FicheSequence;
use App\Models\Filiere;
use App\Models\JetonEvaluation;
use App\Models\PlanActionPdca;
use App\Models\Question;
use App\Models\ReponseDetail;
use App\Models\Salle;
use App\Models\SoumissionAnonyme;
use App\Models\User;
use App\Services\AnonymizationVoteService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

    public function test_rbac_two_accounts_and_director_exclusive_prerogatives(): void
    {
        // Strictement 2 comptes back-office : direction.iter & rf.iter
        $this->assertSame(2, User::count());
        $direction = User::where('username', 'direction.iter')->firstOrFail();
        $rfIter = User::where('username', 'rf.iter')->firstOrFail();

        $this->assertTrue($direction->isDirection());
        $this->assertTrue($rfIter->isEvaluateur());
        $this->assertNull($rfIter->filiere_id);

        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classeInfo = Classe::where('code', 'L3-INFO')->firstOrFail();
        $classeEea = Classe::where('code', 'L3-EEA')->firstOrFail();
        $filiereInfo = Filiere::where('code', 'I')->firstOrFail();
        $affInfo = Affectation::where('classe_id', $classeInfo->id)->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))->firstOrFail();
        $affEea = Affectation::where('classe_id', $classeEea->id)->whereHas('ecue', fn ($q) => $q->where('code', 'STEA561'))->firstOrFail();

        $campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Campagne RBAC 2 Comptes',
            'semestre' => 'S5',
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagne->classes()->attach([$classeInfo->id => ['effectif_attendu' => 20], $classeEea->id => ['effectif_attendu' => 20]]);
        $campagne->affectations()->attach([$affInfo->id, $affEea->id]);

        // rf.iter : accès complet opérationnel sur TOUTES les filières (I, IMT, EEA, TC)
        $this->actingAs($rfIter)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.referentiel.index'))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.imports.index'))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.campagnes.index'))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.campagnes.create'))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.campagnes.show', $campagne))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.index'))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.resultats.index', $campagne))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.resultats.affectation', [$campagne, $affInfo]))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.resultats.affectation', [$campagne, $affEea]))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.syntheses.index'))->assertOk();
        $this->actingAs($rfIter)->get(route('admin.pdca.index'))->assertOk();

        // rf.iter : 403 strict sur les prérogatives exclusives du Directeur ITER
        $this->actingAs($rfIter)->get(route('admin.designations.index'))->assertForbidden();
        $this->actingAs($rfIter)->post(route('admin.designations.store'), [
            'user_id' => $rfIter->id,
            'annee_academique_id' => $annee->id,
            'reference_lettre' => 'UTT-ITER/2026/999',
            'date_signature_lettre' => '2026-11-01',
            'autorite_signataire' => 'Tentative RF',
        ])->assertForbidden();
        $this->actingAs($rfIter)->get(route('admin.audit.index'))->assertForbidden();

        // direction.iter : accès aux désignations et au journal d'audit
        $this->actingAs($direction)->get(route('admin.designations.index'))->assertOk();
        $this->actingAs($direction)->get(route('admin.audit.index'))->assertOk();

        // Workflow FicheSequence par rf.iter
        $this->actingAs($rfIter)->put(route('admin.fiches-sequences.update', $affInfo), [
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

        // Workflow PDCA par rf.iter relié à SALLE B13
        $salleB13 = Salle::where('code', 'SALLE B13')->firstOrFail();
        $this->actingAs($rfIter)->post(route('admin.pdca.store'), [
            'campagne_id' => $campagne->id,
            'salle_id' => $salleB13->id,
            'axe_concerne' => 'infrastructure',
            'constat' => 'Vidéoprojecteur vieillissant en SALLE B13.',
            'action_decidee' => 'Remplacement du vidéoprojecteur.',
        ])->assertRedirect(route('admin.pdca.index'));

        $plan = PlanActionPdca::where('campagne_id', $campagne->id)->firstOrFail();
        $this->actingAs($rfIter)->patch(route('admin.pdca.update', $plan), [
            'statut' => PlanActionPdca::STATUT_EN_COURS,
        ])->assertRedirect();
        $this->assertSame(PlanActionPdca::STATUT_EN_COURS, $plan->fresh()->statut);

        // Exports PDF CIAQ, Coupons PDF/QR et Excel (.xlsx) accessibles à rf.iter
        $this->actingAs($rfIter)->get(route('admin.resultats.export-ciaq', $campagne))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($rfIter)->get(route('admin.resultats.export-excel', $campagne))
            ->assertOk();

        $this->actingAs($rfIter)->post(route('admin.campagnes.coupons', [$campagne, $classeInfo]), ['quantite' => 3])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Masquage impression verbatim : rf.iter peut masquer un verbatim sur toutes les filières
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

        $this->actingAs($rfIter)->post(route('admin.reponses.masquer', $verbatimEea))
            ->assertRedirect();
        $this->assertTrue($verbatimEea->fresh()->masquer_impression);

        // Garde défensive anti-IDOR si un évaluateur est explicitement rattaché à une seule filière
        $evalRestreint = User::create([
            'username' => 'eval.info.test',
            'email' => 'eval.info.test@utt-loko.local',
            'password' => 'Test-Pass-2026!',
            'nom_complet' => 'Evaluateur Restreint I',
            'role' => User::ROLE_EVALUATEUR,
            'filiere_id' => $filiereInfo->id,
            'is_actif' => true,
        ]);
        $this->actingAs($evalRestreint)->get(route('admin.resultats.affectation', [$campagne, $affInfo]))->assertOk();
        $this->actingAs($evalRestreint)->get(route('admin.resultats.affectation', [$campagne, $affEea]))->assertForbidden();
        $this->actingAs($evalRestreint)->post(route('admin.reponses.masquer', $verbatimEea))->assertForbidden();

        // Vérifier que les désignations créées par direction.iter fonctionnent
        $this->actingAs($direction)->post(route('admin.designations.store'), [
            'user_id' => $rfIter->id,
            'annee_academique_id' => $annee->id,
            'reference_lettre' => 'UTT-ITER/2026/001',
            'date_signature_lettre' => '2026-11-01',
            'autorite_signataire' => 'M. GNENESSIO ROBERT',
        ])->assertRedirect(route('admin.designations.index'));
        $this->assertSame(1, DesignationEvaluateur::count());
    }

    public function test_campaign_optional_end_date_and_automatic_closure_on_expiry(): void
    {
        $annee = AnneeAcademique::courante()->firstOrFail();
        $classeInfo = Classe::where('code', 'L3-INFO')->firstOrFail();
        $affInfo = Affectation::where('classe_id', $classeInfo->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $rfIter = User::where('username', 'rf.iter')->firstOrFail();

        $dateFinInitiale = now()->addDays(5)->toDateString();
        $dateFinModifiee = now()->addDays(2)->toDateString();

        // 1) Création par rf.iter avec date_fin facultative -> stockée à 23:59:59
        $this->actingAs($rfIter)->post(route('admin.campagnes.store'), [
            'titre' => 'Campagne avec fin automatique',
            'annee_academique_id' => $annee->id,
            'semestre' => 'S5',
            'cible_enseignants' => Campagne::CIBLE_TOUS,
            'date_fin' => $dateFinInitiale,
            'inclure_volet_semestriel' => '1',
            'effectifs' => [$classeInfo->id => 25],
            'affectation_ids' => [$affInfo->id],
        ])->assertRedirect();

        $campagne = Campagne::where('titre', 'Campagne avec fin automatique')->firstOrFail();
        $this->assertSame(Campagne::STATUT_BROUILLON, $campagne->statut);
        $this->assertSame(
            Carbon::parse($dateFinInitiale)->endOfDay()->toDateTimeString(),
            $campagne->date_cloture?->toDateTimeString(),
        );

        // 2) Modification de date_fin avant clôture
        $this->actingAs($rfIter)->patch(route('admin.campagnes.date-fin', $campagne), [
            'date_fin' => $dateFinModifiee,
        ])->assertRedirect();

        $campagne->refresh();
        $this->assertSame(
            Carbon::parse($dateFinModifiee)->endOfDay()->toDateTimeString(),
            $campagne->date_cloture?->toDateTimeString(),
        );

        // 3) Ouverture + génération de coupons -> accepté tant que non expiré
        $this->actingAs($rfIter)->post(route('admin.campagnes.ouvrir', $campagne))->assertRedirect();
        $campagne->refresh();
        $this->assertTrue($campagne->estOuverte());

        /** @var AnonymizationVoteService $voteService */
        $voteService = app(AnonymizationVoteService::class);
        $code = $voteService->genererLotJetons($campagne, $classeInfo, 2)['codes'][0];
        $status = $voteService->verifierJeton($code);
        $this->assertSame($campagne->id, $status['campagne']->id);

        // 4) Avance du temps après date_cloture (23:59:59) -> clôture auto + coupons brûlés + vote refusé
        $this->travelTo(Carbon::parse($dateFinModifiee)->addDay()->startOfDay()->addSecond());

        try {
            $voteService->verifierJeton($code);
            $this->fail('Le coupon aurait dû être rejeté après expiration de la campagne.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('clôturée', (string) ($e->errors()['code'][0] ?? ''));
        }

        $campagne->refresh();
        $this->assertSame(Campagne::STATUT_CLOTUREE, $campagne->statut);
        $this->assertFalse($campagne->estOuverte());
        $this->assertSame(0, JetonEvaluation::where('campagne_id', $campagne->id)->where('is_epuise', false)->count());
        $this->assertSame(2, JetonEvaluation::where('campagne_id', $campagne->id)->where('is_epuise', true)->count());

        // 5) Impossible de modifier date_fin d'une campagne déjà clôturée
        $this->actingAs($rfIter)->patch(route('admin.campagnes.date-fin', $campagne), [
            'date_fin' => now()->addDays(10)->toDateString(),
        ])->assertSessionHasErrors('date_fin');

        // 6) Impossible de réouvrir une campagne clôturée
        $this->actingAs($rfIter)->post(route('admin.campagnes.ouvrir', $campagne))
            ->assertSessionHasErrors('campagne');

        // 7) Double clôture idempotente : n'écrase pas la date_cloture historique
        $dateClotureHistorique = $campagne->fresh()->date_cloture?->toDateTimeString();
        $this->actingAs($rfIter)->post(route('admin.campagnes.cloturer', $campagne))
            ->assertRedirect()
            ->assertSessionHas('info');
        $this->assertSame($dateClotureHistorique, $campagne->fresh()->date_cloture?->toDateTimeString());

        // 8) Impossible de prolonger via PATCH date-fin une campagne ouverte expirée avant passage du scheduler
        $this->travelBack();
        $campagneExpiree = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => Departement::where('code', 'ITER')->firstOrFail()->id,
            'titre' => 'Campagne expirée avant cron',
            'semestre' => 'S5',
            'statut' => Campagne::STATUT_OUVERTE,
            'date_cloture' => now()->subMinute(),
        ]);
        $this->actingAs($rfIter)->patch(route('admin.campagnes.date-fin', $campagneExpiree), [
            'date_fin' => now()->addDays(7)->toDateString(),
        ])->assertSessionHasErrors('date_fin');
        $this->assertSame(Campagne::STATUT_CLOTUREE, $campagneExpiree->fresh()->statut);

        // 9) Impossible d'ouvrir un brouillon dont la date de fin est déjà dépassée
        $brouillonExpire = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => Departement::where('code', 'ITER')->firstOrFail()->id,
            'titre' => 'Brouillon avec date passée',
            'semestre' => 'S5',
            'statut' => Campagne::STATUT_BROUILLON,
            'date_cloture' => now()->subDay(),
        ]);
        $brouillonExpire->classes()->attach($classeInfo->id, ['effectif_attendu' => 20]);
        $brouillonExpire->affectations()->attach($affInfo->id);
        $this->actingAs($rfIter)->post(route('admin.campagnes.ouvrir', $brouillonExpire))
            ->assertSessionHasErrors('campagne');
        $this->assertSame(Campagne::STATUT_BROUILLON, $brouillonExpire->fresh()->statut);
    }

    public function test_admin_etape3_views_render_cleanly_and_support_affectation_and_contexte_updates(): void
    {
        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classeInfo = Classe::where('code', 'L3-INFO')->firstOrFail();
        $affInfo = Affectation::where('classe_id', $classeInfo->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $stim = Affectation::whereHas('ecue', fn ($q) => $q->where('code', 'STIM511'))->firstOrFail();
        $enseignant = Enseignant::orderBy('id')->firstOrFail();

        $campagneOuverte = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Campagne S5 Ouverte Test UI',
            'semestre' => 'S5',
            'statut' => Campagne::STATUT_OUVERTE,
            'date_cloture' => now()->addDays(7)->endOfDay(),
        ]);
        $campagneOuverte->classes()->attach($classeInfo->id, ['effectif_attendu' => 28]);
        $campagneOuverte->affectations()->attach($affInfo->id);

        Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Campagne S6 Brouillon Test UI',
            'semestre' => 'S6',
            'statut' => Campagne::STATUT_BROUILLON,
        ]);

        $direction = User::where('username', 'direction.iter')->firstOrFail();
        $rfIter = User::where('username', 'rf.iter')->firstOrFail();

        // 0) Page login : 2 comptes habilités, français propre sans /evaluer brut
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Comptes habilités')
            ->assertSee('Responsable de Filière ITER')
            ->assertDontSee('Urne /evaluer')
            ->assertDontSee('Accéder à /evaluer');

        // 1) Dashboard direction : 3 graphiques Chart.js + sidebar repliable + Désignations & Audit visibles
        $this->actingAs($direction)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('x-data="adminShell()"', false)
            ->assertSee('data-sidebar-toggle', false)
            ->assertSee('data-dashboard-chart="classes"', false)
            ->assertSee('data-dashboard-chart="fiches"', false)
            ->assertSee('data-dashboard-chart="enseignants"', false)
            ->assertSee('Désignations 139.2025')
            ->assertSee('Journal Audit (Art. 41)')
            ->assertSee('Ouvrir l’urne étudiante')
            ->assertDontSee('Urne /evaluer')
            ->assertDontSee('(Q4)')
            ->assertDontSee('(Q27)');

        // 2) Dashboard rf.iter : 3 graphiques Chart.js + opérations complètes, SANS Désignations ni Audit
        $this->actingAs($rfIter)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-chart="classes"', false)
            ->assertSee('data-dashboard-chart="fiches"', false)
            ->assertSee('data-dashboard-chart="enseignants"', false)
            ->assertSee('Bulletins anonymes recueillis')
            ->assertDontSee('Désignations 139.2025')
            ->assertDontSee('Journal Audit (Art. 41)');

        // 3) Campagnes : index, create (avec champ date_fin), show (modales contexte + clôture + date-fin)
        $this->actingAs($rfIter)->get(route('admin.campagnes.index'))
            ->assertOk()
            ->assertSee('Fin auto. :')
            ->assertDontSee('(Q4)')
            ->assertDontSee('(Q27)');

        $this->actingAs($rfIter)->get(route('admin.campagnes.create'))
            ->assertOk()
            ->assertSee('data-campagne-wizard', false)
            ->assertSee('name="date_fin"', false)
            ->assertDontSee('(Q27)')
            ->assertDontSee('(Q7)');

        $this->actingAs($rfIter)->get(route('admin.campagnes.show', $campagneOuverte))
            ->assertOk()
            ->assertSee('Clôture automatique le')
            ->assertSee('data-modal-name="edit-date-fin"', false)
            ->assertSee('data-modal-name="edit-contexte"', false)
            ->assertSee('data-modal-name="confirm-cloture"', false);

        // 4) Mise à jour du contexte pédagogique d'un cours dans la campagne
        $this->actingAs($rfIter)->post(route('admin.campagnes.contexte', [$campagneOuverte, $affInfo]), [
            'contexte_notes' => 'Travaux pratiques sur Laravel 13 en SALLE B13.',
        ])->assertRedirect();

        $this->assertDatabaseHas('affectations', [
            'id' => $affInfo->id,
            'contexte_notes' => 'Travaux pratiques sur Laravel 13 en SALLE B13.',
        ]);

        // 5) Référentiel ITER : les 5 onglets et les 3 modales (zéro code interne)
        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'affectations']))
            ->assertOk()
            ->assertSee('data-modal-name="edit-affectation"', false)
            ->assertDontSee('(Q6)');

        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'enseignants']))
            ->assertOk()
            ->assertSee('data-modal-name="create-enseignant"', false)
            ->assertDontSee('(Q19)');

        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'maquettes']))->assertOk();

        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'salles']))
            ->assertOk()
            ->assertSee('data-modal-name="create-salle"', false);

        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'classes']))->assertOk();

        // 6) Mise à jour d'une affectation vacante (STIM511)
        $this->actingAs($rfIter)->patch(route('admin.referentiel.affectations.update', $stim), [
            'enseignant_id' => $enseignant->id,
            'salle_id' => $stim->salle_id,
            'creneau_edt' => 'Jeudi 08h00 - 11h00',
        ])->assertRedirect();

        $this->assertDatabaseHas('affectations', [
            'id' => $stim->id,
            'enseignant_id' => $enseignant->id,
            'creneau_edt' => 'Jeudi 08h00 - 11h00',
        ]);

        // 7) Imports CSV/Excel & Fiches de séquence (avec sélecteur de filière visible pour rf.iter)
        $this->actingAs($rfIter)->get(route('admin.imports.index'))
            ->assertOk()
            ->assertDontSee('(Q8)');

        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.index'))
            ->assertOk()
            ->assertSee('name="filiere_id"', false);
        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.edit', $affInfo))->assertOk();
    }
}
