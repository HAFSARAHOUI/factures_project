<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Facture extends Model
{
    protected $fillable = [
        'numero',
        'user_id',
        'client_id',
        'devis_id',
        'date_emission',
        'date_echeance',
        'date_paiement',
        'statut',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'montant_paye',
        'montant_restant',
        // Added fields for PDF generation
        'code_client',
        'numero_bl',
        'acompte',
        'remise',
        'montant_en_lettres',
        'mode_paiement',
        'type_operation',
        'type_document',
        'code_document',
        'exoneration',
        'duplicate_reason',
        'conditions',
        'notes',
        'mentions_legales',
        'logo_url',
        'date_envoi',
    ];

    protected $casts = [
        'date_emission' => 'date',
        'date_echeance' => 'date',
        'date_envoi' => 'datetime',
        'date_paiement' => 'date',  
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'montant_paye' => 'decimal:2',
        'montant_restant' => 'decimal:2',
        'acompte' => 'decimal:2',
        'remise' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function devis()
    {
        return $this->belongsTo(Devis::class);
    }

    public function items()
    {
        return $this->hasMany(FactureItem::class);
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class);
    }

    public function avoirs()
    {
        return $this->hasMany(Avoir::class);
    }
    
    public function accountingEntries()
    {
        return $this->hasMany(AccountingEntry::class);
    }
}