<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductAttributeValue extends Model
{
    use HasFactory;

    protected $table = 'product_attribute_values';

    protected $fillable = [
        'product_id',
        'attribute_value_id',
        'price_impact',
        'stock_impact',
    ];

    protected $casts = [
        'price_impact' => 'decimal:2',
        'stock_impact' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeValue()
    {
        return $this->belongsTo(AttributeValue::class);
    }

    // Note: removed incorrect hasOneThrough usage. Access the Attribute via `$this->attributeValue->attribute`.

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeForAttribute($query, $attributeId)
    {
        return $query->whereHas('attributeValue', function ($q) use ($attributeId) {
            $q->where('attribute_id', $attributeId);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Retourne un label lisible, ex: "Couleur: Rouge".
     */
    public function getLabel(): string
    {
        $attr = null;
        $val = null;

        if ($this->attributeValue) {
            $val = isset($this->attributeValue->value) ? $this->attributeValue->value : null;
            if ($this->attributeValue->attribute) {
                $attr = isset($this->attributeValue->attribute->name) ? $this->attributeValue->attribute->name : null;
            }
        }

        if (! $attr || ! $val) {
            return $val ?: '';
        }

        return "{$attr}: {$val}";
    }
}
