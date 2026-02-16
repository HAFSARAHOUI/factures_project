<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    protected $fillable = [
        'facture_id',
        'date_paiement',
        'montant',
        'methode',
        'reference',
        'notes',
        'client_id',
        'client_name',
        'client_email',
        'facture_numero',
        'statut',
        'carte_details',
        'cheque_details',
        'virement_details'
    ];

    protected $casts = [
        'date_paiement' => 'date',
        'montant' => 'decimal:2',
        'carte_details' => 'array',
        'cheque_details' => 'array',
        'virement_details' => 'array'
    ];

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}