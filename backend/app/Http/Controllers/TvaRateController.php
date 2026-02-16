<?php

namespace App\Http\Controllers;

use App\Models\TvaRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TvaRateController extends Controller
{
    public function index(Request $request)
    {
        $rates = TvaRate::where('user_id', $request->user()->id)
            ->orderBy('is_default', 'desc')
            ->orderBy('rate', 'desc')
            ->get();

        return response()->json($rates);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'rate' => 'required|numeric|min:0|max:100',
            'is_default' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // If this is set as default, unset previous defaults
        if (!empty($request->is_default) && $request->is_default) {
            TvaRate::where('user_id', $request->user()->id)
                ->update(['is_default' => false]);
        }

        $rate = TvaRate::create([
            'user_id' => $request->user()->id,
            'name' => $request->name,
            'rate' => $request->rate,
            'is_default' => $request->is_default ?? false,
        ]);

        return response()->json([
            'message' => 'Taux de TVA créé avec succès',
            'rate' => $rate,
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $rate = TvaRate::where('user_id', $request->user()->id)->findOrFail($id);
        return response()->json($rate);
    }

    public function update(Request $request, $id)
    {
        $rate = TvaRate::where('user_id', $request->user()->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'rate' => 'sometimes|numeric|min:0|max:100',
            'is_default' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // If setting as default, unset previous defaults
        if (!empty($request->is_default) && $request->is_default) {
            TvaRate::where('user_id', $request->user()->id)
                ->update(['is_default' => false]);
        }

        $rate->update($request->only(['name', 'rate', 'is_default']));

        return response()->json([
            'message' => 'Taux de TVA mis à jour avec succès',
            'rate' => $rate,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $rate = TvaRate::where('user_id', $request->user()->id)->findOrFail($id);

        if ($rate->is_default) {
            return response()->json([
                'message' => 'Impossible de supprimer le taux de TVA par défaut'
            ], 422);
        }

        $rate->delete();

        return response()->json([
            'message' => 'Taux de TVA supprimé avec succès'
        ]);
    }

    public function setDefault(Request $request, $id)
    {
        $rate = TvaRate::where('user_id', $request->user()->id)->findOrFail($id);

        // Unset previous defaults
        TvaRate::where('user_id', $request->user()->id)
            ->update(['is_default' => false]);

        $rate->update(['is_default' => true]);

        return response()->json([
            'message' => 'Taux de TVA défini par défaut',
            'rate' => $rate,
        ]);
    }
}
