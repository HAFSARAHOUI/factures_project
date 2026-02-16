<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\TvaRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * GET /api/products
     * List products with filters and pagination - CORRECTED VERSION
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            Log::warning('Products API: Unauthenticated access attempt');
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated'
            ], 401);
        }

        Log::info('Fetching products for user:', [
            'user_id' => $user->id,
            'user_email' => $user->email
        ]);

        try {
            // CORRECTED: Query without withCount to avoid conflicts
            $query = Product::where('user_id', $user->id)
                ->with(['category', 'brand']);
            // REMOVED: ->withCount('stockMovements') // This was causing conflicts

            Log::debug('Query builder created', [
                'user_id' => $user->id,
                'model' => Product::class
            ]);

            // Check if there are any products
            $totalCount = $query->count();
            
            if ($totalCount === 0) {
                Log::info('No products found for user', ['user_id' => $user->id]);
                return response()->json([
                    'status' => 'success',
                    'data' => [],
                    'meta' => [
                        'current_page' => 1,
                        'last_page' => 1,
                        'per_page' => 15,
                        'total' => 0,
                        'has_more' => false,
                    ]
                ]);
            }

            // Search filter
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhere('reference', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%");
                });
            }

            // Category filter
            if ($request->filled('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            // Type filter
            if ($request->filled('type')) {
                $query->where('type', $request->type);
            }

            // Active filter
            if ($request->filled('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }

            // Stock alert filter
            if ($request->filled('stock_alert')) {
                $query->where('manage_stock', true)
                      ->whereColumn('stock', '<=', 'min_stock');
            }

            // Sort options
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->get('per_page', 15);
            $products = $query->paginate($perPage);

            Log::info('Products found:', [
                'total' => $products->total(),
                'count' => $products->count(),
                'has_more' => $products->hasMorePages(),
            ]);

            // Add full image URL and ensure price_ttc is calculated
            $products->getCollection()->transform(function ($product) {
                // Add image_url if image exists
                if ($product->image) {
                    try {
                        $product->image_url = Storage::url($product->image);
                    } catch (\Exception $e) {
                        Log::error('Error generating image URL:', [
                            'product_id' => $product->id,
                            'error' => $e->getMessage()
                        ]);
                        $product->image_url = null;
                    }
                } else {
                    $product->image_url = null;
                }

                // Ensure price_ttc is calculated if missing
                if (!$product->price_ttc && $product->price_ht && $product->tva_rate) {
                    $product->price_ttc = $product->price_ht * (1 + ($product->tva_rate / 100));
                }

                // Add stock status using model's attribute
                $product->stock_status = $product->stock_status;

                return $product;
            });

            $responseData = [
                'status' => 'success',
                'data' => $products->items(),
                'meta' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'has_more' => $products->hasMorePages(),
                ]
            ];

            return response()->json($responseData);

        } catch (\Exception $e) {
            Log::error('Error fetching products:', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching products',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET /api/products/debug
     * Debug endpoint to check products
     */
    public function debug(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        try {
            // Check database connection
            $dbConnected = DB::connection()->getPdo() ? true : false;
            
            // Get raw product count
            $rawCount = DB::table('products')->where('user_id', $user->id)->count();
            
            // Get products via model
            $modelCount = Product::where('user_id', $user->id)->count();
            
            // Get first few products
            $sampleProducts = Product::where('user_id', $user->id)
                ->limit(5)
                ->get()
                ->map(function ($product) {
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'type' => $product->type,
                        'price_ht' => $product->price_ht,
                        'price_ttc' => $product->price_ttc,
                        'image' => $product->image,
                        'created_at' => $product->created_at,
                    ];
                });

            return response()->json([
                'status' => 'success',
                'debug_info' => [
                    'database' => [
                        'connected' => $dbConnected,
                        'driver' => DB::connection()->getDriverName(),
                        'database' => DB::connection()->getDatabaseName(),
                    ],
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                        'name' => $user->name,
                    ],
                    'products' => [
                        'raw_count' => $rawCount,
                        'model_count' => $modelCount,
                        'sample' => $sampleProducts,
                    ],
                    'storage' => [
                        'default_disk' => config('filesystems.default'),
                        'public_path' => storage_path('app/public'),
                        'url' => config('app.url') . '/storage',
                    ],
                    'request' => [
                        'has_token' => $request->bearerToken() ? true : false,
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ],
                    'environment' => [
                        'app_debug' => config('app.debug'),
                        'app_env' => config('app.env'),
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Debug failed',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    /**
     * POST /api/products/debug/test-create
     * Test product creation without actually saving (for debugging)
     */
    public function debugCreateTest(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        try {
            // Test data preparation
            $testData = [
                'name' => $request->name ?? 'Test Product ' . time(),
                'price_ht' => $request->price_ht ?? 100.00,
                'tva_rate' => $request->tva_rate ?? 20.00,
                'unit' => $request->unit ?? 'unité',
                'type' => $request->type ?? 'produit',
                'user_id' => $user->id,
            ];

            // Check if all required fields can be filled
            $requiredColumns = DB::connection()->getSchemaBuilder()->getColumnListing('products');
            
            $debugInfo = [
                'user' => ['id' => $user->id, 'email' => $user->email],
                'database' => [
                    'connected' => true,
                    'table' => 'products',
                    'columns' => $requiredColumns,
                    'column_count' => count($requiredColumns),
                ],
                'test_data' => $testData,
                'fillable' => Product::getFillable(),
                'missing_columns' => array_diff($requiredColumns, Product::getFillable()),
                'php_info' => [
                    'version' => PHP_VERSION,
                    'memory_limit' => ini_get('memory_limit'),
                ],
                'extensions' => [
                    'pdo_mysql' => extension_loaded('pdo_mysql'),
                    'gd' => extension_loaded('gd'),
                    'mbstring' => extension_loaded('mbstring'),
                ],
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Product creation test data',
                'debug' => $debugInfo
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Debug test failed',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

    /**
     * POST /api/products
     * Create a new product - CORRECTED with better validation
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }
        
        Log::info('Creating new product for user:', [
            'user_id' => $user->id,
            'request_data' => $request->all()
        ]);

        // SKU validation scoped to user
      $skuRule = [
    'nullable',
    'string',
    'max:100',
    'unique:products,sku'  // Simple global uniqueness
];

        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255',
            'reference'     => 'nullable|string|max:255',
            'description'   => 'nullable|string',
            'price_ht'      => 'required|numeric|min:0.01',
            'tva_rate'      => 'required|numeric|min:0|max:100',
            'unit'          => 'required|string|max:50',
            'type'          => 'required|in:produit,service',
            'category_id'   => [
                'nullable', 
                'integer',
                'min:1',
                Rule::exists('categories', 'id')->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                })
            ],
            'brand_id'      => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('brands', 'id')
            ],
            'stock'         => 'nullable|integer|min:0',
            'min_stock'     => 'nullable|integer|min:0',
            'manage_stock'  => 'nullable|boolean',
            'image'         => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'is_active'     => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            Log::warning('Product validation failed:', ['errors' => $validator->errors()->toArray()]);
            return response()->json([
                'status' => 'error', 
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            Log::debug('Starting product creation transaction');

            // Calculate TTC price
            $price_ht = (float) $request->price_ht;
            $tva_rate = (float) $request->tva_rate;
            $price_ttc = $price_ht * (1 + ($tva_rate / 100));

            // Handle image upload
            $imagePath = null;
            if ($request->hasFile('image')) {
                try {
                    $image = $request->file('image');
                    $imageName = 'product_' . time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
                    $imagePath = $image->storeAs('products/' . $user->id, $imageName, 'public');
                    Log::debug('Image uploaded successfully', ['path' => $imagePath]);
                } catch (\Exception $e) {
                    Log::error('Image upload failed:', ['error' => $e->getMessage()]);
                    throw new \Exception('Failed to upload image: ' . $e->getMessage());
                }
            }

            // Generate unique slug
            $baseSlug = Str::slug($request->name);
            $slug = $baseSlug . '-' . time();
            
            $slugCount = Product::where('user_id', $user->id)
                ->where('slug', 'like', $baseSlug . '%')
                ->count();
                
            if ($slugCount > 0) {
                $slug = $baseSlug . '-' . ($slugCount + 1) . '-' . time();
            }

            // Create product with all required data
            $productData = [
                'user_id'       => $user->id,
                'name'          => $request->name,
                'slug'          => $slug,
                'reference'     => $request->reference ?? null,
                'sku'           => $request->sku ?? null,
                'description'   => $request->description ?? null,
                'price_ht'      => $price_ht,
                'tva_rate'      => $tva_rate,
                'price_ttc'     => $price_ttc,
                'unit'          => $request->unit,
                'type'          => $request->type,
                'category_id'   => $request->category_id ? (int) $request->category_id : null,
                'brand_id'      => $request->brand_id ? (int) $request->brand_id : null,
                'stock'         => (int) ($request->stock ?? 0),
                'min_stock'     => (int) ($request->min_stock ?? 0),
                'manage_stock'  => (bool) ($request->manage_stock ?? ($request->type === 'produit')),
                'image'         => $imagePath,
                'is_active'     => (bool) ($request->is_active ?? true)
            ];

            // Add optional fields if present
            $optionalFields = [
                'purchase_price_ht', 'discount_rate', 'discount_amount',
                'weight', 'width', 'height', 'depth', 'barcode', 'notes',
                'attributes', 'tva_rate_id'
            ];

            foreach ($optionalFields as $field) {
                if ($request->has($field)) {
                    $productData[$field] = $request->$field;
                }
            }

            Log::debug('Creating product with data:', $productData);

            $product = Product::create($productData);

            Log::info('Product created successfully:', [
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku
            ]);

            DB::commit();

            // Add image URL to response
            if ($product->image) {
                $product->image_url = Storage::url($product->image);
            }

            // Load relationships for response
            $product->load(['category', 'brand', 'tvaRate']);

            return response()->json([
                'status'  => 'success',
                'message' => 'Produit créé avec succès',
                'data'    => $product
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error("Error creating product:", [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            
            return response()->json([
                'status'  => 'error',
                'message' => 'Une erreur est survenue lors de la création du produit.',
                'debug'   => config('app.debug') ? [
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ] : null
            ], 500);
        }
    }

    /**
     * GET /api/products/{id}
     * Show a single product
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        Log::info('Fetching single product', ['product_id' => $id, 'user_id' => $user->id]);

        $product = Product::where('user_id', $user->id)
            ->with(['category', 'brand', 'tvaRate'])
            ->find($id);

        if (!$product) {
            Log::warning('Product not found or access denied', [
                'product_id' => $id,
                'user_id' => $user->id
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Produit non trouvé ou accès non autorisé'
            ], 404);
        }
        
        // Add image URL
        if ($product->image) {
            $product->image_url = Storage::url($product->image);
        }

        // Parse JSON fields
        if ($product->attributes && is_string($product->attributes)) {
            try {
                $product->attributes = json_decode($product->attributes, true);
            } catch (\Exception $e) {
                Log::warning('Failed to parse product attributes JSON', [
                    'product_id' => $product->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        if ($product->images && is_string($product->images)) {
            try {
                $imagesArray = json_decode($product->images, true);
                if (is_array($imagesArray)) {
                    $product->images = array_map(function($image) {
                        return [
                            'name' => basename($image),
                            'url' => Storage::url($image)
                        ];
                    }, $imagesArray);
                }
            } catch (\Exception $e) {
                Log::warning('Failed to parse product images JSON', [
                    'product_id' => $product->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Stock status is already available via model attribute
        $product->stock_status = $product->stock_status;

        Log::info('Product retrieved successfully', [
            'product_id' => $product->id,
            'name' => $product->name
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $product
        ]);
    }

    /**
     * PUT/PATCH /api/products/{id}
     * Update a product
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $product = Product::where('user_id', $user->id)->find($id);
        
        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Produit non trouvé ou accès non autorisé'
            ], 404);
        }

        // SKU validation should be scoped to user
        $skuRule = [
            'nullable',
            'string',
            'max:100',
            Rule::unique('products', 'sku')->where(function ($query) use ($user) {
                return $query->where('user_id', $user->id);
            })->ignore($product->id)
        ];

        $validator = Validator::make($request->all(), [
            'name'              => 'sometimes|string|max:255',
            'reference'         => 'nullable|string|max:255',
            'sku'               => $skuRule,
            'description'       => 'nullable|string',
            'price_ht'          => 'sometimes|numeric|min:0',
            'tva_rate'          => 'sometimes|numeric|min:0|max:100',
            'unit'              => 'sometimes|string|max:50',
            'type'              => 'sometimes|in:produit,service',
            'category_id'       => [
                'nullable', 
                'exists:categories,id',
                function ($attribute, $value, $fail) use ($user) {
                    if ($value && !Category::where('id', $value)->where('user_id', $user->id)->exists()) {
                        $fail('La catégorie sélectionnée n\'existe pas ou ne vous appartient pas.');
                    }
                }
            ],
            'brand_id'          => 'nullable|exists:brands,id',
            'tva_rate_id'       => 'nullable|exists:tva_rates,id',
            'stock'             => 'nullable|integer|min:0',
            'min_stock'         => 'nullable|integer|min:0',
            'manage_stock'      => 'boolean',
            'is_active'         => 'boolean',
            'purchase_price_ht' => 'nullable|numeric|min:0',
            'discount_rate'     => 'nullable|numeric|min:0|max:100',
            'discount_amount'   => 'nullable|numeric|min:0',
            'weight'            => 'nullable|numeric|min:0',
            'width'             => 'nullable|numeric|min:0',
            'height'            => 'nullable|numeric|min:0',
            'depth'             => 'nullable|numeric|min:0',
            'barcode'           => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('products', 'barcode')->ignore($product->id)
            ],
            'notes'             => 'nullable|string',
            'attributes'        => 'nullable|array',
            'images'            => 'nullable|array',
            'image'             => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            // Handle new image upload
            if ($request->hasFile('image')) {
                // Delete old image
                if ($product->image) {
                    Storage::disk('public')->delete($product->image);
                }
                
                $imagePath = $this->uploadImage($request->file('image'), $user->id);
                $product->image = $imagePath;
            }

            // Handle additional images upload
            if ($request->hasFile('images')) {
                // Delete old additional images
                if ($product->images) {
                    $oldImages = json_decode($product->images, true);
                    foreach ($oldImages as $oldImage) {
                        Storage::disk('public')->delete($oldImage);
                    }
                }
                
                $additionalImages = $this->uploadMultipleImages($request->file('images'), $user->id);
                $product->images = json_encode($additionalImages);
            }

            // Update product data
            $updateData = $request->except(['image', 'images']);
            
            // Recalculate price_ttc if price_ht or tva_rate changed
            if ($request->has('price_ht') || $request->has('tva_rate')) {
                $price_ht = $request->price_ht ?? $product->price_ht;
                $tva_rate = $request->tva_rate ?? $product->tva_rate;
                $updateData['price_ttc'] = $price_ht * (1 + ($tva_rate / 100));
            }

            // Update slug if name changed
            if ($request->has('name') && $request->name !== $product->name) {
                $baseSlug = Str::slug($request->name);
                $slug = $baseSlug . '-' . time();
                
                // Check if slug already exists for this user
                $slugCount = Product::where('user_id', $user->id)
                    ->where('id', '!=', $product->id)
                    ->where('slug', 'like', $baseSlug . '%')
                    ->count();
                    
                if ($slugCount > 0) {
                    $slug = $baseSlug . '-' . ($slugCount + 1) . '-' . time();
                }
                
                $updateData['slug'] = $slug;
            }

            // Handle JSON fields
            if ($request->has('attributes')) {
                $updateData['attributes'] = json_encode($request->attributes);
            }
            
            if ($request->has('images') && !$request->hasFile('images')) {
                $updateData['images'] = json_encode($request->images);
            }

            $product->update($updateData);

            DB::commit();

            // Refresh relationships
            $product->load(['category', 'brand', 'tvaRate']);
            
            if ($product->image) {
                $product->image_url = Storage::url($product->image);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Produit mis à jour avec succès',
                'data' => $product
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating product:', [
                'product_id' => $id,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la mise à jour du produit',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * DELETE /api/products/{id}
     * Delete a product
     */
  public function destroy(Request $request, $id)
{
    $user = $request->user();
    if (!$user) {
        return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
    }

    $product = Product::where('user_id', $user->id)->find($id);
    
    if (!$product) {
        return response()->json([
            'status' => 'error',
            'message' => 'Produit non trouvé ou accès non autorisé'
        ], 404);
    }

    try {
        DB::beginTransaction();

        // Check if product has associated records
        $hasDevis = $product->devisItems()->exists();
        $hasFactures = $product->factureItems()->exists();
        
        if ($hasDevis || $hasFactures) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ce produit ne peut pas être supprimé car il est utilisé dans des devis ou factures.'
            ], 422);
        }

        // Delete main image
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        // Delete additional images
        if ($product->images && is_string($product->images)) {
            $images = json_decode($product->images, true);
            if (is_array($images)) {
                foreach ($images as $image) {
                    Storage::disk('public')->delete($image);
                }
            }
        }

        // ⚠️ COMMENTEZ CES LIGNES SI LES MODÈLES N'EXISTENT PAS
        // Delete product attribute values
        // $product->attributeValues()->detach();

        // Delete stock movements
        // $product->stockMovements()->delete();

        // Delete the product
        $product->delete();

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'Produit supprimé avec succès'
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error deleting product:', [
            'product_id' => $id,
            'user_id' => $user->id,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'status' => 'error',
            'message' => 'Erreur lors de la suppression du produit',
            'error' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}

    /**
     * PUT /api/products/{id}/stock
     * Update product stock
     */
   public function updateStock(Request $request, $id)
{
    $user = $request->user();
    if (!$user) {
        return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
    }

    $validator = Validator::make($request->all(), [
        'stock' => 'required|integer|min:0',
        'reason' => 'nullable|string|max:255',
        'reference' => 'nullable|string|max:100',
        'notes' => 'nullable|string'
    ]);

    if ($validator->fails()) {
        return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
    }

    $product = Product::where('user_id', $user->id)->find($id);
    
    if (!$product) {
        return response()->json([
            'status' => 'error',
            'message' => 'Produit non trouvé ou accès non autorisé'
        ], 404);
    }

    try {
        DB::beginTransaction();

        $oldStock = $product->stock;
        $newStock = $request->stock;
        $product->stock = $newStock;
        $product->save();

        // ⚠️ COMMENTEZ CETTE PARTIE SI StockMovement N'EXISTE PAS
        // Record stock movement
        // if ($product->manage_stock) {
        //     $product->stockMovements()->create([
        //         'user_id' => $user->id,
        //         'type' => 'adjustment',
        //         'quantity' => $newStock - $oldStock,
        //         'old_quantity' => $oldStock,
        //         'new_quantity' => $newStock,
        //         'reason' => $request->reason ?? 'Ajustement manuel',
        //         'reference' => $request->reference,
        //         'notes' => $request->notes
        //     ]);
        // }

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'Stock mis à jour avec succès',
            'data' => [
                'product' => $product,
                'old_stock' => $oldStock,
                'new_stock' => $newStock,
                'difference' => $newStock - $oldStock
            ]
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error updating stock:', [
            'product_id' => $id,
            'user_id' => $user->id,
            'error' => $e->getMessage()
        ]);
        return response()->json([
            'status' => 'error',
            'message' => 'Erreur lors de la mise à jour du stock',
            'error' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}

    /**
     * POST /api/products/{id}/images
     * Add additional images to product
     */
    public function addImages(Request $request, $id)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $validator = Validator::make($request->all(), [
            'images' => 'required|array|min:1|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        $product = Product::where('user_id', $user->id)->find($id);
        
        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Produit non trouvé ou accès non autorisé'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $uploadedImages = $this->uploadMultipleImages($request->file('images'), $user->id);
            
            // Get existing images
            $existingImages = [];
            if ($product->images && is_string($product->images)) {
                $existingImages = json_decode($product->images, true) ?: [];
            }
            
            // Merge with new images
            $allImages = array_merge($existingImages, $uploadedImages);
            
            $product->images = json_encode($allImages);
            $product->save();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Images ajoutées avec succès',
                'data' => [
                    'images' => $allImages,
                    'total_images' => count($allImages)
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            // Cleanup uploaded images
            foreach ($uploadedImages ?? [] as $image) {
                Storage::disk('public')->delete($image);
            }

            Log::error('Error adding images:', [
                'product_id' => $id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de l\'ajout des images',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * DELETE /api/products/{id}/images/{imageIndex}
     * Remove an image from product
     */
    public function removeImage(Request $request, $id, $imageIndex)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $product = Product::where('user_id', $user->id)->find($id);
        
        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Produit non trouvé ou accès non autorisé'
            ], 404);
        }

        $images = [];
        if ($product->images && is_string($product->images)) {
            $images = json_decode($product->images, true) ?: [];
        }
        
        if (!isset($images[$imageIndex])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Image non trouvée'
            ], 404);
        }

        try {
            DB::beginTransaction();

            // Delete file from storage
            Storage::disk('public')->delete($images[$imageIndex]);
            
            // Remove from array
            array_splice($images, $imageIndex, 1);
            
            $product->images = !empty($images) ? json_encode($images) : null;
            $product->save();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Image supprimée avec succès',
                'data' => [
                    'remaining_images' => count($images)
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error removing image:', [
                'product_id' => $id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la suppression de l\'image',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET /api/products/statistics
     * Get product statistics
     */
    public function statistics(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        try {
            $totalProducts = Product::where('user_id', $user->id)->count();
            $activeProducts = Product::where('user_id', $user->id)->where('is_active', true)->count();
            $productsWithStock = Product::where('user_id', $user->id)->where('manage_stock', true)->count();
            $outOfStock = Product::where('user_id', $user->id)
                ->where('manage_stock', true)
                ->where('stock', 0)
                ->count();
            $lowStock = Product::where('user_id', $user->id)
                ->where('manage_stock', true)
                ->where('stock', '>', 0)
                ->whereColumn('stock', '<=', 'min_stock')
                ->count();
            $totalStockValue = Product::where('user_id', $user->id)
                ->where('manage_stock', true)
                ->sum(DB::raw('stock * price_ht'));

            $byType = [
                'produit' => Product::where('user_id', $user->id)->where('type', 'produit')->count(),
                'service' => Product::where('user_id', $user->id)->where('type', 'service')->count(),
            ];

            return response()->json([
                'status' => 'success',
                'data' => [
                    'total_products' => $totalProducts,
                    'active_products' => $activeProducts,
                    'products_with_stock' => $productsWithStock,
                    'out_of_stock' => $outOfStock,
                    'low_stock' => $lowStock,
                    'total_stock_value' => (float) $totalStockValue,
                    'by_type' => $byType,
                    'timestamp' => now()->toDateTimeString()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting product statistics:', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la récupération des statistiques'
            ], 500);
        }
    }

    /**
     * GET /api/products/export
     * Export products to CSV/Excel
     */
    public function export(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        try {
            $products = Product::where('user_id', $user->id)
                ->with(['category', 'brand'])
                ->get()
                ->map(function ($product) {
                    return [
                        'ID' => $product->id,
                        'Référence' => $product->reference,
                        'SKU' => $product->sku,
                        'Nom' => $product->name,
                        'Description' => $product->description,
                        'Catégorie' => $product->category ? $product->category->name : '',
                        'Marque' => $product->brand ? $product->brand->name : '',
                        'Type' => $product->type,
                        'Prix HT' => $product->price_ht,
                        'TVA %' => $product->tva_rate,
                        'Prix TTC' => $product->price_ttc,
                        'Stock' => $product->stock,
                        'Stock Minimum' => $product->min_stock,
                        'Gestion Stock' => $product->manage_stock ? 'Oui' : 'Non',
                        'Unité' => $product->unit,
                        'Code-barres' => $product->barcode,
                        'Statut' => $product->is_active ? 'Actif' : 'Inactif',
                        'Date création' => $product->created_at->format('d/m/Y H:i'),
                        'Date modification' => $product->updated_at->format('d/m/Y H:i'),
                    ];
                });

            return response()->json([
                'status' => 'success',
                'data' => $products,
                'total' => $products->count(),
                'exported_at' => now()->toDateTimeString()
            ]);

        } catch (\Exception $e) {
            Log::error('Error exporting products:', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de l\'export des produits'
            ], 500);
        }
    }

    /**
     * Helper: Upload single image
     */
    private function uploadImage($file, $userId): string
    {
        $filename = 'product_' . $userId . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        return $file->storeAs('products/' . $userId, $filename, 'public');
    }

    /**
     * Helper: Upload multiple images
     */
    private function uploadMultipleImages($files, $userId): array
    {
        $uploadedImages = [];
        
        foreach ($files as $file) {
            $uploadedImages[] = $this->uploadImage($file, $userId);
        }
        
        return $uploadedImages;
    }
}