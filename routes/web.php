<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AttachmentController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CampagneController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DesignationEvaluateurController;
use App\Http\Controllers\Admin\FicheSequenceController;
use App\Http\Controllers\Admin\PlanActionPdcaController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReferentielController;
use App\Http\Controllers\Admin\ResultatsController;
use App\Http\Controllers\Admin\ScolariteImportController;
use App\Http\Controllers\Admin\SyntheseCamesController;
use App\Http\Controllers\Admin\UserManagementController;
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
// ESPACE BACK-OFFICE RBAC (2 rôles : direction_iter & evaluateur_responsable)
// ---------------------------------------------------------------------------
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth'])
    ->group(function (): void {
        // M2-1 : PROFIL PERSONNEL
        // Accessible aux deux rôles ITER.
        Route::middleware('role:direction_iter,evaluateur_responsable')->group(function (): void {
            Route::get('/profil', [ProfileController::class, 'edit'])
                ->name('profil.edit');

            Route::put('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])
                ->name('profil.password');
        });

        // M2-1 : GESTION DES COMPTES
        // Réservée exclusivement au Directeur ITER.
        Route::middleware('role:direction_iter')->group(function (): void {
            Route::get('/utilisateurs', [UserManagementController::class, 'index'])
                ->name('users.index');

            Route::post('/utilisateurs', [UserManagementController::class, 'store'])
                ->name('users.store');

            Route::patch('/utilisateurs/{user}', [UserManagementController::class, 'update'])
                ->name('users.update');

            Route::post('/utilisateurs/{user}/toggle-actif', [UserManagementController::class, 'toggle'])
                ->name('users.toggle');

            Route::post('/utilisateurs/{user}/reset-password', [UserManagementController::class, 'resetPassword'])
                ->name('users.reset-password');
        });

        // ESPACE OPÉRATIONNEL PARTAGÉ : DIRECTEUR ET RESPONSABLE ITER.
        Route::middleware('role:direction_iter,evaluateur_responsable')->group(function (): void {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
            // Référentiel & Imports CSV/XLSX
            Route::get('/referentiel', [ReferentielController::class, 'index'])->name('referentiel.index');
            Route::post('/referentiel/salles', [ReferentielController::class, 'storeSalle'])->name('referentiel.salles.store');
            Route::post('/referentiel/enseignants', [ReferentielController::class, 'storeEnseignant'])->name('referentiel.enseignants.store');
            Route::post('/referentiel/classes', [ReferentielController::class, 'storeClasse'])->name('referentiel.classes.store');
            Route::post('/referentiel/ues', [ReferentielController::class, 'storeUe'])->name('referentiel.ues.store');
            Route::post('/referentiel/ecues', [ReferentielController::class, 'storeEcue'])->name('referentiel.ecues.store');
            Route::post('/referentiel/affectations', [ReferentielController::class, 'storeAffectation'])->name('referentiel.affectations.store');
            Route::patch('/referentiel/affectations/{affectation}', [ReferentielController::class, 'updateAffectation'])->name('referentiel.affectations.update');

            Route::get('/imports', [ScolariteImportController::class, 'index'])->name('imports.index');
            Route::post('/imports/{type}', [ScolariteImportController::class, 'store'])->name('imports.store');
            Route::get('/imports/{type}/modele', [ScolariteImportController::class, 'template'])->name('imports.template');

            // Campagnes & Coupons PDF/QR jetables (route /nouvelle/creer placée avant /{campagne})
            Route::get('/campagnes', [CampagneController::class, 'index'])->name('campagnes.index');
            Route::get('/campagnes/nouvelle/creer', [CampagneController::class, 'create'])->name('campagnes.create');
            Route::post('/campagnes', [CampagneController::class, 'store'])->name('campagnes.store');
            Route::get('/campagnes/{campagne}', [CampagneController::class, 'show'])->name('campagnes.show');
            Route::post('/campagnes/{campagne}/ouvrir', [CampagneController::class, 'ouvrir'])->name('campagnes.ouvrir');
            Route::post('/campagnes/{campagne}/cloturer', [CampagneController::class, 'cloturer'])->name('campagnes.cloturer');
            Route::patch('/campagnes/{campagne}/date-fin', [CampagneController::class, 'updateDateFin'])->name('campagnes.date-fin');
            Route::post('/campagnes/{campagne}/affectations/{affectation}/contexte', [CampagneController::class, 'updateContexte'])->name('campagnes.contexte');
            Route::post('/campagnes/{campagne}/classes/{classe}/coupons', [CampagneController::class, 'genererCoupons'])->name('campagnes.coupons');

            // Fiches de séquence UTT-LOKO (séance par séance + PDF officiel — zéro login enseignant)
            Route::get('/fiches-sequences', [FicheSequenceController::class, 'index'])->name('fiches-sequences.index');
            Route::get('/fiches-sequences/seances/{seance}/pdf', [FicheSequenceController::class, 'exportSeancePdf'])
                ->whereNumber('seance')
                ->name('fiches-sequences.seances.pdf');
            Route::get('/fiches-sequences/seances/{seance}/scan', [AttachmentController::class, 'downloadSeanceScan'])
                ->whereNumber('seance')
                ->name('fiches-sequences.seances.scan');
            Route::get('/fiches-sequences/{ficheSequence}/scan', [AttachmentController::class, 'downloadFicheScan'])
                ->whereNumber('ficheSequence')
                ->name('fiches-sequences.scan');
            Route::get('/fiches-sequences/{affectation}/modele-pdf', [FicheSequenceController::class, 'exportModelePdf'])
                ->whereNumber('affectation')
                ->name('fiches-sequences.pdf-vierge');
            Route::post('/fiches-sequences/{affectation}/seances', [FicheSequenceController::class, 'storeSeance'])
                ->whereNumber('affectation')
                ->name('fiches-sequences.seances.store');
            Route::put('/fiches-sequences/{affectation}/seances/{seance}', [FicheSequenceController::class, 'updateSeance'])
                ->whereNumber(['affectation', 'seance'])
                ->name('fiches-sequences.seances.update');
            Route::delete('/fiches-sequences/{affectation}/seances/{seance}', [FicheSequenceController::class, 'destroySeance'])
                ->whereNumber(['affectation', 'seance'])
                ->name('fiches-sequences.seances.destroy');
            Route::get('/fiches-sequences/{affectation}', [FicheSequenceController::class, 'edit'])
                ->whereNumber('affectation')
                ->name('fiches-sequences.edit');
            Route::put('/fiches-sequences/{affectation}', [FicheSequenceController::class, 'update'])
                ->whereNumber('affectation')
                ->name('fiches-sequences.update');

            // Téléchargement privé d'une lettre de désignation (directeur ou titulaire de la lettre)
            Route::get('/designations/{designation}/lettre', [AttachmentController::class, 'downloadDesignationLettre'])->name('designations.lettre');

            // Résultats croisés, Volet B, masquage verbatim & Exports CIAQ/Excel
            Route::get('/resultats/{campagne}', [ResultatsController::class, 'index'])->name('resultats.index');
            Route::get('/resultats/{campagne}/affectations/{affectation}', [ResultatsController::class, 'showAffectation'])->name('resultats.affectation');
            Route::get('/resultats/{campagne}/volet-semestriel', [ResultatsController::class, 'showSemestriel'])->name('resultats.semestriel');
            Route::get('/resultats/{campagne}/export-ciaq-pdf', [ResultatsController::class, 'exportCiaqPdf'])->name('resultats.export-ciaq');
            Route::get('/resultats/{campagne}/export-excel', [ResultatsController::class, 'exportExcel'])->name('resultats.export-excel');
            Route::post('/reponses/{reponseDetail}/masquer-impression', [ResultatsController::class, 'toggleMasquerImpression'])->name('reponses.masquer');

            // Plans d'action PDCA (C.1.4.6.5)
            Route::get('/pdca', [PlanActionPdcaController::class, 'index'])->name('pdca.index');
            Route::post('/pdca', [PlanActionPdcaController::class, 'store'])->name('pdca.store');
            Route::patch('/pdca/{planActionPdca}', [PlanActionPdcaController::class, 'update'])->name('pdca.update');
            Route::delete('/pdca/{planActionPdca}', [PlanActionPdcaController::class, 'destroy'])->name('pdca.destroy');

            // Brouillons de Synthèses CAMES & vérification d'intégrité SHA-256
            Route::get('/syntheses-cames', [SyntheseCamesController::class, 'index'])->name('syntheses.index');
            Route::post('/syntheses-cames/{synthese}/verifier-integrite', [SyntheseCamesController::class, 'verifierIntegrite'])
                ->whereNumber('synthese')
                ->name('syntheses.verify');
            Route::get('/syntheses-cames/{campagne}/{affectation}', [SyntheseCamesController::class, 'edit'])
                ->whereNumber(['campagne', 'affectation'])
                ->name('syntheses.edit');
            Route::put('/syntheses-cames/{campagne}/{affectation}', [SyntheseCamesController::class, 'save'])
                ->whereNumber(['campagne', 'affectation'])
                ->name('syntheses.save');
        });

        // Prérogatives officielles réservées exclusivement au Directeur ITER
        Route::middleware('role:direction_iter')->group(function (): void {
            // Journal d'audit technique (Art. 41 Loi 2013-450)
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
            Route::get('/audit-logs/export-csv', [AuditLogController::class, 'exportCsv'])->name('audit.export-csv');

            // Désignations CAMES (Note 139.2025)
            Route::get('/designations', [DesignationEvaluateurController::class, 'index'])->name('designations.index');
            Route::post('/designations', [DesignationEvaluateurController::class, 'store'])->name('designations.store');

            // Scellement PDF CAMES (SHA-256), téléchargement & Remise en entretien humain
            Route::get('/syntheses-cames/{synthese}/pdf', [SyntheseCamesController::class, 'downloadPdf'])
                ->whereNumber('synthese')
                ->name('syntheses.download-pdf');
            Route::post('/syntheses-cames/{synthese}/export-pdf', [SyntheseCamesController::class, 'exportPdf'])
                ->whereNumber('synthese')
                ->name('syntheses.export-pdf');
            Route::post('/syntheses-cames/{synthese}/remettre-entretien', [SyntheseCamesController::class, 'marquerRemiseEntretien'])
                ->whereNumber('synthese')
                ->name('syntheses.remettre');
        });
    });
