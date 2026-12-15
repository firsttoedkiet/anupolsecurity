<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GuardType;
use Illuminate\Http\Request;

class GuardTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = GuardType::query()->orderBy('id', 'asc');

        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->input('parent_id'));
        }

        $guardTypes = $query->get(['id', 'name']);

        return response()->json([
            'status' => 'success',
            'data' => $guardTypes,
        ]);
    }
}
