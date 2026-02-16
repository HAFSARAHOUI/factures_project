<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailHistory extends Model
{
    protected $table = 'email_history';
    
    protected $fillable = [
        'payment_id',
        'recipient',
        'to',
        'cc',
        'bcc',
        'subject',
        'message',
        'status',
        'error_message',
        'sent_by',
        'resent_at',
        'resent_by'
    ];

    protected $casts = [
        'resent_at' => 'datetime'
    ];

    public function payment()
    {
        return $this->belongsTo(Paiement::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function resender()
    {
        return $this->belongsTo(User::class, 'resent_by');
    }
}