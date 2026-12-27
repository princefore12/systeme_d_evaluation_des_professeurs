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
        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('volet', 20)->index();
            $table->string('rubrique_cames', 80)->nullable();
            $table->text('libelle');
            $table->text('libelle_synthese_cames')->nullable();
            $table->string('type_reponse', 20);
            $table->boolean('inclure_fiche_synthese_cames')->default(false);
            $table->boolean('requiert_tp')->default(false);
            $table->unsignedSmallInteger('ordre_affichage');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Urne strictement anonyme (Loi ivoirienne n° 2013-450 — ARTCI) :
        // ZÉRO jeton_id, ZÉRO etudiant_id, ZÉRO IP, ZÉRO User-Agent, ZÉRO horodatage fin.
        Schema::create('soumissions_anonymes', function (Blueprint $table): void {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->string('type_volet', 16);
            $table->foreignId('affectation_id')->nullable()->constrained('affectations')->nullOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('filiere_id')->constrained('filieres')->restrictOnDelete();
            $table->date('submitted_date');
            $table->boolean('suspect_uniforme')->default(false);

            $table->index(['campagne_id', 'affectation_id', 'type_volet'], 'soumissions_camp_aff_volet_idx');
            $table->index(['campagne_id', 'filiere_id', 'type_volet'], 'soumissions_camp_fil_volet_idx');
        });

        Schema::create('reponses_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('soumission_id')->constrained('soumissions_anonymes')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->unsignedTinyInteger('valeur_numerique')->nullable();
            $table->text('valeur_texte')->nullable();
            $table->boolean('masquer_impression')->default(false);

            $table->unique(['soumission_id', 'question_id'], 'reponses_soumission_question_uq');
            $table->index(['question_id', 'valeur_numerique'], 'reponses_question_val_idx');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE reponses_details ADD CONSTRAINT chk_reponses_echelle CHECK (valeur_numerique IS NULL OR valeur_numerique BETWEEN 1 AND 4)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reponses_details');
        Schema::dropIfExists('soumissions_anonymes');
        Schema::dropIfExists('questions');
    }
};
