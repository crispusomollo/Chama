<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;

class Chama extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'monthly_contribution',
        'description',
    ];

    public function borrowers()
    {
        return $this->hasMany(Borrower::class);
    }

    public function contributions()
    {
        return $this->hasMany(Contribution::class);
    }
}
