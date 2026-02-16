<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'raison_sociale',
        'adresse',
        'telephone',
        'website',
        'logo',
        'ice',
        'rc',
        'if',
        'ville',
        'pays',
        'code_postal',
        'email',
        'capital',
        'banque',
        'rib',
        'swift',
        'mentions_legales',
        'conditions_generales'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}