<?php

namespace App\Http\Controllers;

use App\Models\Livraison;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class LivraisonController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $livraisons = Livraison::all();
        return response()->json(['data' => $livraisons], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'cost' => 'nullable|numeric|min:0',
            'delivery_time' => 'nullable|integer|min:0',
        ]);

        $livraison = Livraison::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $livraison], 201);
    }

    public function show(Livraison $livraison)
    {
        return response()->json(['data' => $livraison], 200);
    }

    public function update(Request $request, Livraison $livraison)
    {
        $this->authorize('update', $livraison);

        $validated = $request->validate([
            'name' => 'string|max:255',
            'cost' => 'nullable|numeric|min:0',
            'delivery_time' => 'nullable|integer|min:0',
        ]);

        $livraison->update($validated);

        return response()->json(['data' => $livraison], 200);
    }

    public function destroy(Livraison $livraison)
    {
        $this->authorize('delete', $livraison);
        $livraison->delete();

        return response()->json(['message' => 'Livraison deleted successfully'], 200);
    }
}
