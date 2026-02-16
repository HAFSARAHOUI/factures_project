<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class UtilisateurController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $utilisateurs = Utilisateur::all();
        return response()->json(['data' => $utilisateurs]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:utilisateurs,email',
            'phone' => 'nullable|string|max:20',
            'department' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
        ]);

        $utilisateur = Utilisateur::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $utilisateur], 201);
    }

    public function show(Utilisateur $utilisateur)
    {
        return response()->json(['data' => $utilisateur]);
    }

    public function update(Request $request, Utilisateur $utilisateur)
    {
        $this->authorize('update', $utilisateur);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:utilisateurs,email,' . $utilisateur->id,
            'phone' => 'nullable|string|max:20',
            'department' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
        ]);

        $utilisateur->update($validated);

        return response()->json(['data' => $utilisateur]);
    }

    public function destroy(Utilisateur $utilisateur)
    {
        $this->authorize('delete', $utilisateur);
        $utilisateur->delete();

        return response()->json(['message' => 'Utilisateur supprimé']);
    }
}
