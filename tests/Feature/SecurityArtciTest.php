<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\AuditLog;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\Question;
use App\Models\SoumissionAnonyme;
use App\Models\User;
use App\Services\AnonymizationVoteService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Sécurité et conformité Loi n° 2013-450 (ARTCI). */
class SecurityArtciTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_accueil_redirige_vers_l_urne(): void
    {
        $this->get('/')->assertRedirect(route('evaluer.index'));
        $this->get('/evaluer')->assertOk();
    }

    public function test_un_vote_http_ne_laisse_ni_audit_ni_ip_ni_user_agent(): void
    {
        [$campagne, $affectation, $classe] = $this->campagne();
        $code = app(AnonymizationVoteService::class)->genererLotJetons($campagne, $classe, 1)['codes'][0];
        $reponses = Question::voletEcue($affectation->ecue->requiertBlocTp())
            ->where('type_reponse', Question::TYPE_LIKERT)->get()
            ->mapWithKeys(fn (Question $q): array => [(string) $q->id => '3'])->all();
        $auditAvant = AuditLog::count();
        $traces = ['REMOTE_ADDR' => '196.10.20.30', 'HTTP_USER_AGENT' => 'TraceAgent/1.0'];

        $this->post('/evaluer/verifier', ['code' => $code], $traces)->assertRedirect(route('evaluer.tableau'));
        $this->post(route('evaluer.ecue.submit', $affectation), ['q' => $reponses, 'duration_seconds' => 60], $traces)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(1, SoumissionAnonyme::count());
        $this->assertSame($auditAvant, AuditLog::count());

        $colonnes = Schema::getColumnListing('soumissions_anonymes');
        $this->assertNotContains('ip_address', $colonnes);
        $this->assertNotContains('user_agent', $colonnes);
        $contenu = SoumissionAnonyme::firstOrFail()->toJson();
        $this->assertStringNotContainsString('196.10.20.30', $contenu);
        $this->assertStringNotContainsString('TraceAgent', $contenu);
    }

    public function test_en_tetes_de_securite(): void
    {
        foreach (['/evaluer' => 'no-referrer', '/login' => 'same-origin'] as $url => $referrer) {
            $reponse = $this->get($url)->assertOk()
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', $referrer);

            $this->assertStringContainsString("frame-ancestors 'none'", $reponse->headers->get('Content-Security-Policy'));
        }
    }

    public function test_limitation_de_debit_sur_la_connexion(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertNotSame(429, $this->post('/login', [])->status());
        }

        $this->post('/login', [])->assertStatus(429);
    }

    public function test_limitation_de_debit_sur_la_verification_du_coupon(): void
    {
        // La limite est liée à la session : on garde le même identifiant de session.
        $this->withSession([]);
        $session = $this->app['session']->getId();
        $this->withCookie(config('session.cookie'), $session);

        for ($i = 0; $i < 10; $i++) {
            $this->assertNotSame(429, $this->post('/evaluer/verifier', [])->status());
        }

        $this->post('/evaluer/verifier', [])->assertStatus(429);
    }

    public function test_les_anciens_roles_n_ont_plus_aucun_acces(): void
    {
        [$campagne] = $this->campagne();
        $compte = User::where('username', 'rf.iter')->firstOrFail();

        // admin_scolarite et ciaq ont été retirés : un compte portant ces rôles est bloqué.
        foreach (['admin_scolarite', 'ciaq'] as $ancienRole) {
            $compte->role = $ancienRole;

            $this->actingAs($compte)->get(route('admin.resultats.index', $campagne))->assertForbidden();
            $this->actingAs($compte)->get(route('admin.syntheses.index'))->assertForbidden();
        }
    }

    public function test_seuls_les_deux_roles_officiels_sont_crees(): void
    {
        $this->assertEqualsCanonicalizing(
            [User::ROLE_DIRECTION_ITER, User::ROLE_EVALUATEUR],
            User::query()->pluck('role')->all(),
        );
    }

    public function test_le_responsable_filiere_ne_voit_pas_les_designations(): void
    {
        $this->actingAs(User::where('username', 'rf.iter')->firstOrFail())
            ->get(route('admin.designations.index'))
            ->assertForbidden();
    }

    public function test_aucune_route_enseignant(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->map(fn ($route): string => $route->uri());

        $this->assertCount(0, $routes->filter(fn (string $uri): bool => preg_match('#^(teacher|enseignants?)(/|$)#', $uri) === 1));
        $this->get('/teacher/login')->assertNotFound();
    }

    /** @return array{Campagne, Affectation, Classe} */
    private function campagne(): array
    {
        $classe = Classe::where('code', 'L3-INFO')->firstOrFail();
        $affectation = Affectation::where('classe_id', $classe->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $campagne = Campagne::create([
            'annee_academique_id' => AnneeAcademique::courante()->firstOrFail()->id,
            'departement_id' => Departement::where('code', 'ITER')->firstOrFail()->id,
            'titre' => 'Campagne test sécurité',
            'semestre' => 'S5',
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagne->classes()->attach($classe->id, ['effectif_attendu' => 20]);
        $campagne->affectations()->attach($affectation->id);

        return [$campagne, $affectation, $classe];
    }
}
