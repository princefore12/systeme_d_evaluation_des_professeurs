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
        Schema::create('campagnes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('annee_academique_id')->constrained('annees_academiques')->restrictOnDelete();
            $table->foreignId('departement_id')->constrained('departements')->restrictOnDelete();
            $table->string('titre', 180);
            $table->string('semestre', 4);
            $table->string('cible_enseignants', 30)->default('permanents_uniquement');
            $table->boolean('inclure_volet_semestriel')->default(true);
            $table->string('statut', 20)->default('brouillon')->index();
            $table->dateTime('date_ouverture')->nullable();
            $table->dateTime('date_cloture')->nullable();
            $table->unsignedTinyInteger('seuil_k_anonymat')->default(5);
            $table->unsignedTinyInteger('seuil_alerte_participation_pct')->default(35);
            $table->unsignedTinyInteger('plafond_echantillon_cames')->default(50);
            $table->timestamps();
        });

        Schema::create('campagne_classes', function (Blueprint $table): void {
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->unsignedInteger('effectif_attendu');

            $table->primary(['campagne_id', 'classe_id']);
        });

        Schema::create('campagne_affectations', function (Blueprint $table): void {
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->foreignId('affectation_id')->constrained('affectations')->cascadeOnDelete();

            $table->primary(['campagne_id', 'affectation_id']);
        });

        Schema::create('jetons_evaluation', function (Blueprint $table): void {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->string('lot_reference', 40)->nullable();
            $table->boolean('is_epuise')->default(false);
            $table->date('epuise_date')->nullable();
            $table->date('created_date');

            $table->index(['campagne_id', 'classe_id', 'is_epuise'], 'jetons_camp_classe_epuise_idx');
        });

        Schema::create('emargements_jeton', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jeton_id')->constrained('jetons_evaluation')->cascadeOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->string('type_volet', 16);
            $table->foreignId('affectation_id')->nullable()->constrained('affectations')->nullOnDelete();
            $table->date('emarge_date');

            $table->index(['campagne_id', 'type_volet', 'affectation_id'], 'emargements_camp_volet_aff_idx');
        });

        // Contrainte d'unicité NULL-safe pour empêcher le double vote sur le Volet B (affectation_id IS NULL)
        if (DB::getDriverName() === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX emargements_jeton_volet_uq ON emargements_jeton (jeton_id, type_volet, COALESCE(affectation_id, 0))'
            );
        } else {
            DB::statement(
                'ALTER TABLE emargements_jeton ADD COLUMN affectation_norm BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(affectation_id, 0)) VIRTUAL'
            );
            DB::statement(
                'CREATE UNIQUE INDEX emargements_jeton_volet_uq ON emargements_jeton (jeton_id, type_volet, affectation_norm)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('emargements_jeton');
        Schema::dropIfExists('jetons_evaluation');
        Schema::dropIfExists('campagne_affectations');
        Schema::dropIfExists('campagne_classes');
        Schema::dropIfExists('campagnes');
    }
};
