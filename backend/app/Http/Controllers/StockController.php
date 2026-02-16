<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class StockController extends Controller
{
    /**
     * Liste des produits avec état des stocks actuel.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Get all products (both 'produit' and 'service' types can have stock)
        $query = Product::where('user_id', $user->id)
            ->with(['category']);

        // Recherche par nom ou référence
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%");
            });
        }

        // Filtre catégorie
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('name', 'asc')->paginate($request->get('per_page', 20));

        $products->getCollection()->transform(function ($p) {
            return [
                'id'          => $p->id,
                'name'        => $p->name,
                'reference'   => $p->reference,
                'image_url'   => $p->image ? Storage::url($p->image) : null,
                'category'    => $p->category ? $p->category->name : null,
                'quantity'    => (int)$p->stock, // On renvoie la valeur exacte de la DB
                'reserved'    => 0, 
                'available'   => (int)$p->stock,
                'unit_value'  => (float)$p->price_ht,
                'status'      => $this->getStockStatus($p),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $products->items(),
            'meta'   => [
                'total'        => $products->total(),
                'last_page'    => $products->lastPage(),
                'current_page' => $products->currentPage(),
            ]
        ]);
    }

    /**
     * Historique des mouvements pour un produit spécifique.
     */
    public function getMovements(Request $request, $id)
    {
        $user = $request->user();
        
        // Vérifier que le produit appartient à l'utilisateur
        $product = Product::where('user_id', $user->id)->findOrFail($id);
        
        $movements = StockMovement::where('user_id', $user->id)
            ->where('product_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data'   => $movements
        ]);
    }

    /**
     * Affiche les détails d'un stock spécifique.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $product = Product::where('user_id', $user->id)
            ->with(['category'])
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'              => $product->id,
                'name'            => $product->name,
                'reference'       => $product->reference,
                'image_url'       => $product->image ? Storage::url($product->image) : null,
                'quantity'        => (int)$product->stock,
                'reserved'        => 0,
                'available'       => (int)$product->stock,
                'unit_value'      => (float)$product->price_ht,
                'min_quantity'    => (int)($product->min_stock ?? 0),
                'max_quantity'    => (int)($product->max_stock ?? 0),
                'reorder_point'   => (int)($product->reorder_point ?? 0),
                'location'        => $product->location ?? '',
                'notes'           => $product->stock_notes ?? '',
                'status'          => $this->getStockStatus($product),
                'category'        => $product->category ? $product->category->name : null,
            ]
        ]);
    }

    /**
     * Met à jour les paramètres de stock.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $product = Product::where('user_id', $user->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'quantity'       => 'required|integer|min:0',
            'reserved'       => 'nullable|integer|min:0',
            'min_quantity'   => 'nullable|integer|min:0',
            'max_quantity'   => 'nullable|integer|min:0',
            'reorder_point'  => 'nullable|integer|min:0',
            'location'       => 'nullable|string|max:255',
            'notes'          => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            $stockBefore = (int)$product->stock;
            $newQuantity = (int)$request->quantity;
            $adjustment = $newQuantity - $stockBefore;

            // Mise à jour de la quantité et autres paramètres
            $product->stock = $newQuantity;
            $product->min_stock = $request->min_quantity ?? $product->min_stock;
            $product->max_stock = $request->max_quantity ?? $product->max_stock;
            $product->reorder_point = $request->reorder_point ?? $product->reorder_point;
            $product->location = $request->location ?? $product->location;
            $product->stock_notes = $request->notes ?? $product->stock_notes;
            $product->save();

            // Enregistrer le mouvement si la quantité a changé
            if ($adjustment !== 0) {
                StockMovement::create([
                    'product_id'   => $product->id,
                    'user_id'      => $user->id,
                    'type'         => $adjustment > 0 ? 'in' : 'out',
                    'quantity'     => abs($adjustment),
                    'stock_before' => $stockBefore,
                    'stock_after'  => $newQuantity,
                    'note'         => 'Régularisation de stock',
                    'source_type'  => 'manual'
                ]);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Stock mis à jour avec succès',
                'data'    => [
                    'id'       => $product->id,
                    'name'     => $product->name,
                    'quantity' => $product->stock,
                    'adjustment' => $adjustment
                ]
            ]);

        } catch (\Exception $e) {
            Log::error("Erreur StockController@update: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Enregistre un nouveau mouvement (Entrée/Sortie).
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'type'       => 'required|in:in,out,adjustment',
            'quantity'   => 'required|integer|min:1',
            'note'       => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $product = Product::where('user_id', $user->id)->findOrFail($request->product_id);

        try {
            $movement = DB::transaction(function () use ($product, $request, $user) {
                // On s'assure de travailler avec des entiers
                $stockBefore = (int)$product->stock;
                $qty = (int)$request->quantity;
                
                // Calcul du changement de stock
                $adjustment = ($request->type === 'out') ? -$qty : $qty;

                // MISE À JOUR PHYSIQUE DANS LA TABLE 'PRODUCTS'
                $product->stock = $stockBefore + $adjustment;
                $product->save(); // On force l'écriture
                
                // On rafraîchit le modèle depuis la DB pour être 100% sûr
                $product->refresh();

                // CRÉATION DU LOG (Table stock_movements de votre migration)
                return StockMovement::create([
                    'product_id'   => $product->id,
                    'user_id'      => $user->id,
                    'type'         => $request->type,
                    'quantity'     => $adjustment,
                    'stock_before' => $stockBefore,
                    'stock_after'  => (int)$product->stock,
                    'note'         => $request->note ?? 'Mouvement manuel',
                    'source_type'  => 'manual'
                ]);
            });

            Log::info("Mouvement de stock réussi", [
                'product' => $product->name,
                'avant' => $movement->stock_before,
                'après' => $movement->stock_after
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Mouvement enregistré et stock mis à jour',
                'data'    => $movement
            ]);

        } catch (\Exception $e) {
            Log::error("Erreur StockController@store: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Erreur lors de l\'enregistrement : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ajustement rapide (+1/-1) depuis la liste.
     */
    public function adjust(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'adjustment' => 'required|integer'
        ]);

        $product = Product::where('user_id', $request->user()->id)->findOrFail($request->product_id);

        $newStock = DB::transaction(function () use ($product, $request) {
            $before = (int)$product->stock;
            
            // Mise à jour manuelle
            $product->stock = $before + (int)$request->adjustment;
            $product->save();
            $product->refresh();

            StockMovement::create([
                'product_id'   => $product->id,
                'user_id'      => $request->user()->id,
                'type'         => 'adjustment',
                'quantity'     => (int)$request->adjustment,
                'stock_before' => $before,
                'stock_after'  => (int)$product->stock,
                'note'         => 'Ajustement rapide (Bouton +/-)',
            ]);

            return $product->stock;
        });

        return response()->json([
            'status'    => 'success', 
            'new_stock' => $newStock
        ]);
    }

    /**
     * Détermine le statut visuel du stock.
     */
    private function getStockStatus($product)
    {
        $stock = (int)$product->stock;
        if ($stock <= 0) return 'Rupture';
        
        $min = $product->min_stock ?? 5;
        if ($stock <= $min) return 'Alerte';

        return 'Disponible';
    }
}