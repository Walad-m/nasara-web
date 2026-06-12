<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $demoUsers = [
            [
                'name' => 'Patient Demo',
                'email' => 'patient.demo@nasara.test',
                'role' => 'patient',
                'approved' => true,
            ],
            [
                'name' => 'Provider Demo',
                'email' => 'provider.demo@nasara.test',
                'role' => 'provider',
                'approved' => true,
            ],
            [
                'name' => 'Rider Demo',
                'email' => 'rider.demo@nasara.test',
                'role' => 'rider',
                'approved' => true,
            ],
            [
                'name' => 'Admin Demo',
                'email' => 'admin.demo@nasara.test',
                'role' => 'admin',
                'approved' => true,
            ],
        ];

        foreach ($demoUsers as $demoUser) {
            User::updateOrCreate(
                ['email' => $demoUser['email']],
                [
                    'name' => $demoUser['name'],
                    'role' => $demoUser['role'],
                    'email_verified_at' => now(),
                    'stakeholder_approved_at' => $demoUser['approved'] ? now() : null,
                    'password' => Hash::make('password'),
                ],
            );
        }
    }
}
