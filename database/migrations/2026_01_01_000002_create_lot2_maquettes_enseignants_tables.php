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
        Schema::create('ues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('filiere_id')->constrained('filieres')->restrictOnDelete();
            $table->string('code', 10)->unique();
            $table->string('intitule', 180);
            $table->string('niveau', 4);
            $table->string('semestre', 4);
            $table->unsignedTinyInteger('credits_cect')->nullable();
            $table->timestamps();

            $table->index(['niveau', 'semestre', 'filiere_id'], 'ues_niveau_sem_fil_idx');
        });

        Schema::create('ecues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ue_id')->constrained('ues')->cascadeOnDelete();
            $table->string('code', 12)->unique();
            $table->string('intitule', 180);
            $table->unsignedSmallInteger('vh_cm')->default(0);
            $table->unsignedSmallInteger('vh_td')->default(0);
            $table->unsignedSmallInteger('vh_tp')->default(0);
            $table->unsignedTinyInteger('credits_cect')->nullable();
            $table->boolean('has_tp')->default(false);
            $table->string('source_donnee', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('enseignants', function (Blueprint $table): void {
            $table->id();
            $table->string('matricule_interne', 24)->unique();
            $table->string('civilite', 10)->default('M.');
            $table->string('nom', 100);
            $table->string('prenoms', 120)->nullable();
            $table->string('nom_affiche_edt', 160);
            $table->string('statut', 20)->index();
            $table->string('grade_cames', 40)->nullable();
            $table->string('cts_cames', 40)->nullable();
            $table->string('fonction_actuelle', 180)->nullable();
            $table->timestamps();
        });

        Schema::create('affectations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('annee_academique_id')->constrained('annees_academiques')->restrictOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('filiere_id')->constrained('filieres')->restrictOnDelete();
            $table->foreignId('ecue_id')->constrained('ecues')->restrictOnDelete();
            $table->foreignId('enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->foreignId('salle_id')->nullable()->constrained('salles')->nullOnDelete();
            $table->string('semestre', 4);
            $table->string('creneau_edt', 120)->nullable();
            $table->text('contexte_notes')->nullable();
            $table->timestamps();

            $table->unique(['annee_academique_id', 'classe_id', 'ecue_id', 'semestre'], 'affectations_unique_cours');
            $table->index(['filiere_id', 'semestre']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('filiere_id', 'users_filiere_fk')
                ->references('id')->on('filieres')->nullOnDelete();
            $table->foreign('enseignant_lie_id', 'users_enseignant_fk')
                ->references('id')->on('enseignants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropForeign('users_enseignant_fk');
                $table->dropForeign('users_filiere_fk');
            });
        }
        Schema::dropIfExists('affectations');
        Schema::dropIfExists('enseignants');
        Schema::dropIfExists('ecues');
        Schema::dropIfExists('ues');
    }
};
