<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactureItem extends Model
{
    protected $fillable = [
        'facture_id',
        'product_id',
        'designation',
        'description',
        'reference',      
        'code_barre',    
        'quantity',
        'price_ht',
        'price_ttc',     
        'tva_rate',
        'discount',    
        'montant_ht',
        'montant_tva',
        'montant_ttc'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'price_ht' => 'decimal:2',
        'price_ttc' => 'decimal:2',  
        'tva_rate' => 'decimal:2',
        'discount' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
    ];

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}