<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\AuditLog;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\EmargementJeton;
use App\Models\JetonEvaluation;
use App\Models\Question;
use App\Models\ReponseDetail;
use App\Models\SoumissionAnonyme;
use App\Models\User;
use App\Services\AnonymizationVoteService;
use App\Services\StatisticalAggregationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AnonymousTokenVoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_anonymous_table_has_no_token_fk_ip_or_fine_timestamp(): void
    {
        $cols = Schema::getColumnListing('soumissions_anonymes');

        $this->assertNotContains('jeton_id', $cols);
        $this->assertNotContains('etudiant_id', $cols);
        $this->assertNotContains('ip_address', $cols);
        $this->assertNotContains('user_agent', $cols);
        $this->assertNotContains('created_at', $cols);
        $this->assertContains('uuid', $cols);
        $this->assertContains('submitted_date', $cols);
    }

    public function test_token_covers_volet_a_with_tp_and_volet_b_blocks_double_vote_and_burns_when_complete(): void
    {
        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classe = Classe::where('code', 'L3-INFO')->firstOrFail();

        // 1 ECUE avec TP (STII531) + 1 ECUE sans TP (STII561)
        $affTp = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $affNoTp = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII561'))
            ->firstOrFail();

        $campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Test Campagne L3-INFO',
            'semestre' => 'S5',
            'inclure_volet_semestriel' => true,
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagne->classes()->attach($classe->id, ['effectif_attendu' => 25]);
        $campagne->affectations()->attach([$affTp->id, $affNoTp->id]);

        /** @var AnonymizationVoteService $service */
        $service = app(AnonymizationVoteService::class);
        $lot = $service->genererLotJetons($campagne, $classe, 1);
        $code = $lot['codes'][0];

        // Seul le SHA-256 est stocké en base
        $jeton = JetonEvaluation::firstOrFail();
        $this->assertNotSame($code, $jeton->token_hash);
        $this->assertSame(64, strlen($jeton->token_hash));

        // 1) Vérification via HTTP /evaluer (avec IP et User-Agent simulés)
        $auditBefore = AuditLog::count();
        $this->post('/evaluer/verifier', ['code' => $code], ['REMOTE_ADDR' => '196.10.20.30', 'HTTP_USER_AGENT' => 'TestAgent/1.0'])
            ->assertRedirect(route('evaluer.tableau'));
        $this->assertSame($auditBefore, AuditLog::count(), 'Aucune trace audit_logs ne doit être créée sur /evaluer/*.');

        // 2) Vote Volet A (ECUE avec TP : doit inclure les 3 items TP)
        $qTp = Question::voletEcue(true)->where('type_reponse', Question::TYPE_LIKERT)->get();
        $answersTp = $qTp->mapWithKeys(fn (Question $q): array => [(string) $q->id => '3'])->all();
        $res1 = $service->soumettreVote($code, EmargementJeton::VOLET_ECUE, $affTp->id, $answersTp, [], 45);
        $this->assertFalse($res1['jeton_epuise']);

        // Double vote sur le même ECUE bloqué
        try {
            $service->soumettreVote($code, EmargementJeton::VOLET_ECUE, $affTp->id, $answersTp, [], 45);
            $this->fail('Le double vote ECUE aurait dû être bloqué.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // 3) Vote Volet B (affectation_id NULL)
        $qSem = Question::voletSemestriel()->where('type_reponse', Question::TYPE_LIKERT)->get();
        $answersSem = $qSem->mapWithKeys(fn (Question $q): array => [(string) $q->id => '4'])->all();
        $res2 = $service->soumettreVote($code, EmargementJeton::VOLET_SEMESTRIEL, null, $answersSem, [], 45);
        $this->assertFalse($res2['jeton_epuise']);

        // Double vote sur Volet B bloqué (contrainte NULL-safe)
        try {
            $service->soumettreVote($code, EmargementJeton::VOLET_SEMESTRIEL, null, $answersSem, [], 45);
            $this->fail('Le double vote Volet B aurait dû être bloqué.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // 4) Dernier volet (ECUE sans TP) -> brûlage définitif du jeton
        $qNoTp = Question::voletEcue(false)->where('type_reponse', Question::TYPE_LIKERT)->get();
        $answersNoTp = $qNoTp->mapWithKeys(fn (Question $q): array => [(string) $q->id => '2'])->all();
        $res3 = $service->soumettreVote($code, EmargementJeton::VOLET_ECUE, $affNoTp->id, $answersNoTp, [], 10);
        $this->assertTrue($res3['jeton_epuise']);
        $this->assertTrue($res3['suspect_uniforme'], 'Saisie < 20s et uniforme doit marquer suspect_uniforme.');

        $this->assertTrue($jeton->fresh()->is_epuise);
        $this->assertSame(3, SoumissionAnonyme::count());
        $this->assertSame($auditBefore, AuditLog::count());

        // Jeton épuisé rejeté
        $this->expectException(ValidationException::class);
        $service->verifierJeton($code);
    }

    public function test_invalid_coupon_never_redirects_to_login_or_admin_and_supports_json_error_card(): void
    {
        $auditBefore = AuditLog::count();

        // Simuler un onglet /login visité juste avant dans la même session (no-referrer supprime Referer)
        $this->get('/login')->assertOk();

        // Requête HTML classique sans Referer -> doit revenir EXCLUSIVEMENT sur /evaluer
        $this->post('/evaluer/verifier', ['code' => 'FAUX-9999'])
            ->assertRedirect(route('evaluer.index'))
            ->assertSessionHasErrors('code');

        // Requête JSON (carte d'erreur animée sans rechargement) -> 422 structuré
        $this->postJson('/evaluer/verifier', ['code' => 'FAUX-9999'])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'title' => 'Coupon introuvable',
            ])
            ->assertJsonStructure(['ok', 'title', 'message', 'errors' => ['code']]);

        // Vérifier que le champ HTML limite strictement la saisie à XXXX-XXXX (9 caractères avec tiret)
        // et qu'aucun lien vers l'espace d'administration n'apparaît sur /evaluer
        $this->get('/evaluer')
            ->assertOk()
            ->assertSee('maxlength="9"', false)
            ->assertDontSee('Espace Pilotage')
            ->assertDontSee(route('login'), false);

        // Code trop court -> 422 structuré
        $this->postJson('/evaluer/verifier', ['code' => 'AB'])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'title' => 'Code de coupon incomplet',
            ]);

        // Code dépassant 8 caractères alphanumériques -> 422 structuré
        $this->postJson('/evaluer/verifier', ['code' => 'FRGFDGFHGHGHGH'])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'title' => 'Code de coupon trop long',
            ]);

        $this->assertSame($auditBefore, AuditLog::count(), 'Aucune trace audit_logs sur tentative /evaluer/*.');
    }

    public function test_full_http_student_evaluation_flow_renders_all_views_and_purges_token_without_audit_logs(): void
    {
        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classe = Classe::where('code', 'L3-INFO')->firstOrFail();

        $affTp = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $affNoTp = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII561'))
            ->firstOrFail();

        $campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Évaluation des Enseignements S5 2026-2027 — Test HTTP',
            'semestre' => 'S5',
            'inclure_volet_semestriel' => true,
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagne->classes()->attach($classe->id, ['effectif_attendu' => 28]);
        $campagne->affectations()->attach([$affTp->id, $affNoTp->id]);

        /** @var AnonymizationVoteService $service */
        $service = app(AnonymizationVoteService::class);
        $code = $service->genererLotJetons($campagne, $classe, 1)['codes'][0];
        $jeton = JetonEvaluation::firstOrFail();
        $auditBefore = AuditLog::count();

        // 1) Vérification du coupon via HTTP
        $this->post(route('evaluer.verifier'), ['code' => $code])
            ->assertRedirect(route('evaluer.tableau'));

        // 2) Tableau des volets
        $this->get(route('evaluer.tableau'))
            ->assertOk()
            ->assertSee('data-tableau-volets', false)
            ->assertSee('STII531')
            ->assertSee('STII561')
            ->assertSee('Organisation')
            ->assertDontSee('Espace Pilotage');

        // 3) Charte ARTCI avec session coupon active -> lien retour vers /evaluer/tableau
        // et aucun jargon interne d'URL ou d'espace administrateur
        $this->get(route('evaluer.charte'))
            ->assertOk()
            ->assertSee(route('evaluer.tableau'), false)
            ->assertDontSee('/evaluer*')
            ->assertDontSee('back-office');

        // 4) Formulaire ECUE avec TP
        $this->get(route('evaluer.ecue.form', $affTp))
            ->assertOk()
            ->assertSee('data-rubrique-nav', false)
            ->assertSee('CAMES-01')
            ->assertSee('ITER-TP-01')
            ->assertSee('Non concerné');

        // 5) Rejet propre d'une charge forgée avec tableau imbriqué (jamais HTTP 500)
        $qFirst = Question::voletEcue(true)->where('type_reponse', Question::TYPE_LIKERT)->firstOrFail();
        $this->post(route('evaluer.ecue.submit', $affTp), [
            'q' => [(string) $qFirst->id => ['3']],
            'duration_seconds' => 65,
        ])
            ->assertRedirect(route('evaluer.ecue.form', $affTp))
            ->assertSessionHasErrors('q.'.$qFirst->id);

        // 6) Soumission HTTP ECUE avec TP (détecte $purgeKey manquant)
        $qTp = Question::voletEcue(true)->where('type_reponse', Question::TYPE_LIKERT)->get();
        $qTpOpen = Question::voletEcue(true)->where('type_reponse', Question::TYPE_OUVERTE)->firstOrFail();
        $answersTp = $qTp->mapWithKeys(fn (Question $q): array => [(string) $q->id => '3'])->all();

        $this->post(route('evaluer.ecue.submit', $affTp), [
            'q' => $answersTp,
            't' => [(string) $qTpOpen->id => 'Supports clairs et travaux pratiques formateurs.'],
            'duration_seconds' => 65,
        ])
            ->assertRedirect(route('evaluer.tableau'))
            ->assertSessionHas('purge_storage_key', "utt_iter_draft_{$campagne->id}_ecue_{$affTp->id}");

        // 7) Soumission HTTP ECUE sans TP
        $qNoTp = Question::voletEcue(false)->where('type_reponse', Question::TYPE_LIKERT)->get();
        $answersNoTp = $qNoTp->mapWithKeys(fn (Question $q): array => [(string) $q->id => '4'])->all();

        $this->post(route('evaluer.ecue.submit', $affNoTp), [
            'q' => $answersNoTp,
            'duration_seconds' => 55,
        ])
            ->assertRedirect(route('evaluer.tableau'))
            ->assertSessionHas('purge_storage_key', "utt_iter_draft_{$campagne->id}_ecue_{$affNoTp->id}");

        // 8) Formulaire Volet B semestriel
        $this->get(route('evaluer.semestriel.form'))
            ->assertOk()
            ->assertSee('ITER-ORG-01')
            ->assertSee('ITER-INF-01');

        // 9) Soumission HTTP Volet B -> jeton épuisé et redirection /evaluer/merci
        $qSem = Question::voletSemestriel()->where('type_reponse', Question::TYPE_LIKERT)->get();
        $answersSem = $qSem->mapWithKeys(fn (Question $q): array => [(string) $q->id => '3'])->all();

        $this->post(route('evaluer.semestriel.submit'), [
            'q' => $answersSem,
            'duration_seconds' => 50,
        ])
            ->assertRedirect(route('evaluer.merci'))
            ->assertSessionHas('purge_storage_key', "utt_iter_draft_{$campagne->id}_semestriel");

        $this->assertTrue($jeton->fresh()->is_epuise);

        // 9) Écran de clôture /evaluer/merci
        $this->get(route('evaluer.merci'))
            ->assertOk()
            ->assertSee('data-purge-all-drafts', false);

        // 10) Charte ARTCI après épuisement du coupon -> lien retour vers /evaluer
        $this->get(route('evaluer.charte'))
            ->assertOk()
            ->assertSee(route('evaluer.index'), false)
            ->assertDontSee(route('evaluer.tableau'), false);

        // 11) Aucune trace dans audit_logs sur tout le parcours
        $this->assertSame($auditBefore, AuditLog::count(), 'Aucune trace audit_logs sur le parcours /evaluer/*.');
    }

    public function test_replacement_coupon_margin_and_ballot_box_hard_cap_at_expected_class_size(): void
    {
        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classe = Classe::where('code', 'L3-INFO')->firstOrFail();
        $rfIter = User::where('username', 'rf.iter')->firstOrFail();

        $aff1 = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $aff2 = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII561'))
            ->firstOrFail();

        $campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Campagne Quota Strict 10',
            'semestre' => 'S5',
            'inclure_volet_semestriel' => true,
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagne->classes()->attach($classe->id, ['effectif_attendu' => 10]);
        $campagne->affectations()->attach([$aff1->id, $aff2->id]);

        // Marge de remplacement : pour 10 étudiants -> +3 coupons max (plafond 13)
        $this->assertSame(3, Campagne::margeRemplacementJetons(10));
        $this->assertSame(13, Campagne::plafondEmissionJetons(10));
        $this->assertSame(6, Campagne::margeRemplacementJetons(28));
        $this->assertSame(34, Campagne::plafondEmissionJetons(28));

        // 1) Refus d'imprimer 20 coupons ou même 11 coupons au tirage initial pour un effectif attendu de 10
        $this->actingAs($rfIter)->post(route('admin.campagnes.coupons', [$campagne, $classe]), ['quantite' => 20])
            ->assertSessionHasErrors('quantite');
        $this->actingAs($rfIter)->post(route('admin.campagnes.coupons', [$campagne, $classe]), ['quantite' => 11])
            ->assertSessionHasErrors('quantite');
        $this->assertSame(0, JetonEvaluation::where('campagne_id', $campagne->id)->count());

        // 2) Impression des 10 coupons initiaux puis des 3 coupons de remplacement (total 13)
        $pdfResp = $this->actingAs($rfIter)->post(route('admin.campagnes.coupons', [$campagne, $classe]), ['quantite' => 10])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $pdfResp->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $pdfResp->headers->get('Cache-Control'));
        $this->actingAs($rfIter)->post(route('admin.campagnes.coupons', [$campagne, $classe]), ['quantite' => 3])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(13, JetonEvaluation::where('campagne_id', $campagne->id)->count());
        $this->assertTrue(
            AuditLog::where('action', 'generer_coupons_jetons')
                ->get()
                ->contains(fn (AuditLog $log): bool => ($log->details_json['mode_emission'] ?? null) === 'secours_remplacement'),
        );

        // 3) Un 14e coupon est refusé
        $this->actingAs($rfIter)->post(route('admin.campagnes.coupons', [$campagne, $classe]), ['quantite' => 1])
            ->assertSessionHasErrors('quantite');
        $this->assertSame(13, JetonEvaluation::where('campagne_id', $campagne->id)->count());

        // 4) Affichage clair de la marge et du plafond sur la fiche campagne
        $this->actingAs($rfIter)->get(route('admin.campagnes.show', $campagne))
            ->assertOk()
            ->assertSee('Urne bloquée à')
            ->assertSee('Plafond d’émission atteint (13/13)');

        // Préparer une campagne dédiée avec codes en clair pour tester le verrouillage strict de l'urne à 10
        $campagneUrne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Urne Bloquée à 10',
            'semestre' => 'S5',
            'inclure_volet_semestriel' => true,
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagneUrne->classes()->attach($classe->id, ['effectif_attendu' => 10]);
        $campagneUrne->affectations()->attach([$aff1->id, $aff2->id]);

        /** @var AnonymizationVoteService $voteService */
        $voteService = app(AnonymizationVoteService::class);
        $codes = $voteService->genererLotJetons($campagneUrne, $classe, 13)['codes'];

        $qEcue1 = Question::voletEcue(true)->where('type_reponse', Question::TYPE_LIKERT)->get();
        $ans1 = $qEcue1->mapWithKeys(fn (Question $q): array => [(string) $q->id => '3'])->all();
        $qEcue2 = Question::voletEcue(false)->where('type_reponse', Question::TYPE_LIKERT)->get();
        $ans2 = $qEcue2->mapWithKeys(fn (Question $q): array => [(string) $q->id => '4'])->all();
        $qSem = Question::voletSemestriel()->where('type_reponse', Question::TYPE_LIKERT)->get();
        $ansSem = $qSem->mapWithKeys(fn (Question $q): array => [(string) $q->id => '3'])->all();

        // Les coupons #0 et #1 sont supposés perdus (jamais utilisés). Les 10 vrais étudiants votent avec #2..#11 sur ECUE 1.
        for ($i = 2; $i < 12; $i++) {
            $voteService->soumettreVote($codes[$i], EmargementJeton::VOLET_ECUE, $aff1->id, $ans1, [], 45);
        }

        $auditBefore = AuditLog::count();

        // 5) Le 11e coupon (#12 ou le coupon perdu retrouvé #0) est bloqué net à la vérification HTTP JSON & à la soumission
        $this->postJson(route('evaluer.verifier'), ['code' => $codes[12]])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'title' => 'Effectif de la classe atteint',
            ]);

        $this->postJson(route('evaluer.verifier'), ['code' => $codes[0]])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'title' => 'Effectif de la classe atteint',
            ]);

        try {
            $voteService->soumettreVote($codes[12], EmargementJeton::VOLET_ECUE, $aff1->id, $ans1, [], 45);
            $this->fail('Le 11e vote aurait dû être bloqué par le quota de la classe.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }

        $this->assertSame($auditBefore, AuditLog::count(), 'Aucune trace audit_logs sur tentative /evaluer/*.');

        // 6) Les 10 étudiants déjà engagés (#2..#11) peuvent terminer ECUE 2 et le Volet B jusqu'à épuisement de leur coupon
        for ($i = 2; $i < 12; $i++) {
            $voteService->soumettreVote($codes[$i], EmargementJeton::VOLET_ECUE, $aff2->id, $ans2, [], 45);
            $res = $voteService->soumettreVote($codes[$i], EmargementJeton::VOLET_SEMESTRIEL, null, $ansSem, [], 45);
            $this->assertTrue($res['jeton_epuise']);
        }

        // 7) Taux de participation plafonné exactement à 100.0 % (10 / 10)
        /** @var StatisticalAggregationService $stats */
        $stats = app(StatisticalAggregationService::class);
        $agg1 = $stats->agregerAffectation($campagneUrne, $aff1);
        $agg2 = $stats->agregerAffectation($campagneUrne, $aff2);
        $aggSem = $stats->agregerVoletSemestriel($campagneUrne);

        $this->assertSame(10, $agg1['n_repondants']);
        $this->assertSame(100.0, $agg1['taux_participation']);
        $this->assertSame(10, $agg2['n_repondants']);
        $this->assertSame(100.0, $agg2['taux_participation']);
        $this->assertSame(10, $aggSem['n_repondants']);
        $this->assertSame(100.0, $aggSem['taux_participation']);
    }

    public function test_security_hardening_non_sequential_ids_hmac_pepper_legacy_upgrade_and_isolated_rate_limit(): void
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
            'titre' => 'Campagne Durcissement ARTCI',
            'semestre' => 'S5',
            'inclure_volet_semestriel' => false,
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagne->classes()->attach($classe->id, ['effectif_attendu' => 20]);
        $campagne->affectations()->attach($aff->id);

        /** @var AnonymizationVoteService $voteService */
        $voteService = app(AnonymizationVoteService::class);
        $codes = $voteService->genererLotJetons($campagne, $classe, 5)['codes'];

        // Pilier 2 : les nouveaux coupons utilisent HMAC-SHA256 poivré (jamais SHA-256 brut)
        $firstJeton = JetonEvaluation::where('token_hash', JetonEvaluation::hashCode($codes[0]))->firstOrFail();
        $this->assertTrue($firstJeton->is_hmac_peppered);
        $this->assertNotSame(JetonEvaluation::legacyUnsaltedHash($codes[0]), $firstJeton->token_hash);

        // Migration transparente d'un coupon hérité (SHA-256 non salé -> HMAC-SHA256 au 1er usage)
        $legacyCode = 'ABCD-2345';
        $legacyJeton = JetonEvaluation::create([
            'token_hash' => JetonEvaluation::legacyUnsaltedHash($legacyCode),
            'is_hmac_peppered' => false,
            'campagne_id' => $campagne->id,
            'classe_id' => $classe->id,
            'lot_reference' => 'LEGACY-TEST',
            'is_epuise' => false,
            'created_date' => now()->toDateString(),
        ]);
        $voteService->verifierJeton($legacyCode);
        $legacyJeton->refresh();
        $this->assertTrue($legacyJeton->is_hmac_peppered);
        $this->assertSame(JetonEvaluation::hashCode($legacyCode), $legacyJeton->token_hash);

        // Pilier 1 : clés primaires aléatoires 53 bits, disjointes et non monotones sur les 3 tables
        $questions = Question::voletEcue(true)->where('type_reponse', Question::TYPE_LIKERT)->get();
        $answers = $questions->mapWithKeys(fn (Question $q): array => [(string) $q->id => '4'])->all();
        $insertionOrderIds = [];

        foreach ($codes as $code) {
            $voteService->soumettreVote($code, EmargementJeton::VOLET_ECUE, $aff->id, $answers, [], 45);
            $latest = SoumissionAnonyme::whereNotIn('id', $insertionOrderIds)->value('id');
            $insertionOrderIds[] = (int) $latest;
        }

        $emIds = EmargementJeton::pluck('id')->map(fn ($id): int => (int) $id)->all();
        $soumIds = SoumissionAnonyme::pluck('id')->map(fn ($id): int => (int) $id)->all();
        $detailIds = ReponseDetail::pluck('id')->map(fn ($id): int => (int) $id)->all();

        $this->assertCount(5, $emIds);
        $this->assertCount(5, $soumIds);
        $this->assertNotEmpty($detailIds);
        $this->assertSame([], array_intersect($emIds, $soumIds));
        foreach (array_merge($emIds, $soumIds, $detailIds) as $pk) {
            $this->assertGreaterThanOrEqual(1_000_000_000_000, $pk);
        }
        $spread = max($soumIds) - min($soumIds);
        $this->assertGreaterThan(1_000_000, $spread, 'Les PK de soumissions_anonymes doivent être aléatoirement dispersées.');

        // Pilier 3 : rate-limit isolé par seau réseau (cookie-dropping bloqué sans DoS global campus)
        $auditBefore = AuditLog::count();
        $got429 = false;
        for ($i = 0; $i < 65; $i++) {
            $resp = $this->withCookies([])
                ->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
                ->postJson(route('evaluer.verifier'), ['code' => 'FAUX-9999']);
            if ($resp->status() === 429) {
                $got429 = true;
                break;
            }
        }
        $this->assertTrue($got429, 'Un client jetant ses cookies doit être limité à 60 req/min sur son seau réseau.');

        // Un autre réseau (ex. 203.0.113.42) reste totalement accessible (422 coupon introuvable, jamais 429)
        $this->withCookies([])
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
            ->postJson(route('evaluer.verifier'), ['code' => 'FAUX-9999'])
            ->assertStatus(422)
            ->assertJson(['title' => 'Coupon introuvable']);

        $this->assertSame($auditBefore, AuditLog::count(), 'Aucune trace audit_logs sur /evaluer/*.');
    }
}
