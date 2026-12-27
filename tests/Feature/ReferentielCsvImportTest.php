<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\Classe;
use App\Models\Ecue;
use App\Models\Enseignant;
use App\Models\Salle;
use App\Models\Ue;
use App\Services\ScolariteImportService;
use Database\Seeders\DepartementAnneeFiliereSeeder;
use Database\Seeders\ReferentielIterCsvSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReferentielCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_all_four_real_2026_2027_csv_files_with_exact_counts_and_is_idempotent(): void
    {
        $this->seed(DepartementAnneeFiliereSeeder::class);
        $this->seed(ReferentielIterCsvSeeder::class);

        $this->assertFalse(Schema::hasTable('etudiants'), 'Aucune table etudiants ne doit exister.');
        $this->assertSame(9, Classe::count());
        $this->assertSame(19, Salle::count());
        $this->assertSame(22, Enseignant::count());
        $this->assertSame(18, Enseignant::whereNull('prenoms')->count());
        $this->assertSame(38, Ue::count());
        $this->assertSame(63, Ecue::count());
        $this->assertSame(29, Ecue::where('has_tp', true)->count());
        $this->assertSame(108, Affectation::count());

        // STPR511 (en entreprise) conserve has_tp = false malgré vh_tp = 30
        $stpr = Ecue::where('code', 'STPR511')->firstOrFail();
        $this->assertFalse($stpr->has_tp);

        // STIM511 (ligne 91 CSV) est importé avec enseignant_id NULL
        $stim = Affectation::whereHas('ecue', fn ($q) => $q->where('code', 'STIM511'))->firstOrFail();
        $this->assertNull($stim->enseignant_id);
        $this->assertSame('SALLE B13', $stim->salle?->code);

        // Idempotence : rejouer le seeder ne crée aucun doublon
        $this->seed(ReferentielIterCsvSeeder::class);
        $this->assertSame(22, Enseignant::count());
        $this->assertSame(63, Ecue::count());
        $this->assertSame(108, Affectation::count());
    }

    public function test_xlsx_template_generation_and_roundtrip_import(): void
    {
        $this->seed(DepartementAnneeFiliereSeeder::class);

        $importer = app(ScolariteImportService::class);
        $tmpPath = tempnam(sys_get_temp_dir(), 'utt_xlsx_').'.xlsx';

        try {
            $importer->generateTemplateXlsx(ScolariteImportService::TYPE_ENSEIGNANTS, $tmpPath);
            $this->assertFileExists($tmpPath);

            $report = $importer->importFile(ScolariteImportService::TYPE_ENSEIGNANTS, $tmpPath, 'xlsx', null, false);
            $this->assertFalse($report->hasErrors());
            $this->assertSame(1, $report->created);
            $this->assertDatabaseHas('enseignants', ['matricule_interne' => 'ENS-EXEMPLE']);
        } finally {
            @unlink($tmpPath);
        }
    }
}
