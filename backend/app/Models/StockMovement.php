<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $table = 'stock_movements';

    protected $fillable = [
        'product_id',
        'user_id',
        'type',         // 'in', 'out', 'adjustment'
        'quantity',     // La quantité du mouvement (ex: +10 ou -5)
        'stock_before', // Stock dans la table products avant l'opération
        'stock_after',  // Stock dans la table products après l'opération
        'source_type',  // 'manual', 'invoice', 'order'
        'source_id',    // ID de la source si applicable
        'note',
    ];

    protected $casts = [
        'quantity'      => 'integer',
        'stock_before'  => 'integer',
        'stock_after'   => 'integer',
        'created_at'    => 'datetime',
    ];

    // Ajout d'attributs calculés pour le frontend React
    protected $appends = ['type_label', 'is_positive'];

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation polymorphique (Permet de lier à une Facture ou un Devis)
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS (Pour faciliter l'affichage en React)
    |--------------------------------------------------------------------------
    */

    /**
     * Retourne un label lisible pour le type
     */
    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'in'         => 'Entrée',
            'out'        => 'Sortie',
            'adjustment' => 'Ajustement',
            default      => $this->type
        };
    }

    /**
     * Détermine si le mouvement a augmenté le stock
     */
    public function getIsPositiveAttribute(): bool
    {
        return $this->quantity > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES (Pour le filtrage dans le Controller)
    |--------------------------------------------------------------------------
    */

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    public function isEntry(): bool
    {
        return $this->type === 'in' || ($this->type === 'adjustment' && $this->quantity > 0);
    }

    public function isExit(): bool
    {
        return $this->type === 'out' || ($this->type === 'adjustment' && $this->quantity < 0);
    }
}