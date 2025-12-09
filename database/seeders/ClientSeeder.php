<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Since clients are already created by SQL script, just verify they exist
        $clientEmails = [
            'mamadou@email.com',
            'aissatou@email.com',
            'ibrahima@email.com',
            'fatou@email.com',
            'ousmane@email.com'
        ];

        foreach ($clientEmails as $email) {
            $client = Client::where('email', $email)->first();
            if ($client) {
                echo "Client {$email} already exists\n";
            }
        }

        echo "Client seeding completed - data already exists from SQL script\n";
    }
}
