<?php

namespace App\Http\Controllers;

use App\Models\Paiement;
use App\Models\Facture;
use App\Models\EmailHistory;
use App\Mail\PaymentReceipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth; 
use Barryvdh\DomPDF\Facade\Pdf;

class PaymentController extends Controller
{
    /**
     * Display a listing of payments
     */
    public function index()
    {
        try {
            $paiements = Paiement::with(['facture.client'])
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $paiements
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching payments: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des paiements'
            ], 500);
        }
    }

    /**
     * Show a single payment
     */
    public function show($id)
    {
        try {
            $paiement = Paiement::with(['facture.client'])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $paiement
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching payment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Paiement non trouvé'
            ], 404);
        }
    }

    /**
     * Store a new payment - UPDATED TO HANDLE ALL PAYMENT DETAILS
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'facture_id' => 'nullable|exists:factures,id',
            'date_paiement' => 'required|date',
            'montant' => 'required|numeric|min:0.01',
            'methode' => 'required|in:especes,virement,cheque,carte,paypal,autre',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'client_id' => 'nullable|exists:clients,id',
            'client_name' => 'nullable|string',
            'client_email' => 'nullable|email',
            'facture_numero' => 'nullable|string',
            'statut' => 'nullable|in:confirme,pending,failed,cancelled',
            'carte_details' => 'nullable|array',
            'cheque_details' => 'nullable|array',
            'virement_details' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Prepare payment data
            $paymentData = [
                'facture_id' => $request->facture_id,
                'date_paiement' => $request->date_paiement,
                'montant' => $request->montant,
                'methode' => $request->methode,
                'reference' => $request->reference,
                'notes' => $request->notes,
                'client_id' => $request->client_id,
                'client_name' => $request->client_name,
                'client_email' => $request->client_email,
                'facture_numero' => $request->facture_numero,
                'statut' => $request->statut ?? 'confirme'
            ];

            // Add payment method specific details
            if ($request->methode === 'carte' && $request->has('carte_details')) {
                $paymentData['carte_details'] = json_encode($request->carte_details);
            }
            
            if ($request->methode === 'cheque' && $request->has('cheque_details')) {
                $paymentData['cheque_details'] = json_encode($request->cheque_details);
            }
            
            if ($request->methode === 'virement' && $request->has('virement_details')) {
                $paymentData['virement_details'] = json_encode($request->virement_details);
            }

            // Create the payment
            $paiement = Paiement::create($paymentData);
            
            // Update invoice if facture_id is provided
            if ($request->facture_id) {
                $facture = Facture::with('client')->findOrFail($request->facture_id);
                
                $montantTotal = $facture->montant_ttc;
                $montantDejaPaye = $facture->montant_paye ?? 0;
                $nouveauMontantPaye = $montantDejaPaye + $request->montant;
                
                // Check if payment amount exceeds invoice total
                if ($nouveauMontantPaye > $montantTotal) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Le montant du paiement dépasse le montant total de la facture. Maximum autorisé: ' . ($montantTotal - $montantDejaPaye) . ' DH'
                    ], 422);
                }
                
                // Update invoice payment amount and status
                $facture->montant_paye = $nouveauMontantPaye;
                
                // Determine new invoice status
                if ($nouveauMontantPaye >= $montantTotal) {
                    $facture->statut = 'payee';
                } elseif ($nouveauMontantPaye > 0) {
                    $facture->statut = 'partiel';
                }
                
                $facture->save();
            }
            
            $paiement->load(['facture.client', 'client']);
            
            DB::commit();

            Log::info('✅ Payment created successfully', [
                'payment_id' => $paiement->id,
                'methode' => $paiement->methode,
                'montant' => $paiement->montant
            ]);

            return response()->json([
                'success' => true,
                'data' => $paiement,
                'message' => 'Paiement créé avec succès'
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error creating payment: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du paiement: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a payment - CORRECTED TO UPDATE INVOICE AMOUNTS
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'date_paiement' => 'sometimes|date',
            'montant' => 'sometimes|numeric|min:0.01',
            'methode' => 'sometimes|in:especes,virement,cheque,carte,autre',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $paiement = Paiement::with('facture')->findOrFail($id);
            $facture = $paiement->facture;
            
            $ancienMontant = $paiement->montant;
            
            // Update payment
            $paiement->update($request->all());
            
            // If amount changed, update invoice
            if ($request->has('montant') && $request->montant != $ancienMontant) {
                $difference = $request->montant - $ancienMontant;
                
                // Update invoice paid amount
                $facture->montant_paye = ($facture->montant_paye ?? 0) + $difference;
                
                // Recalculate invoice status
                $montantTotal = $facture->montant_ttc;
                $nouveauMontantPaye = $facture->montant_paye;
                
                if ($nouveauMontantPaye >= $montantTotal) {
                    $facture->statut = 'payee';
                } elseif ($nouveauMontantPaye > 0) {
                    $facture->statut = 'partiel';
                } else {
                    // If no payment left, set to original status
                    $facture->statut = $facture->statut_original ?? 'envoyee';
                }
                
                $facture->save();
            }
            
            $paiement->load(['facture.client']);
            
            DB::commit();

            return response()->json([
                'success' => true,
                'data' => $paiement,
                'message' => 'Paiement mis à jour avec succès'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating payment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du paiement'
            ], 500);
        }
    }

    /**
     * Delete a payment - CORRECTED TO UPDATE INVOICE AMOUNTS
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $paiement = Paiement::with('facture')->findOrFail($id);
            $facture = $paiement->facture;
            
            // Store payment amount before deletion
            $montantPaiement = $paiement->montant;
            
            // Delete payment
            $paiement->delete();
            
            // Update invoice paid amount
            $facture->montant_paye = max(0, ($facture->montant_paye ?? 0) - $montantPaiement);
            
            // Recalculate invoice status
            $montantTotal = $facture->montant_ttc;
            $nouveauMontantPaye = $facture->montant_paye;
            
            if ($nouveauMontantPaye >= $montantTotal) {
                $facture->statut = 'payee';
            } elseif ($nouveauMontantPaye > 0) {
                $facture->statut = 'partiel';
            } else {
                // If no payment left, set to original status
                $facture->statut = $facture->statut_original ?? 'envoyee';
            }
            
            $facture->save();
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Paiement supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting payment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du paiement'
            ], 500);
        }
    }

    /**
     * Get payments for a specific invoice
     */
    public function getInvoicePayments($invoiceId)
    {
        try {
            $paiements = Paiement::where('facture_id', $invoiceId)
                ->orderBy('date_paiement', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $paiements
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching invoice payments: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des paiements'
            ], 500);
        }
    }

    /**
     * Get payments for a specific client - ADD THIS METHOD
     */
    public function getClientPayments(Request $request, $clientId)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $query = Paiement::with(['facture.client'])
                ->whereHas('facture', function($q) use ($clientId, $user) {
                    $q->where('client_id', $clientId)
                      ->where('user_id', $user->id);
                });

            // Apply search if provided
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                      ->orWhere('methode', 'like', "%{$search}%")
                      ->orWhere('statut', 'like', "%{$search}%");
                });
            }

            // Filter by status
            if ($request->has('statut') && $request->statut !== 'all') {
                $query->where('statut', $request->statut);
            }

            // Filter by date range
            if ($request->has('from_date') && $request->from_date) {
                $query->where('date_paiement', '>=', $request->from_date);
            }

            if ($request->has('to_date') && $request->to_date) {
                $query->where('date_paiement', '<=', $request->to_date);
            }

            // If no pagination requested, return all results for client profile
            if ($request->has('no_pagination') && $request->no_pagination) {
                $payments = $query->orderBy('date_paiement', 'desc')->get();
                
                return response()->json([
                    'success' => true,
                    'data' => $payments,
                    'meta' => [
                        'total' => $payments->count(),
                    ]
                ]);
            }

            // Pagination
            $perPage = $request->input('per_page', 15);
            $payments = $query->orderBy('date_paiement', 'desc')->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $payments->items(),
                'meta' => [
                    'current_page' => $payments->currentPage(),
                    'last_page' => $payments->lastPage(),
                    'per_page' => $payments->perPage(),
                    'total' => $payments->total(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Error fetching client payments: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des paiements',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get payment statistics
     */
    public function getStatistics()
    {
        try {
            $today = now()->toDateString();
            $startOfWeek = now()->startOfWeek()->toDateString();
            $startOfMonth = now()->startOfMonth()->toDateString();
            $startOfYear = now()->startOfYear()->toDateString();

            $stats = [
                'total' => Paiement::count(),
                'total_amount' => Paiement::sum('montant'),
                'today' => [
                    'count' => Paiement::whereDate('date_paiement', $today)->count(),
                    'amount' => Paiement::whereDate('date_paiement', $today)->sum('montant')
                ],
                'this_week' => [
                    'count' => Paiement::whereDate('date_paiement', '>=', $startOfWeek)->count(),
                    'amount' => Paiement::whereDate('date_paiement', '>=', $startOfWeek)->sum('montant')
                ],
                'this_month' => [
                    'count' => Paiement::whereDate('date_paiement', '>=', $startOfMonth)->count(),
                    'amount' => Paiement::whereDate('date_paiement', '>=', $startOfMonth)->sum('montant')
                ],
                'this_year' => [
                    'count' => Paiement::whereDate('date_paiement', '>=', $startOfYear)->count(),
                    'amount' => Paiement::whereDate('date_paiement', '>=', $startOfYear)->sum('montant')
                ],
                'by_method' => Paiement::select('methode', DB::raw('COUNT(*) as count'), DB::raw('SUM(montant) as amount'))
                    ->groupBy('methode')
                    ->get()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching payment statistics: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statistiques'
            ], 500);
        }
    }

    /**
     * Send payment receipt via email
     */
    public function sendReceiptEmail(Request $request)
    {
        // Use Auth facade for better IDE support
        $isAuthenticated = Auth::check();
        $userId = Auth::id();
        
        // Log authentication info
        Log::info('=== SEND RECEIPT EMAIL REQUEST ===');
        Log::info('Auth check:', ['authenticated' => $isAuthenticated]);
        Log::info('User:', ['user_id' => $userId]);
        Log::info('Request data:', $request->except(['message'])); 
        Log::info('Headers:', [
            'Authorization' => $request->header('Authorization') ? 'Present' : 'Missing',
            'Accept' => $request->header('Accept'),
            'Content-Type' => $request->header('Content-Type')
        ]);

        // Check authentication
        if (!$isAuthenticated) {
            Log::error('Authentication failed - no user authenticated');
            return response()->json([
                'success' => false,
                'message' => 'Non authentifié. Veuillez vous reconnecter.',
                'error_code' => 'UNAUTHENTICATED'
            ], 401);
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            'payment_id' => 'required|exists:paiements,id',
            'to' => 'required|email|max:255',
            'subject' => 'required|string|max:200',
            'message' => 'required|string',
            'include_pdf' => 'nullable|boolean',
            'cc' => 'nullable|string',
            'bcc' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            Log::error('Validation failed', ['errors' => $validator->errors()]);
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
                'message' => 'Erreur de validation'
            ], 422);
        }

        try {
            // Get payment with relationships
            $payment = Paiement::with(['facture.client'])
                ->findOrFail($request->payment_id);

            Log::info('Payment loaded', [
                'payment_id' => $payment->id,
                'has_facture' => !is_null($payment->facture),
                'has_client' => !is_null($payment->facture->client ?? null)
            ]);

            // Prepare email data
            $emailData = [
                'payment' => $payment,
                'custom_message' => $request->message,
                'subject' => $request->subject,
                'include_pdf' => $request->include_pdf ?? true
            ];

            // Prepare recipients
            $recipients = [$request->to];
            $cc = $request->cc ? array_map('trim', explode(',', $request->cc)) : [];
            $bcc = $request->bcc ? array_map('trim', explode(',', $request->bcc)) : [];

            Log::info('Sending email', [
                'to' => $recipients,
                'cc' => $cc,
                'bcc' => $bcc,
                'mail_driver' => config('mail.default')
            ]);

            // Send email
            $mail = Mail::to($recipients);
            
            if (!empty($cc)) {
                $mail->cc($cc);
            }
            
            if (!empty($bcc)) {
                $mail->bcc($bcc);
            }
            
            $mail->send(new PaymentReceipt($emailData));

            Log::info('Email sent successfully');

            // Log email in database
            $this->logEmailHistory(
                $payment->id,                     // paymentId
                $request->to,                     // recipient (primary email)
                $request->subject,                // subject
                'sent',                           // status
                implode(',', $recipients),        // to (comma-separated)
                $cc ? implode(',', $cc) : null,   // cc (comma-separated)
                $bcc ? implode(',', $bcc) : null, // bcc (comma-separated)
                null                              // error (null for success)
            );

            return response()->json([
                'success' => true,
                'message' => 'Email envoyé avec succès !',
                'data' => [
                    'payment_id' => $payment->id,
                    'sent_to' => $request->to,
                    'sent_at' => now()->toDateTimeString()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Email sending failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Log failed attempt
            if (isset($payment)) {
                $this->logEmailHistory(
                    $request->payment_id,      // paymentId
                    $request->to,              // recipient
                    $request->subject,         // subject
                    'failed',                  // status
                    $request->to,              // to
                    $request->cc,              // cc (original string)
                    $request->bcc,             // bcc (original string)
                    $e->getMessage()           // error message
                );
            } else {
                // If payment not loaded, log with minimal info
                $this->logEmailHistory(
                    $request->payment_id,
                    $request->to,
                    $request->subject,
                    'failed',
                    $request->to,
                    $request->cc,
                    $request->bcc,
                    'Payment not found or error: ' . $e->getMessage()
                );
            }

            return response()->json([
                'success' => false,
                'message' => 'Échec de l\'envoi: ' . $e->getMessage(),
                'error_details' => config('app.debug') ? $e->getTraceAsString() : null
            ], 500);
        }
    }

    /**
     * Send payment reminder
     */
    public function sendReminder(Request $request)
    {
        Log::info('Payment reminder request received', $request->all());

        $validator = Validator::make($request->all(), [
            'payment_id' => 'required|exists:paiements,id',
            'to' => 'required|email',
            'reminder_type' => 'required|in:gentle,friendly,urgent'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $payment = Paiement::with(['facture.client'])
                ->findOrFail($request->payment_id);

            // Prepare reminder message based on type
            $reminderMessages = [
                'gentle' => 'Rappel doux - Paiement facture ' . ($payment->facture->numero ?? ''),
                'friendly' => 'Rappel amical - Paiement en attente',
                'urgent' => 'URGENT - Paiement en retard'
            ];

            $subject = $reminderMessages[$request->reminder_type];
            
            // Prepare reminder message
            $message = $this->prepareReminderMessage($payment, $request->reminder_type);
            
            // Send email using PaymentReceipt mail class
            Mail::to($request->to)->send(new PaymentReceipt([
                'payment' => $payment,
                'subject' => $subject,
                'custom_message' => $message,
                'include_pdf' => false
            ]));

            // Log email in database
            $this->logEmailHistory(
                $payment->id,
                $request->to,
                $subject,
                'sent',
                $request->to,
                null,
                null,
                null
            );

            Log::info('Reminder sent successfully', [
                'payment_id' => $payment->id,
                'type' => $request->reminder_type
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Rappel envoyé avec succès !'
            ]);

        } catch (\Exception $e) {
            Log::error('Reminder sending failed: ' . $e->getMessage());
            
            // Log failed attempt
            $this->logEmailHistory(
                $request->payment_id,
                $request->to,
                isset($reminderMessages[$request->reminder_type]) ? $reminderMessages[$request->reminder_type] : 'Reminder',
                'failed',
                $request->to,
                null,
                null,
                $e->getMessage()
            );
            
            return response()->json([
                'success' => false,
                'message' => 'Échec de l\'envoi du rappel: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get payment details for email
     */
    public function getPaymentEmailData($id)
    {
        try {
            $payment = Paiement::with(['facture.client'])
                ->findOrFail($id);

            // Prepare default message
            $defaultSubject = 'Reçu de paiement - Facture ' . ($payment->facture->numero ?? 'N/A');
            $defaultMessage = $this->prepareDefaultEmailMessage($payment);

            return response()->json([
                'success' => true,
                'data' => [
                    'payment' => $payment,
                    'default_subject' => $defaultSubject,
                    'default_message' => $defaultMessage,
                    'client_email' => $payment->facture->client->email ?? null,
                    'client_name' => $payment->facture->client->nom ?? 'Client'
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Paiement non trouvé'
            ], 404);
        }
    }

    /**
     * Get email history for a payment
     */
    public function getEmailHistory($paymentId)
    {
        try {
            $history = EmailHistory::where('payment_id', $paymentId)
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $history
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération de l\'historique'
            ], 500);
        }
    }

    /**
     * Prepare default email message
     */
    private function prepareDefaultEmailMessage($payment)
    {
        $methodLabels = [
            'especes' => 'Espèces',
            'virement' => 'Virement bancaire',
            'carte' => 'Carte bancaire',
            'cheque' => 'Chèque',
            'autre' => 'Autre'
        ];

        $method = $methodLabels[$payment->methode] ?? $payment->methode;
        $date = \Carbon\Carbon::parse($payment->date_paiement)->format('d/m/Y');
        $invoice = $payment->facture;
        $client = $invoice->client ?? null;

        $message = "Bonjour" . ($client ? " " . $client->nom : "") . ",\n\n";
        $message .= "Nous vous confirmons la réception de votre paiement pour la facture " . ($invoice->numero ?? 'N/A') . ".\n\n";
        $message .= "═══════════════════════════════════════\n";
        $message .= "DÉTAILS DU PAIEMENT\n";
        $message .= "═══════════════════════════════════════\n\n";
        $message .= "💰 Montant payé: " . number_format($payment->montant, 2) . " DH\n";
        $message .= "📅 Date du paiement: " . $date . "\n";
        $message .= "💳 Méthode de paiement: " . $method . "\n";
        $message .= "🔖 Référence: " . ($payment->reference ?? 'Non spécifiée') . "\n";
        $message .= "👤 Client: " . ($client->nom ?? 'Client') . "\n";
        $message .= "📄 Numéro de facture: " . ($invoice->numero ?? 'N/A') . "\n";
        $message .= "💰 Montant total facture: " . number_format($invoice->montant_ttc, 2) . " DH\n";
        $message .= "💰 Reste à payer: " . number_format(max(0, $invoice->montant_ttc - ($invoice->montant_paye ?? 0)), 2) . " DH\n\n";
        
        if ($payment->notes) {
            $message .= "📝 Notes:\n" . $payment->notes . "\n\n";
        }
        
        $message .= "═══════════════════════════════════════\n\n";
        $message .= "Ce paiement a été enregistré avec succès dans notre système.\n\n";
        $message .= "Merci pour votre confiance !\n\n";
        $message .= "Cordialement,\n";
        $message .= "L'équipe de gestion";

        return $message;
    }

    /**
     * Prepare reminder message
     */
    private function prepareReminderMessage($payment, $type)
    {
        $methodLabels = [
            'especes' => 'Espèces',
            'virement' => 'Virement bancaire',
            'carte' => 'Carte bancaire',
            'cheque' => 'Chèque',
            'autre' => 'Autre'
        ];

        $method = $methodLabels[$payment->methode] ?? $payment->methode;
        $date = \Carbon\Carbon::parse($payment->date_paiement)->format('d/m/Y');
        $invoice = $payment->facture;
        $client = $invoice->client ?? null;

        $greetings = [
            'gentle' => "Bonjour" . ($client ? " " . $client->nom : "") . ",\n\nCeci est un rappel doux concernant votre paiement.",
            'friendly' => "Bonjour" . ($client ? " " . $client->nom : "") . ",\n\nRappel amical concernant votre paiement en attente.",
            'urgent' => "Bonjour" . ($client ? " " . $client->nom : "") . ",\n\nURGENT - Votre paiement est en retard."
        ];

        $message = $greetings[$type] . "\n\n";
        $message .= "═══════════════════════════════════════\n";
        $message .= "DÉTAILS DU PAIEMENT\n";
        $message .= "═══════════════════════════════════════\n\n";
        $message .= "💰 Montant à payer: " . number_format($payment->montant, 2) . " DH\n";
        $message .= "📅 Date du paiement: " . $date . "\n";
        $message .= "💳 Méthode de paiement: " . $method . "\n";
        $message .= "🔖 Référence: " . ($payment->reference ?? 'Non spécifiée') . "\n";
        $message .= "👤 Client: " . ($client->nom ?? 'Client') . "\n";
        $message .= "📄 Numéro de facture: " . ($invoice->numero ?? 'N/A') . "\n";
        $message .= "💰 Montant total facture: " . number_format($invoice->montant_ttc, 2) . " DH\n";
        $message .= "💰 Déjà payé: " . number_format($invoice->montant_paye ?? 0, 2) . " DH\n";
        $message .= "💰 Reste à payer: " . number_format(max(0, $invoice->montant_ttc - ($invoice->montant_paye ?? 0)), 2) . " DH\n\n";
        $message .= "Merci de régulariser votre situation.\n\n";
        $message .= "Cordialement,\n";
        $message .= "L'équipe de gestion";

        return $message;
    }

    /**
     * Log email history
     */
    private function logEmailHistory($paymentId, $recipient, $subject, $status, $to = null, $cc = null, $bcc = null, $error = null)
    {
        try {
            // Use Auth facade for better IDE support
            $sentBy = Auth::id();
            
            EmailHistory::create([
                'payment_id' => $paymentId,
                'recipient' => $recipient,
                'to' => $to,
                'cc' => $cc,
                'bcc' => $bcc,
                'subject' => $subject,
                'status' => $status,
                'error_message' => $error,
                'sent_by' => $sentBy
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to log email history: ' . $e->getMessage());
        }
    }

    /**
     * Search payments with filters
     */
    public function search(Request $request)
    {
        try {
            $query = Paiement::with(['facture.client']);
            
            // Date range filter
            if ($request->has('date_from')) {
                $query->whereDate('date_paiement', '>=', $request->date_from);
            }
            
            if ($request->has('date_to')) {
                $query->whereDate('date_paiement', '<=', $request->date_to);
            }
            
            // Method filter
            if ($request->has('methode') && $request->methode != 'all') {
                $query->where('methode', $request->methode);
            }
            
            // Invoice filter
            if ($request->has('facture_id')) {
                $query->where('facture_id', $request->facture_id);
            }
            
            // Client filter
            if ($request->has('client_id')) {
                $query->whereHas('facture', function($q) use ($request) {
                    $q->where('client_id', $request->client_id);
                });
            }
            
            // Amount range filter
            if ($request->has('min_amount')) {
                $query->where('montant', '>=', $request->min_amount);
            }
            
            if ($request->has('max_amount')) {
                $query->where('montant', '<=', $request->max_amount);
            }
            
            // Search term
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('reference', 'LIKE', "%{$search}%")
                      ->orWhere('notes', 'LIKE', "%{$search}%")
                      ->orWhereHas('facture', function($q2) use ($search) {
                          $q2->where('numero', 'LIKE', "%{$search}%");
                      })
                      ->orWhereHas('facture.client', function($q3) use ($search) {
                          $q3->where('nom', 'LIKE', "%{$search}%")
                             ->orWhere('raison_sociale', 'LIKE', "%{$search}%")
                             ->orWhere('email', 'LIKE', "%{$search}%");
                      });
                });
            }
            
            // Sorting
            $sortField = $request->get('sort_field', 'date_paiement');
            $sortDirection = $request->get('sort_direction', 'desc');
            $query->orderBy($sortField, $sortDirection);
            
            $paiements = $query->get();
            
            return response()->json([
                'success' => true,
                'data' => $paiements
            ]);
        } catch (\Exception $e) {
            Log::error('Error searching payments: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la recherche des paiements'
            ], 500);
        }
    }

    /**
     * Export payments to CSV
     */
    public function export(Request $request)
    {
        try {
            $query = Paiement::with(['facture.client']);
            
            // Apply filters if provided
            if ($request->has('date_from')) {
                $query->whereDate('date_paiement', '>=', $request->date_from);
            }
            
            if ($request->has('date_to')) {
                $query->whereDate('date_paiement', '<=', $request->date_to);
            }
            
            $paiements = $query->orderBy('date_paiement', 'desc')->get();
            
            $csvData = [];
            $csvData[] = ['Référence', 'Date', 'Client', 'Facture', 'Méthode', 'Montant (DH)', 'Notes'];
            
            foreach ($paiements as $payment) {
                $csvData[] = [
                    $payment->reference ?? 'N/A',
                    \Carbon\Carbon::parse($payment->date_paiement)->format('d/m/Y'),
                    $payment->facture->client->nom ?? 'Client',
                    $payment->facture->numero ?? 'N/A',
                    $this->getMethodLabel($payment->methode),
                    number_format($payment->montant, 2),
                    $payment->notes ?? ''
                ];
            }
            
            $filename = 'paiements_' . date('Y-m-d_His') . '.csv';
            
            return response()->streamDownload(function() use ($csvData) {
                $handle = fopen('php://output', 'w');
                foreach ($csvData as $row) {
                    fputcsv($handle, $row, ';');
                }
                fclose($handle);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error exporting payments: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'exportation des paiements'
            ], 500);
        }
    }

    /**
     * Helper method to get payment method label
     */
    private function getMethodLabel($method)
    {
        $labels = [
            'especes' => 'Espèces',
            'virement' => 'Virement',
            'cheque' => 'Chèque',
            'carte' => 'Carte bancaire',
            'autre' => 'Autre'
        ];
        
        return $labels[$method] ?? $method;
    }

    /**
     * Return structured receipt data for a single payment.
     * Used by /paiements/{id}/receipt API route.
     */
    public function getReceipt($id)
    {
        try {
            $payment = Paiement::with(['facture.client'])->findOrFail($id);

            // Decode JSON fields if they exist and are strings
            $chequeDetails = null;
            $carteDetails = null;
            $virementDetails = null;

            if ($payment->cheque_details) {
                $chequeDetails = is_string($payment->cheque_details)
                    ? json_decode($payment->cheque_details, true)
                    : $payment->cheque_details;
            }

            if ($payment->carte_details) {
                $carteDetails = is_string($payment->carte_details)
                    ? json_decode($payment->carte_details, true)
                    : $payment->carte_details;
            }

            if ($payment->virement_details) {
                $virementDetails = is_string($payment->virement_details)
                    ? json_decode($payment->virement_details, true)
                    : $payment->virement_details;
            }

            $invoice = $payment->facture;
            $client = $invoice ? $invoice->client : (object) [
                'nom' => $payment->client_name ?? 'Client',
                'raison_sociale' => $payment->client_name ?? 'Client',
                'email' => $payment->client_email ?? null,
                'telephone' => null,
                'adresse' => null,
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'payment' => $payment,
                    'invoice' => $invoice,
                    'client' => $client,
                    'cheque_details' => $chequeDetails,
                    'carte_details' => $carteDetails,
                    'virement_details' => $virementDetails,
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('❌ Payment not found for receipt: ' . $id);
            return response()->json([
                'success' => false,
                'message' => 'Paiement non trouvé',
            ], 404);
        } catch (\Exception $e) {
            Log::error('❌ Error building payment receipt data: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du reçu de paiement',
            ], 500);
        }
    }

    /**
     * Download the receipt PDF for a payment.
     * This wraps the existing generatePdf() logic for /paiements/{id}/receipt/pdf route.
     */
    public function downloadReceiptPdf(Request $request, $id)
    {
        // Reuse the robust PDF generation logic
        return $this->generatePdf($request, $id);
    }

    /**
     * Generate PDF receipt for a payment - UPDATED WITH BETTER ERROR HANDLING
     */
    public function generatePdf(Request $request, $id)
    {
        try {
            Log::info('🔵 Generating PDF for payment: ' . $id);
            
            // Get payment with relationships - include invoice items for receipt details
            $payment = Paiement::with(['facture.client', 'facture.items'])
                ->findOrFail($id);

            Log::info('✅ Payment loaded:', [
                'id' => $payment->id,
                'montant' => $payment->montant,
                'has_facture' => !is_null($payment->facture),
                'facture_id' => $payment->facture_id
            ]);

            // Decode JSON fields if they exist and are strings
            $chequeDetails = null;
            $carteDetails = null;
            $virementDetails = null;

            if ($payment->cheque_details) {
                $chequeDetails = is_string($payment->cheque_details) 
                    ? json_decode($payment->cheque_details, true) 
                    : $payment->cheque_details;
            }
            
            if ($payment->carte_details) {
                $carteDetails = is_string($payment->carte_details) 
                    ? json_decode($payment->carte_details, true) 
                    : $payment->carte_details;
            }
            
            if ($payment->virement_details) {
                $virementDetails = is_string($payment->virement_details) 
                    ? json_decode($payment->virement_details, true) 
                    : $payment->virement_details;
            }

            // Get invoice from relationship or fallback
            $invoice = $payment->facture;
            $client = null;
            
            if ($invoice) {
                $client = $invoice->client;
            } else {
                // If no invoice, try to get client from payment data
                $client = (object)[
                    'nom' => $payment->client_name ?? 'Client',
                    'raison_sociale' => $payment->client_name ?? 'Client',
                    'email' => $payment->client_email ?? null,
                    'telephone' => null,
                    'adresse' => null
                ];
            }

            // Load company information linked to the authenticated user (same logic as invoices)
            $user = Auth::user();
            $company = null;
            if ($user) {
                $company = \App\Models\Company::where('user_id', $user->id)->first();
            }

            if (!$company) {
                // Fallback minimal company object if none configured
                $company = (object) [
                    'raison_sociale' => $user->company_name ?? 'VOTRE ENTREPRISE',
                    'adresse' => $user->address ?? null,
                    'telephone' => $user->phone ?? null,
                    'email' => $user->email ?? null,
                    'logo' => $user->logo ?? null,
                    'ice' => $user->ice ?? null,
                    'rc' => $user->rc ?? null,
                    'if' => null,
                    'website' => null,
                ];
            }

            // Format data for the blade template
            $data = [
                'payment' => $payment,
                'invoice' => $invoice,
                'client' => $client,
                'company' => $company,
                'date' => now()->format('d/m/Y H:i'),
                'methodLabels' => [
                    'especes' => 'Espèces',
                    'virement' => 'Virement bancaire',
                    'carte' => 'Carte bancaire',
                    'cheque' => 'Chèque',
                    'paypal' => 'PayPal',
                    'autre' => 'Autre'
                ],
                'cheque_details' => $chequeDetails,
                'carte_details' => $carteDetails,
                'virement_details' => $virementDetails
            ];

            Log::info('📄 Generating PDF with data:', [
                'has_client' => !is_null($data['client']),
                'has_invoice' => !is_null($data['invoice']),
                'method' => $payment->methode
            ]);

            // Generate PDF using the correct view path
            $pdf = Pdf::loadView('pdf.receipt', $data);
            
            // Use a narrow custom paper size to mimic a thermal receipt
            // Approx. 80mm width in points (1pt = 1/72 inch)
            $pdf->setPaper([0, 0, 226.77, 800], 'portrait');
            $pdf->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
                'enable_php' => true,
                'dpi' => 150,
            ]);
            
            $filename = 'recu_paiement_' . ($payment->reference ?? $payment->id) . '.pdf';
            
            Log::info('✅ PDF generated successfully: ' . $filename);
            
            // Return PDF as download with proper headers
            return response()->streamDownload(
                function () use ($pdf) {
                    echo $pdf->output();
                },
                $filename,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                ]
            );
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('❌ Payment not found: ' . $id);
            return response()->json([
                'success' => false,
                'message' => 'Paiement non trouvé'
            ], 404);
            
        } catch (\Exception $e) {
            Log::error('❌ PDF generation error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du PDF: ' . $e->getMessage(),
                'error_details' => config('app.debug') ? [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ] : null
            ], 500);
        }
    }

    /**
     * Generate PDF receipt for multiple payments
     */
    public function generateMultiplePDF(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_ids' => 'required|array',
            'payment_ids.*' => 'exists:paiements,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $payments = Paiement::with(['facture.client'])
                ->whereIn('id', $request->payment_ids)
                ->orderBy('date_paiement', 'desc')
                ->get();

            if ($payments->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun paiement trouvé'
                ], 404);
            }

            // Decode JSON fields for each payment
            $payments->each(function ($payment) {
                if ($payment->cheque_details && is_string($payment->cheque_details)) {
                    $payment->cheque_details = json_decode($payment->cheque_details, true);
                }
                
                if ($payment->carte_details && is_string($payment->carte_details)) {
                    $payment->carte_details = json_decode($payment->carte_details, true);
                }
                
                if ($payment->virement_details && is_string($payment->virement_details)) {
                    $payment->virement_details = json_decode($payment->virement_details, true);
                }
            });

            $data = [
                'payments' => $payments,
                'total_amount' => $payments->sum('montant'),
                'date' => now()->format('d/m/Y H:i'),
                'methodLabels' => [
                    'especes' => 'Espèces',
                    'virement' => 'Virement bancaire',
                    'carte' => 'Carte bancaire',
                    'cheque' => 'Chèque',
                    'paypal' => 'PayPal',
                    'autre' => 'Autre'
                ]
            ];

            $pdf = Pdf::loadView('receipts.multiple', $data);
            $pdf->setPaper('A4', 'portrait');
            
            $filename = 'recus_paiements_' . date('Y-m-d_His') . '.pdf';
            
            return $pdf->download($filename);
            
        } catch (\Exception $e) {
            Log::error('Multiple PDF generation error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du PDF'
            ], 500);
        }
    }

    /**
     * Get payment summary report
     */
    public function getPaymentSummaryReport(Request $request)
    {
        try {
            $query = Paiement::with(['facture.client']);
            
            // Date range filter
            if ($request->has('start_date')) {
                $query->whereDate('date_paiement', '>=', $request->start_date);
            }
            
            if ($request->has('end_date')) {
                $query->whereDate('date_paiement', '<=', $request->end_date);
            }
            
            // Client filter
            if ($request->has('client_id')) {
                $query->whereHas('facture', function($q) use ($request) {
                    $q->where('client_id', $request->client_id);
                });
            }
            
            $payments = $query->orderBy('date_paiement', 'desc')->get();
            
            $summary = [
                'total_payments' => $payments->count(),
                'total_amount' => $payments->sum('montant'),
                'payments_by_method' => $payments->groupBy('methode')->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('montant')
                    ];
                }),
                'payments_by_client' => $payments->groupBy(function($payment) {
                    return $payment->facture->client->nom ?? 'Unknown';
                })->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('montant')
                    ];
                })
            ];
            
            return response()->json([
                'success' => true,
                'data' => $summary
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error generating payment summary: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du rapport'
            ], 500);
        }
    }
}