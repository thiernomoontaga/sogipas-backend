<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Since tables are created with SQL script, just ensure users exist
        // Use raw SQL to avoid casting issues with PostgreSQL
        $users = [
            [
                'name' => 'Admin Principal',
                'email' => 'admin@sogipas.com',
                'password' => Hash::make('admin123'),
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Moussa Diop',
                'email' => 'gestionnaire@sogipas.com',
                'password' => Hash::make('gestionnaire123'),
                'role' => User::ROLE_GESTIONNAIRE,
            ],
            [
                'name' => 'Marie Diop',
                'email' => 'marie@sogipas.com',
                'password' => Hash::make('caissiere123'),
                'role' => User::ROLE_CAISSIERE,
            ],
        ];

        foreach ($users as $userData) {
            // Check if user exists first
            $existingUser = User::where('email', $userData['email'])->first();

            if (!$existingUser) {
                // Create user without the actif field to avoid casting issues
                User::create($userData);
            }
        }
    }
}
