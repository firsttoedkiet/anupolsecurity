<?php

namespace App\Http\Controllers;

use App\Services\GlobalSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function index(Request $request, GlobalSearchService $globalSearchService): View
    {
        $q = trim((string) $request->query('q', ''));
        $result = mb_strlen($q) >= 2
            ? $globalSearchService->search($request->user(), $q, 25)
            : ['query' => $q, 'total' => 0, 'groups' => []];

        return view('global-search.index', [
            'q' => $q,
            'result' => $result,
        ]);
    }

    public function json(Request $request, GlobalSearchService $globalSearchService): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([
                'query' => $q,
                'total' => 0,
                'groups' => [],
            ]);
        }

        return response()->json(
            $globalSearchService->search($request->user(), $q, 8)
        );
    }
}