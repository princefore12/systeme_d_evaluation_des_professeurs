<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departements', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('intitule', 150);
            $table->string('directeur_nom', 120);
            $table->string('directeur_titre', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('annees_academiques', function (Blueprint $table): void {
            $table->id();
            $table->string('libelle', 15)->unique();
            $table->date('date_debut');
            $table->date('date_fin');
            $table->boolean('is_courante')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 60)->unique();
            $table->string('email', 150)->nullable()->unique();
            $table->string('password');
            $table->string('nom_complet', 150);
            $table->string('role', 32)->index();
            $table->string('fonction_qualite', 150)->nullable();
            $table->unsignedBigInteger('filiere_id')->nullable()->index();
            $table->unsignedBigInteger('enseignant_lie_id')->nullable()->index();
            $table->boolean('is_actif')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('filieres', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('departement_id')->constrained('departements')->restrictOnDelete();
            $table->string('code', 12)->unique();
            $table->string('intitule', 150);
            $table->string('niveau_entree', 4);
            $table->foreignId('responsable_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('annee_academique_id')->constrained('annees_academiques')->restrictOnDelete();
            $table->foreignId('filiere_id')->constrained('filieres')->restrictOnDelete();
            $table->string('code', 20);
            $table->string('intitule', 150);
            $table->string('niveau', 4);
            $table->string('batiment_ou_zone', 120)->nullable();
            $table->timestamps();

            $table->unique(['annee_academique_id', 'code'], 'classes_annee_code_uq');
            $table->index(['niveau', 'filiere_id']);
        });

        Schema::create('salles', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('intitule', 120);
            $table->string('batiment_ou_zone', 120)->nullable();
            $table->unsignedSmallInteger('capacite')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salles');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('filieres');
        Schema::dropIfExists('users');
        Schema::dropIfExists('annees_academiques');
        Schema::dropIfExists('departements');
    }
};
