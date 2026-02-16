<?php

namespace App\Http\Controllers;

use App\Models\Salaire;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class SalaireController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $salaires = Salaire::all();
        return response()->json(['data' => $salaires]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_name' => 'required|string|max:255',
            'base_salary' => 'required|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'net_salary' => 'nullable|numeric|min:0',
            'pay_date' => 'nullable|date',
        ]);

        $salaire = Salaire::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $salaire], 201);
    }

    public function show(Salaire $salaire)
    {
        return response()->json(['data' => $salaire]);
    }

    public function update(Request $request, Salaire $salaire)
    {
        $this->authorize('update', $salaire);

        $validated = $request->validate([
            'employee_name' => 'required|string|max:255',
            'base_salary' => 'required|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'net_salary' => 'nullable|numeric|min:0',
            'pay_date' => 'nullable|date',
        ]);

        $salaire->update($validated);

        return response()->json(['data' => $salaire]);
    }

    public function destroy(Salaire $salaire)
    {
        $this->authorize('delete', $salaire);
        $salaire->delete();

        return response()->json(['message' => 'Salaire supprimé']);
    }
}
