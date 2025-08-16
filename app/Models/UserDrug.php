<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDrug extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'rxcui',
        'drug_name',
        'ingredient_base_names',
        'dosage_forms',
    ];

    protected $casts = [
        'ingredient_base_names' => 'array',
        'dosage_forms' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
