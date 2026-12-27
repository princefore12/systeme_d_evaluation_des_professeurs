<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\ScolariteImportService;
use Illuminate\Database\Seeder;
use RuntimeException;

class ReferentielIterCsvSeeder extends Seeder
{
    public function run(): void
    {
        $candidates = [
            base_path('documentation_projet'.DIRECTORY_SEPARATOR.'donnees_seeders_laravel'),
            base_path('donnees_seeders_laravel'),
            dirname(base_path()).DIRECTORY_SEPARATOR.'donnees_seeders_laravel',
        ];
        $csvDir = null;
        foreach ($candidates as $candidate) {
            if (is_dir($candidate)) {
                $csvDir = $candidate;
                break;
            }
        }
        if ($csvDir === null) {
            throw new RuntimeException('Répertoire CSV introuvable. Chemins vérifiés : '.implode(', ', $candidates));
        }

        /** @var ScolariteImportService $importer */
        $importer = app(ScolariteImportService::class);

        $imports = [
            ScolariteImportService::TYPE_CLASSES_SALLES => '4_classes_et_salles_iter.csv',
            ScolariteImportService::TYPE_ENSEIGNANTS => '1_enseignants_iter.csv',
            ScolariteImportService::TYPE_MAQUETTES => '2_maquettes_ues_ecues_iter.csv',
            ScolariteImportService::TYPE_AFFECTATIONS => '3_affectations_iter_2026_2027.csv',
        ];

        foreach ($imports as $type => $filename) {
            $path = $csvDir.DIRECTORY_SEPARATOR.$filename;
            if (! is_file($path)) {
                throw new RuntimeException("Fichier CSV manquant : {$path}");
            }

            $report = $importer->importFile($type, $path, 'csv', null, false);
            if ($report->hasErrors()) {
                throw new RuntimeException(
                    "Erreurs lors du seeding {$filename} : ".implode(' | ', $report->errors)
                );
            }
        }
    }
}
