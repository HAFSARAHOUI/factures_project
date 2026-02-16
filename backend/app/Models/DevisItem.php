<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DevisItem extends Model
{
    protected $fillable = [
        'devis_id','product_id','designation','description','quantity',
        'price_ht','tva_rate','montant_ht','montant_tva','montant_ttc'
    ];

    public function devis()
    {
        return $this->belongsTo(Devis::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

