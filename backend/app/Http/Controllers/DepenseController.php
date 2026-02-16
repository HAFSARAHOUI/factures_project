<?php

namespace App\Http\Controllers;

use App\Models\Depense;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class DepenseController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $depenses = Depense::all();
        return response()->json(['data' => $depenses], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'amount' => 'nullable|numeric|min:0',
        ]);

        $depense = Depense::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $depense], 201);
    }

    public function show(Depense $depense)
    {
        return response()->json(['data' => $depense], 200);
    }

    public function update(Request $request, Depense $depense)
    {
        $this->authorize('update', $depense);

        $validated = $request->validate([
            'name' => 'string|max:255',
            'category' => 'nullable|string|max:255',
            'amount' => 'nullable|numeric|min:0',
        ]);

        $depense->update($validated);

        return response()->json(['data' => $depense], 200);
    }

    public function destroy(Depense $depense)
    {
        $this->authorize('delete', $depense);
        $depense->delete();

        return response()->json(['message' => 'Depense deleted successfully'], 200);
    }
}
