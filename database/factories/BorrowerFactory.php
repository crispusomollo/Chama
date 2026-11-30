<?php

namespace Database\Factories;

use App\Models\Borrower;
use App\Models\Chama;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BorrowerFactory extends Factory
{
    use HasFactory;
    
    protected $model = Borrower::class;

    public function definition(): array
    {
        return [
            'firstname' => $this->faker->firstName,
            'lastname'  => $this->faker->lastName,
            'contact_no'=> $this->faker->phoneNumber,
            'chama_id'  => Chama::factory(), // Automatically creates a Chama if none exists
            'borrower_status' => 'active',
        ];
    }
}
