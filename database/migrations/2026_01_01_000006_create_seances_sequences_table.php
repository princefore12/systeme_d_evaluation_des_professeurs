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
        Schema::create('seances_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('affectation_id')->constrained('affectations')->cascadeOnDelete();
            $table->date('date_seance');
            $table->string('heure_debut', 5);
            $table->string('heure_fin', 5);
            $table->string('plage_horaire', 40);
            $table->unsignedSmallInteger('duree_minutes');
            $table->string('intervenant_nom_complet', 150);
            $table->boolean('est_signee')->default(true);
            $table->text('contenu');
            $table->text('evenement_perturbateur')->nullable();
            $table->string('scan_seance_path', 255)->nullable();
            $table->foreignId('saisi_par_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['affectation_id', 'date_seance'], 'seances_sequences_aff_date_idx');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE seances_sequences ADD CONSTRAINT chk_seances_duree_minutes CHECK (duree_minutes >= 15 AND duree_minutes <= 720)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seances_sequences');
    }
};
