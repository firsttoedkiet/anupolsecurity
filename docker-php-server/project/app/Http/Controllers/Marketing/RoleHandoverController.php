<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleHandoverController extends Controller
{
    /**
     * @var array<string, array{table: string, label: string, number_col: string}>
     */
    private const DOCUMENT_TYPES = [
        'quotations' => [
            'table' => 'quotations',
            'label' => 'ใบเสนอราคา',
            'number_col' => 'quotation_no',
        ],
        'security_employment_contracts' => [
            'table' => 'security_employment_contracts',
            'label' => 'สัญญาว่าจ้างรักษาความปลอดภัย',
            'number_col' => 'contract_no',
        ],
        'site_survey_infos' => [
            'table' => 'site_survey_infos',
            'label' => 'ใบสำรวจหน้างาน',
            'number_col' => 'doc_no',
        ],
        'personnel_requests' => [
            'table' => 'personnel_requests',
            'label' => 'ใบขอกำลังพล',
            'number_col' => 'doc_no',
        ],
        'website_quote_requests' => [
            'table' => 'website_quote_requests',
            'label' => 'ลูกค้าขอใบเสนอราคาจากเว็บไซต์',
            'number_col' => 'id',
        ],
    ];

    public function index(Request $request): View
    {
        $user = Auth::user();
        $this->authorizeHandover($user);

        $parentId = method_exists($user, 'parentId') ? (int) $user->parentId() : (int) ($user->parent_id ?: $user->id);

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedType = (string) $request->query('doc_type', 'quotations');
        if (!array_key_exists($selectedType, self::DOCUMENT_TYPES)) {
            $selectedType = 'quotations';
        }

        $fromRoleId = $request->query('from_role_id');
        $counts = [];
        $records = collect();

        foreach (self::DOCUMENT_TYPES as $key => $meta) {
            $table = $meta['table'];
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'assigned_role_id')) {
                $counts[$key] = 0;
                continue;
            }

            $q = DB::table($table);
            if (Schema::hasColumn($table, 'parent_id')) {
                $q->where('parent_id', $parentId);
            }
            if ($fromRoleId !== null && $fromRoleId !== '') {
                $q->where('assigned_role_id', (int) $fromRoleId);
            }
            $counts[$key] = $q->count();
        }

        $selectedMeta = self::DOCUMENT_TYPES[$selectedType];
        $table = $selectedMeta['table'];
        if (Schema::hasTable($table) && Schema::hasColumn($table, 'assigned_role_id')) {
            $query = DB::table($table);
            if (Schema::hasColumn($table, 'parent_id')) {
                $query->where('parent_id', $parentId);
            }
            if ($fromRoleId !== null && $fromRoleId !== '') {
                $query->where('assigned_role_id', (int) $fromRoleId);
            }

            $numberCol = Schema::hasColumn($table, $selectedMeta['number_col'])
                ? $selectedMeta['number_col']
                : 'id';

            $selectCols = ['id', 'assigned_role_id'];
            if ($numberCol !== 'id') {
                $selectCols[] = DB::raw("`{$numberCol}` as doc_number");
            } else {
                $selectCols[] = DB::raw('id as doc_number');
            }
            if (Schema::hasColumn($table, 'status')) {
                $selectCols[] = 'status';
            }
            if (Schema::hasColumn($table, 'created_at')) {
                $selectCols[] = 'created_at';
            }

            $records = $query->select($selectCols)
                ->orderByDesc('id')
                ->limit(100)
                ->get();
        }

        $roleMap = $roles->pluck('name', 'id')->all();

        return view('marketing.handover.index', [
            'documentTypes' => collect(self::DOCUMENT_TYPES)
                ->map(fn ($meta) => array_merge($meta, ['label' => __($meta['label'])]))
                ->all(),
            'selectedType' => $selectedType,
            'roles' => $roles,
            'roleMap' => $roleMap,
            'fromRoleId' => $fromRoleId,
            'counts' => $counts,
            'records' => $records,
        ]);
    }

    public function reassign(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeHandover($user);

        $validated = $request->validate([
            'doc_type' => ['required', 'string', 'in:' . implode(',', array_keys(self::DOCUMENT_TYPES))],
            'to_role_id' => ['required', 'integer', 'exists:roles,id'],
            'document_ids' => ['required', 'array', 'min:1'],
            'document_ids.*' => ['integer'],
        ]);

        $parentId = method_exists($user, 'parentId') ? (int) $user->parentId() : (int) ($user->parent_id ?: $user->id);
        $table = self::DOCUMENT_TYPES[$validated['doc_type']]['table'];

        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'assigned_role_id')) {
            return redirect()->back()->with('error', __('This document type cannot be moved to another role yet.'));
        }

        $query = DB::table($table)->whereIn('id', $validated['document_ids']);
        if (Schema::hasColumn($table, 'parent_id')) {
            $query->where('parent_id', $parentId);
        }

        $updateData = ['assigned_role_id' => (int) $validated['to_role_id']];
        if (Schema::hasColumn($table, 'updated_at')) {
            $updateData['updated_at'] = now();
        }

        $affected = $query->update($updateData);

        return redirect()
            ->route('marketing.handover.index', ['doc_type' => $validated['doc_type']])
            ->with('success', __('Moved :count document(s) to the new role.', ['count' => $affected]));
    }

    private function authorizeHandover($user): void
    {
        if (!$user) {
            abort(401);
        }

        if (
            in_array($user->type, ['super admin', 'owner'], true)
            || $user->can('manage role handover')
            || $user->can('manage marketing dashboard')
            || $user->can('manage quotation')
        ) {
            return;
        }

        abort(403, __('Permission denied.'));
    }
}
