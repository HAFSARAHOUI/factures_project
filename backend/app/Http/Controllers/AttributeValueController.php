<?php

namespace App\Http\Controllers;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AttributeValueController extends Controller
{
    /**
     * GET /api/attribute-values
     * List all attribute values for the current user
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $values = AttributeValue::whereHas('attribute', function($q) use ($user) {
            $q->where('user_id', $user->id);
        })->with('attribute')->orderBy('sort_order')->get();

        return response()->json(['status' => 'success', 'data' => $values]);
    }

    /**
     * GET /api/attributes/{id}/values
     * List values for a specific attribute
     */
    public function indexByAttribute(Request $request, $id)
    {
        $attr = Attribute::where('user_id', $request->user()->id)->findOrFail($id);
        $values = $attr->values()->orderBy('sort_order')->orderBy('label')->get();
        
        return response()->json(['status' => 'success', 'data' => $values]);
    }

    /**
     * POST /api/attributes/{id}/values
     * Create a value for an attribute
     */
    public function store(Request $request, $id)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
            }

            Log::info('AttributeValue store request', [
                'user_id' => $user->id,
                'attribute_id' => $id,
                'request_data' => $request->all()
            ]);

            $attr = Attribute::where('user_id', $user->id)->findOrFail($id);

            Log::info('Attribute found', [
                'attribute_id' => $attr->id,
                'attribute_name' => $attr->name
            ]);

            $validated = $request->validate([
                'label' => 'required|string|max:255',
                'value' => 'required|string|max:255',
                'slug'  => 'nullable|string|max:255',
                'sort_order' => 'nullable|integer|min:0'
            ]);

            $val = $attr->values()->create([
                'label' => $validated['label'],
                'value' => $validated['value'],
                'sort_order' => $validated['sort_order'] ?? 0,
                'slug' => $validated['slug'] ?? Str::slug($validated['label']),
            ]);

            Log::info('AttributeValue created successfully', ['value_id' => $val->id]);

            return response()->json(['status' => 'success', 'data' => $val], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('AttributeValue validation error', ['errors' => $e->errors()]);
            return response()->json(['status' => 'error', 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('AttributeValue create error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la création de la valeur.',
                'debug' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/attribute-values/{id}
     * Show a specific attribute value
     */
    public function show(Request $request, $valueId)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $val = AttributeValue::whereHas('attribute', function($q) use ($user) {
            $q->where('user_id', $user->id);
        })->findOrFail($valueId);

        return response()->json(['status' => 'success', 'data' => $val]);
    }

    /**
     * PUT /api/attributes/{id}/values/{valueId}
     * Update an attribute value
     */
    public function update(Request $request, $attributeId, $valueId)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
            }

            $attr = Attribute::where('user_id', $user->id)->findOrFail($attributeId);
            $val = $attr->values()->findOrFail($valueId);

            $validated = $request->validate([
                'label' => 'sometimes|required|string|max:255',
                'value' => 'sometimes|required|string|max:255',
                'slug'  => 'nullable|string|max:255',
                'sort_order' => 'nullable|integer|min:0'
            ]);

            if (!empty($validated)) {
                // Prepare slug if not provided
                if (isset($validated['label']) && !isset($validated['slug'])) {
                    $validated['slug'] = Str::slug($validated['label']);
                }

                $val->update($validated);
                $val->refresh();
            }

            return response()->json(['status' => 'success', 'data' => $val]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('AttributeValue update error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la mise à jour de la valeur.',
                'debug' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * DELETE /api/attributes/{id}/values/{valueId}
     * Delete an attribute value
     */
    public function destroy(Request $request, $attributeId, $valueId)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
            }

            $attr = Attribute::where('user_id', $user->id)->findOrFail($attributeId);
            $val = $attr->values()->findOrFail($valueId);
            $val->delete();

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            Log::error('AttributeValue delete error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la suppression de la valeur.',
                'debug' => $e->getMessage()
            ], 500);
        }
    }
}