<?php

namespace App\Http\Controllers;

use App\Models\ContractClauseItem;
use App\Models\ContractSetting;
use Illuminate\Http\Request;

class ContractSettingsController extends Controller
{
    public function index()
    {
        if (!\Auth::user()->can('manage contract template') && !\Auth::user()->can('show contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $items = ContractSetting::withCount('clauseItems')
            ->where('parent_id', parentId())
            ->orderBy('id', 'desc')
            ->paginate(datatableListPerPage())
            ->withQueryString();
        return view('contract-settings.index', compact('items'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $defaults = config('default_contract');
        return view('contract-settings.create', compact('defaults'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $setting = ContractSetting::create([
            'parent_id' => parentId(),
            'name' => $request->input('name', ''),
            'contract_clause_2_1' => $request->input('contract_clause_2_1', ''),
            'contract_clause_2_2' => $request->input('contract_clause_2_2', ''),
            'contract_clause_2_3' => $request->input('contract_clause_2_3', ''),
            'contract_clause_2_4' => $request->input('contract_clause_2_4', ''),
            'contract_clause_2_5' => $request->input('contract_clause_2_5', ''),
            'contract_clause3_transfer' => $request->input('contract_clause3_transfer', ''),
            'contract_clause_closing' => $request->input('contract_clause_closing', ''),
            'contract' => $request->input('contract', ''),
        ]);
        $this->saveClauseItems($setting, $request);
        return redirect()->route('contract-settings.index')->with('success', __('Contract setting created successfully.'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('show contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $item = ContractSetting::with('clauseItems')->where('parent_id', parentId())->findOrFail(decrypt($id));
        return view('contract-settings.show', compact('item'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $item = ContractSetting::with('clauseItems')->where('parent_id', parentId())->findOrFail(decrypt($id));
        return view('contract-settings.edit', compact('item'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $setting = ContractSetting::where('parent_id', parentId())->findOrFail(decrypt($id));
        $setting->update([
            'name' => $request->input('name', ''),
            'contract_clause_2_1' => $request->input('contract_clause_2_1', ''),
            'contract_clause_2_2' => $request->input('contract_clause_2_2', ''),
            'contract_clause_2_3' => $request->input('contract_clause_2_3', ''),
            'contract_clause_2_4' => $request->input('contract_clause_2_4', ''),
            'contract_clause_2_5' => $request->input('contract_clause_2_5', ''),
            'contract_clause3_transfer' => $request->input('contract_clause3_transfer', ''),
            'contract_clause_closing' => $request->input('contract_clause_closing', ''),
            'contract' => $request->input('contract', ''),
        ]);
        $this->saveClauseItems($setting, $request);
        return redirect()->route('contract-settings.index')->with('success', __('Contract setting updated successfully.'));
    }

    public function setDefault($id)
    {
        if (!\Auth::user()->can('edit contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $setting = ContractSetting::where('parent_id', parentId())->findOrFail(decrypt($id));
        ContractSetting::where('parent_id', parentId())->update(['is_default' => false]);
        $setting->update(['is_default' => true]);
        return redirect()->route('contract-settings.index')->with('success', __('Default template set successfully.'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete contract template')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $setting = ContractSetting::where('parent_id', parentId())->findOrFail(decrypt($id));
        $setting->delete();
        return redirect()->route('contract-settings.index')->with('success', __('Contract setting deleted successfully.'));
    }

    private function saveClauseItems(ContractSetting $setting, Request $request)
    {
        ContractClauseItem::where('contract_setting_id', $setting->id)->delete();
        $titles = $request->input('clause_title', []);
        $contents = $request->input('clause_content', []);
        foreach ($titles as $idx => $title) {
            $content = $contents[$idx] ?? '';
            if ($title !== '' || $content !== '') {
                ContractClauseItem::create([
                    'contract_setting_id' => $setting->id,
                    'sort_order' => $idx,
                    'title' => $title,
                    'content' => $content,
                ]);
            }
        }
    }
}
