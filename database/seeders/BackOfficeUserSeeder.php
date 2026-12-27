<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Enseignant;
use App\Models\Filiere;
use App\Models\User;
use Illuminate\Database\Seeder;

class BackOfficeUserSeeder extends Seeder
{
    public function run(): void
    {
        $initialPassword = (string) config('auth.initial_admin_password');
        if (strlen($initialPassword) < 12) {
            throw new \RuntimeException(
                'UTT_INITIAL_ADMIN_PASSWORD doit être défini (>= 12 caractères) avant d’exécuter BackOfficeUserSeeder.'
            );
        }

        $filieres = Filiere::all()->keyBy('code');
        $ensDirecteur = Enseignant::where('matricule_interne', 'ENS-001')->first();

        $accounts = [
            [
                'username' => 'direction.iter',
                'email' => 'direction.iter@utt-loko.local',
                'nom_complet' => 'M. GNENESSIO ROBERT',
                'role' => User::ROLE_DIRECTION_ITER,
                'fonction_qualite' => 'Directeur du Département ITER',
                'filiere_id' => null,
                'enseignant_lie_id' => $ensDirecteur?->id,
            ],
            [
                'username' => 'admin.scolarite',
                'email' => 'scolarite.iter@utt-loko.local',
                'nom_complet' => 'Service Scolarité ITER',
                'role' => User::ROLE_ADMIN_SCOLARITE,
                'fonction_qualite' => 'Administrateur Scolarité',
                'filiere_id' => null,
                'enseignant_lie_id' => null,
            ],
            [
                'username' => 'resp.info',
                'email' => 'resp.info@utt-loko.local',
                'nom_complet' => 'Responsable Filière Informatique',
                'role' => User::ROLE_EVALUATEUR,
                'fonction_qualite' => 'Responsable de Filière Informatique (I)',
                'filiere_id' => $filieres->get('I')?->id,
                'enseignant_lie_id' => null,
            ],
            [
                'username' => 'resp.imt',
                'email' => 'resp.imt@utt-loko.local',
                'nom_complet' => 'Responsable Filière IMT',
                'role' => User::ROLE_EVALUATEUR,
                'fonction_qualite' => 'Responsable de Filière IMT',
                'filiere_id' => $filieres->get('IMT')?->id,
                'enseignant_lie_id' => null,
            ],
            [
                'username' => 'resp.eea',
                'email' => 'resp.eea@utt-loko.local',
                'nom_complet' => 'Responsable Filière EEA',
                'role' => User::ROLE_EVALUATEUR,
                'fonction_qualite' => 'Responsable de Filière EEA',
                'filiere_id' => $filieres->get('EEA')?->id,
                'enseignant_lie_id' => null,
            ],
            [
                'username' => 'ciaq.utt',
                'email' => 'ciaq@utt-loko.local',
                'nom_complet' => 'Cellule Interne d’Assurance Qualité (RIAQ)',
                'role' => User::ROLE_CIAQ,
                'fonction_qualite' => 'Responsable Interne d’Assurance Qualité (RIAQ)',
                'filiere_id' => null,
                'enseignant_lie_id' => null,
            ],
        ];

        foreach ($accounts as $data) {
            $user = User::firstOrCreate(
                ['username' => $data['username']],
                [
                    'email' => $data['email'],
                    'password' => $initialPassword,
                    'nom_complet' => $data['nom_complet'],
                    'role' => $data['role'],
                    'fonction_qualite' => $data['fonction_qualite'],
                    'filiere_id' => $data['filiere_id'],
                    'enseignant_lie_id' => $data['enseignant_lie_id'],
                    'is_actif' => true,
                ],
            );

            if ($data['role'] === User::ROLE_EVALUATEUR && $data['filiere_id'] !== null) {
                Filiere::where('id', $data['filiere_id'])->update(['responsable_user_id' => $user->id]);
            }
        }
    }
}
