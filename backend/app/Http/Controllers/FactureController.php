<?php
namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Paiement;
use App\Models\Avoir;
use App\Models\FactureItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\InvoiceMail;
use App\Services\SmsService;
use Illuminate\Support\Facades\Auth;

class FactureController extends Controller
{
 /**
 * GET /api/factures
 * List invoices with optional filters
 */
public function index(Request $request)
{
    $user = $request->user();
    
    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not authenticated'
        ], 401);
    }

    $query = Facture::with(['client', 'items.product', 'paiements'])
        ->where('user_id', $user->id)
        ->orderBy('created_at', 'desc');

    // Filter by status
    if ($request->has('statut') && $request->statut !== 'all') {
        if ($request->statut === 'en_retard') {
            $query->where('statut', '!=', 'payee')
                  ->where('date_echeance', '<', now())
                  ->whereNotNull('date_echeance');
        } else {
            $query->where('statut', $request->statut);
        }
    }

    // Filter by client ID
    if ($request->has('client_id') && $request->client_id) {
        $query->where('client_id', $request->client_id);
    }

    // Filter by date range (date_emission)
    if ($request->has('from_date') && $request->from_date) {
        $query->where('date_emission', '>=', $request->from_date);
    }

    if ($request->has('to_date') && $request->to_date) {
        $query->where('date_emission', '<=', $request->to_date);
    }

    // Search by invoice number
    if ($request->has('search') && $request->search) {
        $query->where('numero', 'like', '%' . $request->search . '%');
    }

    // Filter by due date range
    if ($request->has('due_from') && $request->due_from) {
        $query->where('date_echeance', '>=', $request->due_from);
    }

    if ($request->has('due_to') && $request->due_to) {
        $query->where('date_echeance', '<=', $request->due_to);
    }

    // Get per_page from request, validate and limit
    $perPage = $request->input('per_page', 15);
    $perPage = min(max(1, (int)$perPage), 100); // Ensure between 1-100

    // Paginate results
    $invoices = $query->paginate($perPage);

    // Return consistent response format
    return response()->json([
        'success' => true,
        'message' => 'Factures récupérées avec succès',
        'data' => $invoices->items(),
        'meta' => [
            'current_page' => $invoices->currentPage(),
            'last_page' => $invoices->lastPage(),
            'per_page' => $invoices->perPage(),
            'total' => $invoices->total(),
            'from' => $invoices->firstItem(),
            'to' => $invoices->lastItem(),
        ]
    ]);
}
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'devis_id' => 'nullable|exists:devis,id',
            'date_emission' => 'required|date',
            'date_echeance' => 'nullable|date',
            'montant_ht' => 'required|numeric|min:0',
            'montant_tva' => 'required|numeric|min:0',
            'montant_ttc' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'conditions' => 'nullable|string',
            'mentions_legales' => 'nullable|string',
            'logo_url' => 'nullable|url',
            'numero' => 'nullable|string|max:50',
            'statut' => 'required|string|in:brouillon,envoyee,payee,en_retard,annulee',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price_ht' => 'required|numeric|min:0',
            'items.*.tva_rate' => 'required|numeric|min:0|max:100',
            'items.*.discount' => 'nullable|numeric|min:0|max:100',
            'items.*.montant_ht' => 'required|numeric|min:0',
            'items.*.montant_tva' => 'required|numeric|min:0',
            'items.*.montant_ttc' => 'required|numeric|min:0',
        ]);

        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            DB::beginTransaction();

            // Generate invoice number
            if ($request->has('numero') && !empty($request->numero)) {
                $numero = $request->numero;
            } else {
                $lastInvoice = Facture::where('user_id', $user->id)
                    ->orderBy('id', 'desc')
                    ->first();
                
                $numero = 'FACT-' . date('Y') . '-' . str_pad(($lastInvoice ? $lastInvoice->id : 0) + 1, 5, '0', STR_PAD_LEFT);
            }

            // Use the validated status from request
            $statut = $validated['statut'] ?? 'brouillon';

            Log::info('📝 Creating invoice with status', [
                'numero' => $numero,
                'statut_to_save' => $statut,
                'user_id' => $user->id
            ]);

            // Create the invoice with the CORRECT status
            $invoice = Facture::create([
                'numero' => $numero,
                'user_id' => $user->id,
                'client_id' => $validated['client_id'],
                'devis_id' => $validated['devis_id'] ?? null,
                'date_emission' => $validated['date_emission'],
                'date_echeance' => $validated['date_echeance'] ?? null,
                'montant_ht' => $validated['montant_ht'],
                'montant_tva' => $validated['montant_tva'],
                'montant_ttc' => $validated['montant_ttc'],
                'montant_paye' => 0,
                'montant_restant' => $validated['montant_ttc'],
                'notes' => $validated['notes'] ?? null,
                'conditions' => $validated['conditions'] ?? null,
                'mentions_legales' => $validated['mentions_legales'] ?? null,
                'logo_url' => $validated['logo_url'] ?? null,
                'statut' => $statut,
            ]);

            // Add items
            foreach ($validated['items'] as $itemData) {
                FactureItem::create([
                    'facture_id' => $invoice->id,
                    'product_id' => $itemData['product_id'] ?? null,
                    'designation' => $itemData['description'],
                    'description' => $itemData['description'],
                    'quantity' => $itemData['quantity'],
                    'price_ht' => $itemData['price_ht'],
                    'tva_rate' => $itemData['tva_rate'],
                    'discount' => $itemData['discount'] ?? 0,
                    'montant_ht' => $itemData['montant_ht'],
                    'montant_tva' => $itemData['montant_tva'],
                    'montant_ttc' => $itemData['montant_ttc']
                ]);
            }

            // Update devis status if converted from devis
            if ($validated['devis_id']) {
                $devis = Devis::find($validated['devis_id']);
                if ($devis) {
                    $devis->update(['statut' => 'converti']);
                }
            }

            // Set date_envoi if status is 'envoyee'
            if ($statut === 'envoyee') {
                $invoice->update(['date_envoi' => now()]);
            }

            DB::commit();

            // Load all relationships
            $invoice->load(['client', 'items.product', 'paiements']);

            Log::info('✅ Invoice created successfully', [
                'id' => $invoice->id,
                'numero' => $invoice->numero,
                'statut_saved' => $invoice->statut
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Facture créée avec succès',
                'data' => $invoice
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('❌ Invoice creation error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création de la facture',
                'error' => $e->getMessage(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $invoice = Facture::with(['client', 'items.product', 'paiements'])
            ->where('user_id', $user->id)
            ->find($id);

        if (!$invoice) {
            return response()->json([
                'success' => false,
                'message' => 'Facture non trouvée'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Facture récupérée avec succès',
            'data' => $invoice
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $invoice = Facture::where('user_id', $user->id)->find($id);

        if (!$invoice) {
            return response()->json([
                'success' => false,
                'message' => 'Facture non trouvée'
            ], 404);
        }

        // Vérifier si la facture peut être modifiée
        if ($invoice->statut !== 'brouillon') {
            return response()->json([
                'success' => false,
                'message' => 'Seules les factures brouillon peuvent être modifiées'
            ], 403);
        }

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'date_emission' => 'required|date',
            'date_echeance' => 'nullable|date',
            'montant_ht' => 'required|numeric|min:0',
            'montant_tva' => 'required|numeric|min:0',
            'montant_ttc' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'conditions' => 'nullable|string',
            'mentions_legales' => 'nullable|string',
            'logo_url' => 'nullable|url',
            'statut' => 'nullable|string|in:brouillon,envoyee,payee,en_retard,annulee',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|exists:facture_items,id',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price_ht' => 'required|numeric|min:0',
            'items.*.tva_rate' => 'required|numeric|min:0|max:100',
            'items.*.discount' => 'nullable|numeric|min:0|max:100',
            'items.*.montant_ht' => 'required|numeric|min:0',
            'items.*.montant_tva' => 'required|numeric|min:0',
            'items.*.montant_ttc' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            // Mettre à jour le statut si fourni
            $statut = $validated['statut'] ?? $invoice->statut;
            
            // Mettre à jour la facture
            $updateData = [
                'client_id' => $validated['client_id'],
                'date_emission' => $validated['date_emission'],
                'date_echeance' => $validated['date_echeance'] ?? null,
                'montant_ht' => $validated['montant_ht'],
                'montant_tva' => $validated['montant_tva'],
                'montant_ttc' => $validated['montant_ttc'],
                'montant_restant' => $validated['montant_ttc'] - $invoice->montant_paye,
                'notes' => $validated['notes'] ?? null,
                'conditions' => $validated['conditions'] ?? null,
                'mentions_legales' => $validated['mentions_legales'] ?? null,
                'logo_url' => $validated['logo_url'] ?? null,
            ];
            
            // Ajouter le statut seulement si fourni
            if (isset($validated['statut'])) {
                $updateData['statut'] = $validated['statut'];
                
                // Mettre à jour date_envoi si le statut devient 'envoyee'
                if ($validated['statut'] === 'envoyee' && !$invoice->date_envoi) {
                    $updateData['date_envoi'] = now();
                }
            }
            
            $invoice->update($updateData);

            // Mettre à jour les items
            $existingItemIds = $invoice->items()->pluck('id')->toArray();
            $updatedItemIds = [];

            foreach ($validated['items'] as $itemData) {
                if (isset($itemData['id']) && in_array($itemData['id'], $existingItemIds)) {
                    // Mettre à jour l'item existant
                    $item = FactureItem::find($itemData['id']);
                    $item->update([
                        'product_id' => $itemData['product_id'] ?? null,
                        'designation' => $itemData['description'],
                        'description' => $itemData['description'],
                        'quantity' => $itemData['quantity'],
                        'price_ht' => $itemData['price_ht'],
                        'tva_rate' => $itemData['tva_rate'],
                        'discount' => $itemData['discount'] ?? 0,
                        'montant_ht' => $itemData['montant_ht'],
                        'montant_tva' => $itemData['montant_tva'],
                        'montant_ttc' => $itemData['montant_ttc'],
                    ]);
                    $updatedItemIds[] = $itemData['id'];
                } else {
                    // Créer un nouvel item
                    $item = FactureItem::create([
                        'facture_id' => $invoice->id,
                        'product_id' => $itemData['product_id'] ?? null,
                        'designation' => $itemData['description'],
                        'description' => $itemData['description'],
                        'quantity' => $itemData['quantity'],
                        'price_ht' => $itemData['price_ht'],
                        'tva_rate' => $itemData['tva_rate'],
                        'discount' => $itemData['discount'] ?? 0,
                        'montant_ht' => $itemData['montant_ht'],
                        'montant_tva' => $itemData['montant_tva'],
                        'montant_ttc' => $itemData['montant_ttc'],
                    ]);
                    $updatedItemIds[] = $item->id;
                }
            }

            // Supprimer les items qui n'existent plus
            $itemsToDelete = array_diff($existingItemIds, $updatedItemIds);
            if (!empty($itemsToDelete)) {
                FactureItem::whereIn('id', $itemsToDelete)->delete();
            }

            DB::commit();

            // Recharger les relations
            $invoice->load(['client', 'items.product', 'paiements']);

            return response()->json([
                'success' => true,
                'message' => 'Facture mise à jour avec succès',
                'data' => $invoice
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Invoice update error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour de la facture',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $invoice = Facture::where('user_id', $user->id)->find($id);

        if (!$invoice) {
            return response()->json([
                'success' => false,
                'message' => 'Facture non trouvée'
            ], 404);
        }

        // Vérifier si la facture peut être supprimée
        if ($invoice->statut !== 'brouillon') {
            return response()->json([
                'success' => false,
                'message' => 'Seules les factures brouillon peuvent être supprimées'
            ], 403);
        }

        try {
            DB::beginTransaction();
            
            // Supprimer d'abord les items
            $invoice->items()->delete();
            
            // Puis la facture
            $invoice->delete();
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Facture supprimée avec succès'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Invoice deletion error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression de la facture',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ============ AVOIRS (CREDIT NOTES) METHODS ============

    /**
     * Get all avoirs (credit notes)
     */
    public function indexAvoirs(Request $request)
    {
        try {
            Log::info('📥 Fetching all avoirs');
            
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $query = Avoir::with(['facture', 'user'])
                ->where('user_id', $user->id);

            if ($request->has('facture_id')) {
                $query->where('facture_id', $request->facture_id);
            }

            $perPage = $request->input('per_page', 10);
            $avoirs = $query->orderBy('date_emission', 'desc')->paginate($perPage);

            Log::info('✅ Found ' . $avoirs->total() . ' avoirs');
            
            return response()->json([
                'success' => true,
                'message' => 'Avoirs récupérés avec succès',
                'data' => $avoirs
            ]);
            
        } catch (\Exception $e) {
            Log::error('❌ Error fetching avoirs: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des avoirs',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific avoir (credit note)
     */
    public function showAvoir(Request $request, $id)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $avoir = Avoir::with(['facture.client', 'user'])
                ->where('user_id', $user->id)
                ->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $avoir,
                'message' => 'Avoir récupéré avec succès'
            ]);
            
        } catch (\Exception $e) {
            Log::error('❌ Error fetching avoir: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Avoir non trouvé',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Create a new avoir (credit note) for an invoice
     */
    public function createAvoir(Request $request, $id)
    {
        try {
            Log::info('📝 Creating avoir for invoice: ' . $id);
            
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Validate request
            $validated = $request->validate([
                'montant' => 'required|numeric|min:0.01',
                'motif' => 'required|string',
                'type' => 'required|string|in:remboursement,annulation,reduction,retour,erreur,autre'
            ]);
            
            // Get the invoice
            $facture = Facture::with('client')
                ->where('user_id', $user->id)
                ->findOrFail($id);
            
            // Check if avoir amount is valid
            if ($validated['montant'] > $facture->montant_ttc) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le montant de l\'avoir ne peut pas dépasser le montant de la facture'
                ], 422);
            }
            
            DB::beginTransaction();

            // Generate avoir number
            $lastAvoir = Avoir::where('user_id', $user->id)
                ->orderBy('id', 'desc')
                ->first();
            
            $nextNumber = $lastAvoir ? ((int) substr($lastAvoir->numero, -6)) + 1 : 1;
            $avoirNumero = 'AV-' . date('Y') . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
            
            // Calculate amounts (assuming 20% TVA)
            $tvaRate = 0.20;
            $montantTTC = $validated['montant'];
            $montantHT = $montantTTC / (1 + $tvaRate);
            $montantTVA = $montantTTC - $montantHT;
            
            // Create the avoir
            $avoir = Avoir::create([
                'numero' => $avoirNumero,
                'facture_id' => $id,
                'user_id' => $user->id,
                'date_emission' => now(),
                'montant_ht' => round($montantHT, 2),
                'montant_tva' => round($montantTVA, 2),
                'montant_ttc' => $montantTTC,
                'motif' => $validated['motif'] . ' (Type: ' . $validated['type'] . ')',
                'type' => $validated['type'] ?? 'autre',
                'statut' => 'emis'
            ]);
            
            DB::commit();

            Log::info('✅ Avoir created successfully: ' . $avoirNumero);
            
            // Load relationships for response
            $avoir->load(['facture', 'user']);
            
            return response()->json([
                'success' => true,
                'data' => $avoir,
                'message' => 'Avoir créé avec succès'
            ], 201);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error creating avoir: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création de l\'avoir',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all avoirs for a specific invoice
     */
    public function getInvoiceAvoirs(Request $request, $id)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $facture = Facture::where('user_id', $user->id)->find($id);
            
            if (!$facture) {
                return response()->json([
                    'success' => false,
                    'message' => 'Facture non trouvée'
                ], 404);
            }

            $avoirs = $facture->avoirs()
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->get();
            
            return response()->json([
                'success' => true,
                'data' => $avoirs,
                'message' => 'Avoirs de la facture récupérés avec succès'
            ]);
            
        } catch (\Exception $e) {
            Log::error('❌ Error fetching invoice avoirs: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des avoirs',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate PDF for an avoir
     */
   public function generateAvoirPdf(Request $request, $id)
{
    try {
        Log::info('🚀 Début génération PDF avoir ID: ' . $id);
        
        $user = Auth::user();
        
        if (!$user) {
            Log::error('❌ User non authentifié');
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $avoir = Avoir::with(['facture.client', 'user'])
            ->where('user_id', $user->id)
            ->findOrFail($id);
        
        Log::info('✅ Avoir trouvé: ' . $avoir->numero);
        Log::info('📊 Colonnes avoir:', [
            'id' => $avoir->id,
            'numero' => $avoir->numero,
            'type_exists' => isset($avoir->type),
            'statut_exists' => isset($avoir->statut),
            'all_columns' => array_keys($avoir->getAttributes())
        ]);

        // Ajouter les propriétés manquantes si elles n'existent pas
        if (!isset($avoir->type)) {
            $avoir->type = 'autre'; // Valeur par défaut
            Log::info('⚠️ Type ajouté par défaut');
        }
        
        if (!isset($avoir->statut)) {
            $avoir->statut = 'emis'; // Valeur par défaut
            Log::info('⚠️ Statut ajouté par défaut');
        }

        $company = \App\Models\Company::where('user_id', $user->id)->first();
        
        if (!$company) {
            $company = $this->getDefaultCompanyData();
        }

        // Préparer le logo
        $logoData = $this->prepareLogoForPdf($company->logo ?? null);

        // Vérifier si la vue existe
        if (!view()->exists('pdf.avoir')) {
            Log::error('❌ Vue pdf.avoir non trouvée');
            return response()->json([
                'success' => false,
                'message' => 'Template PDF non trouvé'
            ], 500);
        }

        Log::info('📄 Génération du PDF pour avoir: ' . $avoir->numero);

        $pdf = PDF::loadView('pdf.avoir', [
            'avoir' => $avoir,
            'client' => $avoir->facture->client ?? (object)[],
            'company' => $company,
            'facture' => $avoir->facture ?? (object)[],
            'logo_base64' => $logoData['logoBase64'],
            'has_logo' => !empty($logoData['logoBase64'])
        ])->setPaper('A4', 'portrait')
          ->setOptions([
              'defaultFont' => 'dejavu sans',
              'isHtml5ParserEnabled' => true,
              'isRemoteEnabled' => true,
              'isPhpEnabled' => false,
              'dpi' => 96,
          ]);
        
        Log::info('✅ PDF généré avec succès');
        
        return $pdf->download('avoir-' . $avoir->numero . '.pdf');
        
    } catch (\Exception $e) {
        Log::error('❌ Erreur génération PDF avoir: ' . $e->getMessage());
        Log::error('Stack trace: ' . $e->getTraceAsString());
        
        return response()->json([
            'success' => false,
            'message' => 'Erreur lors de la génération du PDF: ' . $e->getMessage()
        ], 500);
    }
}
    // ============ OTHER FACTURE METHODS ============

    /**
     * Helper function to prepare logo for PDF
     */
    private function prepareLogoForPdf($companyLogo)
    {
        $logoPath = null;
        $logoBase64 = null;
        
        if ($companyLogo) {
            // Essayer plusieurs chemins possibles
            $possiblePaths = [
                storage_path('app/public/' . $companyLogo),
                storage_path('app/public/' . str_replace('storage/', '', $companyLogo)),
                public_path('storage/' . $companyLogo),
                public_path($companyLogo),
            ];
            
            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    $logoPath = $path;
                    
                    // Convertir l'image en base64 pour DomPDF
                    $imageData = file_get_contents($path);
                    $extension = pathinfo($path, PATHINFO_EXTENSION);
                    $mimeType = $extension === 'png' ? 'image/png' : 'image/jpeg';
                    $logoBase64 = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
                    
                    Log::info('Logo found and converted to base64', [
                        'path' => $path,
                        'size' => strlen($imageData),
                        'extension' => $extension
                    ]);
                    break;
                }
            }
            
            if (!$logoPath) {
                Log::warning('Logo file not found in any path', [
                    'logo' => $companyLogo,
                    'tried_paths' => $possiblePaths
                ]);
            }
        }
        
        return ['logoPath' => $logoPath, 'logoBase64' => $logoBase64];
    }

    /**
     * Helper function to get default company data
     */
    private function getDefaultCompanyData()
    {
        return (object)[
            'raison_sociale' => 'GMCID SARL',
            'adresse' => '47 BD Mohammed Ben Abdellah, résidence Belle Vue B Nº 1 Etage 6, Casablanca',
            'telephone' => '0708600805',
            'website' => 'www.josera.ma | www.gmcid.ma',
            'logo' => null,
            'ice' => null,
            'rc' => null,
            'if' => null
        ];
    }

    /**
     * Generate PDF with format parameter
     */
    public function generatePdf(Request $request, $id)
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $facture = Facture::with(['client', 'items.product', 'paiements'])
                ->where('user_id', $user->id)
                ->find($id);

            if (!$facture) {
                return response()->json([
                    'success' => false,
                    'message' => 'Facture non trouvée'
                ], 404);
            }

            $company = \App\Models\Company::where('user_id', $user->id)->first();
            
            if (!$company) {
                $company = $this->getDefaultCompanyData();
            }

            // Préparer le logo
            $logoData = $this->prepareLogoForPdf($company->logo ?? null);
            
            $client = $facture->client ?? new \stdClass();
            
            $format = $request->get('format', 'normal');
            
            Log::info('PDF Generation Request', [
                'invoice_id' => $id,
                'format' => $format,
                'invoice_number' => $facture->numero,
                'user_id' => $user->id,
                'has_logo_base64' => !empty($logoData['logoBase64'])
            ]);

            // Determine which view to use based on format
            $view = 'pdf.factures';
            $filename = 'facture-' . $facture->numero . '.pdf';
            
            switch ($format) {
                case 'flu':
                    $view = 'pdf.factureflu';
                    $filename = 'facture-flu-' . $facture->numero . '.pdf';
                    break;
                case 'duplicate':
                    $view = 'pdf.factureduplicata';
                    $filename = 'facture-duplicata-' . $facture->numero . '.pdf';
                    break;
            }

            // Verify view exists
            if (!view()->exists($view)) {
                Log::error('PDF view not found', ['view' => $view]);
                throw new \Exception("View $view not found");
            }

            // Generate PDF
            $pdf = PDF::loadView($view, [
                'facture' => $facture,
                'client' => $client,
                'company' => $company,
                'logo_base64' => $logoData['logoBase64'],
                'has_logo' => !empty($logoData['logoBase64'])
            ])->setPaper('A4', 'portrait')
              ->setOptions([
                  'defaultFont' => 'dejavu sans',
                  'isHtml5ParserEnabled' => true,
                  'isRemoteEnabled' => true,
                  'isPhpEnabled' => false,
                  'dpi' => 96,
                  'enable_css_float' => true,
                  'enable_font_subsetting' => false,
                  'debugCss' => false,
                  'debugLayout' => false
              ]);
            
            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('PDF Generation Error', [
                'invoice_id' => $id,
                'format' => $request->get('format', 'normal'),
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du PDF: ' . $e->getMessage(),
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }
   
    /**
     * Preview PDF in browser
     */
    public function previewPdf(Request $request, $id)
    {
        $format = $request->get('format', 'normal');
        $user = Auth::user();
        
        if (!$user) {
            return abort(401, 'User not authenticated');
        }

        $facture = Facture::with(['client', 'items.product', 'paiements'])
            ->where('user_id', $user->id)
            ->find($id);

        if (!$facture) {
            return abort(404, 'Facture non trouvée');
        }

        $company = \App\Models\Company::where('user_id', $user->id)->first();
        
        if (!$company) {
            $company = $this->getDefaultCompanyData();
        }

        // Préparer le logo
        $logoData = $this->prepareLogoForPdf($company->logo ?? null);
        
        $client = $facture->client ?? new \stdClass();

        // Determine which view to use based on format
        $view = 'pdf.factures';
        switch ($format) {
            case 'flu':
                $view = 'pdf.factureflu';
                break;
            case 'duplicate':
                $view = 'pdf.factureduplicata';
                break;
        }

        return view($view, [
            'facture' => $facture,
            'company' => $company,
            'client' => $client,
            'logo_base64' => $logoData['logoBase64'],
            'has_logo' => !empty($logoData['logoBase64'])
        ]);
    }
    
    /**
     * Send email with PDF attachment
     */
    public function sendEmail(Request $request, $id)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'subject' => 'required|string',
                'message' => 'required|string',
                'format' => 'sometimes|in:normal,flu,duplicate'
            ]);
    
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }
    
            $invoice = Facture::with('client', 'items.product')
                ->where('user_id', $user->id)
                ->find($id);
    
            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Facture non trouvée'
                ], 404);
            }
    
            $format = $request->get('format', 'normal');
            
            Log::info('Tentative d\'envoi d\'email', [
                'user_id' => $user->id,
                'invoice_id' => $invoice->id,
                'invoice_numero' => $invoice->numero,
                'recipient_email' => $request->email,
                'subject' => $request->subject,
                'format' => $format
            ]);
    
            // Create temp directory if it doesn't exist
            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0755, true);
            }
    
            // Generate PDF based on format
            $pdfPath = $tempDir . '/facture-' . $invoice->numero . '-' . time() . '.pdf';
            
            // Get company data
            $company = \App\Models\Company::where('user_id', $user->id)->first();
            if (!$company) {
                $company = $this->getDefaultCompanyData();
            }

            // Préparer le logo
            $logoData = $this->prepareLogoForPdf($company->logo ?? null);
    
            $client = $invoice->client ?? new \stdClass();
    
            // Choose the right view based on format
            $view = 'pdf.factures';
            $filename = 'facture-' . $invoice->numero . '.pdf';
            
            switch ($format) {
                case 'flu':
                    $view = 'pdf.factureflu';
                    $filename = 'facture-flu-' . $invoice->numero . '.pdf';
                    break;
                case 'duplicate':
                    $view = 'pdf.factureduplicata';
                    $filename = 'facture-duplicata-' . $invoice->numero . '.pdf';
                    break;
            }
    
            // Generate PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($view, [
                'facture' => $invoice,
                'client' => $client,
                'company' => $company,
                'logo_base64' => $logoData['logoBase64'],
                'has_logo' => !empty($logoData['logoBase64'])
            ])->setPaper('a4', 'portrait')
              ->setOptions(['isRemoteEnabled' => true]);
            
            $pdf->save($pdfPath);
    
            // Verify PDF was created
            if (!file_exists($pdfPath)) {
                throw new \Exception('Failed to generate PDF file');
            }
    
            Log::info('PDF généré', [
                'path' => $pdfPath,
                'size' => filesize($pdfPath),
                'format' => $format,
                'filename' => $filename
            ]);
    
            // Send email with the PDF
            Mail::to($request->email)->send(
                new InvoiceMail(
                    $invoice, 
                    $request->subject, 
                    $request->message, 
                    $pdfPath,
                    $filename
                )
            );
    
            Log::info('Email envoyé avec succès', ['format' => $format]);
    
            // Update invoice status if it's a draft
            if ($invoice->statut === 'brouillon') {
                $invoice->update([
                    'statut' => 'envoyee',
                    'date_envoi' => now()
                ]);
            }
    
            // Delete temporary file
            if (file_exists($pdfPath)) {
                unlink($pdfPath);
            }
    
            return response()->json([
                'success' => true,
                'message' => 'Facture envoyée par email avec succès à ' . $request->email,
                'format' => $format
            ]);
    
        } catch (\Exception $e) {
            Log::error('Email sending error', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'envoi de l\'email: ' . $e->getMessage(),
                'format' => $request->get('format', 'normal')
            ], 500);
        }
    }

    /**
     * Send payment reminder via SMS
     */
    public function sendReminder(Request $request, $id)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Load invoice with client
            $invoice = Facture::with('client')
                ->where('user_id', $user->id)
                ->find($id);

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Facture non trouvée'
                ], 404);
            }

            if (!$invoice->client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client non trouvé pour cette facture'
                ], 404);
            }

            if (!$invoice->client->phone) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le client n\'a pas de numéro de téléphone'
                ], 400);
            }

            Log::info('📱 Tentative d\'envoi de rappel SMS', [
                'user_id' => $user->id,
                'invoice_id' => $invoice->id,
                'invoice_numero' => $invoice->numero,
                'client_id' => $invoice->client->id,
                'client_name' => $invoice->client->raison_sociale ?? $invoice->client->nom,
                'client_phone' => $invoice->client->phone,
                'time' => now()
            ]);
            
            // Initialize SMS service
            $smsService = new \App\Services\SmsService();
            
            // Send reminder
            $result = $smsService->sendPaymentReminder($invoice);
            
            Log::info('📊 Résultat de l\'envoi SMS', [
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? 'No message',
                'sid' => $result['sid'] ?? 'N/A',
                'status' => $result['status'] ?? 'N/A'
            ]);
            
            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'] ?? 'Rappel de paiement envoyé avec succès',
                    'data' => [
                        'sid' => $result['sid'] ?? null,
                        'status' => $result['status'] ?? null,
                        'to' => $result['to'] ?? $invoice->client->phone
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Erreur lors de l\'envoi du rappel'
                ], 400);
            }
            
        } catch (\Exception $e) {
            Log::error('❌ Erreur critique lors de l\'envoi du rappel', [
                'invoice_id' => $id ?? 'N/A',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur serveur: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add payment to invoice
     */
    public function addPayment(Request $request, $id)
    {
        $request->validate([
            'montant' => 'required|numeric|min:0.01',
            'methode' => 'required|string|in:especes,virement,carte,cheque,autre',
            'date_paiement' => 'required|date',
            'reference' => 'nullable|string'
        ]);

        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $invoice = Facture::where('user_id', $user->id)->find($id);

        if (!$invoice) {
            return response()->json([
                'success' => false,
                'message' => 'Facture non trouvée'
            ], 404);
        }

        if ($invoice->statut === 'payee') {
            return response()->json([
                'success' => false,
                'message' => 'Cette facture est déjà totalement payée'
            ], 400);
        }

        try {
            DB::beginTransaction();

            // Enregistrer le paiement
            $payment = Paiement::create([
                'facture_id' => $invoice->id,
                'montant' => $request->montant,
                'methode' => $request->methode,
                'date_paiement' => $request->date_paiement,
                'reference' => $request->reference,
                'status' => 'completé'
            ]);

            // Calculer le montant total payé
            $totalPaid = $invoice->paiements()->sum('montant');

            // Mettre à jour le statut de la facture
            if ($totalPaid >= $invoice->montant_ttc) {
                $invoice->update([
                    'statut' => 'payee',
                    'montant_paye' => $totalPaid,
                    'montant_restant' => 0,
                    'date_paiement' => $request->date_paiement
                ]);
            } else {
                $invoice->update([
                    'montant_paye' => $totalPaid,
                    'montant_restant' => $invoice->montant_ttc - $totalPaid
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Paiement enregistré avec succès',
                'data' => $payment
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Payment error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement du paiement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create credit note (OLD METHOD - Use createAvoir instead)
     */
    public function createCreditNote(Request $request, $id)
    {
        return $this->createAvoir($request, $id);
    }

    /**
     * Update invoice settings
     */
    public function updateSettings(Request $request, $id)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $invoice = Facture::where('user_id', $user->id)->findOrFail($id);

        $request->validate([
            'conditions' => 'nullable|string',
            'notes' => 'nullable|string',
            'mentions_legales' => 'nullable|string',
            'logo_url' => 'nullable|url'
        ]);

        try {
            $invoice->update([
                'conditions' => $request->conditions,
                'notes' => $request->notes,
                'mentions_legales' => $request->mentions_legales,
                'logo_url' => $request->logo_url
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Paramètres mis à jour avec succès',
                'data' => $invoice
            ]);
        } catch (\Exception $e) {
            Log::error('Settings update error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour'
            ], 500);
        }
    }

    /**
     * Update invoice status
     */
    public function updateStatut(Request $request, $id)
    {
        $request->validate([
            'statut' => 'required|in:brouillon,envoyee,payee,en_retard,annulee'
        ]);

        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $invoice = Facture::where('user_id', $user->id)->findOrFail($id);
        
        $invoice->statut = $request->statut;
        
        if ($request->statut === 'envoyee' && !$invoice->date_envoi) {
            $invoice->date_envoi = now();
        }
        
        $invoice->save();

        return response()->json([
            'success' => true,
            'message' => 'Statut mis à jour avec succès',
            'data' => $invoice
        ]);
    }

    /**
     * Get statistics
     */
    public function getStats(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $invoices = Facture::where('user_id', $user->id)->get();
        $avoirs = Avoir::where('user_id', $user->id)->get();

        $stats = [
            'total_factures' => $invoices->count(),
            'total_montant' => $invoices->sum('montant_ttc'),
            'total_montant_paye' => $invoices->sum('montant_paye'),
            'total_montant_restant' => $invoices->sum('montant_restant'),
            'brouillon' => $invoices->where('statut', 'brouillon')->count(),
            'envoyee' => $invoices->where('statut', 'envoyee')->count(),
            'payee' => $invoices->where('statut', 'payee')->count(),
            'en_retard' => $invoices->where('statut', '!=', 'payee')
                ->where('date_echeance', '<', now())
                ->whereNotNull('date_echeance')
                ->count(),
            'total_avoirs' => $avoirs->count(),
            'total_avoirs_montant' => $avoirs->sum('montant_ttc')
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Debug PDF generation
     */
    public function debugPdf($id)
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $facture = Facture::with(['client', 'items.product', 'paiements'])
                ->where('user_id', $user->id)
                ->find($id);

            if (!$facture) {
                return response()->json([
                    'success' => false,
                    'message' => 'Facture non trouvée'
                ], 404);
            }

            // Get all data for debugging
            $debugData = [
                'facture' => $facture->toArray(),
                'client' => $facture->client ? $facture->client->toArray() : null,
                'items' => $facture->items->toArray(),
                'paiements' => $facture->paiements->toArray(),
                'company' => (function() use ($user) {
                    $company = \App\Models\Company::where('user_id', $user->id)->first();
                    return $company ? $company->toArray() : null;
                })(),
                'view_data' => [
                    'facture_exists' => view()->exists('pdf.factures'),
                    'factureflu_exists' => view()->exists('pdf.factureflu'),
                    'factureduplicata_exists' => view()->exists('pdf.factureduplicata'),
                    'avoir_exists' => view()->exists('pdf.avoir')
                ]
            ];

            return response()->json([
                'success' => true,
                'message' => 'Debug information',
                'data' => $debugData
            ]);

        } catch (\Exception $e) {
            Log::error('Debug PDF error', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Debug error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all payments for an invoice
     */
    public function getPayments(Request $request, $id)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $invoice = Facture::where('user_id', $user->id)->find($id);

        if (!$invoice) {
            return response()->json([
                'success' => false,
                'message' => 'Facture non trouvée'
            ], 404);
        }

        $payments = $invoice->paiements()->latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'Paiements récupérés avec succès',
            'data' => $payments
        ]);
    }

    /**
     * Get all credit notes for an invoice (OLD METHOD - Use getInvoiceAvoirs instead)
     */
    public function getCreditNotes(Request $request, $id)
    {
        return $this->getInvoiceAvoirs($request, $id);
    }

    /**
     * Get revenue statistics
     */
    public function getRevenue(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $period = $request->input('period', 'month'); // day, week, month, year
        
        // Get base query
        $query = Facture::where('user_id', $user->id)
            ->where('statut', 'payee');
        
        // Apply period filter
        $now = Carbon::now();
        switch ($period) {
            case 'day':
                $startDate = $now->startOfDay();
                break;
            case 'week':
                $startDate = $now->startOfWeek();
                break;
            case 'month':
                $startDate = $now->startOfMonth();
                break;
            case 'year':
                $startDate = $now->startOfYear();
                break;
            default:
                $startDate = $now->startOfMonth();
        }
        
        $query->where('date_paiement', '>=', $startDate);
        
        $revenue = [
            'total_revenue' => $query->sum('montant_ttc'),
            'period' => $period,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $now->format('Y-m-d'),
            'invoices_count' => $query->count(),
            'average_invoice' => $query->count() > 0 ? $query->sum('montant_ttc') / $query->count() : 0
        ];
        
        // Get monthly revenue for the last 6 months
        $monthlyRevenue = Facture::where('user_id', $user->id)
            ->where('statut', 'payee')
            ->where('date_paiement', '>=', Carbon::now()->subMonths(6)->startOfMonth())
            ->select(
                DB::raw('DATE_FORMAT(date_paiement, "%Y-%m") as month'),
                DB::raw('SUM(montant_ttc) as revenue'),
                DB::raw('COUNT(*) as invoices_count')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();
        
        $revenue['monthly_trend'] = $monthlyRevenue;
        
        return response()->json([
            'success' => true,
            'data' => $revenue
        ]);
    }

    /**
     * Export invoices
     */
    public function exportFactures(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $query = Facture::with(['client', 'items.product'])
            ->where('user_id', $user->id);

        // Apply filters
        if ($request->has('start_date')) {
            $query->where('date_emission', '>=', $request->start_date);
        }
        
        if ($request->has('end_date')) {
            $query->where('date_emission', '<=', $request->end_date);
        }
        
        if ($request->has('statut') && $request->statut !== 'all') {
            $query->where('statut', $request->statut);
        }
        
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        $invoices = $query->get();

        // Prepare data for export
        $exportData = $invoices->map(function ($invoice) {
            return [
                'Numéro' => $invoice->numero,
                'Date émission' => $invoice->date_emission,
                'Date échéance' => $invoice->date_echeance,
                'Client' => $invoice->client ? $invoice->client->raison_sociale : 'N/A',
                'Montant HT' => $invoice->montant_ht,
                'Montant TVA' => $invoice->montant_tva,
                'Montant TTC' => $invoice->montant_ttc,
                'Montant Payé' => $invoice->montant_paye,
                'Montant Restant' => $invoice->montant_restant,
                'Statut' => $invoice->statut,
                'Date paiement' => $invoice->date_paiement,
                'Notes' => $invoice->notes,
                'Date création' => $invoice->created_at
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Données exportées avec succès',
            'data' => $exportData,
            'count' => $invoices->count(),
            'total_ttc' => $invoices->sum('montant_ttc'),
            'total_paye' => $invoices->sum('montant_paye'),
            'total_restant' => $invoices->sum('montant_restant')
        ]);
    }

    /**
     * Export payments
     */
    public function exportPaiements(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $query = Paiement::with(['facture.client'])
            ->whereHas('facture', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });

        // Apply filters
        if ($request->has('start_date')) {
            $query->where('date_paiement', '>=', $request->start_date);
        }
        
        if ($request->has('end_date')) {
            $query->where('date_paiement', '<=', $request->end_date);
        }
        
        if ($request->has('methode')) {
            $query->where('methode', $request->methode);
        }
        
        if ($request->has('client_id')) {
            $query->whereHas('facture', function ($q) use ($request) {
                $q->where('client_id', $request->client_id);
            });
        }

        $payments = $query->get();

        // Prepare data for export
        $exportData = $payments->map(function ($payment) {
            return [
                'ID' => $payment->id,
                'Date paiement' => $payment->date_paiement,
                'Montant' => $payment->montant,
                'Méthode' => $payment->methode,
                'Référence' => $payment->reference,
                'Statut' => $payment->status,
                'Facture' => $payment->facture ? $payment->facture->numero : 'N/A',
                'Client' => $payment->facture && $payment->facture->client 
                    ? $payment->facture->client->raison_sociale 
                    : 'N/A',
                'Date création' => $payment->created_at
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Paiements exportés avec succès',
            'data' => $exportData,
            'count' => $payments->count(),
            'total_montant' => $payments->sum('montant')
        ]);
    }

    /**
     * Export credit notes (avoirs)
     */
    public function exportAvoirs(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $query = Avoir::with(['client', 'facture'])
            ->where('user_id', $user->id);

        // Apply filters
        if ($request->has('start_date')) {
            $query->where('date_emission', '>=', $request->start_date);
        }
        
        if ($request->has('end_date')) {
            $query->where('date_emission', '<=', $request->end_date);
        }
        
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }
        
        if ($request->has('facture_id')) {
            $query->where('facture_id', $request->facture_id);
        }

        $avoirs = $query->get();

        // Prepare data for export
        $exportData = $avoirs->map(function ($avoir) {
            return [
                'Numéro' => $avoir->numero,
                'Date émission' => $avoir->date_emission,
                'Client' => $avoir->client ? $avoir->client->raison_sociale : 'N/A',
                'Facture associée' => $avoir->facture ? $avoir->facture->numero : 'N/A',
                'Montant HT' => $avoir->montant_ht,
                'Montant TVA' => $avoir->montant_tva,
                'Montant TTC' => $avoir->montant_ttc,
                'Type' => $avoir->type,
                'Motif' => $avoir->motif,
                'Date création' => $avoir->created_at
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Avoirs exportés avec succès',
            'data' => $exportData,
            'count' => $avoirs->count(),
            'total_montant' => $avoirs->sum('montant_ttc')
        ]);
    }
}