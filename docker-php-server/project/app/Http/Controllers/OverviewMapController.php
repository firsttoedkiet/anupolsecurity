<?php

namespace App\Http\Controllers;

use App\Models\ParameterZone;
use App\Models\User;
use App\Services\ClientMapPinsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OverviewMapController extends Controller
{
    public function __construct(
        private ClientMapPinsService $clientMapPinsService
    ) {
    }

    public function index(Request $request)
    {
        if (!Auth::user()->can('manage client')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = (int) parentId();

        $request->merge([
            'parameter_zone_id' => $request->filled('parameter_zone_id') ? $request->input('parameter_zone_id') : null,
        ]);

        $validated = $request->validate([
            'parameter_zone_id' => ['nullable', 'integer', Rule::exists('parameter_zones', 'id')->where('parent_id', $parentId)],
            'client_id' => ['nullable', 'array'],
            'client_id.*' => [
                'integer',
                Rule::exists('users', 'id')->where(static function ($q) use ($parentId): void {
                    $q->where('parent_id', $parentId)->where('type', 'client');
                }),
            ],
            'filter_submit' => ['nullable', 'boolean'],
            'kind_client' => ['nullable', 'boolean'],
            'kind_site' => ['nullable', 'boolean'],
            'kind_sub' => ['nullable', 'boolean'],
        ]);

        $filterSubmit = !empty($validated['filter_submit']);
        $kindsFilter = null;
        if ($filterSubmit) {
            $kindsFilter = [];
            if (!empty($validated['kind_client'])) {
                $kindsFilter[] = 'client';
            }
            if (!empty($validated['kind_site'])) {
                $kindsFilter[] = 'site';
            }
            if (!empty($validated['kind_sub'])) {
                $kindsFilter[] = 'sub';
            }
        }

        $filters = [
            'parameter_zone_id' => isset($validated['parameter_zone_id']) ? (int) $validated['parameter_zone_id'] : null,
            'client_ids' => isset($validated['client_id']) ? array_map('intval', $validated['client_id']) : [],
            'kinds' => $kindsFilter,
        ];

        $mapPins = $this->clientMapPinsService->pinsForAllClients($parentId, $filters);

        $clientOptions = User::where('parent_id', $parentId)
            ->where('type', 'client')
            ->orderBy('name')
            ->get(['id', 'name']);

        $parameterZoneOptions = ParameterZone::where('parent_id', $parentId)->orderBy('name')->pluck('name', 'id');

        $selectedZoneId = $filters['parameter_zone_id'];
        $selectedClientIds = $filters['client_ids'];
        $kindClientChecked = !$filterSubmit || !empty($validated['kind_client']);
        $kindSiteChecked = !$filterSubmit || !empty($validated['kind_site']);
        $kindSubChecked = !$filterSubmit || !empty($validated['kind_sub']);

        return view('overview-map.index', compact(
            'mapPins',
            'clientOptions',
            'parameterZoneOptions',
            'selectedZoneId',
            'selectedClientIds',
            'kindClientChecked',
            'kindSiteChecked',
            'kindSubChecked'
        ));
    }
}
