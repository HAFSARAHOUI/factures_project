<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Attribute extends Model
{
    use HasFactory;

    protected $table = 'attributes';

    protected $fillable = [
        'user_id',      // Multi-tenancy
        'name',         // Nom affiché (ex: Couleur)
        'code',         // Identifiant technique (ex: color)
        'type',         // Type de champ (ex: select, text, color_picker)
        'is_filterable', // Utilisable dans les filtres de recherche
    ];

    protected $casts = [
        'is_filterable' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | BOOT (Auto-génération du code)
    |--------------------------------------------------------------------------
    */

    protected static function booted()
    {
        static::creating(function (Attribute $attribute) {
            // Si le code est vide, on utilise le nom slugifié
            if (empty($attribute->code) && !empty($attribute->name)) {
                $attribute->code = Str::slug($attribute->name);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Propriétaire de l'attribut
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Valeurs possibles pour cet attribut (ex: Rouge, Bleu, Vert pour 'Couleur')
     */
    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /**
     * Filtre les attributs affichables dans la recherche
     */
    public function scopeFilterable($query)
    {
        return $query->where('is_filterable', true);
    }

    /**
     * Filtre par type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}