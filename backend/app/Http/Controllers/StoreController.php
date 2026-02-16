<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class StoreController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $stores = Store::all();
        return response()->json(['data' => $stores], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'nullable|url',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
        ]);

        $store = Store::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $store], 201);
    }

    public function show(Store $store)
    {
        return response()->json(['data' => $store], 200);
    }

    public function update(Request $request, Store $store)
    {
        $this->authorize('update', $store);

        $validated = $request->validate([
            'name' => 'string|max:255',
            'url' => 'nullable|url',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
        ]);

        $store->update($validated);

        return response()->json(['data' => $store], 200);
    }

    public function destroy(Store $store)
    {
        $this->authorize('delete', $store);
        $store->delete();

        return response()->json(['message' => 'Store deleted successfully'], 200);
    }
}
