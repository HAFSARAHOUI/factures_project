<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Utilisateur extends Model
{
    protected $table = 'utilisateurs';
    
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'department',
        'position',
    ];

    protected static function booted()
    {
        static::addGlobalScope('user', function ($query) {
            if (Auth::check()) {
                $query->where('user_id', Auth::id());
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
