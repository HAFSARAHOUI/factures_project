<?php

namespace App\Http\Controllers;

use App\Models\DocTemplate;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class DocTemplateController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $documents = DocTemplate::all();
        return response()->json(['data' => $documents], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'prefix' => 'nullable|string|max:50',
        ]);

        $document = DocTemplate::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $document], 201);
    }

    public function show(DocTemplate $docTemplate)
    {
        return response()->json(['data' => $docTemplate], 200);
    }

    public function update(Request $request, DocTemplate $docTemplate)
    {
        $this->authorize('update', $docTemplate);

        $validated = $request->validate([
            'name' => 'string|max:255',
            'type' => 'string|max:255',
            'prefix' => 'nullable|string|max:50',
        ]);

        $docTemplate->update($validated);

        return response()->json(['data' => $docTemplate], 200);
    }

    public function destroy(DocTemplate $docTemplate)
    {
        $this->authorize('delete', $docTemplate);
        $docTemplate->delete();

        return response()->json(['message' => 'Document template deleted successfully'], 200);
    }
}
