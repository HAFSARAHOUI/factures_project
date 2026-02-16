<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        $pages = Page::all();
        return response()->json(['data' => $pages], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:pages,slug,NULL,id,user_id,' . Auth::id(),
            'content' => 'nullable|string',
            'status' => 'nullable|in:draft,published',
        ]);

        $page = Page::create([
            'user_id' => Auth::id(),
            'status' => $validated['status'] ?? 'draft',
            ...$validated
        ]);

        return response()->json(['data' => $page], 201);
    }

    public function show(Page $page)
    {
        return response()->json(['data' => $page], 200);
    }

    public function update(Request $request, Page $page)
    {
        $this->authorize('update', $page);

        $validated = $request->validate([
            'title' => 'string|max:255',
            'slug' => 'string|max:255|unique:pages,slug,' . $page->id . ',id,user_id,' . Auth::id(),
            'content' => 'nullable|string',
            'status' => 'nullable|in:draft,published',
        ]);

        $page->update($validated);

        return response()->json(['data' => $page], 200);
    }

    public function destroy(Page $page)
    {
        $this->authorize('delete', $page);
        $page->delete();

        return response()->json(['message' => 'Page deleted successfully'], 200);
    }
}
