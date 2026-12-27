<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designations_evaluateurs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('departement_id')->constrained('departements')->restrictOnDelete();
            $table->foreignId('annee_academique_id')->constrained('annees_academiques')->restrictOnDelete();
            $table->string('reference_lettre', 80);
            $table->date('date_signature_lettre');
            $table->string('autorite_signataire', 150);
            $table->string('fichier_lettre_path', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'annee_academique_id'], 'designations_user_annee_idx');
        });

        // Contrôle administratif des fiches de séquence déposées (cadrage M. CAMARA, zéro login enseignant)
        Schema::create('fiches_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('affectation_id')->unique()->constrained('affectations')->cascadeOnDelete();
            $table->string('statut_depot', 24)->default('non_deposee')->index();
            $table->date('date_depot')->nullable();
            $table->string('qualite_remplissage', 20)->nullable();
            $table->unsignedSmallInteger('vh_prevu_total')->default(0);
            $table->unsignedSmallInteger('vh_realise_total')->default(0);
            $table->string('couverture_notions', 20)->nullable();
            $table->string('scan_fiche_path', 255)->nullable();
            $table->text('observations_direction')->nullable();
            $table->foreignId('controle_par_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date_controle')->nullable();
            $table->timestamps();
        });

        Schema::create('syntheses_cames', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campagne_id')->constrained('campagnes')->restrictOnDelete();
            $table->foreignId('affectation_id')->constrained('affectations')->restrictOnDelete();
            $table->foreignId('designation_evaluateur_id')->constrained('designations_evaluateurs')->restrictOnDelete();
            $table->string('evaluateur_pedagogique_nom', 150);
            $table->unsignedSmallInteger('effectif_echantillon_retenu')->default(0);
            $table->string('graine_echantillonnage', 64)->nullable();
            $table->text('encadre_forts');
            $table->text('encadre_ameliorer');
            $table->text('encadre_remarques');
            $table->boolean('code_ethique_cames_accepte')->default(false);
            $table->date('date_fiche_synthese');
            $table->string('statut', 24)->default('brouillon')->index();
            $table->string('pdf_path', 255)->nullable();
            $table->char('pdf_sha256', 64)->nullable();
            $table->date('date_remise_entretien')->nullable();
            $table->timestamps();

            $table->unique(['campagne_id', 'affectation_id'], 'syntheses_campagne_affectation_uq');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE syntheses_cames ADD CONSTRAINT chk_syntheses_echantillon CHECK (effectif_echantillon_retenu <= 50)'
            );
        }

        // Preuve DGQE C.1.4.6.5 — suivi interne Direction ITER / CIAQ
        Schema::create('plans_actions_pdca', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campagne_id')->constrained('campagnes')->restrictOnDelete();
            $table->foreignId('filiere_id')->nullable()->constrained('filieres')->nullOnDelete();
            $table->foreignId('affectation_id')->nullable()->constrained('affectations')->nullOnDelete();
            $table->foreignId('salle_id')->nullable()->constrained('salles')->nullOnDelete();
            $table->string('axe_concerne', 24);
            $table->text('constat');
            $table->text('action_decidee');
            $table->foreignId('responsable_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('echeance')->nullable();
            $table->string('statut', 20)->default('planifie')->index();
            $table->timestamps();
        });

        // Journal d'audit back-office uniquement (Art. 41 Loi n° 2013-450) — jamais alimenté par /evaluer/*
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('cible_type', 80)->nullable();
            $table->unsignedBigInteger('cible_id')->nullable();
            $table->json('details_json')->nullable();
            $table->string('ip_admin', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['action', 'created_at'], 'audit_logs_action_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('plans_actions_pdca');
        Schema::dropIfExists('syntheses_cames');
        Schema::dropIfExists('fiches_sequences');
        Schema::dropIfExists('designations_evaluateurs');
    }
};
