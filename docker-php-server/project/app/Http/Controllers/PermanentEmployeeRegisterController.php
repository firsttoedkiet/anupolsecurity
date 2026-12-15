<?php

namespace App\Http\Controllers;

use App\Exports\PermanentEmployeeRegisterPrintListExport;
use App\Exports\PermanentEmployeeRegisterRowExport;
use App\Models\PermanentEmployeeRegister;
use App\Models\User;
use App\Repositories\ParameterZoneRepository;
use App\Repositories\PermanentEmployeeRegisterRepository;
use App\Services\PermanentEmployeeRegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PermanentEmployeeRegisterController extends Controller
{
    public function __construct(
        protected PermanentEmployeeRegisterService $permanentEmployeeRegisterService,
        protected PermanentEmployeeRegisterRepository $permanentEmployeeRegisterRepository,
        protected ParameterZoneRepository $parameterZoneRepository,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $filters = $request->validate([
            'filter_source' => 'nullable|string|in:all,zone,client',
            'filter_zone_id' => 'nullable|integer',
            'filter_client_user_id' => 'nullable|integer',
        ]);
        $fs = $filters['filter_source'] ?? '';
        if ($fs !== 'zone') {
            unset($filters['filter_zone_id']);
        }
        if ($fs !== 'client') {
            unset($filters['filter_client_user_id']);
        }

        $pid = parentId();
        $entries = $this->permanentEmployeeRegisterRepository->paginateForParent($pid, $filters);
        $zones = $this->parameterZoneRepository->allByParentId($pid);
        $clients = User::query()
            ->where('parent_id', $pid)
            ->where('type', 'client')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('register-of-employee.index', [
            'entries' => $entries,
            'filters' => $filters,
            'zones' => $zones,
            'clients' => $clients,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $zones = $this->parameterZoneRepository->allByParentId($pid);
        $clients = User::query()
            ->where('parent_id', $pid)
            ->where('type', 'client')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('register-of-employee.create', [
            'zones' => $zones,
            'clients' => $clients,
        ]);
    }

    public function prefill(Request $request): JsonResponse
    {
        if (! \Auth::user()->can('create permanent employee register')) {
            return response()->json(['ok' => false, 'message' => __('Permission Denied.')], 403);
        }

        $data = $request->validate([
            'source_type' => 'required|string|in:all,zone,client',
            'parameter_zone_id' => [
                'nullable',
                'integer',
                Rule::requiredIf($request->input('source_type') === PermanentEmployeeRegister::SOURCE_ZONE),
            ],
            'client_user_id' => [
                'nullable',
                'integer',
                Rule::requiredIf($request->input('source_type') === PermanentEmployeeRegister::SOURCE_CLIENT),
            ],
        ]);

        $pid = parentId();
        $sourceType = (string) $data['source_type'];
        $zoneId = isset($data['parameter_zone_id']) ? (int) $data['parameter_zone_id'] : null;
        $clientUserId = isset($data['client_user_id']) ? (int) $data['client_user_id'] : null;

        try {
            $rows = $this->permanentEmployeeRegisterService->prefillFromScheduling($pid, $sourceType, $zoneId, $clientUserId);
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'errors' => $e->errors(),
            ], 422);
        }

        $heading = $this->permanentEmployeeRegisterService->resolveReportHeading($pid, $sourceType, $zoneId, $clientUserId);

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'heading' => $heading,
            'count' => count($rows),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if (is_array($request->input('rows'))) {
            try {
                $n = $this->permanentEmployeeRegisterService->createManyForParent(parentId(), $request->all());
            } catch (ValidationException $e) {
                return redirect()->back()->withErrors($e->validator)->withInput();
            }

            return redirect()->route('register-of-employee.index')->with(
                'success',
                __('permanent employee register bulk saved', ['count' => $n])
            );
        }

        try {
            $this->permanentEmployeeRegisterService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('register-of-employee.index')->with('success', __('permanent employee register saved'));
    }

    public function show(int $permanent_employee_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $entry = $this->permanentEmployeeRegisterRepository->findForParentOrFail(
            $permanent_employee_register,
            parentId()
        );
        $entry->load(['parameterZone', 'clientUser']);

        return view('register-of-employee.show', [
            'entry' => $entry,
        ]);
    }

    public function exportExcel(int $permanent_employee_register): BinaryFileResponse|RedirectResponse
    {
        if (! \Auth::user()->can('manage permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $entry = $this->permanentEmployeeRegisterRepository->findForParentOrFail(
            $permanent_employee_register,
            parentId()
        );
        $entry->load(['parameterZone', 'clientUser']);

        $slugRaw = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', (string) $entry->employee_code);
        $slug = is_string($slugRaw) ? trim($slugRaw, '_') : '';
        if ($slug === '') {
            $slug = 'row';
        }
        $slug = function_exists('mb_substr') ? mb_substr($slug, 0, 40) : substr($slug, 0, 40);

        $filename = 'permanent-employee-register-' . $entry->id . '-' . $slug . '-' . now()->format('Ymd') . '.xlsx';

        return Excel::download(
            new PermanentEmployeeRegisterRowExport($entry),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function edit(int $permanent_employee_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $entry = $this->permanentEmployeeRegisterRepository->findForParentOrFail(
            $permanent_employee_register,
            parentId()
        );
        $entry->load(['parameterZone', 'clientUser']);

        return view('register-of-employee.edit', [
            'entry' => $entry,
        ]);
    }

    public function update(Request $request, int $permanent_employee_register): RedirectResponse
    {
        if (! \Auth::user()->can('edit permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $entry = $this->permanentEmployeeRegisterRepository->findForParentOrFail(
            $permanent_employee_register,
            parentId()
        );

        try {
            $this->permanentEmployeeRegisterService->updateForParent($entry, $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('register-of-employee.index')->with('success', __('permanent employee register updated'));
    }

    public function destroy(int $permanent_employee_register): RedirectResponse
    {
        if (! \Auth::user()->can('delete permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $entry = $this->permanentEmployeeRegisterRepository->findForParentOrFail(
            $permanent_employee_register,
            parentId()
        );

        $this->permanentEmployeeRegisterRepository->delete($entry);

        return redirect()->route('register-of-employee.index')->with('success', __('permanent employee register deleted'));
    }

    public function printRegister(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $ctx = $this->resolvePrintListContext($request);

        return view('register-of-employee.print', [
            'entries' => $ctx['entries'],
            'reportHeading' => $ctx['reportHeading'],
        ]);
    }

    public function exportPrintExcel(Request $request): BinaryFileResponse|RedirectResponse
    {
        if (! \Auth::user()->can('manage permanent employee register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $ctx = $this->resolvePrintListContext($request);
        $filename = 'permanent-employee-register-print-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(
            new PermanentEmployeeRegisterPrintListExport($ctx['reportHeading'], $ctx['entries']),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * @return array{entries: \Illuminate\Database\Eloquent\Collection<int, \App\Models\PermanentEmployeeRegister>, reportHeading: string}
     */
    protected function resolvePrintListContext(Request $request): array
    {
        $filters = $request->validate([
            'filter_source' => 'nullable|string|in:all,zone,client',
            'filter_zone_id' => 'nullable|integer',
            'filter_client_user_id' => 'nullable|integer',
        ]);
        $fs = $filters['filter_source'] ?? '';
        if ($fs !== 'zone') {
            unset($filters['filter_zone_id']);
        }
        if ($fs !== 'client') {
            unset($filters['filter_client_user_id']);
        }

        $pid = parentId();
        $entries = $this->permanentEmployeeRegisterRepository->listForParentOrdered($pid, $filters);

        $source = isset($filters['filter_source']) && $filters['filter_source'] !== '' && $filters['filter_source'] !== 'all'
            ? (string) $filters['filter_source']
            : PermanentEmployeeRegister::SOURCE_ALL;
        $zoneId = ! empty($filters['filter_zone_id']) ? (int) $filters['filter_zone_id'] : null;
        $clientUserId = ! empty($filters['filter_client_user_id']) ? (int) $filters['filter_client_user_id'] : null;

        if ($source === PermanentEmployeeRegister::SOURCE_ALL) {
            $zoneId = null;
            $clientUserId = null;
        }
        if ($source === PermanentEmployeeRegister::SOURCE_ZONE) {
            $clientUserId = null;
        }
        if ($source === PermanentEmployeeRegister::SOURCE_CLIENT) {
            $zoneId = null;
        }

        $reportHeading = $this->permanentEmployeeRegisterService->resolveReportHeading($pid, $source, $zoneId, $clientUserId);

        return [
            'entries' => $entries,
            'reportHeading' => $reportHeading,
        ];
    }
}
