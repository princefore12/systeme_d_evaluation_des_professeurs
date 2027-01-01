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

        $ensDirecteur = Enseignant::where('matricule_interne', 'ENS-001')->first();

        $direction = User::firstOrCreate(
            ['username' => 'direction.iter'],
            [
                'email' => 'direction.iter@utt-loko.local',
                'password' => $initialPassword,
                'nom_complet' => 'M. GNENESSIO ROBERT',
                'role' => User::ROLE_DIRECTION_ITER,
                'fonction_qualite' => 'Directeur du Département ITER',
                'filiere_id' => null,
                'enseignant_lie_id' => $ensDirecteur?->id,
                'is_actif' => true,
            ],
        );

        $rfUser = User::firstOrCreate(
            ['username' => 'rf.iter'],
            [
                'email' => 'rf.iter@utt-loko.local',
                'password' => $initialPassword,
                'nom_complet' => 'Responsable de Filière ITER',
                'role' => User::ROLE_EVALUATEUR,
                'fonction_qualite' => 'Responsable de Filière ITER (Tronc commun L1/L2 et filières I, IMT, EEA — L1 à L3)',
                'filiere_id' => null,
                'enseignant_lie_id' => null,
                'is_actif' => true,
            ],
        );

        Filiere::query()->update(['responsable_user_id' => $rfUser->id]);

        if (! app()->environment('production')) {
            // Suppression des anciens comptes résiduels hors production lorsqu'aucune désignation ne les référence
            User::whereNotIn('username', [$direction->username, $rfUser->username])
                ->whereDoesntHave('designations')
                ->delete();

            // Désactivation des éventuels comptes historiques liés à des lettres de désignation
            User::whereNotIn('username', [$direction->username, $rfUser->username])
                ->whereHas('designations')
                ->update(['is_actif' => false]);
        }
    }
}
