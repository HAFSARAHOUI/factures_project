<?php

namespace App\Http\Controllers;

use App\Models\Taxe;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class TaxeController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $taxes = Taxe::all();
        return response()->json(['data' => $taxes], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'rate' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string',
        ]);

        $taxe = Taxe::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $taxe], 201);
    }

    public function show(Taxe $taxe)
    {
        return response()->json(['data' => $taxe], 200);
    }

    public function update(Request $request, Taxe $taxe)
    {
        $this->authorize('update', $taxe);

        $validated = $request->validate([
            'name' => 'string|max:255',
            'rate' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string',
        ]);

        $taxe->update($validated);

        return response()->json(['data' => $taxe], 200);
    }

    public function destroy(Taxe $taxe)
    {
        $this->authorize('delete', $taxe);
        $taxe->delete();

        return response()->json(['message' => 'Taxe deleted successfully'], 200);
    }
}
