<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AnneeAcademique;
use App\Models\Departement;
use App\Models\Filiere;
use Illuminate\Database\Seeder;

class DepartementAnneeFiliereSeeder extends Seeder
{
    public function run(): void
    {
        $departements = [
            [
                'code' => 'ITER',
                'intitule' => 'Informatique, Télécommunications, Électronique et Réseaux',
                'directeur_nom' => 'M. GNENESSIO ROBERT',
                'directeur_titre' => 'Directeur du Département ITER — UTT-LOKO',
                'is_active' => true,
            ],
            [
                'code' => 'GMPE',
                'intitule' => 'Géologie, Mines, Pétrole et Environnement',
                'directeur_nom' => 'À renseigner',
                'directeur_titre' => 'Directeur du Département GMPE',
                'is_active' => false,
            ],
            [
                'code' => 'GCV',
                'intitule' => 'Génie Civil (Bâtiment et Travaux Publics)',
                'directeur_nom' => 'À renseigner',
                'directeur_titre' => 'Directeur du Département GCV',
                'is_active' => false,
            ],
            [
                'code' => 'IC-RH',
                'intitule' => 'Information, Communication et Ressources Humaines',
                'directeur_nom' => 'À renseigner',
                'directeur_titre' => 'Directeur du Département IC-RH',
                'is_active' => false,
            ],
            [
                'code' => 'SEG',
                'intitule' => 'Sciences Économiques et de Gestion',
                'directeur_nom' => 'À renseigner',
                'directeur_titre' => 'Directeur du Département SEG',
                'is_active' => false,
            ],
            [
                'code' => 'IAA',
                'intitule' => 'Industries Agroalimentaires',
                'directeur_nom' => 'À renseigner',
                'directeur_titre' => 'Directeur du Département IAA',
                'is_active' => false,
            ],
        ];

        foreach ($departements as $dept) {
            Departement::updateOrCreate(['code' => $dept['code']], $dept);
        }

        $iter = Departement::where('code', 'ITER')->firstOrFail();

        AnneeAcademique::updateOrCreate(
            ['libelle' => '2026-2027'],
            [
                'date_debut' => '2026-10-19',
                'date_fin' => '2027-07-31',
                'is_courante' => true,
            ],
        );

        $filieres = [
            [
                'code' => 'TC_L1',
                'intitule' => 'Tronc Commun Licence 1 (ITER)',
                'niveau_entree' => 'L1',
            ],
            [
                'code' => 'TC',
                'intitule' => 'Tronc Commun Transversal L2 / L3 (ITER)',
                'niveau_entree' => 'L2',
            ],
            [
                'code' => 'I',
                'intitule' => 'Informatique',
                'niveau_entree' => 'L2',
            ],
            [
                'code' => 'IMT',
                'intitule' => 'Informatique, Microélectronique et Télécommunications',
                'niveau_entree' => 'L2',
            ],
            [
                'code' => 'EEA',
                'intitule' => 'Électronique, Électrotechnique et Automatisme',
                'niveau_entree' => 'L2',
            ],
        ];

        foreach ($filieres as $fil) {
            Filiere::updateOrCreate(
                ['code' => $fil['code']],
                [
                    'departement_id' => $iter->id,
                    'intitule' => $fil['intitule'],
                    'niveau_entree' => $fil['niveau_entree'],
                ],
            );
        }
    }
}
