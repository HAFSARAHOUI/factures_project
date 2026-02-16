<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Category extends Model
{
    use SoftDeletes;

    protected $table = 'categories';

    protected $fillable = [
        'user_id',
        'parent_id',
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | BOOT (slug auto)
    |--------------------------------------------------------------------------
    */

    protected static function booted()
    {
        static::creating(function (Category $category) {
            if (empty($category->slug) && ! empty($category->name)) {
                $base = Str::slug($category->name);
                $category->slug = $base . '-' . uniqid();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Parent category (for nested categories)
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    // Children categories
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // Products in this category - CORRECTED VERSION
    // The foreign key in products table is 'category_id'
   public function products()
{
    return $this->hasMany(Product::class, 'category_id');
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

    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeWithProductCount($query)
    {
        return $query->withCount('products');
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS
    |--------------------------------------------------------------------------
    */

    /**
     * Get the display name with parent prefix
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->parent) {
            return $this->parent->name . ' → ' . $this->name;
        }
        return $this->name;
    }

    /**
     * Get the full path for nested categories
     */
    public function getFullPathAttribute(): string
    {
        $path = [];
        $current = $this;
        
        while ($current) {
            array_unshift($path, $current->name);
            $current = $current->parent;
        }
        
        return implode(' → ', $path);
    }

    /**
     * Check if category can be deleted
     */
    public function getCanDeleteAttribute(): bool
    {
        return $this->products_count === 0 && $this->children()->count() === 0;
    }

    /**
     * Get active products count
     */
    public function getActiveProductsCountAttribute(): int
    {
        return $this->products()->active()->count();
    }

    /*
    |--------------------------------------------------------------------------
    | MUTATORS
    |--------------------------------------------------------------------------
    */

    /**
     * Automatically set slug from name
     */
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        
        // Auto-generate slug if empty
        if (empty($this->slug)) {
            $base = Str::slug($value);
            $this->attributes['slug'] = $base . '-' . Str::random(6);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | STATIC METHODS
    |--------------------------------------------------------------------------
    */

    /**
     * Get category tree for dropdowns
     */
    public static function getTree($userId, $excludeId = null): array
    {
        $categories = self::where('user_id', $userId)
            ->active()
            ->when($excludeId, function ($query) use ($excludeId) {
                $query->where('id', '!=', $excludeId);
            })
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get();

        $tree = [];
        
        foreach ($categories as $category) {
            if (!$category->parent_id) {
                $tree[$category->id] = $category->name;
                
                // Add children with indentation
                foreach ($categories as $child) {
                    if ($child->parent_id == $category->id) {
                        $tree[$child->id] = '  ' . $child->name;
                    }
                }
            }
        }
        
        return $tree;
    }

    /**
     * Get category statistics for dashboard
     */
    public static function getStatistics($userId): array
    {
        $totalCategories = self::where('user_id', $userId)->count();
        $activeCategories = self::where('user_id', $userId)->active()->count();
        $categoriesWithProducts = self::where('user_id', $userId)
            ->has('products')
            ->count();
        
        return [
            'total' => $totalCategories,
            'active' => $activeCategories,
            'with_products' => $categoriesWithProducts,
            'empty' => $totalCategories - $categoriesWithProducts,
        ];
    }

    /**
     * Validate if category can be moved
     */
    public function canBeMovedTo($newParentId): bool
    {
        // Cannot be parent to itself
        if ($this->id == $newParentId) {
            return false;
        }
        
        // Cannot move to its own child
        $childIds = $this->children()->pluck('id')->toArray();
        if (in_array($newParentId, $childIds)) {
            return false;
        }
        
        return true;
    }

    /**
     * Get all descendant categories (recursive)
     */
    public function getAllDescendants()
    {
        $descendants = collect();
        
        foreach ($this->children as $child) {
            $descendants->push($child);
            $descendants = $descendants->merge($child->getAllDescendants());
        }
        
        return $descendants;
    }

    /**
     * Get all descendant category IDs (including self)
     */
    public function getDescendantIds(): array
    {
        $ids = [$this->id];
        
        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->getDescendantIds());
        }
        
        return $ids;
    }
}