<?php

namespace App\Http\Controllers;

use App\Models\Conge;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class CongeController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $conges = Conge::all();
        return response()->json(['data' => $conges]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:vacation,sick,personal,unpaid',
            'reason' => 'nullable|string',
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $conge = Conge::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $conge], 201);
    }

    public function show(Conge $conge)
    {
        return response()->json(['data' => $conge]);
    }

    public function update(Request $request, Conge $conge)
    {
        $this->authorize('update', $conge);

        $validated = $request->validate([
            'employee_name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:vacation,sick,personal,unpaid',
            'reason' => 'nullable|string',
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $conge->update($validated);

        return response()->json(['data' => $conge]);
    }

    public function destroy(Conge $conge)
    {
        $this->authorize('delete', $conge);
        $conge->delete();

        return response()->json(['message' => 'Congé supprimé']);
    }
}
