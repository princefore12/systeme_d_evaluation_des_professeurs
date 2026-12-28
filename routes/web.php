<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CampagneController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DesignationEvaluateurController;
use App\Http\Controllers\Admin\FicheSequenceController;
use App\Http\Controllers\Admin\PlanActionPdcaController;
use App\Http\Controllers\Admin\ReferentielController;
use App\Http\Controllers\Admin\ResultatsController;
use App\Http\Controllers\Admin\ScolariteImportController;
use App\Http\Controllers\Admin\SyntheseCamesController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TokenVoteController;
use Illuminate\Support\Facades\Route;

// Page d'accueil institutionnelle -> redirige vers /evaluer
Route::get('/', fn () => redirect()->route('evaluer.index'))->name('home');

// ---------------------------------------------------------------------------
// ESPACE RÉPONDANT 100 % ANONYME (Jetons jetables — zéro IP, zéro audit_logs)
// ---------------------------------------------------------------------------
Route::prefix('evaluer')
    ->name('evaluer.')
    ->middleware(['strip.student.ip'])
    ->group(function (): void {
        Route::get('/', [TokenVoteController::class, 'index'])->name('index');
        Route::post('/verifier', [TokenVoteController::class, 'verifier'])
            ->middleware('throttle:evaluer-verify')
            ->name('verifier');
        Route::get('/tableau', [TokenVoteController::class, 'tableau'])->name('tableau');
        Route::post('/quitter', [TokenVoteController::class, 'quitter'])->name('quitter');
        Route::get('/ecue/{affectation}', [TokenVoteController::class, 'showEcueForm'])->name('ecue.form');
        Route::post('/ecue/{affectation}', [TokenVoteController::class, 'submitEcue'])->name('ecue.submit');
        Route::get('/semestriel', [TokenVoteController::class, 'showSemestrielForm'])->name('semestriel.form');
        Route::post('/semestriel', [TokenVoteController::class, 'submitSemestriel'])->name('semestriel.submit');
        Route::get('/merci', [TokenVoteController::class, 'merci'])->name('merci');
        Route::get('/charte-artci', [TokenVoteController::class, 'charte'])->name('charte');
    });

