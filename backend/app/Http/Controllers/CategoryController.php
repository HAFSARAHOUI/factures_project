<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CategoryController extends Controller
{
    // List all categories for authenticated user
    public function index(Request $request)
    {
        // Return all categories by default so the frontend shows every
        // category (existing + newly added). If you want per-user
        // separation later, add a query param like ?mine=1 to filter.
        $categories = Category::with('parent')
            ->withCount('products')
            ->latest()
            ->get();

        return response()->json($categories);
    }

    // Create a new category
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $category = Category::create([
            'user_id' => $request->user()->id,
            'name' => $request->name,
            'description' => $request->description,
            'parent_id' => $request->parent_id,
            'is_active' => $request->boolean('is_active', true)
        ]);

        return response()->json([
            'message' => 'Catégorie créée avec succès',
            'category' => $category,
        ], 201);
    }

    // Show a single category with its products
    public function show(Request $request, $id)
    {
        // Try to find category scoped to the authenticated user
        $category = Category::where('user_id', $request->user()->id)
            ->with(['products', 'parent', 'children'])
            ->withCount('products')
            ->find($id);

        // If not found and we're in local/dev, fall back to global category
        if (! $category) {
            if (app()->environment('local')) {
                $category = Category::with(['products', 'parent', 'children'])
                    ->withCount('products')
                    ->findOrFail($id);
            }
            abort(404);
        }

        return response()->json($category);
    }

    // Update a category
    public function update(Request $request, $id)
    {
        // Prefer user-scoped category; fallback to global in local env for development
        $category = Category::where('user_id', $request->user()->id)->find($id);
        if (! $category) {
            if (app()->environment('local')) {
                $category = Category::find($id);
                if (! $category) {
                    return response()->json(['message' => 'Catégorie introuvable'], 404);
                }
            } else {
                return response()->json(['message' => 'Catégorie introuvable'], 404);
            }
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Only update the fields sent in the request
        $category->update($request->only(['name', 'description', 'parent_id', 'is_active']));

        return response()->json([
            'message' => 'Catégorie mise à jour avec succès',
            'category' => $category->load('parent'),
        ]);
    }

    // Delete a category
    public function destroy(Request $request, $id)
    {
        // Prefer user-scoped category; fallback to global in local env for development
        $category = Category::where('user_id', $request->user()->id)->find($id);
        if (! $category) {
            if (app()->environment('local')) {
                $category = Category::find($id);
                if (! $category) {
                    return response()->json(['message' => 'Catégorie introuvable'], 404);
                }
            } else {
                return response()->json(['message' => 'Catégorie introuvable'], 404);
            }
        }

        if ($category->products()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer cette catégorie car elle contient des produits'
            ], 422);
        }

        // Permanently remove the category from database so it's not only soft-deleted
        // If you prefer soft deletes, change this back to $category->delete();
        $category->forceDelete();

        return response()->json([
            'message' => 'Catégorie supprimée avec succès'
        ]);
    }

    /**
     * GET /api/categories/{id}/products
     * Return products for a given category (paginated)
     */
    public function getProducts(Request $request, $id)
    {
        $user = $request->user();
        $perPage = $request->get('per_page', 15);

        $category = Category::find($id);
        if (! $category) {
            return response()->json(['status' => 'error', 'message' => 'Catégorie introuvable'], 404);
        }

        $query = $category->products()->where('deleted_at', null);

        // If categories are per-user scoped in production, filter by user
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
     * GET /api/categories/tree
     * Return a simple id => name tree for dropdowns
     */
    public function tree(Request $request)
    {
        $user = $request->user();
        $userId = $user ? $user->id : null;

        // Category::getTree expects a user id; fall back to null to return global categories
        $tree = Category::getTree($userId);

        return response()->json([
            'status' => 'success',
            'data' => $tree
        ]);
    }
}