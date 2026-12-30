<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\DesignationEvaluateur;
use App\Models\EmargementJeton;
use App\Models\Enseignant;
use App\Models\Question;
use App\Models\SyntheseCames;
use App\Models\User;
use App\Services\AnonymizationVoteService;
use App\Services\CamesComplianceValidator;
use App\Services\CamesPdfGeneratorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CamesComplianceAndPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_enforces_all_five_cames_139_2025_guardrails_and_seals_pdf_sha256(): void
    {
        $annee = AnneeAcademique::courante()->firstOrFail();
        $dept = Departement::where('code', 'ITER')->firstOrFail();
        $classeL3Info = Classe::where('code', 'L3-INFO')->firstOrFail();
        $classeL3Imt = Classe::where('code', 'L3-IMT')->firstOrFail();

        $affCamara = Affectation::where('classe_id', $classeL3Info->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STII531'))
            ->firstOrFail();
        $affStim = Affectation::where('classe_id', $classeL3Imt->id)
            ->whereHas('ecue', fn ($q) => $q->where('code', 'STIM511'))
            ->firstOrFail();
        $affDirecteur = Affectation::whereHas('enseignant', fn ($q) => $q->where('matricule_interne', 'ENS-001'))
            ->firstOrFail();

        $rfIter = User::where('username', 'rf.iter')->firstOrFail();
        $direction = User::where('username', 'direction.iter')->firstOrFail();

        $designationValide = DesignationEvaluateur::create([
            'user_id' => $rfIter->id,
            'departement_id' => $dept->id,
            'annee_academique_id' => $annee->id,
            'reference_lettre' => 'UTT-ITER/2026/001',
            'date_signature_lettre' => '2026-11-01',
            'autorite_signataire' => 'M. GNENESSIO ROBERT',
        ]);

        $designationTardive = DesignationEvaluateur::create([
            'user_id' => $rfIter->id,
            'departement_id' => $dept->id,
            'annee_academique_id' => $annee->id,
            'reference_lettre' => 'UTT-ITER/2026/002',
            'date_signature_lettre' => '2026-12-20',
            'autorite_signataire' => 'M. GNENESSIO ROBERT',
        ]);

        $designationDirecteur = DesignationEvaluateur::create([
            'user_id' => $direction->id,
            'departement_id' => $dept->id,
            'annee_academique_id' => $annee->id,
            'reference_lettre' => 'UTT-ITER/2026/003',
            'date_signature_lettre' => '2026-11-01',
            'autorite_signataire' => 'Direction Générale',
        ]);

        $campagne = Campagne::create([
            'annee_academique_id' => $annee->id,
            'departement_id' => $dept->id,
            'titre' => 'Campagne CAMES S5',
            'semestre' => 'S5',
            'cible_enseignants' => Campagne::CIBLE_PERMANENTS,
            'inclure_volet_semestriel' => false,
            'statut' => Campagne::STATUT_OUVERTE,
        ]);
        $campagne->classes()->attach($classeL3Info->id, ['effectif_attendu' => 20]);
        $campagne->affectations()->attach([$affCamara->id, $affStim->id, $affDirecteur->id]);

        /** @var CamesComplianceValidator $validator */
        $validator = app(CamesComplianceValidator::class);

        // 1) STIM511 sans enseignant -> bloqué
        $synStim = new SyntheseCames([
            'campagne_id' => $campagne->id,
            'affectation_id' => $affStim->id,
            'designation_evaluateur_id' => $designationValide->id,
            'evaluateur_pedagogique_nom' => 'Prof. Distinct',
            'encadre_forts' => 'Bon',
            'encadre_ameliorer' => 'Plus de TP',
            'encadre_remarques' => 'RAS',
            'code_ethique_cames_accepte' => true,
            'date_fiche_synthese' => '2026-12-15',
        ]);
        $this->assertNotEmpty(collect($validator->verifier($synStim))->filter(fn (string $e) => str_contains($e, 'Contrôle 1')));

        // 2) Moins de 5 répondants -> bloqué
        $syn = SyntheseCames::create([
            'campagne_id' => $campagne->id,
            'affectation_id' => $affCamara->id,
            'designation_evaluateur_id' => $designationTardive->id,
            'evaluateur_pedagogique_nom' => $rfIter->nom_complet,
            'encadre_forts' => '',
            'encadre_ameliorer' => 'Plus de TD',
            'encadre_remarques' => 'Bien',
            'code_ethique_cames_accepte' => false,
            'date_fiche_synthese' => '2026-12-15',
        ]);
        $errs = implode(' | ', $validator->verifier($syn));
        $this->assertStringContainsString('Contrôle 2', $errs);
        $this->assertStringContainsString('Contrôle 3', $errs);
        $this->assertStringContainsString('Contrôle 4', $errs);
        $this->assertStringContainsString('Contrôle 5', $errs);

        // 3) Auto-évaluation interdite pour M. GNENESSIO ROBERT sur son propre cours (ENS-001)
        $synSelf = new SyntheseCames([
            'campagne_id' => $campagne->id,
            'affectation_id' => $affDirecteur->id,
            'designation_evaluateur_id' => $designationDirecteur->id,
            'evaluateur_pedagogique_nom' => 'Prof. Externe',
            'encadre_forts' => 'Bon',
            'encadre_ameliorer' => 'Améliorer',
            'encadre_remarques' => 'OK',
            'code_ethique_cames_accepte' => true,
            'date_fiche_synthese' => '2026-12-15',
        ]);
        $this->assertStringContainsString('Conflit d’intérêts', implode(' | ', $validator->verifier($synSelf)));

        // 4) Vacataire bloqué
        $affCamara->enseignant->update(['statut' => Enseignant::STATUT_VACATAIRE]);
        $this->assertStringContainsString('Statut CAMES', implode(' | ', $validator->verifier($syn->fresh())));
        $affCamara->enseignant->update(['statut' => Enseignant::STATUT_PERMANENT]);

        // 5) Ajouter 5 votes valides et corriger tous les garde-fous -> PDF généré & scellé SHA-256
        $voteService = app(AnonymizationVoteService::class);
        $codes = $voteService->genererLotJetons($campagne, $classeL3Info, 5)['codes'];
        $questions = Question::voletEcue(true)->where('type_reponse', Question::TYPE_LIKERT)->get();
        foreach ($codes as $code) {
            $ans = $questions->mapWithKeys(fn (Question $q): array => [(string) $q->id => '3'])->all();
            $voteService->soumettreVote($code, EmargementJeton::VOLET_ECUE, $affCamara->id, $ans, [], 45);
        }

        $syn->update([
            'designation_evaluateur_id' => $designationValide->id,
            'evaluateur_pedagogique_nom' => 'Prof. KOUASSI Evaluateur Pédagogique',
            'encadre_forts' => 'Maîtrise technique et progression claire.',
            'encadre_ameliorer' => 'Ajouter davantage d’exemples de déploiement.',
            'encadre_remarques' => 'Cours apprécié par la promotion L3-INFO.',
            'code_ethique_cames_accepte' => true,
            'date_fiche_synthese' => '2026-12-15',
        ]);

        // Séparation des pouvoirs HTTP : rf.iter peut sauvegarder le brouillon mais PAS sceller ni remettre le PDF (403)
        $this->actingAs($rfIter)->put(route('admin.syntheses.save', [$campagne, $affCamara]), [
            'designation_evaluateur_id' => $designationValide->id,
            'evaluateur_pedagogique_nom' => 'Prof. KOUASSI Evaluateur Pédagogique',
            'encadre_forts' => 'Maîtrise technique et progression claire.',
            'encadre_ameliorer' => 'Ajouter davantage d’exemples de déploiement.',
            'encadre_remarques' => 'Cours apprécié par la promotion L3-INFO.',
            'date_fiche_synthese' => '2026-12-15',
            'code_ethique_cames_accepte' => '1',
        ])->assertRedirect(route('admin.syntheses.edit', [$campagne, $affCamara]));

        $this->actingAs($rfIter)->post(route('admin.syntheses.export-pdf', $syn->fresh()))->assertForbidden();
        $this->actingAs($rfIter)->post(route('admin.syntheses.remettre', $syn->fresh()))->assertForbidden();

        // direction.iter seul scelle le PDF SHA-256 et enregistre la remise en entretien
        /** @var CamesPdfGeneratorService $pdfService */
        $pdfService = app(CamesPdfGeneratorService::class);
        $result = $pdfService->generateAndSeal($syn->fresh(), $direction);

        $this->assertStringStartsWith('%PDF-', $result['binary']);
        $this->assertSame(64, strlen($result['sha256']));
        $this->assertSame(5, $result['n_retenu']);
        Storage::disk('local')->assertExists($result['path']);
        $this->assertSame(SyntheseCames::STATUT_VALIDEE, $syn->fresh()->statut);
        $this->assertSame($result['sha256'], $syn->fresh()->pdf_sha256);

        // Immutabilité SHA-256 : un second appel retourne exactement le PDF scellé sans rétrograder remise_entretien
        $syn->update(['statut' => SyntheseCames::STATUT_REMISE_ENTRETIEN, 'date_remise_entretien' => '2026-12-16']);
        $reexported = $pdfService->generateAndSeal($syn->fresh(), $direction);
        $this->assertSame($result['sha256'], $reexported['sha256']);
        $this->assertSame($result['binary'], $reexported['binary']);
        $this->assertSame(SyntheseCames::STATUT_REMISE_ENTRETIEN, $syn->fresh()->statut);

        // Téléchargement PDF scellé : 200 pour direction.iter, 403 pour rf.iter
        $this->actingAs($rfIter)->get(route('admin.syntheses.download-pdf', $syn->fresh()))->assertForbidden();
        $this->actingAs($direction)->get(route('admin.syntheses.download-pdf', $syn->fresh()))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Document-SHA256', $result['sha256']);

        // Vérificateur SHA-256 en 1 clic : intact = true, puis intact = false dès altération d'1 octet
        $this->actingAs($rfIter)->post(route('admin.syntheses.verify', $syn->fresh()))
            ->assertRedirect()
            ->assertSessionHas('integrity_check', fn (array $ic): bool => $ic['intact'] === true && $ic['enregistree'] === $result['sha256']);

        $tampered = $result['binary'].'X';
        Storage::disk('local')->put($result['path'], $tampered);

        $this->actingAs($direction)->post(route('admin.syntheses.verify', $syn->fresh()))
            ->assertRedirect()
            ->assertSessionHas('integrity_check', fn (array $ic): bool => $ic['intact'] === false && $ic['fichier_present'] === true);

        // N'GUESSAN (ENS-006) vs N'GUESSAN BI (ENS-016) : pas de faux positif de conflit d'intérêts
        $affNguessan = Affectation::whereHas('enseignant', fn ($q) => $q->where('matricule_interne', 'ENS-006'))->firstOrFail();
        $synNguessan = new SyntheseCames([
            'campagne_id' => $campagne->id,
            'affectation_id' => $affNguessan->id,
            'designation_evaluateur_id' => $designationValide->id,
            'evaluateur_pedagogique_nom' => "M. N'GUESSAN BI",
            'encadre_forts' => 'Bon',
            'encadre_ameliorer' => 'Plus d’exemples',
            'encadre_remarques' => 'RAS',
            'code_ethique_cames_accepte' => true,
            'date_fiche_synthese' => '2026-12-15',
        ]);
        $this->assertStringNotContainsString('Conflit d’intérêts', implode(' | ', $validator->verifier($synNguessan)));
    }
}
