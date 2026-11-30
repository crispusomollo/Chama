<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Chama;

class ChamaSeeder extends Seeder
{
    public function run(): void
    {
        Chama::create([
            'name' => 'Main Chama',
            'monthly_contribution' => 1300,
            'description' => 'Primary test chama',
        ]);
    }
}
