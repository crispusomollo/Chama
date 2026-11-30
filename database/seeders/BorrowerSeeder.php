<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Borrower;
use App\Models\Chama;

class BorrowerSeeder extends Seeder
{
    public function run(): void
    {
        $chama = Chama::first();

        for ($i = 1; $i <= 50; $i++) {

            Borrower::create([

                'firstname' => 'Member',

                'middlename' => 'Test',

                'lastname' => $i,

                'contact_no' => '071000' . str_pad($i, 4, '0', STR_PAD_LEFT),

                'address' => 'Nairobi',

                'email' => "member{$i}@demo.com",

                'tax_id' => 'KRA' . str_pad($i, 6, '0', STR_PAD_LEFT),

                'chama_id' => $chama->id,
            ]);
        }
    }
}
