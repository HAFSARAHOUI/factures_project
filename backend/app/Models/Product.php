<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    use SoftDeletes;

    protected $table = 'products';

    protected $fillable = [
        'user_id',
        'category_id',
        'brand_id',
        'tva_rate_id',
        'name',
        'slug',
        'sku',
        'reference',
        'description',
        'image',
        'purchase_price_ht',
        'price_ht',
        'tva_rate',
        'price_ttc',
        'discount_rate',
        'discount_amount',
        'unit',
        'type',
        'stock',
        'min_stock',
        'manage_stock',
        'barcode',
        'weight',
        'width',
        'height',
        'depth',
        'notes',
        'attributes',
        'images',
        'created_at',
        'updated_at',
        'is_active',
    ];

    protected $casts = [
        'price_ht' => 'decimal:2',
        'price_ttc' => 'decimal:2',
        'purchase_price_ht' => 'decimal:2',
        'tva_rate' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'weight' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'depth' => 'decimal:2',
        'stock' => 'integer',
        'min_stock' => 'integer',
        'manage_stock' => 'boolean',
        'is_active' => 'boolean',
        'attributes' => 'array',
        'images' => 'array',
    ];

    protected $appends = ['image_url', 'stock_status'];

    /*
    |--------------------------------------------------------------------------
    | BOOT (slug auto)
    |--------------------------------------------------------------------------
    */

    protected static function booted()
    {
        static::creating(function (Product $product) {
            if (empty($product->slug) && !empty($product->name)) {
                $base = Str::slug($product->name);
                $slug = $base . '-' . uniqid();
                
                // Ensure slug is unique for this user
                $count = Product::where('user_id', $product->user_id)
                    ->where('slug', 'like', $base . '%')
                    ->count();
                
                if ($count > 0) {
                    $slug = $base . '-' . ($count + 1) . '-' . uniqid();
                }
                
                $product->slug = $slug;
            }
            
            // Auto-calculate price_ttc if not provided
            if (empty($product->price_ttc) && $product->price_ht && $product->tva_rate) {
                $product->price_ttc = $product->price_ht * (1 + ($product->tva_rate / 100));
            }
        });

        static::updating(function (Product $product) {
            // Recalculate price_ttc if price_ht or tva_rate changed
            if ($product->isDirty(['price_ht', 'tva_rate'])) {
                $product->price_ttc = $product->price_ht * (1 + ($product->tva_rate / 100));
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS & MUTATORS
    |--------------------------------------------------------------------------
    */

    /**
     * Get full image URL
     */
    public function getImageUrlAttribute(): ?string
    {
        if ($this->image) {
            try {
                return Storage::url($this->image);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Error generating image URL', [
                    'product_id' => $this->id,
                    'image_path' => $this->image,
                    'error' => $e->getMessage()
                ]);
                return null;
            }
        }
        return null;
    }

    /**
     * Get stock status based on stock levels
     */
    public function getStockStatusAttribute(): string
    {
        if (!$this->manage_stock) {
            return 'no-stock';
        }

        if ($this->stock <= 0) {
            return 'out-of-stock';
        }

        if ($this->stock <= $this->min_stock) {
            return 'low-stock';
        }

        return 'in-stock';
    }

    /**
     * Get formatted price with currency
     */
    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price_ttc, 2, ',', ' ') . ' €';
    }

    /**
     * Get formatted stock quantity
     */
    public function getFormattedStockAttribute(): string
    {
        if (!$this->manage_stock) {
            return 'Non géré';
        }

        if ($this->stock <= 0) {
            return 'Rupture';
        }

        if ($this->stock <= $this->min_stock) {
            return $this->stock . ' (Faible)';
        }

        return (string) $this->stock;
    }

    /**
     * Get all image URLs
     */
    public function getImagesUrlsAttribute(): array
    {
        if (!$this->images || !is_array($this->images)) {
            return [];
        }

        $urls = [];
        foreach ($this->images as $image) {
            try {
                $urls[] = [
                    'path' => $image,
                    'url' => Storage::url($image)
                ];
            } catch (\Exception $e) {
                continue;
            }
        }

        return $urls;
    }

    /**
     * Automatically set price_ttc when price_ht is set
     */
    public function setPriceHtAttribute($value): void
    {
        $this->attributes['price_ht'] = $value;

        // Compute price_ttc only if we have a tva_rate available.
        $tva = isset($this->attributes['tva_rate'])
            ? $this->attributes['tva_rate']
            : ($this->tva_rate ?? 0);

        if ($tva !== null && $tva !== '') {
            $this->attributes['price_ttc'] = $value * (1 + ($tva / 100));
        }
    }

    /**
     * Automatically set price_ttc when tva_rate is set
     */
    public function setTvaRateAttribute($value): void
    {
        $this->attributes['tva_rate'] = $value;
        if (isset($this->attributes['price_ht'])) {
            $this->attributes['price_ttc'] = $this->attributes['price_ht'] * (1 + ($value / 100));
        }
    }

    /**
     * Set attributes as JSON
     */
    public function setAttributesAttribute($value): void
    {
        $this->attributes['attributes'] = json_encode($value);
    }

    /**
     * Get attributes as array
     */
    public function getAttributesAttribute($value): array
    {
        if (is_string($value)) {
            return json_decode($value, true) ?? [];
        }
        return $value ?? [];
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS - CORRECTED VERSION WITH TABLE EXISTENCE CHECKS
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function tvaRate(): BelongsTo
    {
        return $this->belongsTo(TvaRate::class);
    }

    public function devisItems(): HasMany
    {
        return $this->hasMany(DevisItem::class);
    }

    public function factureItems(): HasMany
    {
        return $this->hasMany(FactureItem::class);
    }

    /**
     * Stock movements relation with table existence check
     */
    public function stockMovements()
    {
        if (Schema::hasTable('stock_movements')) {
            return $this->hasMany(StockMovement::class);
        }
        return new Collection();
    }

    /**
     * Attribute values relation with table existence check
     */
    public function attributeValues()
    {
        if (Schema::hasTable('product_attribute_values')) {
            return $this->belongsToMany(
                AttributeValue::class,
                'product_attribute_values',
                'product_id',
                'attribute_value_id'
            )
            ->withPivot(['price_impact', 'stock_impact'])
            ->withTimestamps();
        }
        return new Collection();
    }

    /**
     * Direct access to product_attribute_values (pivot model)
     */
    public function productAttributeValues()
    {
        if (Schema::hasTable('product_attribute_values')) {
            return $this->hasMany(ProductAttributeValue::class);
        }
        return new Collection();
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    public function scopeProductType($query)
    {
        return $query->where('type', 'produit');
    }

    public function scopeServiceType($query)
    {
        return $query->where('type', 'service');
    }

    public function scopeManageStock($query)
    {
        return $query->where('manage_stock', true);
    }

    public function scopeNoStockManagement($query)
    {
        return $query->where('manage_stock', false);
    }

    public function scopeWithStockAlert($query)
    {
        return $query->where('manage_stock', true)
                     ->where('stock', '>', 0)
                     ->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('manage_stock', true)
                     ->where('stock', '<=', 0);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeSearch($query, $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('name', 'like', "%{$searchTerm}%")
              ->orWhere('reference', 'like', "%{$searchTerm}%")
              ->orWhere('sku', 'like', "%{$searchTerm}%")
              ->orWhere('description', 'like', "%{$searchTerm}%")
              ->orWhere('barcode', 'like', "%{$searchTerm}%");
        });
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER METHODS
    |--------------------------------------------------------------------------
    */

    /**
     * Check if product is available (in stock)
     */
    public function isAvailable(): bool
    {
        if (!$this->manage_stock) {
            return true;
        }
        
        return $this->stock > 0;
    }

    /**
     * Check if product has low stock
     */
    public function hasLowStock(): bool
    {
        if (!$this->manage_stock) {
            return false;
        }
        
        return $this->stock > 0 && $this->stock <= $this->min_stock;
    }

    /**
     * Get final price after discount
     */
    public function getFinalPriceAttribute(): float
    {
        $price = $this->price_ttc;
        
        if ($this->discount_rate > 0) {
            $price = $price * (1 - ($this->discount_rate / 100));
        }
        
        if ($this->discount_amount > 0) {
            $price = max(0, $price - $this->discount_amount);
        }
        
        return round($price, 2);
    }

    /**
     * Get profit margin percentage
     */
    public function getProfitMarginAttribute(): ?float
    {
        if (!$this->purchase_price_ht || $this->purchase_price_ht <= 0) {
            return null;
        }
        
        if ($this->price_ht <= 0) {
            return null;
        }
        
        $margin = (($this->price_ht - $this->purchase_price_ht) / $this->purchase_price_ht) * 100;
        return round($margin, 2);
    }

    /**
     * Add stock to product
     */
    public function addStock(int $quantity, string $reason = 'Ajustement', ?string $reference = null, ?int $userId = null)
    {
        if ($quantity <= 0) {
            return null;
        }
        
        $oldStock = $this->stock;
        $this->increment('stock', $quantity);
        
        if (Schema::hasTable('stock_movements')) {
            return $this->stockMovements()->create([
                'user_id' => $userId ?? $this->user_id,
                'type' => 'in',
                'quantity' => $quantity,
                'old_quantity' => $oldStock,
                'new_quantity' => $this->stock,
                'reason' => $reason,
                'reference' => $reference,
            ]);
        }
        
        return null;
    }

    /**
     * Remove stock from product
     */
    public function removeStock(int $quantity, string $reason = 'Vente', ?string $reference = null, ?int $userId = null)
    {
        if ($quantity <= 0 || $this->stock < $quantity) {
            return null;
        }
        
        $oldStock = $this->stock;
        $this->decrement('stock', $quantity);
        
        if (Schema::hasTable('stock_movements')) {
            return $this->stockMovements()->create([
                'user_id' => $userId ?? $this->user_id,
                'type' => 'out',
                'quantity' => $quantity,
                'old_quantity' => $oldStock,
                'new_quantity' => $this->stock,
                'reason' => $reason,
                'reference' => $reference,
            ]);
        }
        
        return null;
    }

    /**
     * Update stock with adjustment
     */
    public function adjustStock(int $newStock, string $reason = 'Ajustement manuel', ?string $reference = null, ?int $userId = null)
    {
        $difference = $newStock - $this->stock;
        
        if ($difference > 0) {
            return $this->addStock($difference, $reason, $reference, $userId);
        } elseif ($difference < 0) {
            return $this->removeStock(abs($difference), $reason, $reference, $userId);
        }
        
        return null;
    }

    /**
     * Get total value of stock
     */
    public function getStockValueAttribute(): float
    {
        if (!$this->manage_stock) {
            return 0;
        }
        
        return $this->stock * $this->price_ht;
    }

    /**
     * Duplicate product
     */
    public function duplicate(): Product
    {
        $newProduct = $this->replicate();
        $newProduct->sku = $this->sku . '-COPY-' . uniqid();
        $newProduct->reference = $this->reference ? $this->reference . '-COPY' : null;
        $newProduct->slug = $this->slug . '-copy-' . uniqid();
        $newProduct->push();
        
        // Duplicate attribute values if any
        if (Schema::hasTable('product_attribute_values') && $this->attributeValues()->exists()) {
            foreach ($this->attributeValues as $attributeValue) {
                $newProduct->attributeValues()->attach($attributeValue->id, [
                    'price_impact' => $attributeValue->pivot->price_impact,
                    'stock_impact' => $attributeValue->pivot->stock_impact,
                ]);
            }
        }
        
        return $newProduct;
    }
}