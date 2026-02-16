<?php

namespace App\Services;

use Twilio\Rest\Client;
use Illuminate\Support\Facades\Log;

class SmsService
{
    protected $twilio;
    protected $fromNumber;

    public function __construct()
    {
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $phone = config('services.twilio.phone');

        if (empty($sid) || empty($token) || empty($phone)) {
            Log::error('❌ Twilio credentials not configured', [
                'sid_present' => !empty($sid),
                'token_present' => !empty($token),
                'phone_present' => !empty($phone)
            ]);
            throw new \Exception('Twilio credentials are not configured. Please check your .env file.');
        }

        $this->twilio = new Client($sid, $token);
        $this->fromNumber = $phone;
        
        Log::info('✅ Twilio Service initialized', [
            'from_number' => $this->fromNumber,
            'account_sid' => substr($sid, 0, 10) . '...'
        ]);
    }

    /**
     * Test Twilio connection
     */
    public function testConnection(): array
    {
        try {
            $validation = $this->validateConfiguration();
            
            if (!$validation['valid']) {
                return $validation;
            }
            
            $balance = $this->twilio->balance->fetch();
            
            Log::info('✅ Twilio connection test successful', [
                'balance' => $balance->balance,
                'currency' => $balance->currency
            ]);
            
            return [
                'success' => true,
                'message' => 'Connexion Twilio réussie',
                'balance' => $balance->balance,
                'currency' => $balance->currency
            ];
            
        } catch (\Exception $e) {
            Log::error('❌ Twilio connection test failed', [
                'error' => $e->getMessage(),
                'code' => $e->getCode()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erreur de connexion Twilio: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Send SMS with enhanced error handling
     */
    public function send(string $to, string $message): array
    {
        try {
            // Format and validate phone number
            $to = $this->formatPhoneNumber($to);
            
            Log::info('📱 Attempting to send SMS', [
                'to' => $to,
                'from' => $this->fromNumber,
                'message_length' => strlen($message),
                'message_preview' => substr($message, 0, 50) . '...'
            ]);

            // Validate Moroccan phone number format
            if (!$this->isValidMoroccanPhone($to)) {
                $errorMsg = "Numéro marocain invalide: $to. Format attendu: +2126XXXXXXXX ou +2127XXXXXXXX";
                Log::error('❌ ' . $errorMsg);
                
                return [
                    'success' => false,
                    'message' => $errorMsg,
                    'error_code' => 'INVALID_PHONE_FORMAT'
                ];
            }

            // Send SMS via Twilio
            $twilioMessage = $this->twilio->messages->create(
                $to,
                [
                    'from' => $this->fromNumber,
                    'body' => $message
                ]
            );

            Log::info('✅ SMS sent successfully', [
                'sid' => $twilioMessage->sid,
                'status' => $twilioMessage->status,
                'to' => $to,
                'price' => $twilioMessage->price ?? 'N/A',
                'price_unit' => $twilioMessage->priceUnit ?? 'N/A',
                'error_code' => $twilioMessage->errorCode ?? null,
                'error_message' => $twilioMessage->errorMessage ?? null
            ]);

            // Check message status
            if (in_array($twilioMessage->status, ['failed', 'undelivered'])) {
                $errorMsg = 'SMS delivery failed: ' . ($twilioMessage->errorMessage ?? $twilioMessage->status);
                Log::error('❌ ' . $errorMsg, [
                    'sid' => $twilioMessage->sid,
                    'status' => $twilioMessage->status,
                    'error_code' => $twilioMessage->errorCode
                ]);
                
                return [
                    'success' => false,
                    'message' => $errorMsg,
                    'sid' => $twilioMessage->sid,
                    'status' => $twilioMessage->status,
                    'error_code' => $twilioMessage->errorCode
                ];
            }

            return [
                'success' => true,
                'message' => 'SMS envoyé avec succès',
                'sid' => $twilioMessage->sid,
                'status' => $twilioMessage->status,
                'to' => $to,
                'price' => $twilioMessage->price,
                'price_unit' => $twilioMessage->priceUnit
            ];

        } catch (\Twilio\Exceptions\RestException $e) {
            // Twilio-specific errors
            Log::error('❌ Twilio REST Exception', [
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
                'status_code' => $e->getStatusCode(),
                'to' => $to ?? 'N/A',
                'from' => $this->fromNumber
            ]);

            // Parse specific Twilio error codes
            $errorMessage = $this->parseTwilioError($e);

            return [
                'success' => false,
                'message' => $errorMessage,
                'error_code' => $e->getCode(),
                'twilio_error' => true
            ];
            
        } catch (\Exception $e) {
            // General errors
            Log::error('❌ SMS sending failed (General Exception)', [
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
                'to' => $to ?? 'N/A',
                'from' => $this->fromNumber,
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return [
                'success' => false,
                'message' => 'Erreur lors de l\'envoi du SMS: ' . $e->getMessage(),
                'error_code' => $e->getCode()
            ];
        }
    }

    /**
     * Parse Twilio-specific error codes
     */
    protected function parseTwilioError(\Twilio\Exceptions\RestException $e): string
    {
        $code = $e->getCode();
        $statusCode = $e->getStatusCode();
        
        $errorMessages = [
            21211 => "Numéro de téléphone destinataire invalide. Vérifiez le format: +212XXXXXXXXX",
            21408 => "Permissions requises: activez l'envoi SMS vers le Maroc dans votre console Twilio",
            21606 => "Le numéro Twilio utilisé n'est pas capable d'envoyer des SMS internationaux",
            21610 => "Le numéro destinataire est sur liste noire ou invalide",
            21614 => "Le numéro n'est pas un mobile valide (peut être un fixe)",
            30003 => "Message non délivré - le destinataire peut être injoignable",
            30005 => "Numéro inconnu ou inexistant",
            30006 => "Opérateur mobile non disponible",
            30007 => "Opérateur filtre le message (spam)",
            30008 => "Destinataire inconnu de l'opérateur",
        ];

        if (isset($errorMessages[$code])) {
            return $errorMessages[$code];
        }

        // Geographic permissions error
        if ($statusCode === 403 || strpos($e->getMessage(), 'Permission') !== false) {
            return "⚠️ PERMISSIONS MANQUANTES: Vous devez activer les SMS vers le Maroc dans votre console Twilio (Messaging → Settings → Geo Permissions)";
        }

        // Trial account limitations
        if (strpos($e->getMessage(), 'trial') !== false) {
            return "⚠️ COMPTE TRIAL: Votre compte Twilio trial a des limitations. Passez à un compte payant pour envoyer des SMS internationaux.";
        }

        return "Erreur Twilio (Code $code): " . $e->getMessage();
    }

    /**
     * Format phone number to E.164 format
     */
    protected function formatPhoneNumber(string $phone): string
    {
        $original = $phone;
        
        // Clean: remove all non-digit characters
        $phone = preg_replace('/[^\d+]/', '', $phone);
        
        Log::info('📞 Formatting phone number', [
            'original' => $original,
            'cleaned' => $phone
        ]);
        
        // Remove + if present for processing
        $phone = ltrim($phone, '+');
        
        // Morocco phone number patterns
        if (strlen($phone) === 10 && $phone[0] === '0') {
            // Format: 0XXXXXXXXX → +212XXXXXXXXX
            $phone = '+212' . substr($phone, 1);
        } elseif (strlen($phone) === 9 && in_array($phone[0], ['5', '6', '7'])) {
            // Format: XXXXXXXXX → +212XXXXXXXXX
            $phone = '+212' . $phone;
        } elseif (strlen($phone) === 12 && substr($phone, 0, 3) === '212') {
            // Format: 212XXXXXXXXX → +212XXXXXXXXX
            $phone = '+' . $phone;
        } elseif (strlen($phone) === 13 && $phone[0] === '+' && substr($phone, 1, 3) === '212') {
            // Already in correct format
            // Do nothing
        } else {
            Log::warning('⚠️ Unknown phone number format', [
                'original' => $original,
                'cleaned' => $phone,
                'length' => strlen($phone)
            ]);
            
            // Try to extract last 9 digits if it's a mobile number
            if (strlen($phone) >= 9) {
                $last9 = substr($phone, -9);
                if (in_array($last9[0], ['5', '6', '7'])) {
                    $phone = '+212' . $last9;
                    Log::info('✅ Extracted and formatted', ['result' => $phone]);
                }
            }
        }
        
        Log::info('✅ Phone number formatted', [
            'original' => $original,
            'formatted' => $phone
        ]);
        
        return $phone;
    }

    /**
     * Validate Moroccan phone number (supports both 06 and 07 prefixes)
     */
    protected function isValidMoroccanPhone(string $phone): bool
    {
        // Format: +212[5-7]XXXXXXXX (9 digits after +212)
        // 5 = VoIP, 6 = Mobile, 7 = Mobile
        $pattern = '/^\+212[567]\d{8}$/';
        
        $isValid = preg_match($pattern, $phone) === 1;
        
        if (!$isValid) {
            Log::warning('⚠️ Invalid Moroccan phone number', [
                'phone' => $phone,
                'pattern' => $pattern
            ]);
        }
        
        return $isValid;
    }

    /**
     * Send payment reminder SMS
     */
    public function sendPaymentReminder($invoice): array
    {
        try {
            Log::info('💳 Starting payment reminder', [
                'invoice_id' => $invoice->id,
                'invoice_numero' => $invoice->numero
            ]);
            
            $client = $invoice->client;
            
            if (!$client) {
                Log::error('❌ Client not found', ['invoice_id' => $invoice->id]);
                return [
                    'success' => false,
                    'message' => 'Client non trouvé pour cette facture'
                ];
            }
            
            if (empty($client->phone)) {
                Log::error('❌ Client has no phone number', [
                    'client_id' => $client->id,
                    'client_name' => $client->raison_sociale ?? $client->nom
                ]);
                return [
                    'success' => false,
                    'message' => 'Le client n\'a pas de numéro de téléphone enregistré'
                ];
            }
            
            Log::info('✅ Client found', [
                'client_id' => $client->id,
                'client_name' => $client->raison_sociale ?? $client->nom,
                'client_phone' => $client->phone
            ]);
            
            // Build message
            $message = $this->buildReminderMessage($invoice);
            
            // Send SMS
            return $this->send($client->phone, $message);
            
        } catch (\Exception $e) {
            Log::error('❌ Payment reminder failed', [
                'error' => $e->getMessage(),
                'invoice_id' => $invoice->id ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'envoi du rappel: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Build payment reminder message
     */
    protected function buildReminderMessage($invoice): string
    {
        $clientName = $invoice->client->raison_sociale 
                      ?? $invoice->client->nom 
                      ?? 'Client';
        
        $amount = number_format($invoice->montant_restant ?? $invoice->montant_ttc, 2);
        
        $message = "Bonjour {$clientName},\n\n";
        $message .= "Rappel de paiement pour la facture {$invoice->numero}.\n";
        $message .= "Montant dû: {$amount} DH\n";
        
        if ($invoice->date_echeance) {
            $echeance = \Carbon\Carbon::parse($invoice->date_echeance)->format('d/m/Y');
            $message .= "Échéance: {$echeance}\n";
        }
        
        $message .= "\nMerci de régulariser votre situation.";
        
        return $message;
    }

    /**
     * Validate Twilio configuration
     */
    public function validateConfiguration(): array
    {
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $phone = config('services.twilio.phone');

        $errors = [];

        if (empty($sid)) $errors[] = 'TWILIO_SID is not configured';
        if (empty($token)) $errors[] = 'TWILIO_AUTH_TOKEN is not configured';
        if (empty($phone)) $errors[] = 'TWILIO_PHONE_NUMBER is not configured';

        if (!empty($errors)) {
            return ['valid' => false, 'errors' => $errors];
        }

        try {
            $account = $this->twilio->api->v2010->accounts($sid)->fetch();
            
            return [
                'valid' => true,
                'message' => 'Twilio configuration is valid',
                'account_status' => $account->status
            ];
        } catch (\Exception $e) {
            return [
                'valid' => false,
                'errors' => ['Invalid Twilio credentials: ' . $e->getMessage()]
            ];
        }
    }
}