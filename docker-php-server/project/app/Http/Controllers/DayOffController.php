<?php

namespace App\Http\Controllers;

use App\Exports\DayOffImportTemplateExport;
use App\Models\User;
use App\Models\UserDayOffEntry;
use App\Repositories\DayOffRepository;
use App\Services\DayOffImportService;
use App\Services\DayOffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DayOffController extends Controller
{
    public function __construct(
        private DayOffRepository $dayOffRepository,
        private DayOffService $dayOffService,
        private DayOffImportService $dayOffImportService,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:64'],
        ]);

        $userTypes = $this->dayOffRepository->distinctAssignableUserTypes($parentId);
        $typeRaw = trim((string) $request->input('type', ''));
        if ($typeRaw !== '' && ! $userTypes->contains($typeRaw)) {
            $typeRaw = '';
        }

        $filters = [
            'q' => $request->input('q') !== null ? trim((string) $request->input('q')) : '',
            'type' => $typeRaw,
        ];

        $users = $this->dayOffRepository->paginateAssignableUsers($parentId, $filters);

        return view('day-off.index', [
            'users' => $users,
            'userTypesForFilter' => $userTypes,
        ]);
    }

    public function importTemplate(): BinaryFileResponse|RedirectResponse
    {
        if (! \Auth::user()->can('create day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return Excel::download(
            new DayOffImportTemplateExport(),
            'day_off_import_template.xlsx',
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function import(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:' . fileMaxKb('upload')],
        ]);

        $parentId = parentId();
        $result = $this->dayOffImportService->importFromUploadedFile(
            $request->file('import_file'),
            $parentId
        );

        $query = array_filter($request->only(['q', 'type']), static fn ($v) => $v !== null && $v !== '');

        if (isset($result['error'])) {
            return redirect()->route('day-off.index', $query)->with('error', $result['error']);
        }

        return redirect()
            ->route('day-off.index', $query)
            ->with('success', __('day off import flash summary', [
                'created' => $result['created'] ?? 0,
                'skipped' => $result['skipped'] ?? 0,
                'failed' => $result['failed'] ?? 0,
            ]))
            ->with('day_off_import_result', $result);
    }

    public function userShow(Request $request, int $user): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $request->validate([
            'doff_type' => ['nullable', 'in:single,range'],
            'doff_from' => ['nullable', 'date'],
            'doff_to' => ['nullable', 'date'],
        ]);

        $assignee = $this->dayOffRepository->findAssignableUserOrFail($parentId, $user);
        $filters = [
            'entry_type' => $request->input('doff_type') ?: null,
            'date_from' => $request->input('doff_from') ?: null,
            'date_to' => $request->input('doff_to') ?: null,
        ];

        $entries = $this->dayOffRepository->paginateEntriesForUser($parentId, $assignee->id, $filters);

        return view('day-off.user-show', [
            'assignee' => $assignee,
            'entries' => $entries,
        ]);
    }

    public function create(int $user): View|RedirectResponse
    {
        if (! \Auth::user()->can('create day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $assignee = $this->dayOffRepository->findAssignableUserOrFail($parentId, $user);

        return view('day-off.entry-form', [
            'assignee' => $assignee,
            'entry' => null,
        ]);
    }

    public function store(Request $request, int $user): RedirectResponse
    {
        if (! \Auth::user()->can('create day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $assignee = $this->dayOffRepository->findAssignableUserOrFail($parentId, $user);

        try {
            DB::transaction(function () use ($parentId, $assignee, $request): void {
                $attributes = $this->dayOffService->validatedAttributesForStore($parentId, $assignee->id, $request->all());
                $this->dayOffRepository->create($attributes);
            });
        } catch (ValidationException $e) {
            return redirect()
                ->route('day-off.entry.create', ['user' => $assignee->id])
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route(
            'day-off.user.show',
            array_merge(['user' => $assignee->id], $this->userShowQueryPayload($request))
        )->with('success', __('day off saved'));
    }

    public function edit(int $user, UserDayOffEntry $entry): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $assignee = $this->dayOffRepository->findAssignableUserOrFail($parentId, $user);
        $entry = $this->dayOffRepository->findEntryForParentOrFail($entry->id, $parentId, $assignee->id);

        return view('day-off.entry-form', [
            'assignee' => $assignee,
            'entry' => $entry,
        ]);
    }

    public function update(Request $request, int $user, UserDayOffEntry $entry): RedirectResponse
    {
        if (! \Auth::user()->can('edit day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $assignee = $this->dayOffRepository->findAssignableUserOrFail($parentId, $user);
        $entry = $this->dayOffRepository->findEntryForParentOrFail($entry->id, $parentId, $assignee->id);

        try {
            DB::transaction(function () use ($parentId, $assignee, $request, $entry): void {
                $attributes = $this->dayOffService->validatedAttributesForStore($parentId, $assignee->id, $request->all(), $entry->id);
                $this->dayOffRepository->update($entry, $attributes);
            });
        } catch (ValidationException $e) {
            return redirect()
                ->route('day-off.entry.edit', ['user' => $assignee->id, 'entry' => $entry->id])
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route(
            'day-off.user.show',
            array_merge(['user' => $assignee->id], $this->userShowQueryPayload($request))
        )->with('success', __('day off updated'));
    }

    public function destroy(Request $request, int $user, UserDayOffEntry $entry): RedirectResponse
    {
        if (! \Auth::user()->can('delete day off')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $assignee = $this->dayOffRepository->findAssignableUserOrFail($parentId, $user);
        $entry = $this->dayOffRepository->findEntryForParentOrFail($entry->id, $parentId, $assignee->id);

        $this->dayOffRepository->delete($entry);

        return redirect()->route(
            'day-off.user.show',
            array_merge(['user' => $assignee->id], $this->userShowQueryPayload($request))
        )->with('success', __('day off deleted'));
    }

    /**
     * คง query filter + หน้า paginate หลัง redirect POST/DELETE
     *
     * @return array<string, mixed>
     */
    private function userShowQueryPayload(Request $request): array
    {
        return array_filter(
            $request->only(['page', 'doff_type', 'doff_from', 'doff_to']),
            static fn ($v) => $v !== null && $v !== ''
        );
    }

}
