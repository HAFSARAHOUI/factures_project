 <?php

use App\Models\Facture;
use App\Models\Paiement;
use App\Mail\PaymentReceipt;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;

Route::get('/', function () {
    return view('welcome');
});

// Route::get('/test-email', function () {
//     $invoice = \App\Models\Facture::with('client', 'items.product')->first();
    
//     if (!$invoice) {
//         return 'No invoice found';
//     }
    
//     try {
//         Mail::to('test@example.com')->send(
//             new \App\Mail\InvoiceMail($invoice, 'Test message', null)
//         );
//         return 'Email sent successfully!';
//     } catch (\Exception $e) {
//         return 'Error: ' . $e->getMessage();
//     }
// });

// Test route for SMS payment reminders
Route::get('/test-sms/{invoice}', function ($invoiceId) {
    $invoice = Facture::find($invoiceId);
    
    if (!$invoice) {
        return response()->json(['error' => 'Invoice not found'], 404);
    }
    
    $smsService = new \App\Services\SmsService();
    
    // Test 1: Vérifier la configuration
    $configTest = $smsService->validateConfiguration();
    
    // Test 2: Tester la connexion
    $connectionTest = $smsService->testConnection();
    
    // Test 3: Envoyer le rappel
    $result = $smsService->sendPaymentReminder($invoice);
    
    return response()->json([
        'config_test' => $configTest,
        'connection_test' => $connectionTest,
        'reminder_result' => $result,
        'invoice_data' => [
            'id' => $invoice->id,
            'numero' => $invoice->numero,
            'client' => $invoice->client ? [
                'id' => $invoice->client->id,
                'name' => $invoice->client->raison_sociale ?? $invoice->client->nom,
                'phone' => $invoice->client->phone
            ] : null
        ]
    ]);
});

Route::get('/test-payment-email/{paymentId}', function ($paymentId) {
    try {
        $payment = Paiement::with(['facture.client'])->findOrFail($paymentId);
        
        $testEmail = 'test@example.com'; // Change this to your email
        
        $emailData = [
            'payment' => $payment,
            'custom_message' => 'This is a test payment receipt email.',
            'subject' => 'Test Payment Receipt - ' . date('H:i:s'),
            'include_pdf' => false // Set to false for faster testing
        ];
        
        Mail::to($testEmail)->send(new PaymentReceipt($emailData));
        
        return response()->json([
            'success' => true,
            'message' => 'Payment receipt email sent to ' . $testEmail,
            'payment' => $payment
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Email failed: ' . $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});