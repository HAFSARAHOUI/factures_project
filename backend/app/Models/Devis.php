<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Devis extends Model
{
    protected $fillable = [
        'numero','user_id','client_id','date_emission','date_expiration',
        'statut','montant_ht','montant_tva','montant_ttc','conditions',
        'notes','signature'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function items()
    {
        return $this->hasMany(DevisItem::class);
    }

    public function facture()
    {
        return $this->hasOne(Facture::class);
    }
    public function accountingEntries()
{
    return $this->hasMany(AccountingEntry::class);
}
}

