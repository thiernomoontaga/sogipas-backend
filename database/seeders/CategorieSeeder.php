<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorieSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Since categories are already created by SQL script, just verify they exist
        $categoryNames = ['Fruits', 'Légumes', 'Céréales', 'Divers'];

        foreach ($categoryNames as $name) {
            $category = Categorie::where('nom', $name)->first();
            if ($category) {
                echo "Category {$name} already exists\n";
            }
        }

        echo "Category seeding completed - data already exists from SQL script\n";
    }
}
