<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TvaRate extends Model
{
    use HasFactory;

    protected $table = 'tva_rates';

    protected $fillable = [
        'user_id',
        'name',
        'rate',
        'is_default',
        'is_active',
        'description',
        'country_code',
        'effective_from',
        'effective_to',
    ];

    protected $casts = [
        'rate'          => 'decimal:2',
        'is_default'    => 'boolean',
        'is_active'     => 'boolean',
        'effective_from'=> 'date',
        'effective_to'  => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /**
     * Only active TVA rates.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * TVA rates effective at a given date (default: today).
     */
    public function scopeEffectiveAt($query, $date = null)
    {
        $date = $date ?: now()->toDateString();

        return $query
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_from')
                  ->orWhere('effective_from', '<=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')
                  ->orWhere('effective_to', '>=', $date);
            });
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Retourne le taux formaté, ex: "20.00 %".
     */
    public function formattedRate(): string
    {
        return number_format((float) $this->rate, 2, ',', ' ') . ' %';
    }
}