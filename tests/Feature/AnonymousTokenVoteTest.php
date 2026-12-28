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
use App\Models\SoumissionAnonyme;
use App\Services\AnonymizationVoteService;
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
}
