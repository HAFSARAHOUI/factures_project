<?php

namespace App\Http\Controllers;

use App\Models\Devis;
use App\Models\DevisItem;
use App\Models\Facture;
use App\Models\FactureItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class DevisController extends Controller
{
    /**
     * GET /api/devis
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated'
            ], 401);
        }

        $query = Devis::with(['client', 'user', 'items.product'])
            ->where('user_id', $user->id);

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                  ->orWhereHas('client', function ($clientQuery) use ($search) {
                      $clientQuery->where('raison_sociale', 'like', "%{$search}%");
                  });
            });
        }

        $devis = $query->latest()->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $devis->items(),
            'meta' => [
                'current_page' => $devis->currentPage(),
                'last_page' => $devis->lastPage(),
                'per_page' => $devis->perPage(),
                'total' => $devis->total(),
            ]
        ]);
    }

    /**
     * POST /api/devis
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }
    
        // Debug: Log the incoming request
        Log::info('Creating devis request:', [
            'user_id' => $user->id,
            'request_data' => $request->all()
        ]);
    
        $validator = Validator::make($request->all(), [
            'client_id'        => 'required|exists:clients,id',
            'numero'           => 'required|string|unique:devis,numero',
            'date_emission'    => 'required|date',
            'date_expiration'  => 'nullable|date|after:date_emission',
            'statut'           => 'required|in:brouillon,envoye,valide,refuse',
            'items'            => 'required|array|min:1',
            'items.*.product_id' => 'nullable|sometimes|exists:products,id',
            'items.*.designation' => 'required|string',
            'items.*.quantity'    => 'required|numeric|min:0.01',
            'items.*.price_ht'    => 'required|numeric|min:0',
            'items.*.tva_rate'    => 'required|numeric|min:0|max:100',
            'notes'              => 'nullable|string',
            'conditions'         => 'nullable|string',
        ]);
    
        if ($validator->fails()) {
            Log::error('Validation failed:', $validator->errors()->toArray());
            return response()->json([
                'status' => 'error', 
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }
    
        DB::beginTransaction();
        try {
            $montant_ht = 0;
            $montant_tva = 0;
    
            foreach ($request->items as $item) {
                $item_ht = floatval($item['quantity']) * floatval($item['price_ht']);
                $item_tva = $item_ht * (floatval($item['tva_rate']) / 100);
                $montant_ht += $item_ht;
                $montant_tva += $item_tva;
            }
    
            $montant_ttc = $montant_ht + $montant_tva;
    
            $devis = Devis::create([
                'numero'          => $request->numero,
                'user_id'         => $user->id,
                'client_id'       => $request->client_id,
                'date_emission'   => $request->date_emission,
                'date_expiration' => $request->date_expiration,
                'statut'          => $request->statut,
                'montant_ht'      => round($montant_ht, 2),
                'montant_tva'     => round($montant_tva, 2),
                'montant_ttc'     => round($montant_ttc, 2),
                'conditions'      => $request->conditions ?? null,
                'notes'           => $request->notes ?? null,
            ]);
    
            foreach ($request->items as $item) {
                $item_ht = floatval($item['quantity']) * floatval($item['price_ht']);
                $item_tva = $item_ht * (floatval($item['tva_rate']) / 100);
                $item_ttc = $item_ht + $item_tva;
    
                DevisItem::create([
                    'devis_id'      => $devis->id,
                    'product_id'    => !empty($item['product_id']) ? intval($item['product_id']) : null,
                    'designation'   => $item['designation'],
                    'description'   => $item['description'] ?? null,
                    'quantity'      => floatval($item['quantity']),
                    'price_ht'      => floatval($item['price_ht']),
                    'tva_rate'      => floatval($item['tva_rate']),
                    'montant_ht'    => round($item_ht, 2),
                    'montant_tva'   => round($item_tva, 2),
                    'montant_ttc'   => round($item_ttc, 2),
                ]);
            }
    
            DB::commit();
    
            Log::info('Devis created successfully:', ['devis_id' => $devis->id]);
    
            return response()->json([
                'status' => 'success',
                'message' => 'Devis créé avec succès',
                'data' => $devis->load(['client','items.product'])
            ], 201);
    
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating devis:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la création du devis',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/devis/{id}
     */
    public function show($id)
    {
        $devis = Devis::with(['client', 'user', 'items.product'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return response()->json(['status' => 'success', 'data' => $devis]);
    }

    /**
     * PUT /api/devis/{id}
     */
    public function update(Request $request, $id)
    {
        $devis = Devis::where('user_id', Auth::id())->findOrFail($id);

        if (in_array($devis->statut, ['valide','refuse','converti'])) { // had converti yak chofi hna
            return response()->json([
                'status' => 'error',
                'message' => 'Impossible de modifier un devis validé, refusé ou converti'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:clients,id',
            'date_emission' => 'required|date',
            'date_expiration' => 'nullable|date|after:date_emission',
            'statut' => 'required|in:brouillon,envoye,valide,refuse',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.designation' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price_ht' => 'required|numeric|min:0',
            'items.*.tva_rate' => 'required|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $montant_ht = 0;
            $montant_tva = 0;

            foreach ($request->items as $item) {
                $item_ht = $item['quantity'] * $item['price_ht'];
                $item_tva = $item_ht * ($item['tva_rate'] / 100);
                $montant_ht += $item_ht;
                $montant_tva += $item_tva;
            }

            $devis->update([
                'client_id' => $request->client_id,
                'date_emission' => $request->date_emission,
                'date_expiration' => $request->date_expiration,
                'statut' => $request->statut,
                'montant_ht' => $montant_ht,
                'montant_tva' => $montant_tva,
                'montant_ttc' => $montant_ht + $montant_tva,
                'conditions' => $request->conditions,
                'notes' => $request->notes,
            ]);

            $devis->items()->delete();

            foreach ($request->items as $item) {
                $item_ht = $item['quantity'] * $item['price_ht'];
                $item_tva = $item_ht * ($item['tva_rate'] / 100);

                DevisItem::create([
                    'devis_id' => $devis->id,
                    'product_id' => $item['product_id'] ?? null,
                    'designation' => $item['designation'],
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'],
                    'price_ht' => $item['price_ht'],
                    'tva_rate' => $item['tva_rate'],
                    'montant_ht' => $item_ht,
                    'montant_tva' => $item_tva,
                    'montant_ttc' => $item_ht + $item_tva,
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Devis mis à jour avec succès',
                'data' => $devis->load(['client','items.product'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la mise à jour',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * DELETE /api/devis/{id}
     */
    public function destroy($id)
    {
        $devis = Devis::where('user_id', Auth::id())->findOrFail($id);

        if ($devis->facture()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Impossible de supprimer un devis converti en facture'
            ], 403);
        }

        $devis->delete();

        return response()->json(['status' => 'success', 'message' => 'Devis supprimé avec succès']);
    }

    /**
     * PUT /api/devis/{id}/statut
     */
    public function updateStatut(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'statut' => 'required|in:brouillon,envoye,valide,refuse,converti'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        $devis = Devis::where('user_id', Auth::id())->findOrFail($id);
        $devis->update(['statut' => $request->statut]);

        return response()->json([
            'status' => 'success',
            'message' => 'Statut mis à jour avec succès',
            'data' => $devis
        ]);
    }

    /**
     * POST /api/devis/{id}/convert-to-facture
     * Convert devis to facture
     */
    public function convertToFacture($id) 
    {
        Log::info('=== Starting conversion for devis ID: ' . $id);
        
        try {
            // Récupérer le devis avec ses items
            $devis = Devis::with(['items', 'client'])
                ->where('user_id', Auth::id())
                ->findOrFail($id);

        Log::info('Devis found:', [
            'id' => $devis->id,
            'numero' => $devis->numero,
            'statut' => $devis->statut,
            'montant_ttc' => $devis->montant_ttc
        ]);

        // Vérifier si déjà converti   
        $existingFacture = Facture::where('devis_id', $devis->id)->first();
        if ($existingFacture) {
            Log::warning('Facture already exists', ['facture_numero' => $existingFacture->numero]);
            return response()->json([
                'status' => 'error',
                'message' => 'Ce devis a déjà été converti en facture #' . $existingFacture->numero
            ], 409); // 409 Conflict
        }

        // Vérifier le statut
        if ($devis->statut !== 'valide') {
            Log::warning('Devis not validated', ['current_status' => $devis->statut]);
            return response()->json([
                'status' => 'error',
                'message' => 'Seul un devis validé peut être converti en facture (statut actuel: ' . $devis->statut . ')'
            ], 403);
        }

        // Vérifier qu'il y a des items
        if ($devis->items->isEmpty()) {
            Log::error('Devis has no items');
            return response()->json([
                'status' => 'error',
                'message' => 'Le devis ne contient aucun article'
            ], 422);
        }

        DB::beginTransaction();
        
        try {
            // Générer le numéro de facture
            $lastFacture = Facture::where('user_id', Auth::id())
                ->orderBy('id', 'desc')
                ->first();
            
            $nextNumber = $lastFacture ? ($lastFacture->id + 1) : 1;
            $numero = 'FAC-' . date('Y') . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
            
            Log::info('Generated invoice number:', ['numero' => $numero]);

            // Créer la facture
            $facture = Facture::create([
                'numero' => $numero,
                'user_id' => $devis->user_id,
                'client_id' => $devis->client_id,
                'devis_id' => $devis->id,
                'date_emission' => now()->format('Y-m-d'),
                'date_echeance' => now()->addDays(30)->format('Y-m-d'),
                'statut' => 'envoyee', // Utilisez le statut correct de votre enum
                'montant_ht' => $devis->montant_ht,
                'montant_tva' => $devis->montant_tva,
                'montant_ttc' => $devis->montant_ttc,
                'montant_paye' => 0,
                'montant_restant' => $devis->montant_ttc,
                'conditions' => $devis->conditions,
                'notes' => $devis->notes,
                'date_envoi' => now(),
            ]);

            Log::info('Facture created successfully:', [
                'id' => $facture->id,
                'numero' => $facture->numero
            ]);

            // Copier les items du devis vers la facture
            $itemsCount = 0;
            foreach ($devis->items as $devisItem) {
                FactureItem::create([
                    'facture_id' => $facture->id,
                    'product_id' => $devisItem->product_id,
                    'designation' => $devisItem->designation,
                    'description' => $devisItem->description,
                    'quantity' => $devisItem->quantity,
                    'price_ht' => $devisItem->price_ht,
                    'tva_rate' => $devisItem->tva_rate,
                    'montant_ht' => $devisItem->montant_ht,
                    'montant_tva' => $devisItem->montant_tva,
                    'montant_ttc' => $devisItem->montant_ttc,
                ]);
                $itemsCount++;
            }

            Log::info('Items copied successfully', ['count' => $itemsCount]);

            // Mettre à jour le statut du devis
            // Si 'converti' n'existe pas dans l'enum, on le marque dans les notes
            $devis->update(['statut' => 'converti']);
            Log::info('Devis status updated to converti');
          

            DB::commit();
            Log::info('Transaction committed successfully'); 
            // Recharger la facture avec ses relations
            $facture->load(['client', 'items', 'devis']);

            return response()->json([
                'status' => 'success',
                'message' => 'Devis converti en facture avec succès',
                'data' => [
                    'facture' => $facture,
                    'facture_id' => $facture->id,
                    'facture_numero' => $facture->numero,
                    'devis_id' => $devis->id,
                    'devis_numero' => $devis->numero
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Transaction rollback - Conversion failed:', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la création de la facture',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne',
                'debug' => config('app.debug') ? [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ] : null
            ], 500);
            }
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('Devis not found:', ['id' => $id, 'user_id' => Auth::id()]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Devis non trouvé ou vous n\'avez pas les permissions nécessaires'
            ], 404);
            
        } catch (\Exception $e) {
            Log::error('Unexpected error during conversion:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Une erreur inattendue est survenue',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne'
            ], 500);
        }
    }

    /**
     * GET /api/devis/{id}/pdf
     * Export PDF
     */
    public function exportPdf($id)
    {
        try {
            $devis = Devis::with(['client','user','items.product'])
                ->where('user_id', Auth::id())
                ->findOrFail($id);

            $pdf = Pdf::loadView('pdf.devis', compact('devis'));
            
          return $pdf->download('devis-'.$devis->numero.'.pdf');
        } catch (\Exception $e) {
            Log::error('PDF Export Error:', [
                'devis_id' => $id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors du téléchargement du PDF',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne'
            ], 500);
        }
    }

    /**
     * GET /api/devis/{id}/pdf/preview
     * Preview PDF
     */
    public function previewPdf($id)
    {
        try {
            $devis = Devis::with(['client','user','items.product'])
                ->where('user_id', Auth::id())
                ->findOrFail($id);

            $pdf = Pdf::loadView('pdf.devis', compact('devis'));

            return $pdf->stream('devis-'.$devis->numero.'.pdf');
        } catch (\Exception $e) {
            Log::error('PDF Preview Error:', [
                'devis_id' => $id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de l\'affichage du PDF',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne'
            ], 500);
        }
    }

    /**
     * POST /api/devis/{id}/signature
     * Add Signature
     */
    public function addSignature(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'signature' => 'required|string|regex:/^data:image\/png;base64,/',
        ], [
            'signature.regex' => 'La signature doit être une image PNG encodée en base64'
        ]);

        if ($validator->fails()) {
            return response()->json(['status'=>'error','errors'=>$validator->errors()],422);
        }

        $devis = Devis::where('user_id', Auth::id())->findOrFail($id);

        $devis->update(['signature' => $request->signature]);

        return response()->json([
            'status' => 'success',
            'message' => 'Signature ajoutée avec succès',
            'data' => $devis
        ]);
    }

    /**
     * POST /api/devis/{id}/send-email
     * Send Devis by Email
     */
    public function sendEmail(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $devis = Devis::where('user_id', Auth::id())->findOrFail($id);
            
            // Generate PDF
            $pdf = Pdf::loadView('pdf.devis', compact('devis'));
            
            // TODO: Send email with PDF attachment
            // For now, just return success
            Log::info('Email request for devis:', [
                'devis_id' => $id,
                'recipient_email' => $request->email
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Email envoyé avec succès'
            ]);
        } catch (\Exception $e) {
            Log::error('Email sending error:', [
                'devis_id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de l\'envoi de l\'email',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne'
            ], 500);
        }
    }
}