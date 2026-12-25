<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'Admin'],
            ['description' => 'Administrateur du système']
        );

        User::updateOrCreate(
            ['email' => 'admin@medicare.com'],
            [
                'name' => 'Admin MediCare',
                'password' => 'Medicare@123',
                'role_id' => $role->id,
            ]
        );
    }
}
