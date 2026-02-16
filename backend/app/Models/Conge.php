<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Conge extends Model
{
    protected $table = 'conges';
    
    protected $fillable = [
        'user_id',
        'employee_name',
        'start_date',
        'end_date',
        'type',
        'reason',
        'status',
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