// ---------------------------------------------------------------------------
// AUTHENTIFICATION BACK-OFFICE (ZÉRO route /teacher/* ni /enseignant/* — Q19)
// ---------------------------------------------------------------------------
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------------------------------------------------------------------------
// ESPACE BACK-OFFICE RBAC (4 rôles uniquement)
// ---------------------------------------------------------------------------
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth'])
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('role:admin_scolarite,direction_iter,evaluateur_responsable,ciaq')
            ->name('dashboard');

        // Référentiel & Imports CSV/XLSX (Q8) — admin_scolarite & direction_iter
        Route::middleware('role:admin_scolarite,direction_iter')->group(function (): void {
            Route::get('/referentiel', [ReferentielController::class, 'index'])->name('referentiel.index');
            Route::post('/referentiel/salles', [ReferentielController::class, 'storeSalle'])->name('referentiel.salles.store');
            Route::post('/referentiel/enseignants', [ReferentielController::class, 'storeEnseignant'])->name('referentiel.enseignants.store');
            Route::patch('/referentiel/affectations/{affectation}', [ReferentielController::class, 'updateAffectation'])->name('referentiel.affectations.update');

            Route::get('/imports', [ScolariteImportController::class, 'index'])->name('imports.index');
            Route::post('/imports/{type}', [ScolariteImportController::class, 'store'])->name('imports.store');
            Route::get('/imports/{type}/modele', [ScolariteImportController::class, 'template'])->name('imports.template');
// Salles
Route::put('/referentiel/salles/{salle}', [ReferentielController::class, 'updateSalle'])
    ->name('referentiel.salles.update');

Route::delete('/referentiel/salles/{salle}', [ReferentielController::class, 'destroySalle'])
    ->name('referentiel.salles.destroy');

// Enseignants
Route::put('/referentiel/enseignants/{enseignant}', [ReferentielController::class, 'updateEnseignant'])
    ->name('referentiel.enseignants.update');

Route::delete('/referentiel/enseignants/{enseignant}', [ReferentielController::class, 'destroyEnseignant'])
    ->name('referentiel.enseignants.destroy');

// UE
Route::post('/referentiel/ues', [ReferentielController::class, 'storeUe'])
    ->name('referentiel.ues.store');

Route::put('/referentiel/ues/{ue}', [ReferentielController::class, 'updateUe'])
    ->name('referentiel.ues.update');

Route::delete('/referentiel/ues/{ue}', [ReferentielController::class, 'destroyUe'])
    ->name('referentiel.ues.destroy');

// ECUE
Route::post('/referentiel/ecues', [ReferentielController::class, 'storeEcue'])
    ->name('referentiel.ecues.store');

Route::put('/referentiel/ecues/{ecue}', [ReferentielController::class, 'updateEcue'])
    ->name('referentiel.ecues.update');

Route::delete('/referentiel/ecues/{ecue}', [ReferentielController::class, 'destroyEcue'])
    ->name('referentiel.ecues.destroy');

// Affectations
Route::post('/referentiel/affectations', [ReferentielController::class, 'storeAffectation'])
    ->name('referentiel.affectations.store');

Route::delete('/referentiel/affectations/{affectation}', [ReferentielController::class, 'destroyAffectation'])
    ->name('referentiel.affectations.destroy');
        });

        // Journal d'audit technique (Art. 41 Loi 2013-450) — admin_scolarite & direction_iter
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('role:admin_scolarite,direction_iter')
            ->name('audit.index');

        // Campagnes (Q4 / Q27) — direction_iter pour écriture, lecture/coupons partagés selon rôle
        Route::get('/campagnes', [CampagneController::class, 'index'])
            ->middleware('role:admin_scolarite,direction_iter,evaluateur_responsable,ciaq')
            ->name('campagnes.index');
        Route::get('/campagnes/{campagne}', [CampagneController::class, 'show'])
            ->middleware('role:admin_scolarite,direction_iter,evaluateur_responsable,ciaq')
            ->name('campagnes.show');

        Route::middleware('role:direction_iter')->group(function (): void {
            Route::get('/campagnes/nouvelle/creer', [CampagneController::class, 'create'])->name('campagnes.create');
            Route::post('/campagnes', [CampagneController::class, 'store'])->name('campagnes.store');
            Route::post('/campagnes/{campagne}/ouvrir', [CampagneController::class, 'ouvrir'])->name('campagnes.ouvrir');
            Route::post('/campagnes/{campagne}/cloturer', [CampagneController::class, 'cloturer'])->name('campagnes.cloturer');
            Route::post('/campagnes/{campagne}/affectations/{affectation}/contexte', [CampagneController::class, 'updateContexte'])->name('campagnes.contexte');
        });

        // Génération des coupons PDF/QR jetables — admin_scolarite & direction_iter
        Route::post('/campagnes/{campagne}/classes/{classe}/coupons', [CampagneController::class, 'genererCoupons'])
            ->middleware('role:admin_scolarite,direction_iter')
            ->name('campagnes.coupons');

        // Fiches de séquence (contrôle administratif M. CAMARA — zéro login enseignant)
        Route::middleware('role:admin_scolarite,direction_iter,evaluateur_responsable')->group(function (): void {
            Route::get('/fiches-sequences', [FicheSequenceController::class, 'index'])->name('fiches-sequences.index');
            Route::get('/fiches-sequences/{affectation}', [FicheSequenceController::class, 'edit'])->name('fiches-sequences.edit');
            Route::put('/fiches-sequences/{affectation}', [FicheSequenceController::class, 'update'])->name('fiches-sequences.update');
        });

        // Résultats croisés, Volet B & Exports CIAQ/Excel — INTERDIT à admin_scolarite (403)
        Route::middleware('role:direction_iter,evaluateur_responsable,ciaq')->group(function (): void {
            Route::get('/resultats/{campagne}', [ResultatsController::class, 'index'])->name('resultats.index');
            Route::get('/resultats/{campagne}/affectations/{affectation}', [ResultatsController::class, 'showAffectation'])->name('resultats.affectation');
            Route::get('/resultats/{campagne}/volet-semestriel', [ResultatsController::class, 'showSemestriel'])->name('resultats.semestriel');
            Route::get('/resultats/{campagne}/export-ciaq-pdf', [ResultatsController::class, 'exportCiaqPdf'])->name('resultats.export-ciaq');
            Route::get('/resultats/{campagne}/export-excel', [ResultatsController::class, 'exportExcel'])->name('resultats.export-excel');

            Route::get('/pdca', [PlanActionPdcaController::class, 'index'])->name('pdca.index');
        });

        // Masquage impression verbatim hors charte — direction_iter & evaluateur_responsable
        Route::post('/reponses/{reponseDetail}/masquer-impression', [ResultatsController::class, 'toggleMasquerImpression'])
            ->middleware('role:direction_iter,evaluateur_responsable')
            ->name('reponses.masquer');

        // Création / suivi PDCA (C.1.4.6.5) — direction_iter & ciaq
        Route::middleware('role:direction_iter,ciaq')->group(function (): void {
            Route::post('/pdca', [PlanActionPdcaController::class, 'store'])->name('pdca.store');
            Route::patch('/pdca/{planActionPdca}', [PlanActionPdcaController::class, 'update'])->name('pdca.update');
        });

        // Désignations CAMES (Note 139.2025) — direction_iter uniquement
        Route::middleware('role:direction_iter')->group(function (): void {
            Route::get('/designations', [DesignationEvaluateurController::class, 'index'])->name('designations.index');
            Route::post('/designations', [DesignationEvaluateurController::class, 'store'])->name('designations.store');
        });

        // Synthèses CAMES (interdit à admin_scolarite et ciaq)
        Route::middleware('role:direction_iter,evaluateur_responsable')->group(function (): void {
            Route::get('/syntheses-cames', [SyntheseCamesController::class, 'index'])->name('syntheses.index');
            Route::get('/syntheses-cames/{campagne}/{affectation}', [SyntheseCamesController::class, 'edit'])->name('syntheses.edit');
            Route::put('/syntheses-cames/{campagne}/{affectation}', [SyntheseCamesController::class, 'save'])->name('syntheses.save');
        });

        // Export PDF CAMES & Remise en entretien humain (Q18) — direction_iter uniquement
        Route::middleware('role:direction_iter')->group(function (): void {
            Route::post('/syntheses-cames/{synthese}/export-pdf', [SyntheseCamesController::class, 'exportPdf'])->name('syntheses.export-pdf');
            Route::post('/syntheses-cames/{synthese}/remettre-entretien', [SyntheseCamesController::class, 'marquerRemiseEntretien'])->name('syntheses.remettre');
        });
    });
