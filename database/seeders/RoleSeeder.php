<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Admin',
                'description' => 'Gestion complète du système de clinique'
            ],
            [
                'name' => 'Médecin',
                'description' => 'Gestion des consultations et dossiers médicaux'
            ],
            [
                'name' => 'Réceptionniste',
                'description' => 'Gestion des patients et rendez-vous'
            ],
            [
                'name' => 'Patient',
                'description' => 'Consultation des rendez-vous et notifications personnelles'
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role['name']],
                ['description' => $role['description']]
            );
        }
    }
}
