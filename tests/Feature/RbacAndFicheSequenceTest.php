<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\AuditLog;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\DesignationEvaluateur;
use App\Models\Ecue;
use App\Models\Enseignant;
use App\Models\FicheSequence;
use App\Models\Filiere;
use App\Models\JetonEvaluation;
use App\Models\PlanActionPdca;
use App\Models\Question;
use App\Models\ReponseDetail;
use App\Models\Salle;
use App\Models\SeanceSequence;
use App\Models\SoumissionAnonyme;
use App\Models\Ue;
use App\Models\User;
use App\Services\AnonymizationVoteService;
use App\Services\CiaqReportPdfService;
use App\Services\ScolariteImportService;
use App\Services\StatisticalAggregationService;
use App\Services\StatisticalExcelExportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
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
            ->assertDontSee('&amp;amp;', false)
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
            ->assertDontSee('&amp;amp;', false)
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

    public function test_etape4_views_rubriques_k_anonymity_attachments_pdca_and_audit_csv(): void
    {
        Storage::fake('local');

        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classeInfo = Classe::where('code', 'L3-INFO')->firstOrFail();
        $classeEea = Classe::where('code', 'L3-EEA')->firstOrFail();
        $affInfo = Affectation::where('classe_id', $classeInfo->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $affEea = Affectation::where('classe_id', $classeEea->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STEA561'))
            ->firstOrFail();

        $direction = User::where('username', 'direction.iter')->firstOrFail();
        $rfIter = User::where('username', 'rf.iter')->firstOrFail();

        $campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Campagne Étape 4',
            'semestre' => 'S5',
            'cible_enseignants' => Campagne::CIBLE_PERMANENTS,
            'inclure_volet_semestriel' => true,
            'statut' => Campagne::STATUT_OUVERTE,
            'seuil_k_anonymat' => 5,
        ]);
        $campagne->classes()->attach([
            $classeInfo->id => ['effectif_attendu' => 25],
            $classeEea->id => ['effectif_attendu' => 20],
        ]);
        $campagne->affectations()->attach([$affInfo->id, $affEea->id]);

        // 1) 6 soumissions sur STII531 (N >= 5) + 2 sur STEA561 (N < 5 -> exclu de agregerParRubrique)
        $voteService = app(AnonymizationVoteService::class);
        $codesInfo = $voteService->genererLotJetons($campagne, $classeInfo, 6)['codes'];
        $questionsEcue = Question::voletEcue(true)->where('type_reponse', Question::TYPE_LIKERT)->get();
        foreach ($codesInfo as $idx => $code) {
            $val = $idx % 2 === 0 ? '4' : '3';
            $ans = $questionsEcue->mapWithKeys(fn (Question $q): array => [(string) $q->id => $val])->all();
            $voteService->soumettreVote($code, 'ecue', $affInfo->id, $ans, [], 45);
        }

        $codesEea = $voteService->genererLotJetons($campagne, $classeEea, 2)['codes'];
        foreach ($codesEea as $code) {
            $ans = $questionsEcue->mapWithKeys(fn (Question $q): array => [(string) $q->id => '1'])->all();
            $voteService->soumettreVote($code, 'ecue', $affEea->id, $ans, [], 45);
        }

        // 6 soumissions Volet B
        $questionsSem = Question::voletSemestriel()->where('type_reponse', Question::TYPE_LIKERT)->get();
        foreach ($codesInfo as $code) {
            $ans = $questionsSem->mapWithKeys(fn (Question $q): array => [(string) $q->id => '3'])->all();
            $voteService->soumettreVote($code, 'semestriel', null, $ans, [], 35);
        }

        /** @var StatisticalAggregationService $stats */
        $stats = app(StatisticalAggregationService::class);
        $rub = $stats->agregerParRubrique($campagne);
        $this->assertSame(2, $rub['cours_total']);
        $this->assertSame(1, $rub['cours_retenus']);
        $this->assertSame(1, $rub['cours_masques_k']);
        $this->assertNotEmpty($rub['rubriques']);
        // Les notes '1' de STEA561 (N=2 < 5) sont strictement exclues : moyenne = 3.5 exactement
        $this->assertSame(3.5, $rub['rubriques'][0]['moyenne']);

        // 2) Téléchargement privé sécurisé des scans (AttachmentController)
        Storage::disk('local')->put('fiches_sequences/scan-ok.pdf', '%PDF-1.4 scan');
        $fiche = FicheSequence::create([
            'affectation_id' => $affInfo->id,
            'statut_depot' => FicheSequence::DEPOT_A_TEMPS,
            'vh_prevu_total' => 40,
            'vh_realise_total' => 38,
            'scan_fiche_path' => 'fiches_sequences/scan-ok.pdf',
        ]);
        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.scan', $fiche))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Anti-IDOR pour un évaluateur restreint à EEA
        $filiereEea = Filiere::where('code', 'EEA')->firstOrFail();
        $evalEea = User::create([
            'username' => 'eval.eea.scan',
            'email' => 'eval.eea.scan@utt-loko.local',
            'password' => 'Test-Pass-2026!',
            'nom_complet' => 'Evaluateur EEA',
            'role' => User::ROLE_EVALUATEUR,
            'filiere_id' => $filiereEea->id,
            'is_actif' => true,
        ]);
        $this->actingAs($evalEea)->get(route('admin.fiches-sequences.scan', $fiche))->assertForbidden();

        // Traversée de chemin -> 404
        $fiche->update(['scan_fiche_path' => 'fiches_sequences/../secret.env']);
        $this->actingAs($direction)->get(route('admin.fiches-sequences.scan', $fiche))->assertNotFound();

        Storage::disk('local')->put('designations/lettre-ok.pdf', '%PDF-1.4 lettre');
        $des = DesignationEvaluateur::create([
            'user_id' => $rfIter->id,
            'departement_id' => $dept->id,
            'annee_academique_id' => $annee->id,
            'reference_lettre' => 'UTT-ITER/DIR/2026/014',
            'date_signature_lettre' => '2026-11-01',
            'autorite_signataire' => 'M. GNENESSIO ROBERT',
            'fichier_lettre_path' => 'designations/lettre-ok.pdf',
        ]);
        $this->actingAs($direction)->get(route('admin.designations.lettre', $des))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($rfIter)->get(route('admin.designations.lettre', $des))->assertOk();
        $this->actingAs($evalEea)->get(route('admin.designations.lettre', $des))->assertForbidden();

        // 3) Édition complète & suppression d'une action PDCA
        $salleB13 = Salle::where('code', 'SALLE B13')->firstOrFail();
        $this->actingAs($rfIter)->post(route('admin.pdca.store'), [
            'campagne_id' => $campagne->id,
            'salle_id' => $salleB13->id,
            'axe_concerne' => 'infrastructure',
            'constat' => 'Climatisation faible',
            'action_decidee' => 'Maintenance prévue',
            'echeance' => now()->subDay()->toDateString(),
        ])->assertRedirect(route('admin.pdca.index'));

        $plan = PlanActionPdca::firstOrFail();
        $this->actingAs($rfIter)->patch(route('admin.pdca.update', $plan), [
            'edit_mode' => 'full',
            'campagne_id' => $campagne->id,
            'salle_id' => $salleB13->id,
            'affectation_id' => $affInfo->id,
            'responsable_user_id' => $rfIter->id,
            'axe_concerne' => 'tp',
            'constat' => 'Climatisation et câblage réseau',
            'action_decidee' => 'Intervention complète',
            'echeance' => now()->addDays(10)->toDateString(),
            'statut' => PlanActionPdca::STATUT_EN_COURS,
        ])->assertRedirect(route('admin.pdca.index'));

        $this->assertSame(PlanActionPdca::STATUT_EN_COURS, $plan->fresh()->statut);
        $this->assertSame($affInfo->id, $plan->fresh()->affectation_id);

        // Anti-IDOR PDCA pour un évaluateur restreint à EEA
        $this->actingAs($evalEea)->patch(route('admin.pdca.update', $plan), [
            'statut' => PlanActionPdca::STATUT_REALISE,
        ])->assertForbidden();
        $this->actingAs($evalEea)->delete(route('admin.pdca.destroy', $plan))->assertForbidden();

        // 4) Rendu HTTP 200 des 8 vues refondues + zéro code interne / route brute
        $pages = [
            route('admin.resultats.index', $campagne),
            route('admin.resultats.affectation', [$campagne, $affInfo]),
            route('admin.resultats.semestriel', $campagne),
            route('admin.syntheses.index'),
            route('admin.syntheses.edit', [$campagne, $affInfo]),
            route('admin.designations.index'),
            route('admin.pdca.index'),
            route('admin.audit.index'),
        ];
        foreach ($pages as $url) {
            $this->actingAs($direction)->get($url)
                ->assertOk()
                ->assertDontSee('&amp;amp;', false)
                ->assertDontSee('(Q16)')
                ->assertDontSee('(Q18)')
                ->assertDontSee('CIAQ seul')
                ->assertDontSee('/evaluer/*');
        }

        // Suppression PDCA
        $this->actingAs($rfIter)->delete(route('admin.pdca.destroy', $plan))
            ->assertRedirect(route('admin.pdca.index'));
        $this->assertDatabaseMissing('plans_actions_pdca', ['id' => $plan->id]);

        // 5) Export CSV Audit : 403 pour rf.iter, BOM UTF-8 + RFC 4180 + CWE-1236 pour direction.iter
        $this->actingAs($rfIter)->get(route('admin.audit.export-csv'))->assertForbidden();

        AuditLog::create([
            'user_id' => $direction->id,
            'action' => '=CMD("calc")',
            'cible_type' => Campagne::class,
            'cible_id' => $campagne->id,
            'details_json' => ['note' => '";=1+1'],
            'created_at' => now(),
        ]);

        $csvResponse = $this->actingAs($direction)->get(route('admin.audit.export-csv'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString("'=CMD", $csvContent);
        // Mode RFC 4180 strict : le guillemet échappé \" est doublé en \"" (jamais de cassure de cellule CSV)
        $this->assertStringContainsString('\""', $csvContent);
    }

    public function test_real_utt_loko_seance_by_seance_fiche_sequence_lifecycle_and_pdf_generation(): void
    {
        Storage::fake('local');

        $rfIter = User::where('username', 'rf.iter')->firstOrFail();
        $classeInfo = Classe::where('code', 'L3-INFO')->firstOrFail();
        $filiereEea = Filiere::where('code', 'EEA')->firstOrFail();
        $affInfo = Affectation::with('ecue')->where('classe_id', $classeInfo->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $vhPrevu = $affInfo->ecue->volumeHoraireTotal();

        // 1) Rejet d'une plage horaire invalide (heure_fin <= heure_debut) dans le bag createSeance
        $this->actingAs($rfIter)->post(route('admin.fiches-sequences.seances.store', $affInfo), [
            'date_seance' => '2026-12-01',
            'heure_debut' => '11:00',
            'heure_fin' => '09:00',
            'contenu' => 'Plage invalide',
        ])->assertSessionHasErrorsIn('createSeance', ['heure_fin']);

        // 2) Première séance signée avec scan privé + événement perturbateur (08:00 -> 11:00 = 3h)
        $scanFile = UploadedFile::fake()->create('fiche-seance-1.pdf', 120, 'application/pdf');
        $this->actingAs($rfIter)->post(route('admin.fiches-sequences.seances.store', $affInfo), [
            'date_seance' => '2026-12-02',
            'heure_debut' => '08:00',
            'heure_fin' => '11:00',
            'intervenant_nom_complet' => 'M. CAMARA',
            'est_signee' => '1',
            'contenu' => 'Introduction au framework Laravel 13, routage et architecture MVC.',
            'evenement_perturbateur' => 'Coupure de vidéoprojecteur de 15 minutes en SALLE B13.',
            'scan_seance' => $scanFile,
        ])->assertRedirect(route('admin.fiches-sequences.edit', $affInfo));

        $seance1 = SeanceSequence::where('affectation_id', $affInfo->id)->firstOrFail();
        $this->assertSame(180, $seance1->duree_minutes);
        $this->assertSame('08h00 - 11h00', $seance1->plage_horaire);
        $this->assertTrue($seance1->hasEvenementPerturbateur());
        $this->assertDatabaseHas('fiches_sequences', [
            'affectation_id' => $affInfo->id,
            'vh_realise_total' => 3,
            'statut_depot' => FicheSequence::DEPOT_A_TEMPS,
            'qualite_remplissage' => FicheSequence::QUALITE_COMPLET,
        ]);

        // 3) Téléchargement privé du scan (200 + nosniff pour rf.iter, 403 anti-IDOR pour évaluateur EEA)
        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.seances.scan', $seance1))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $evalEea = User::create([
            'username' => 'eval.eea.seance',
            'email' => 'eval.eea.seance@utt-loko.local',
            'password' => 'Test-Pass-2026!',
            'nom_complet' => 'Evaluateur EEA',
            'role' => User::ROLE_EVALUATEUR,
            'filiere_id' => $filiereEea->id,
            'is_actif' => true,
        ]);
        $this->actingAs($evalEea)->get(route('admin.fiches-sequences.seances.scan', $seance1))->assertForbidden();

        // 4) Génération PDF officielle UTT-LOKO (fiche vierge pré-remplie & fiche archivée)
        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.pdf-vierge', $affInfo))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.seances.pdf', $seance1))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 5) Seconde séance (2h) puis modification de la séance 1 (4h) -> cumul recalculé à 6h
        $this->actingAs($rfIter)->post(route('admin.fiches-sequences.seances.store', $affInfo), [
            'date_seance' => '2026-12-09',
            'heure_debut' => '14:00',
            'heure_fin' => '16:00',
            'intervenant_nom_complet' => 'M. CAMARA',
            'est_signee' => '0',
            'contenu' => 'Contrôleurs, migrations et requêtes Eloquent.',
        ])->assertRedirect(route('admin.fiches-sequences.edit', $affInfo));

        $this->assertDatabaseHas('fiches_sequences', [
            'affectation_id' => $affInfo->id,
            'vh_realise_total' => 5,
            'qualite_remplissage' => FicheSequence::QUALITE_PARTIEL,
        ]);

        $this->actingAs($rfIter)->put(route('admin.fiches-sequences.seances.update', [$affInfo, $seance1]), [
            'date_seance' => '2026-12-02',
            'heure_debut' => '08:00',
            'heure_fin' => '12:00',
            'intervenant_nom_complet' => 'M. CAMARA',
            'est_signee' => '1',
            'contenu' => 'Introduction au framework Laravel 13, routage, MVC et middleware.',
            'evenement_perturbateur' => $seance1->evenement_perturbateur,
        ])->assertRedirect(route('admin.fiches-sequences.edit', $affInfo));

        $this->assertSame(6, FicheSequence::where('affectation_id', $affInfo->id)->value('vh_realise_total'));

        // 6) Suppression d'une séance -> cumul recalculé automatiquement à 2h
        $this->actingAs($rfIter)->delete(route('admin.fiches-sequences.seances.destroy', [$affInfo, $seance1]))
            ->assertRedirect(route('admin.fiches-sequences.edit', $affInfo));

        $this->assertSame(2, FicheSequence::where('affectation_id', $affInfo->id)->value('vh_realise_total'));
        Storage::disk('local')->assertMissing($seance1->scan_seance_path);

        // 7) Rendu HTML propre de index et edit
        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.index'))
            ->assertOk()
            ->assertSee('1 séance(s)')
            ->assertSee('PDF');

        $this->actingAs($rfIter)->get(route('admin.fiches-sequences.edit', $affInfo))
            ->assertOk()
            ->assertSee('Imprimer fiche pré-remplie (PDF)')
            ->assertSee($vhPrevu.'h');
    }

    public function test_referentiel_manual_creation_of_classe_ue_ecue_and_affectation_with_domain_guards(): void
    {
        $rfIter = User::where('username', 'rf.iter')->firstOrFail();
        $annee = AnneeAcademique::courante()->firstOrFail();
        $filiereTcL1 = Filiere::where('code', 'TC_L1')->firstOrFail();
        $filiereInfo = Filiere::where('code', 'I')->firstOrFail();
        $filiereTc = Filiere::where('code', 'TC')->firstOrFail();
        $salleB13 = Salle::where('code', 'SALLE B13')->firstOrFail();
        $enseignant = Enseignant::where('matricule_interne', 'ENS-002')->firstOrFail();

        // 1) Rendu des nouvelles modales et libellés explicites dans /admin/referentiel
        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'affectations']))
            ->assertOk()
            ->assertSee('data-modal-name="create-affectation"', false)
            ->assertSee('+ Nouvelle affectation');

        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'enseignants']))
            ->assertOk()
            ->assertSee('Statut RH (Ressources Humaines)')
            ->assertSee('MA — Maître-Assistant (CAMES)')
            ->assertSee('STI — Sciences et Techniques de l’Ingénieur');

        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'maquettes']))
            ->assertOk()
            ->assertSee('data-modal-name="create-ue"', false)
            ->assertSee('data-modal-name="create-ecue"', false)
            ->assertSee('+ Nouvelle UE')
            ->assertSee('+ Nouvel ECUE');

        $this->actingAs($rfIter)->get(route('admin.referentiel.index', ['tab' => 'classes']))
            ->assertOk()
            ->assertSee('data-modal-name="create-classe"', false)
            ->assertSee('+ Nouvelle classe');

        // 2) Classes : création nominale L1-G4 & L3-INFO-B + gardes métier
        $this->actingAs($rfIter)->post(route('admin.referentiel.classes.store'), [
            'annee_academique_id' => $annee->id,
            'niveau' => 'L1',
            'filiere_id' => $filiereInfo->id,
            'code' => 'L1-BAD',
            'intitule' => 'Classe L1 invalide',
        ])->assertSessionHasErrorsIn('createClasse', ['filiere_id']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.classes.store'), [
            'annee_academique_id' => $annee->id,
            'niveau' => 'L1',
            'filiere_id' => $filiereTcL1->id,
            'code' => 'l1-g1',
            'intitule' => 'Doublon insensible à la casse',
        ])->assertSessionHasErrorsIn('createClasse', ['code']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.classes.store'), [
            'annee_academique_id' => $annee->id,
            'niveau' => 'L3',
            'filiere_id' => $filiereTc->id,
            'code' => 'L3-TC',
            'intitule' => 'Classe L3 sans spécialité',
        ])->assertSessionHasErrorsIn('createClasse', ['filiere_id']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.classes.store'), [
            'annee_academique_id' => $annee->id,
            'niveau' => 'L1',
            'filiere_id' => $filiereTcL1->id,
            'code' => ' l1-g4 ',
            'intitule' => 'Licence 1 ITER — Groupe 4 (Tronc commun)',
            'batiment_ou_zone' => 'Campus Marcory Zone 4C',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'classes']));

        $this->actingAs($rfIter)->post(route('admin.referentiel.classes.store'), [
            'annee_academique_id' => $annee->id,
            'niveau' => 'L3',
            'filiere_id' => $filiereInfo->id,
            'code' => 'l3-info-b',
            'intitule' => 'Licence 3 ITER — Informatique Groupe B',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'classes']));

        $classeL1G4 = Classe::where('code', 'L1-G4')->firstOrFail();
        $classeL3InfoB = Classe::where('code', 'L3-INFO-B')->firstOrFail();
        $this->assertSame('L1', $classeL1G4->niveau);
        $this->assertSame('L3', $classeL3InfoB->niveau);

        // 3) UE : gardes niveau/semestre & niveau/filière + création nominale STII59
        $this->actingAs($rfIter)->post(route('admin.referentiel.ues.store'), [
            'code' => 'BAD1',
            'intitule' => 'UE L1 semestre invalide',
            'niveau' => 'L1',
            'semestre' => 'S5',
            'filiere_id' => $filiereTcL1->id,
        ])->assertSessionHasErrorsIn('createUe', ['semestre']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.ues.store'), [
            'code' => 'BAD2',
            'intitule' => 'UE L1 filière invalide',
            'niveau' => 'L1',
            'semestre' => 'S1',
            'filiere_id' => $filiereInfo->id,
        ])->assertSessionHasErrorsIn('createUe', ['filiere_id']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.ues.store'), [
            'code' => 'stii59',
            'intitule' => 'Cloud et DevOps Appliqué',
            'niveau' => 'L3',
            'semestre' => 'S5',
            'filiere_id' => $filiereInfo->id,
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'maquettes']));

        $ue = Ue::where('code', 'STII59')->firstOrFail();

        // 4) ECUE : rejet si VH total = 0, création nominale avec TP auto + recalcul crédits UE, et forçage has_tp=0
        $this->actingAs($rfIter)->post(route('admin.referentiel.ecues.store'), [
            'ue_id' => $ue->id,
            'code' => 'STII590',
            'intitule' => 'ECUE sans heure',
            'vh_cm' => 0,
            'vh_td' => 0,
            'vh_tp' => 0,
        ])->assertSessionHasErrorsIn('createEcue', ['vh_cm']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.ecues.store'), [
            'ue_id' => $ue->id,
            'code' => 'stii591',
            'intitule' => 'Conteneurisation et CI/CD',
            'vh_cm' => 18,
            'vh_td' => 8,
            'vh_tp' => 14,
            'credits_cect' => 3,
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'maquettes']));

        $ecue = Ecue::where('code', 'STII591')->firstOrFail();
        $this->assertTrue($ecue->has_tp);
        $this->assertSame('Saisie back-office ITER', $ecue->source_donnee);
        $this->assertSame(3, $ue->fresh()->credits_cect);

        $this->actingAs($rfIter)->post(route('admin.referentiel.ecues.store'), [
            'ue_id' => $ue->id,
            'code' => 'STII592',
            'intitule' => 'Projet Cloud hors laboratoire',
            'vh_cm' => 0,
            'vh_td' => 0,
            'vh_tp' => 20,
            'credits_cect' => 2,
            'has_tp' => '0',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'maquettes']));

        $this->assertFalse(Ecue::where('code', 'STII592')->firstOrFail()->has_tp);
        $this->assertSame(5, $ue->fresh()->credits_cect);

        // 5) Affectation : gardes niveau, semestre & doublon + création nominale avec ou sans champs nullable omis
        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $classeL1G4->id,
            'ecue_id' => $ecue->id,
            'semestre' => 'S1',
        ])->assertSessionHasErrorsIn('createAffectation', ['ecue_id']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $classeL3InfoB->id,
            'ecue_id' => $ecue->id,
            'semestre' => 'S2',
        ])->assertSessionHasErrorsIn('createAffectation', ['semestre']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $classeL3InfoB->id,
            'ecue_id' => $ecue->id,
            'semestre' => 'S6',
        ])->assertSessionHasErrorsIn('createAffectation', ['semestre']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $classeL3InfoB->id,
            'ecue_id' => $ecue->id,
            'semestre' => 'S5',
            'enseignant_id' => $enseignant->id,
            'salle_id' => $salleB13->id,
            'creneau_edt' => 'Vendredi 08h00 - 11h00',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'affectations']));

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $classeL3InfoB->id,
            'ecue_id' => $ecue->id,
            'semestre' => 'S5',
        ])->assertSessionHasErrorsIn('createAffectation', ['ecue_id']);

        // Création nominale en omettant les clés nullable (enseignant_id, salle_id) -> pas de HTTP 500
        $ecueCloud2 = Ecue::where('code', 'STII592')->firstOrFail();
        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $classeL3InfoB->id,
            'ecue_id' => $ecueCloud2->id,
            'semestre' => 'S5',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'affectations']));

        $this->assertDatabaseHas('affectations', [
            'annee_academique_id' => $annee->id,
            'classe_id' => $classeL3InfoB->id,
            'filiere_id' => $filiereInfo->id,
            'ecue_id' => $ecueCloud2->id,
            'enseignant_id' => null,
            'salle_id' => null,
            'semestre' => 'S5',
        ]);

        $this->assertDatabaseHas('affectations', [
            'annee_academique_id' => $annee->id,
            'classe_id' => $classeL3InfoB->id,
            'filiere_id' => $filiereInfo->id,
            'ecue_id' => $ecue->id,
            'enseignant_id' => $enseignant->id,
            'salle_id' => $salleB13->id,
            'semestre' => 'S5',
        ]);

        // 6) Enseignant : validation strict des codes Grade CAMES & CTS CAMES + clés nullable omises
        $this->actingAs($rfIter)->post(route('admin.referentiel.enseignants.store'), [
            'matricule_interne' => 'ENS-999',
            'civilite' => 'Dr',
            'nom' => 'TEST',
            'statut' => 'permanent',
            'grade_cames' => 'INVALIDE',
        ])->assertSessionHasErrorsIn('createEnseignant', ['grade_cames']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.enseignants.store'), [
            'matricule_interne' => 'ens-098',
            'civilite' => 'M.',
            'nom' => 'KONAN',
            'statut' => 'vacataire',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'enseignants']));

        $this->assertDatabaseHas('enseignants', [
            'matricule_interne' => 'ENS-098',
            'grade_cames' => null,
            'cts_cames' => null,
        ]);

        $this->actingAs($rfIter)->post(route('admin.referentiel.enseignants.store'), [
            'matricule_interne' => 'ens-099',
            'civilite' => 'Dr',
            'nom' => 'KOUAME',
            'prenoms' => 'Jean',
            'statut' => 'permanent',
            'grade_cames' => 'MA',
            'cts_cames' => 'STI',
            'fonction_actuelle' => 'Enseignant-chercheur Cloud',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'enseignants']));

        $this->assertDatabaseHas('enseignants', [
            'matricule_interne' => 'ENS-099',
            'grade_cames' => 'MA',
            'cts_cames' => 'STI',
        ]);

        // 7) Vérification des entrées d'audit technique
        foreach (['create_classe', 'create_ue', 'create_ecue', 'create_affectation', 'create_enseignant'] as $action) {
            $this->assertTrue(AuditLog::where('action', $action)->exists(), "Audit manquant pour {$action}");
        }
    }

    public function test_l2_combines_tronc_commun_and_filieres_while_l3_forbids_tronc_commun(): void
    {
        $rfIter = User::where('username', 'rf.iter')->firstOrFail();
        $annee = AnneeAcademique::courante()->firstOrFail();
        $filiereTcL1 = Filiere::where('code', 'TC_L1')->firstOrFail();
        $filiereTc = Filiere::where('code', 'TC')->firstOrFail();
        $filiereInfo = Filiere::where('code', 'I')->firstOrFail();
        $filiereImt = Filiere::where('code', 'IMT')->firstOrFail();
        $filiereEea = Filiere::where('code', 'EEA')->firstOrFail();

        // 1) État seedé : TC = Tronc Commun Licence 2 uniquement, zéro UE de L3 sur TC/TC_L1
        $this->assertSame('Tronc Commun Licence 2 (ITER)', $filiereTc->intitule);
        $this->assertSame(108, Affectation::count());
        $this->assertSame(
            0,
            Ue::where('niveau', 'L3')->whereIn('filiere_id', [$filiereTc->id, $filiereTcL1->id])->count(),
        );

        $this->assertSame(['I', 'IMT', 'EEA'], Ue::where('code', 'STIT51')->firstOrFail()->filiereCodes());
        $this->assertSame(['IMT', 'EEA'], Ue::where('code', 'STCU58')->firstOrFail()->filiereCodes());
        $this->assertSame(['TC'], Ue::where('code', 'STIT31')->firstOrFail()->filiereCodes());
        $this->assertSame(['I'], Ue::where('code', 'STII34')->firstOrFail()->filiereCodes());
        $this->assertTrue(Ue::where('code', 'STIT31')->firstOrFail()->isTroncCommunL2());
        $this->assertFalse(Ue::where('code', 'STIT51')->firstOrFail()->isTroncCommunL2());

        // 2) Création UE : TC accepté en L2 (S3), TC rejeté en L3 (S5), L3 multi-filières (I + EEA) accepté sans TC
        $this->actingAs($rfIter)->post(route('admin.referentiel.ues.store'), [
            'code' => 'STIT39',
            'intitule' => 'Projet Transversal L2',
            'niveau' => 'L2',
            'semestre' => 'S3',
            'filiere_id' => $filiereTc->id,
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'maquettes']));

        $ueL2Tc = Ue::where('code', 'STIT39')->firstOrFail();
        $this->assertSame(['TC'], $ueL2Tc->filiereCodes());

        $this->actingAs($rfIter)->post(route('admin.referentiel.ues.store'), [
            'code' => 'STIT59',
            'intitule' => 'UE L3 Tronc commun interdite',
            'niveau' => 'L3',
            'semestre' => 'S5',
            'filiere_id' => $filiereTc->id,
        ])->assertSessionHasErrorsIn('createUe', ['filiere_id']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.ues.store'), [
            'code' => 'STIT58',
            'intitule' => 'Systèmes Embarqués L3',
            'niveau' => 'L3',
            'semestre' => 'S5',
            'filiere_id' => $filiereInfo->id,
            'filieres_l3_ids' => [$filiereEea->id],
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'maquettes']));

        $ueL3Multi = Ue::where('code', 'STIT58')->firstOrFail();
        $this->assertSame(['I', 'EEA'], $ueL3Multi->filiereCodes());
        $this->assertSame($filiereInfo->id, $ueL3Multi->filiere_id);

        // 3) Création ECUE + Affectations : L2 (TC autorisé pour toutes les filières L2, spécialité I refusée en L2-EEA)
        // et L3 (I seul refusé en L3-EEA ; I + EEA autorisé en L3-INFO/L3-EEA mais refusé en L3-IMT)
        $ecueL2Tc = Ecue::create([
            'ue_id' => $ueL2Tc->id,
            'code' => 'STIT391',
            'intitule' => 'Atelier Transversal L2',
            'vh_cm' => 12,
            'vh_td' => 12,
            'vh_tp' => 0,
            'has_tp' => false,
        ]);
        $ecueL3Multi = Ecue::create([
            'ue_id' => $ueL3Multi->id,
            'code' => 'STIT581',
            'intitule' => 'Architecture Embarquée',
            'vh_cm' => 16,
            'vh_td' => 8,
            'vh_tp' => 0,
            'has_tp' => false,
        ]);

        $l2Info = Classe::where('code', 'L2-INFO')->firstOrFail();
        $l2Eea = Classe::where('code', 'L2-EEA')->firstOrFail();
        $l3Info = Classe::where('code', 'L3-INFO')->firstOrFail();
        $l3Imt = Classe::where('code', 'L3-IMT')->firstOrFail();
        $l3Eea = Classe::where('code', 'L3-EEA')->firstOrFail();
        $ecueStii341 = Ecue::where('code', 'STII341')->firstOrFail();
        $ecueStii531 = Ecue::where('code', 'STII531')->firstOrFail();

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $l2Info->id,
            'ecue_id' => $ecueL2Tc->id,
            'semestre' => 'S3',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'affectations']));

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $l2Eea->id,
            'ecue_id' => $ecueL2Tc->id,
            'semestre' => 'S3',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'affectations']));

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $l2Eea->id,
            'ecue_id' => $ecueStii341->id,
            'semestre' => 'S3',
        ])->assertSessionHasErrorsIn('createAffectation', ['ecue_id']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $l3Eea->id,
            'ecue_id' => $ecueStii531->id,
            'semestre' => 'S5',
        ])->assertSessionHasErrorsIn('createAffectation', ['ecue_id']);

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $l3Info->id,
            'ecue_id' => $ecueL3Multi->id,
            'semestre' => 'S5',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'affectations']));

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $l3Eea->id,
            'ecue_id' => $ecueL3Multi->id,
            'semestre' => 'S5',
        ])->assertRedirect(route('admin.referentiel.index', ['tab' => 'affectations']));

        $this->actingAs($rfIter)->post(route('admin.referentiel.affectations.store'), [
            'annee_academique_id' => $annee->id,
            'classe_id' => $l3Imt->id,
            'ecue_id' => $ecueL3Multi->id,
            'semestre' => 'S5',
        ])->assertSessionHasErrorsIn('createAffectation', ['ecue_id']);

        // 4) Import CSV maquettes : rejette L3 + TC, accepte L2 + TC et L3 + I/IMT/EEA
        $importer = app(ScolariteImportService::class);
        $tmpCsv = tempnam(sys_get_temp_dir(), 'maquette_test_');
        $csvPath = $tmpCsv.'.csv';
        rename($tmpCsv, $csvPath);

        try {
            $header = 'annee_academique,niveau,semestre,filiere_code,code_ue,intitule_ue,code_ecue,intitule_ecue,credits_cect,vh_cm,vh_td,vh_tp,has_tp,source_donnee';
            $badL3 = '2026-2027,L3,S5,TC,STIT99,UE L3 Interdite,STIT991,ECUE L3 Interdit,2,12,8,0,0,Test';
            $okL2 = '2026-2027,L2,S4,TC,STIT49,UE L2 TC Valide,STIT491,ECUE L2 TC Valide,2,12,8,0,0,Test';
            $okL3 = '2026-2027,L3,S6,I/IMT/EEA,STIT69,UE L3 Multi Valide,STIT691,ECUE L3 Multi Valide,2,12,8,0,0,Test';

            file_put_contents($csvPath, implode("\n", [$header, $badL3, $okL2, $okL3]));
            $report = $importer->importFile(ScolariteImportService::TYPE_MAQUETTES, $csvPath, 'csv', $rfIter, false);

            $this->assertTrue($report->hasErrors());
            $this->assertStringContainsString('STIT991', implode(' ', $report->errors));
            $this->assertStringContainsString('plus de Tronc commun', implode(' ', $report->errors));
            $this->assertSame(['TC'], Ue::where('code', 'STIT49')->firstOrFail()->filiereCodes());
            $this->assertSame(['I', 'IMT', 'EEA'], Ue::where('code', 'STIT69')->firstOrFail()->filiereCodes());
            $this->assertNull(Ue::where('code', 'STIT99')->first());
        } finally {
            if (is_file($csvPath)) {
                unlink($csvPath);
            }
        }

        // 5) Filtre /admin/referentiel?tab=affectations&filiere_id={TC} : tableau L2 TC visible, aucun cours L3
        $response = $this->actingAs($rfIter)->get(route('admin.referentiel.index', [
            'tab' => 'affectations',
            'filiere_id' => $filiereTc->id,
        ]))->assertOk();

        $html = $response->getContent();
        $this->assertNotFalse($html);
        $this->assertSame(1, preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $html, $matches));
        $tbody = $matches[1];
        $this->assertStringContainsString('STIT311', $tbody);
        $this->assertStringContainsString('TC L2', $tbody);
        $this->assertStringNotContainsString('STIT511', $tbody);
        $this->assertStringNotContainsString('L3-INFO', $tbody);

        // 6) Import CSV affectations : rejette L3 + TC et L2-INFO + EEA (pas de contournement silencieux)
        $tmpAff = tempnam(sys_get_temp_dir(), 'aff_test_');
        $affPath = $tmpAff.'.csv';
        rename($tmpAff, $affPath);
        try {
            $affHeader = 'annee_academique,semestre,classe_code,filiere_code,code_ecue,matricule_interne_enseignant,salle_principale,creneau_edt';
            $badL3Aff = '2026-2027,S5,L3-INFO,TC,STIT511,ENS-006,SALLE B12,Samedi 11h-14h';
            $badL2Aff = '2026-2027,S3,L2-INFO,EEA,STIT311,ENS-006,SALLE B14,Mardi 08h-11h';
            file_put_contents($affPath, implode("\n", [$affHeader, $badL3Aff, $badL2Aff]));

            $affReport = $importer->importFile(ScolariteImportService::TYPE_AFFECTATIONS, $affPath, 'csv', $rfIter, false);
            $this->assertTrue($affReport->hasErrors());
            $this->assertCount(2, $affReport->errors);
            $this->assertStringContainsString('plus de Tronc commun', $affReport->errors[0]);
            $this->assertStringContainsString('incohérent avec la classe L2-INFO', $affReport->errors[1]);
        } finally {
            if (is_file($affPath)) {
                unlink($affPath);
            }
        }

        // 7) Exports PDF / Excel et Volet B filtrés sur TC (L2 uniquement)
        $affL2Tc = Affectation::where('classe_id', $l2Info->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STIT311'))
            ->firstOrFail();
        $affL3 = Affectation::where('classe_id', $l3Info->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STIT511'))
            ->firstOrFail();

        $campagne = Campagne::create([
            'departement_id' => Departement::where('code', 'ITER')->firstOrFail()->id,
            'annee_academique_id' => $annee->id,
            'titre' => 'Campagne Test TC L2',
            'semestre' => 'S3',
            'statut' => Campagne::STATUT_OUVERTE,
            'cible_enseignants' => Campagne::CIBLE_TOUS,
            'inclure_volet_semestriel' => true,
            'seuil_k_anonymat' => 5,
            'seuil_alerte_participation_pct' => 35,
            'plafond_echantillon_cames' => 50,
            'cree_par_user_id' => $rfIter->id,
        ]);
        $campagne->classes()->attach($l2Info->id, ['effectif_attendu' => 20]);
        $campagne->classes()->attach($l3Info->id, ['effectif_attendu' => 15]);
        $campagne->affectations()->attach([$affL2Tc->id, $affL3->id]);

        for ($i = 0; $i < 5; $i++) {
            SoumissionAnonyme::create([
                'uuid' => (string) Str::uuid(),
                'campagne_id' => $campagne->id,
                'classe_id' => $l2Info->id,
                'filiere_id' => $filiereInfo->id,
                'affectation_id' => null,
                'type_volet' => 'semestriel',
                'suspect_uniforme' => false,
                'submitted_date' => now()->toDateString(),
            ]);
        }

        $voletBTc = app(StatisticalAggregationService::class)->agregerVoletSemestriel($campagne, $filiereTc->id);
        $this->assertSame(20, $voletBTc['effectif_attendu']);
        $this->assertSame(5, $voletBTc['n_repondants']);

        $pdfResult = app(CiaqReportPdfService::class)->renderPdf($campagne, $filiereTc, $rfIter);
        $this->assertNotEmpty($pdfResult['binary']);
        $this->assertSame(64, strlen($pdfResult['sha256']));

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'tc_export_');
        $xlsxPath = $tmpXlsx.'.xlsx';
        rename($tmpXlsx, $xlsxPath);
        try {
            app(StatisticalExcelExportService::class)->exportXlsx($campagne, $xlsxPath, $filiereTc->id, $rfIter);
            $reader = new XlsxReader;
            $reader->open($xlsxPath);
            $exportedCodes = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $rowIdx => $row) {
                    if ($rowIdx === 1) {
                        continue;
                    }
                    $exportedCodes[] = (string) ($row->toArray()[4] ?? '');
                }
            }
            $reader->close();
            $this->assertSame(['STIT311'], $exportedCodes);
        } finally {
            if (is_file($xlsxPath)) {
                unlink($xlsxPath);
            }
        }
    }
}
