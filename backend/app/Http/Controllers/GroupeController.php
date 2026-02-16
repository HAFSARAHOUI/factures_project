<?php

namespace App\Http\Controllers;

use App\Models\Groupe;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class GroupeController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $groupes = Groupe::all();
        return response()->json(['data' => $groupes], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $groupe = Groupe::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $groupe], 201);
    }

    public function show(Groupe $groupe)
    {
        return response()->json(['data' => $groupe], 200);
    }

    public function update(Request $request, Groupe $groupe)
    {
        $this->authorize('update', $groupe);

        $validated = $request->validate([
            'name' => 'string|max:255',
            'description' => 'nullable|string',
        ]);

        $groupe->update($validated);

        return response()->json(['data' => $groupe], 200);
    }

    public function destroy(Groupe $groupe)
    {
        $this->authorize('delete', $groupe);
        $groupe->delete();

        return response()->json(['message' => 'Groupe deleted successfully'], 200);
    }
}
