<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    /**
     * Display a listing of the brands for the authenticated user.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Brand::where('user_id', $user->id)
            ->withCount('products');

        // Search filter (Name or Fournisseur)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('fournisseur', 'like', "%{$search}%")
                  ->orWhere('country', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $brands = $query->get();

        // Append full logo URL
        $brands->transform(function ($brand) {
            $brand->logo_url = $brand->logo ? Storage::url($brand->logo) : null;
            return $brand;
        });

        return response()->json([
            'status' => 'success',
            'data' => $brands
        ]);
    }

    /**
     * GET /api/brands/{id}/products
     * Return products for a specific brand
     */
    public function getProducts(Request $request, $id)
    {
        $user = $request->user();
        $perPage = $request->get('per_page', 15);

        $brand = Brand::find($id);
        if (! $brand) {
            return response()->json(['status' => 'error', 'message' => 'Marque introuvable'], 404);
        }

        $query = $brand->products()->where('deleted_at', null);
        if ($user) {
            $query->where('user_id', $user->id);
        }

        $products = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'has_more' => $products->hasMorePages(),
            ]
        ]);
    }

    /**
     * Store a newly created brand in storage.
     */
    public function store(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Utilisateur non authentifié'
                ], 401);
            }

            Log::info('Brand store request', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'request_data' => $request->all(),
                'has_file' => $request->hasFile('logo') ? 'yes' : 'no'
            ]);

            $validator = Validator::make($request->all(), [
                'name'          => [
                    'required', 'string', 'max:255',
                    Rule::unique('brands')->where(fn ($q) => $q->where('user_id', $user->id))
                ],
                'fournisseur'   => 'nullable|string|max:255',
                'description'   => 'nullable|string',
                'website'       => 'nullable|string|max:255',
                'contact_email' => 'nullable|email',
                'contact_phone' => 'nullable|string|max:50',
                'country'       => 'nullable|string|max:100',
                'sort_order'    => 'nullable|integer',
                'is_active'     => 'boolean',
                'logo'          => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            ]);

            if ($validator->fails()) {
                Log::warning('Brand validation error', ['errors' => $validator->errors()]);
                return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
            }

            $logoPath = null;
            if ($request->hasFile('logo')) {
                try {
                    $logoPath = $request->file('logo')->store('brands/' . $user->id, 'public');
                    Log::info('Logo uploaded', ['path' => $logoPath]);
                } catch (\Exception $fileErr) {
                    Log::error('Logo upload error', [
                        'message' => $fileErr->getMessage(),
                        'file' => $fileErr->getFile(),
                        'line' => $fileErr->getLine()
                    ]);
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Erreur lors du téléchargement du logo: ' . $fileErr->getMessage()
                    ], 500);
                }
            }

            $brand = Brand::create([
                'user_id'       => $user->id,
                'name'          => $request->name,
                'fournisseur'   => $request->fournisseur,
                'description'   => $request->description,
                'website'       => $request->website,
                'contact_email' => $request->contact_email,
                'contact_phone' => $request->contact_phone,
                'country'       => $request->country,
                'sort_order'    => $request->sort_order ?? 0,
                'is_active'     => $request->boolean('is_active', true),
                'logo'          => $logoPath,
            ]);

            Log::info('Brand created successfully', ['brand_id' => $brand->id]);

            $brand->logo_url = $brand->logo ? Storage::url($brand->logo) : null;

            return response()->json([
                'status' => 'success',
                'message' => 'Marque créée avec succès',
                'data' => $brand
            ], 201);
        } catch (\Illuminate\Database\QueryException $dbErr) {
            Log::error('Brand database error', [
                'message' => $dbErr->getMessage(),
                'sql' => $dbErr->getSql(),
                'bindings' => $dbErr->getBindings(),
                'file' => $dbErr->getFile(),
                'line' => $dbErr->getLine()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur base de données: ' . $dbErr->getMessage()
            ], 500);
        } catch (\Exception $err) {
            Log::error('Brand create error', [
                'message' => $err->getMessage(),
                'file' => $err->getFile(),
                'line' => $err->getLine(),
                'trace' => $err->getTraceAsString()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la création de la marque',
                'debug' => $err->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified brand.
     */
    public function show(Request $request, $id)
    {
        $brand = Brand::where('user_id', $request->user()->id)
            ->withCount('products')
            ->findOrFail($id);

        $brand->logo_url = $brand->logo ? Storage::url($brand->logo) : null;

        return response()->json([
            'status' => 'success',
            'data' => $brand
        ]);
    }

    /**
     * Update the specified brand in storage.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $brand = Brand::where('user_id', $user->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'          => [
                'sometimes', 'string', 'max:255',
                Rule::unique('brands')->ignore($brand->id)->where(fn ($q) => $q->where('user_id', $user->id))
            ],
            'fournisseur'   => 'nullable|string|max:255',
            'description'   => 'nullable|string',
            'website'       => 'nullable|string|max:255',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string|max:50',
            'country'       => 'nullable|string|max:100',
            'sort_order'    => 'nullable|integer',
            'is_active'     => 'sometimes|boolean',
            'logo'          => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        $data = $request->except(['logo', '_method']);

        if ($request->hasFile('logo')) {
            // Delete old logo if it exists
            if ($brand->logo) {
                Storage::disk('public')->delete($brand->logo);
            }
            $data['logo'] = $request->file('logo')->store('brands/' . $user->id, 'public');
        }

        // Handle boolean conversion from FormData
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $brand->update($data);

        $brand->logo_url = $brand->logo ? Storage::url($brand->logo) : null;

        return response()->json([
            'status' => 'success',
            'message' => 'Marque mise à jour avec succès',
            'data' => $brand
        ]);
    }

    /**
     * Remove the specified brand from storage.
     */
    public function destroy(Request $request, $id)
    {
        $brand = Brand::where('user_id', $request->user()->id)->findOrFail($id);

        // Check if brand is linked to products to prevent database inconsistency
        if ($brand->products()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Impossible de supprimer cette marque car elle est liée à des produits.'
            ], 422);
        }

        // Clean up the logo file from storage
        if ($brand->logo) {
            Storage::disk('public')->delete($brand->logo);
        }

        $brand->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Marque supprimée avec succès'
        ]);
    }
}