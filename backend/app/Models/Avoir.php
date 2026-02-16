<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Avoir extends Model
{
    protected $fillable = [
        'numero',
        'facture_id',
        'user_id',
        'date_emission',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'motif',
        'type',
        'statut',
    ];

    protected $casts = [
        'date_emission' => 'date',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
    ];

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}