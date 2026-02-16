<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $fillable = [
        'user_id',
        'type_client',
        'raison_sociale',
        'nom',
        'ice',
        'registre_commerce',
        'identifiant_fiscal',
        'patente',
        'cnss',
        'address',
        'ville',
        'code_postal',
        'pays',
        'email',
        'phone',
        'contact_name',
        'secteur_activite',
        'site_web',
        'notes', 
        'created_at', 
        'updated_at' 
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function devis()
    {
        return $this->hasMany(Devis::class);
    }

    public function factures()
    {
        return $this->hasMany(Facture::class);
    }
    
    public function paiements()
    {
        return $this->hasManyThrough(Paiement::class, Facture::class);
    }
}