<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
 
class ClientController extends Controller
{
    /**
     * GET /api/clients
     * List clients with pagination
     */
   public function index(Request $request)
{
    // Get authenticated user ID
    $userId = Auth::id();

    if (!$userId) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Utilisateur non authentifié.',
        ], 401);
    }
    
    Log::info('Clients index called', [
        'authenticated_user_id' => $userId,
        'user_clients_count'    => Client::where('user_id', $userId)->count()
    ]);
    
    // Always filter by the authenticated user's ID
    $query = Client::with('user')->where('user_id', $userId);
    
    // Search functionality
    if ($request->search) {
        $search = $request->search;
        $query->where(function ($q) use ($search) {
            $q->where('raison_sociale', 'like', "%{$search}%")
              ->orWhere('nom', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('ice', 'like', "%{$search}%")
              ->orWhere('phone', 'like', "%{$search}%")
              ->orWhere('registre_commerce', 'like', "%{$search}%")
              ->orWhere('identifiant_fiscal', 'like', "%{$search}%")
              ->orWhere('patente', 'like', "%{$search}%")
              ->orWhere('cnss', 'like', "%{$search}%")
              ->orWhere('contact_name', 'like', "%{$search}%")
              ->orWhere('address', 'like', "%{$search}%")
              ->orWhere('ville', 'like', "%{$search}%")
              ->orWhere('code_postal', 'like', "%{$search}%")
              ->orWhere('pays', 'like', "%{$search}%")
              ->orWhere('secteur_activite', 'like', "%{$search}%")
              ->orWhere('site_web', 'like', "%{$search}%")
              ->orWhere('notes', 'like', "%{$search}%");
        });
    }
    
    // Filter by client type
    if ($request->type_client) {
        $query->where('type_client', $request->type_client);
    }
    
    // Filter by sector/activity
    if ($request->secteur_activite) {
        $query->where('secteur_activite', $request->secteur_activite);
    }
    
    // Filter by city
    if ($request->ville) {
        $query->where('ville', $request->ville);
    }

    // Sorting
    $sortBy = $request->get('sort_by', 'created_at');
    $sortOrder = $request->get('sort_order', 'desc');
    
    $validSortColumns = ['created_at', 'updated_at', 'raison_sociale', 'nom', 'email'];
    if (in_array($sortBy, $validSortColumns)) {
        $query->orderBy($sortBy, $sortOrder);
    } else {
        $query->latest();
    }

    // Pagination
    $perPage = $request->get('per_page', 15);
    $clients = $query->paginate($perPage);

    Log::info('Clients query result:', [
        'count'       => $clients->count(),
        'user_id'     => $userId,
        'total'       => $clients->total()
    ]);

    return response()->json([
        'status' => 'success',
        'data'   => $clients->items(),
        'meta'   => [
            'current_page' => $clients->currentPage(),
            'last_page'    => $clients->lastPage(),
            'per_page'     => $clients->perPage(),
            'total'        => $clients->total(),
            'from'         => $clients->firstItem(),
            'to'           => $clients->lastItem(),
        ]
    ]);
}

    /**
     * POST /api/clients
     * Create a client
     */
    public function store(Request $request)
    {
        Log::info('=== CLIENT CREATION REQUEST ===');
        Log::info('Request data:', $request->all());

        // FIX: Get authenticated user properly
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Utilisateur non authentifié.',
            ], 401);
        }

        // FIX: Use $user->id instead of accessing property incorrectly
        $userId = $user->id;

        // Add user_id to request data
        $request->merge(['user_id' => $userId]);

        $validator = Validator::make($request->all(), [
            'user_id'           => 'required|exists:users,id',
            'type_client'       => 'required|in:professionnel,particulier',
            
            'raison_sociale'    => 'nullable|string|max:255',
            'nom'               => 'nullable|string|max:255',
            'ice'               => 'nullable|string|max:50',
            'registre_commerce' => 'nullable|string|max:50',
            'identifiant_fiscal'=> 'nullable|string|max:50',
            'patente'           => 'nullable|string|max:50',
            'cnss'              => 'nullable|string|max:50',
            'address'           => 'nullable|string|max:500',
            'ville'             => 'nullable|string|max:100',
            'code_postal'       => 'nullable|string|max:20',
            'pays'              => 'nullable|string|max:100',
            'email'             => 'nullable|email|max:255',
            'phone'             => 'nullable|string|max:20',
            'contact_name'      => 'nullable|string|max:255',
            'secteur_activite'  => 'nullable|string|max:255',
            'site_web'          => 'nullable|url|max:255',
            'notes'             => 'nullable|string',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->type_client === 'professionnel' && empty($request->raison_sociale)) {
                $validator->errors()->add(
                    'raison_sociale',
                    'La raison sociale est obligatoire pour un client professionnel.'
                );
            }
            if ($request->type_client === 'particulier' && empty($request->nom)) {
                $validator->errors()->add(
                    'nom',
                    'Le nom est obligatoire pour un client particulier.'
                );
            }
        });

        if ($validator->fails()) {
            Log::error('Validation failed:', [
                'errors' => $validator->errors()->toArray(),
                'data'   => $request->all()
            ]);
            
            return response()->json([
                'status'  => 'error',
                'message' => 'Erreur de validation',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            // Use validated data
            $data = $validator->validated();

            $client = Client::create($data);
            
            Log::info('✅ Client created successfully', [
                'client_id' => $client->id,
                'user_id'   => $client->user_id
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Client créé avec succès',
                'data'    => $client->load('user'),
            ], 201);
            
        } catch (\Exception $e) {
            Log::error('❌ Client creation failed:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status'  => 'error',
                'message' => 'Erreur serveur: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/clients/{id}
     * Show a client
     */
    public function show($id)
    {
        // FIX: Add authorization check
        $client = Client::with('user')->findOrFail($id);
        
        // Optional: Check if user owns this client
        if ($client->user_id !== Auth::id()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Accès non autorisé',
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $client,
        ]);
    }

    /**
     * PUT /api/clients/{id}
     * Update a client
     */
    public function update(Request $request, $id)
    {
        $client = Client::findOrFail($id);
        
        // FIX: Add authorization check
        if ($client->user_id !== Auth::id()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Accès non autorisé',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'type_client' => 'sometimes|in:professionnel,particulier',
            'raison_sociale' => 'nullable|string|max:255',
            'nom' => 'nullable|string|max:255',
            'ice' => 'nullable|string|max:50',
            'registre_commerce' => 'nullable|string|max:50',
            'identifiant_fiscal' => 'nullable|string|max:50',
            'patente' => 'nullable|string|max:50',
            'cnss' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'ville' => 'nullable|string|max:100',
            'code_postal' => 'nullable|string|max:20',
            'pays' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'contact_name' => 'nullable|string|max:255',
            'secteur_activite' => 'nullable|string|max:255',
            'site_web' => 'nullable|url|max:255',
            'notes' => 'nullable|string',
        ]);

        $validator->after(function ($validator) use ($request, $client) {
            $type = $request->type_client ?? $client->type_client;
            if ($type === 'professionnel' && empty($request->raison_sociale) && empty($client->raison_sociale)) {
                $validator->errors()->add('raison_sociale', 'La raison sociale est obligatoire pour un client professionnel.');
            }
            if ($type === 'particulier' && empty($request->nom) && empty($client->nom)) {
                $validator->errors()->add('nom', 'Le nom est obligatoire pour un client particulier.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors(),
            ], 422);
        }

        // FIX: Use only validated/allowed fields
        $client->update($validator->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Client mis à jour avec succès',
            'data' => $client->fresh()->load('user'),
        ]);
    }

    /**
     * DELETE /api/clients/{id}
     * Delete client
     */
    public function destroy($id)
    {
        $client = Client::findOrFail($id);
        
        // FIX: Add authorization check
        if ($client->user_id !== Auth::id()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Accès non autorisé',
            ], 403);
        }
        
        $client->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Client supprimé avec succès',
        ]);
    }

    /**
     * GET /api/clients/{id}/stats
     * Client statistics
     */
    public function stats($id)
    {
        $client = Client::findOrFail($id);
        
        // FIX: Add authorization check
        if ($client->user_id !== Auth::id()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Accès non autorisé',
            ], 403);
        }

        $stats = [
            'total_devis' => $client->devis()->count(),
            'total_factures' => $client->factures()->count(),
            'total_ca' => $client->factures()->sum('montant_total'),
        ];

        return response()->json([
            'status' => 'success',
            'data' => $stats,
        ]);
    }

    /**
     * GET /api/clients/export
     * Export clients
     */
    public function export()
    {
        // FIX: Only export authenticated user's clients
        $userId = Auth::id();
        
        if (!$userId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Utilisateur non authentifié.',
            ], 401);
        }
        
        $clients = Client::where('user_id', $userId)->get();

        return response()->json([
            'status' => 'success',
            'data' => $clients,
        ]);
    }
}