<?php

namespace App\Http\Controllers;

use App\Models\Ville;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class VilleController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $villes = Ville::all();
        return response()->json(['data' => $villes], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code_postal' => 'nullable|string|max:20',
            'province' => 'nullable|string|max:255',
        ]);

        $ville = Ville::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $ville], 201);
    }

    public function show(Ville $ville)
    {
        return response()->json(['data' => $ville], 200);
    }

    public function update(Request $request, Ville $ville)
    {
        $this->authorize('update', $ville);

        $validated = $request->validate([
            'name' => 'string|max:255',
            'code_postal' => 'nullable|string|max:20',
            'province' => 'nullable|string|max:255',
        ]);

        $ville->update($validated);

        return response()->json(['data' => $ville], 200);
    }

    public function destroy(Ville $ville)
    {
        $this->authorize('delete', $ville);
        $ville->delete();

        return response()->json(['message' => 'Ville deleted successfully'], 200);
    }
}
