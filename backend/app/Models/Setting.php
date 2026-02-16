<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'user_id',
        'company_name',
        'company_email',
        'company_phone',
        'currency',
        'tax_rate',
        'invoice_prefix',
        'date_format',
        'primary_color',
        'secondary_color',
        'font_family',
        'footer_text',
        'show_qr_code',
        'watermark',
    ];

    protected $casts = [
        'tax_rate' => 'decimal:2',
        'show_qr_code' => 'boolean',
        'watermark' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Accessor for full logo URL
    public function getLogoUrlAttribute()
    {
        if ($this->user && $this->user->logo) {
            return asset('storage/' . $this->user->logo);
        }
        return null;
    }

    // Accessor for formatted tax rate
    public function getFormattedTaxRateAttribute()
    {
        return number_format($this->tax_rate, 2) . '%';
    }

    // Method to get default settings
    public static function getDefaults()
    {
        return [
            'currency' => 'MAD',
            'tax_rate' => 20.00,
            'invoice_prefix' => 'FAC',
            'date_format' => 'd/m/Y',
            'primary_color' => '#3B82F6',
            'secondary_color' => '#1E40AF',
            'font_family' => 'Arial',
            'footer_text' => '',
            'show_qr_code' => true,
            'watermark' => false,
        ];
    }

    // Method to create or update settings
    public static function updateOrCreateForUser($userId, $data)
    {
        return self::updateOrCreate(
            ['user_id' => $userId],
            $data
        );
    }

    // Check if PDF customization is set
    public function hasPdfCustomization()
    {
        return !empty($this->primary_color) || !empty($this->secondary_color) || !empty($this->font_family);
    }

    // Get PDF customization settings
    public function getPdfSettings()
    {
        return [
            'primary_color' => $this->primary_color ?: '#3B82F6',
            'secondary_color' => $this->secondary_color ?: '#1E40AF',
            'font_family' => $this->font_family ?: 'Arial',
            'footer_text' => $this->footer_text,
            'show_qr_code' => (bool) $this->show_qr_code,
            'watermark' => (bool) $this->watermark,
        ];
    }

    // Get invoice number format
    public function getInvoiceNumberFormat()
    {
        $prefix = $this->invoice_prefix ?: 'FAC';
        $year = date('Y');
        $month = date('m');
        
        return "{$prefix}-{$year}-{$month}-";
    }

    // Get next invoice number
    public function getNextInvoiceNumber()
    {
        // This would typically query the database for the last invoice number
        // and increment it. For now, returning a placeholder.
        $format = $this->getInvoiceNumberFormat();
        
        // In a real implementation, you would query the database:
        // $lastInvoice = Invoice::where('user_id', $this->user_id)
        //     ->where('numero', 'like', $format . '%')
        //     ->orderBy('id', 'desc')
        //     ->first();
        
        return $format . '0001';
    }
    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}