<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\MAIL;

class SettingController extends Controller
{
    // Get settings for the authenticated user
    public function index(Request $request)
    {
        $setting = Setting::where('user_id', $request->user()->id)->first();

        if (!$setting) {
            $setting = Setting::create([
                'user_id' => $request->user()->id,
                'currency' => 'MAD',
                'tax_rate' => 20.00,
                'invoice_prefix' => 'FAC',
            ]);
        }

        return response()->json($setting);
    }

    // Update settings
    public function update(Request $request)
    {
        $setting = Setting::where('user_id', $request->user()->id)->first();

        if (!$setting) {
            $setting = Setting::create([
                'user_id' => $request->user()->id,
                'currency' => 'MAD',
                'tax_rate' => 20.00,
                'invoice_prefix' => 'FAC',
            ]);
        }

        $validator = Validator::make($request->all(), [
            'company_name' => 'nullable|string|max:255',
            'company_email' => 'nullable|email',
            'company_phone' => 'nullable|string|max:20',
            'currency' => 'nullable|string|max:10',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'invoice_prefix' => 'nullable|string|max:10',
            'date_format' => 'nullable|string|max:20',
            'primary_color' => 'nullable|string|max:7',
            'secondary_color' => 'nullable|string|max:7',
            'font_family' => 'nullable|string|max:50',
            'footer_text' => 'nullable|string|max:500',
            'show_qr_code' => 'nullable|boolean',
            'watermark' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Update all settings fields
        $setting->update($validator->validated());

        return response()->json([
            'message' => 'Paramètres mis à jour avec succès',
            'setting' => $setting,
        ]);
    }

    // Get user settings (company info)
    public function getUserSettings(Request $request)
    {
        $user = Auth::user();
        
        return response()->json([
            'user' => [
                'company_name' => $user->company_name,
                'logo' => $user->logo,
                'logo_url' => $user->logo ? Storage::url($user->logo) : null,
                'ice' => $user->ice,
                'rc' => $user->rc,
                'if' => $user->if,
                'patente' => $user->patente,
                'cnss' => $user->cnss,
                'address' => $user->address,
                'phone' => $user->phone,
                'iban' => $user->iban,
                'tva_number' => $user->tva_number,
            ]
        ]);
    }

    // Update company information
    public function updateCompany(Request $request)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'ice' => 'required|string|max:50',
            'rc' => 'nullable|string|max:50',
            'if' => 'nullable|string|max:50',
            'patente' => 'nullable|string|max:50',
            'cnss' => 'nullable|string|max:50',
            'tva_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'iban' => 'nullable|string|max:34',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = Auth::user();
        
        // Handle logo upload
        if ($request->hasFile('logo')) {
            // Delete old logo if exists
            if ($user->logo) {
                Storage::delete($user->logo);
            }
            
            $path = $request->file('logo')->store('logos', 'public');
            $user->logo = $path;
        }

        // Update other fields
        $user->company_name = $request->company_name;
        $user->ice = $request->ice;
        $user->rc = $request->rc;
        $user->if = $request->if;
        $user->patente = $request->patente;
        $user->cnss = $request->cnss;
        $user->tva_number = $request->tva_number;
        $user->address = $request->address;
        $user->phone = $request->phone;
        $user->iban = $request->iban;
        
        $user->save();

        return response()->json([
            'message' => 'Informations mises à jour avec succès',
            'user' => $user
        ]);
    }

    // Get email settings
    public function getEmailSettings()
    {
        return response()->json([
            'mail_driver' => config('mail.default'),
            'mail_host' => config('mail.mailers.smtp.host'),
            'mail_port' => config('mail.mailers.smtp.port'),
            'mail_username' => config('mail.mailers.smtp.username'),
            'mail_encryption' => config('mail.mailers.smtp.encryption'),
            'mail_from_address' => config('mail.from.address'),
            'mail_from_name' => config('mail.from.name'),
        ]);
    }

    // Update email settings
    public function updateEmailSettings(Request $request)
    {
        $request->validate([
            'mail_driver' => 'required|string',
            'mail_host' => 'required|string',
            'mail_port' => 'required|integer',
            'mail_username' => 'required|string',
            'mail_password' => 'required|string',
            'mail_encryption' => 'nullable|string',
            'mail_from_address' => 'required|email',
            'mail_from_name' => 'required|string',
        ]);

        // Note: In a real application, you might want to save these settings
        // to a database table or update the .env file
        // This is a basic implementation for demonstration

        return response()->json([
            'message' => 'Configuration email mise à jour',
            'settings' => $request->all()
        ]);
    }

    // Test email configuration
    public function testEmailConfig()
    {
        $user = Auth::user();
        
        try {
            // Send a test email
            Mail::raw('Ceci est un email de test depuis votre application de facturation.', function ($message) use ($user) {
                $message->to($user->email)
                        ->subject('Test de configuration email');
            });

            return response()->json(['message' => 'Email de test envoyé avec succès']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur d\'envoi: ' . $e->getMessage()], 500);
        }
    }

    // Update PDF settings
    public function updatePdfSettings(Request $request)
    {
        $request->validate([
            'primary_color' => 'required|string|max:7',
            'secondary_color' => 'required|string|max:7',
            'font_family' => 'required|string|max:50',
            'footer_text' => 'nullable|string|max:500',
            'show_qr_code' => 'boolean',
            'watermark' => 'boolean',
        ]);

        $user = Auth::user();
        $setting = Setting::updateOrCreate(
            ['user_id' => $user->id],
            $request->only([
                'primary_color', 'secondary_color', 'font_family',
                'footer_text', 'show_qr_code', 'watermark'
            ])
        );

        return response()->json([
            'message' => 'Personnalisation PDF mise à jour',
            'settings' => $setting
        ]);
    }

    // Get all settings including user info
    public function getAllSettings(Request $request)
    {
        $user = Auth::user();
        
        // Get user settings
        $userSettings = [
            'company_name' => $user->company_name,
            'logo' => $user->logo,
            'logo_url' => $user->logo ? Storage::url($user->logo) : null,
            'ice' => $user->ice,
            'rc' => $user->rc,
            'if' => $user->if,
            'patente' => $user->patente,
            'cnss' => $user->cnss,
            'address' => $user->address,
            'phone' => $user->phone,
            'iban' => $user->iban,
            'tva_number' => $user->tva_number,
        ];

        // Get application settings
        $appSettings = Setting::where('user_id', $user->id)->first();
        
        if (!$appSettings) {
            $appSettings = Setting::create([
                'user_id' => $user->id,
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
            ]);
        }

        return response()->json([
            'user' => $userSettings,
            'settings' => $appSettings,
            'email_settings' => [
                'mail_driver' => config('mail.default'),
                'mail_host' => config('mail.mailers.smtp.host'),
                'mail_port' => config('mail.mailers.smtp.port'),
                'mail_encryption' => config('mail.mailers.smtp.encryption'),
                'mail_from_address' => config('mail.from.address'),
                'mail_from_name' => config('mail.from.name'),
            ]
        ]);
    }
}