<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'company_name',
        'logo',
        'ice',
        'rc',
        'if',
        'patente',
        'cnss',
        'address',
        'phone',
        'iban',
        'tva_number'
    ];

    /**
     * The attributes that should be hidden for arrays.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Attribute casting.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /* ============================================
     |               RELATIONSHIPS
     ============================================ */

    public function clients()
    {
        return $this->hasMany(Client::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function devis()
    {
        return $this->hasMany(Devis::class);
    }

    public function factures()
    {
        return $this->hasMany(Facture::class);
    }

    public function avoirs()
    {
        return $this->hasMany(Avoir::class);
    }

    public function tvaRates()
    {
        return $this->hasMany(TvaRate::class);
    }

    public function settings()
    {
        return $this->hasOne(Setting::class);
    }

    public function attributes()
    {
        return $this->hasMany(Attribute::class);
    }

    public function brands()
    {
        return $this->hasMany(Brand::class);
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class);
    }
}
