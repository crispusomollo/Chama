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

        if (!$chama) {

            $this->command->error(
                'No chama found.'
            );

            return;
        }

        for ($i = 1; $i <= 30; $i++) {

            Borrower::create([

                'firstname' => "Member{$i}",

                'lastname' => 'Demo',

                'phone' => '070000' . str_pad(
                    $i,
                    4,
                    '0',
                    STR_PAD_LEFT
                ),

                'id_number' =>
                    '10000' + $i,

                'chama_id' =>
                    $chama->id,
            ]);
        }
    }
}
