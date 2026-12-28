<?php

namespace App\Http\Controllers;

use App\Models\ModelAudit;
use Illuminate\Http\Request;

/**
 * TOR SYS-07: หน้าจออ่าน audit before/after (model_audits) — แก้ไข/ลบไม่ได้
 * ใช้ permission เดียวกับ logged history
 */
class ModelAuditController extends Controller
{
    public function index(Request $request)
    {
        $user = \Auth::user();

        if (! $user || ($user->type !== 'super admin' && ! $user->can('manage logged history'))) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $query = ModelAudit::with('user')->orderByDesc('id');
        $scopeQuery = ModelAudit::query();

        if ($user->type !== 'super admin') {
            $query->where('parent_id', parentId());
            $scopeQuery->where('parent_id', parentId());
        }

        if ($request->filled('table')) {
            $query->where('table_name', (string) $request->input('table'));
        }

        if ($request->filled('event')) {
            $query->where('event', (string) $request->input('event'));
        }

        if ($request->filled('record_id')) {
            $query->where('record_id', (int) $request->input('record_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $audits = $query->paginate(30)->withQueryString();
        $tableOptions = $scopeQuery->distinct()->orderBy('table_name')->limit(300)->pluck('table_name');

        return view('model_audits.index', compact('audits', 'tableOptions'));
    }

    public function show($id)
    {
        $user = \Auth::user();

        if (! $user || ($user->type !== 'super admin' && ! $user->can('manage logged history'))) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $audit = ModelAudit::with('user')->findOrFail((int) $id);

        if ($user->type !== 'super admin' && (int) $audit->parent_id !== (int) parentId()) {
            return redirect()->route('model-audits.index')->with('error', __('Permission Denied.'));
        }

        return view('model_audits.show', compact('audit'));
    }
}
