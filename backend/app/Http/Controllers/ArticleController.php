<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function edit($id)
    {
        return response()->json([
            'message' => 'Edit article endpoint',
            'id' => $id,
        ]);
    }

    public function update(Request $request, $id)
    {
        // For now, just echo back the request data and id.
        return response()->json([
            'message' => 'Update article endpoint',
            'id' => $id,
            'data' => $request->all(),
        ]);
    }
}
