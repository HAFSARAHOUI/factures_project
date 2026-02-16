<?php

namespace App\Http\Controllers;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class AttributeController extends Controller
{
    public function index(Request $request)
    {
        $attrs = Attribute::where('user_id', $request->user()->id)
            ->with('values')
            ->orderBy('name')
            ->get();

        return response()->json(['status' => 'success', 'data' => $attrs]);
    }

    public function store(Request $request)
    {
        try {
            $user = $request->user();
            
            // Debug logging
            Log::info('Attribute store request', [
                'user_id' => $user ? $user->id : 'NULL',
                'user_email' => $user ? $user->email : 'NULL',
                'request_data' => $request->all()
            ]);
            
            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Utilisateur non authentifié'
                ], 401);
            }
            
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'code' => [
                    'required', 'string', 'max:255',
                    Rule::unique('attributes', 'code')->where(fn($q) => $q->where('user_id', $user->id))
                ],
                'type' => 'required|string|in:select,text,number,color',
                'is_filterable' => 'nullable|boolean',
            ]);

            $attr = Attribute::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'code' => $data['code'] ?? Str::slug($data['name']),
                'type' => $data['type'],
                'is_filterable' => $request->boolean('is_filterable', true),
            ]);

            Log::info('Attribute created successfully', ['attribute_id' => $attr->id]);

            return response()->json(['status' => 'success', 'data' => $attr], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Attribute validation error', ['errors' => $e->errors()]);
            return response()->json(['status' => 'error', 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Attribute create error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la création de la caractéristique.',
                'debug' => $e->getMessage()
            ], 500);
        }
    }

    public function show(Request $request, Attribute $attribute)
    {
        try {
            // Check user owns this attribute
            if ($attribute->user_id !== $request->user()->id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            return response()->json(['status' => 'success', 'data' => $attribute->load('values')]);
        } catch (\Exception $e) {
            Log::error('Attribute show error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la récupération de la caractéristique.',
                'debug' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, Attribute $attribute)
    {
        try {
            // Check user owns this attribute
            if ($attribute->user_id !== $request->user()->id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            $user = $request->user();
            $data = $request->validate([
                'name' => 'sometimes|required|string|max:255',
                'code' => [
                    'sometimes', 'required', 'string', 'max:255',
                    Rule::unique('attributes', 'code')->where(fn($q) => $q->where('user_id', $user->id))->ignore($attribute->id)
                ],
                'type' => 'sometimes|required|string|in:select,text,number,color',
                'is_filterable' => 'nullable|boolean',
            ]);

            // Only update if there is data to update
            if (!empty($data)) {
                // Prepare update data with proper type casting
                $updateData = [];
                foreach ($data as $key => $value) {
                    if ($key === 'is_filterable') {
                        $updateData[$key] = (bool) $value;
                    } else {
                        $updateData[$key] = $value;
                    }
                }

                // Update the attribute in database
                $attribute->update($updateData);
                
                // Refresh the model to get updated values from database
                $attribute->refresh();
            }
            
            // Load relationships
            $attribute->load('values');

            return response()->json(['status' => 'success', 'data' => $attribute]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Attribute update error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la mise à jour de la caractéristique.',
                'debug' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Request $request, Attribute $attribute)
    {
        try {
            // Check user owns this attribute
            if ($attribute->user_id !== $request->user()->id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            $attribute->delete();

            return response()->json(['status' => 'success', 'message' => 'Attribute deleted']);
        } catch (\Exception $e) {
            Log::error('Attribute delete error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la suppression de la caractéristique.',
                'debug' => $e->getMessage()
            ], 500);
        }
    }

    public function storeValue(Request $request, Attribute $attribute)
    {
        try {
            // Check user owns this attribute
            if ($attribute->user_id !== $request->user()->id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            $data = $request->validate([
                'label' => 'required|string|max:255',
                'value' => 'required|string|max:255',
                'slug' => 'sometimes|string|max:255',
                'sort_order' => 'sometimes|integer|min:0',
            ]);

            if (!isset($data['slug']) || empty($data['slug'])) {
                $data['slug'] = Str::slug($data['label']);
            }

            $value = AttributeValue::create([
                'attribute_id' => $attribute->id,
                'label' => $data['label'],
                'value' => $data['value'],
                'slug' => $data['slug'],
                'sort_order' => $data['sort_order'] ?? 0,
            ]);

            return response()->json(['status' => 'success', 'data' => $value], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('AttributeValue create error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur serveur lors de la création de la valeur.',
                'debug' => $e->getMessage()
            ], 500);
        }
    }

    public function updateValue(Request $request, Attribute $attribute, AttributeValue $value)
    {
        try {
            // Check user owns this attribute
            if ($attribute->user_id !== $request->user()->id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            if ($value->attribute_id !== $attribute->id) {
                return response()->json(['status' => 'error', 'message' => 'Value does not belong to this attribute'], 404);
            }

            $data = $request->validate([
                'label' => 'sometimes|string|max:255',
                'value' => 'sometimes|string|max:255',
                'slug' => 'sometimes|string|max:255',
                'sort_order' => 'sometimes|integer|min:0',
            ]);

            if (!empty($data)) {
                $value->update($data);
                $value->refresh();
            }

            return response()->json(['status' => 'success', 'data' => $value]);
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

    public function destroyValue(Request $request, Attribute $attribute, AttributeValue $value)
    {
        try {
            // Check user owns this attribute
            if ($attribute->user_id !== $request->user()->id) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            if ($value->attribute_id !== $attribute->id) {
                return response()->json(['status' => 'error', 'message' => 'Value does not belong to this attribute'], 404);
            }

            $value->delete();

            return response()->json(['status' => 'success', 'message' => 'Value deleted']);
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