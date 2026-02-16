<?php

namespace App\Http\Controllers;

use App\Models\Depot;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class DepotController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $depots = Depot::all();
        return response()->json(['data' => $depots], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
        ]);

        $depot = Depot::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $depot], 201);
    }

    public function show(Depot $depot)
    {
        return response()->json(['data' => $depot], 200);
    }

    public function update(Request $request, Depot $depot)
    {
        $this->authorize('update', $depot);

        $validated = $request->validate([
            'name' => 'string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
        ]);

        $depot->update($validated);

        return response()->json(['data' => $depot], 200);
    }

    public function destroy(Depot $depot)
    {
        $this->authorize('delete', $depot);
        $depot->delete();

        return response()->json(['message' => 'Depot deleted successfully'], 200);
    }
}
