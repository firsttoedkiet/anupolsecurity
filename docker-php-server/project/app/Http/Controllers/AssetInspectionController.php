<?php

namespace App\Http\Controllers;

use App\Models\AssetInspection;
use App\Models\AssetInspectionItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Services\AssetInspectionSignatureImageService;
use App\Services\Marketing\ApproverSignatureService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssetInspectionController extends Controller
{
    public function __construct(
        protected AssetInspectionSignatureImageService $assetInspectionSignatureImageService
    ) {
    }

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage asset inspection')) {
            $query = AssetInspection::with(['inspector', 'purchaser'])
                ->where('parent_id', parentId());
            if ($request->filled('requester_affiliation')) {
                $query->where('requester_affiliation', $request->requester_affiliation);
            }
            if ($request->filled('month')) {
                $query->whereMonth('inspected_at', $request->month);
            }
            if ($request->filled('year')) {
                $query->whereYear('inspected_at', $request->year);
            }
            $inspections = $query->orderBy('inspected_at', 'desc')->paginate(20);
            $affiliations = StockRequisition::where('parent_id', parentId())
                ->whereIn('status', ['completed', 'disbursed'])
                ->whereNotNull('requester_affiliation')
                ->where('requester_affiliation', '!=', '')
                ->distinct()
                ->pluck('requester_affiliation')
                ->sort()
                ->values()
                ->mapWithKeys(fn ($a) => [$a => $a])
                ->prepend(__('-- ทั้งหมด --'), '')
                ->toArray();
            return view('asset-inspection.index', compact('inspections', 'affiliations'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        if (\Auth::user()->can('create asset inspection')) {
            $affiliations = StockRequisition::where('parent_id', parentId())
                ->whereIn('status', ['completed', 'disbursed'])
                ->whereNotNull('requester_affiliation')
                ->where('requester_affiliation', '!=', '')
                ->distinct()
                ->pluck('requester_affiliation')
                ->sort()
                ->values()
                ->mapWithKeys(fn ($a) => [$a => $a])
                ->prepend(__('-- เลือกสังกัด --'), '')
                ->toArray();
            $users = User::where('parent_id', parentId())->orWhere('id', parentId())->orderBy('name')->get()->pluck('name', 'id')->prepend(__('-- เลือก --'), '')->toArray();
            return view('asset-inspection.create', compact('affiliations', 'users'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create asset inspection')) {
            $validator = \Validator::make($request->all(), array_merge([
                'requester_affiliation' => 'required|string|max:255',
                'inspected_at' => 'required|date',
                'inspector_id' => 'required|exists:users,id',
                'purchaser_id' => 'nullable|exists:users,id',
                'items' => 'required|array|min:1',
                'items.*.stock_item_id' => 'required|exists:stock_items,id',
                'items.*.quantity_normal' => 'required|integer|min:0',
                'items.*.quantity_damaged' => 'required|integer|min:0',
                'items.*.quantity_repair' => 'required|integer|min:0',
                'items.*.quantity_disposed' => 'required|integer|min:0',
            ], $this->inlineSignatureRules()));
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }

            $ins = new AssetInspection();
            $ins->requester_affiliation = $request->requester_affiliation;
            $ins->inspected_at = $request->inspected_at;
            $ins->inspector_id = $request->inspector_id;
            $ins->purchaser_id = $request->purchaser_id;
            $ins->parent_id = parentId();
            $ins->status = 'draft';
            $ins->save();

            foreach ($request->items as $row) {
                $item = new AssetInspectionItem();
                $item->asset_inspection_id = $ins->id;
                $item->stock_item_id = $row['stock_item_id'];
                $item->quantity_normal = (int) ($row['quantity_normal'] ?? 0);
                $item->quantity_damaged = (int) ($row['quantity_damaged'] ?? 0);
                $item->quantity_repair = (int) ($row['quantity_repair'] ?? 0);
                $item->quantity_disposed = (int) ($row['quantity_disposed'] ?? 0);
                $item->notes = $row['notes'] ?? null;
                $item->save();
            }

            try {
                $this->assetInspectionSignatureImageService->syncInlineSignatures($ins, $request);
            } catch (ValidationException $e) {
                return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
            }
            $this->stampOwnSignature($ins->refresh());
            $this->assetInspectionSignatureImageService->discardSignedAttachmentFile($ins->fresh());

            return redirect()->route('asset-inspection.index')->with('success', __('สร้างใบตรวจอุปกรณ์เรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function show($id)
    {
        if (\Auth::user()->can('manage asset inspection')) {
            $id = decrypt($id);
            $ins = AssetInspection::with(['inspector', 'purchaser', 'items.stockItem.category'])
                ->where('parent_id', parentId())
                ->findOrFail($id);

            $unitMap = [];
            if ($ins->requester_affiliation) {
                $unitMap = StockRequisitionItem::whereHas('stockRequisition', fn ($q) => $q->where('parent_id', parentId())
                    ->where('requester_affiliation', $ins->requester_affiliation)
                    ->whereIn('status', ['completed', 'disbursed']))
                    ->get()
                    ->keyBy('stock_item_id')
                    ->map(fn ($r) => $r->unit ?? 'ชิ้น')
                    ->toArray();
            }

            return view('asset-inspection.show', compact('ins', 'unitMap'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit asset inspection')) {
            $id = decrypt($id);
            $ins = AssetInspection::with(['items.stockItem'])->where('parent_id', parentId())->findOrFail($id);
            $users = User::where('parent_id', parentId())->orWhere('id', parentId())->orderBy('name')->get()->pluck('name', 'id')->prepend(__('-- เลือก --'), '')->toArray();
            return view('asset-inspection.edit', compact('ins', 'users'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit asset inspection')) {
            $id = decrypt($id);
            $ins = AssetInspection::where('parent_id', parentId())->findOrFail($id);
            $validator = \Validator::make($request->all(), array_merge([
                'inspected_at' => 'required|date',
                'inspector_id' => 'required|exists:users,id',
                'purchaser_id' => 'nullable|exists:users,id',
                'items' => 'required|array|min:1',
                'items.*.stock_item_id' => 'required|exists:stock_items,id',
                'items.*.quantity_normal' => 'required|integer|min:0',
                'items.*.quantity_damaged' => 'required|integer|min:0',
                'items.*.quantity_repair' => 'required|integer|min:0',
                'items.*.quantity_disposed' => 'required|integer|min:0',
            ], $this->inlineSignatureRules()));
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }

            $ins->inspected_at = $request->inspected_at;
            $ins->inspector_id = $request->inspector_id;
            $ins->purchaser_id = $request->purchaser_id;
            // เปลี่ยนตัวผู้ลงนามแล้ว ลายเซ็นของคนเดิมต้องไม่ค้างอยู่ใต้ชื่อคนใหม่
            foreach (['inspector', 'purchaser'] as $role) {
                if ($ins->isDirty($role . '_id')) {
                    $ins->setAttribute($role . '_signature', null);
                }
            }
            $ins->save();

            $ins->items()->delete();
            foreach ($request->items as $row) {
                $item = new AssetInspectionItem();
                $item->asset_inspection_id = $ins->id;
                $item->stock_item_id = $row['stock_item_id'];
                $item->quantity_normal = (int) ($row['quantity_normal'] ?? 0);
                $item->quantity_damaged = (int) ($row['quantity_damaged'] ?? 0);
                $item->quantity_repair = (int) ($row['quantity_repair'] ?? 0);
                $item->quantity_disposed = (int) ($row['quantity_disposed'] ?? 0);
                $item->notes = $row['notes'] ?? null;
                $item->save();
            }

            try {
                $this->assetInspectionSignatureImageService->syncInlineSignatures($ins, $request);
            } catch (ValidationException $e) {
                return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
            }
            $this->stampOwnSignature($ins->refresh());
            $this->assetInspectionSignatureImageService->discardSignedAttachmentFile($ins->fresh());

            return redirect()->route('asset-inspection.index')->with('success', __('แก้ไขใบตรวจอุปกรณ์เรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete asset inspection')) {
            $id = decrypt($id);
            $ins = AssetInspection::where('parent_id', parentId())->findOrFail($id);
            $this->assetInspectionSignatureImageService->deleteAllStoredFiles($ins);
            $ins->delete();
            return redirect()->route('asset-inspection.index')->with('success', __('ลบใบตรวจอุปกรณ์เรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function complete($id)
    {
        if (\Auth::user()->can('edit asset inspection')) {
            $id = decrypt($id);
            $ins = AssetInspection::where('parent_id', parentId())->findOrFail($id);
            if ($ins->status !== 'draft') {
                return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
            }
            if (!$ins->hasBothSigners()) {
                return redirect()->back()->with('error', __('กรุณาเลือกผู้ตรวจสอบและฝ่ายจัดซื้อก่อนกดตรวจเสร็จสิ้น'));
            }
            $this->stampOwnSignature($ins);
            $ins->status = 'completed';
            $ins->save();
            return redirect()->route('asset-inspection.show', encrypt($ins->id))->with('success', __('ตรวจเสร็จสิ้นเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }
    public function getStockItemsByAffiliation(Request $request)
    {
        if (!\Auth::user()->can('create asset inspection') && !\Auth::user()->can('edit asset inspection')) {
            return response()->json(['items' => []], 403);
        }
        $affiliation = $request->query('affiliation');
        if (empty($affiliation)) {
            return response()->json(['items' => []]);
        }

        $aggregated = StockRequisitionItem::selectRaw('stock_item_id, SUM(quantity) as total_qty, MAX(unit) as unit')
            ->whereHas('stockRequisition', fn ($q) => $q->where('parent_id', parentId())
                ->where('requester_affiliation', $affiliation)
                ->whereIn('status', ['completed', 'disbursed']))
            ->groupBy('stock_item_id')
            ->with('stockItem.category')
            ->get();

        $items = $aggregated->map(fn ($row) => [
            'id' => $row->stock_item_id,
            'name' => ($row->stockItem?->equipment_code ?? '') . ' - ' . ($row->stockItem?->name ?? '') . ($row->stockItem?->size ? ' (' . $row->stockItem->size . ')' : ''),
            'unit' => $row->unit ?? $row->stockItem?->category?->name ?? 'ชิ้น',
            'quantity' => (int) $row->total_qty,
        ])->values();

        return response()->json(['items' => $items]);
    }

    public function print($id)
    {
        if (\Auth::user()->can('manage asset inspection')) {
            $id = decrypt($id);
            $ins = AssetInspection::with(['inspector', 'purchaser', 'items.stockItem.category'])
                ->where('parent_id', parentId())
                ->findOrFail($id);

            $unitMap = [];
            if ($ins->requester_affiliation) {
                $unitMap = StockRequisitionItem::whereHas('stockRequisition', fn ($q) => $q->where('parent_id', parentId())
                    ->where('requester_affiliation', $ins->requester_affiliation)
                    ->whereIn('status', ['completed', 'disbursed']))
                    ->get()
                    ->keyBy('stock_item_id')
                    ->map(fn ($r) => $r->unit ?? 'ชิ้น')
                    ->toArray();
            }

            return view('asset-inspection.print', compact('ins', 'unitMap'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    /** ลงลายเซ็นโปรไฟล์เฉพาะช่องที่เป็นชื่อของผู้ใช้เอง ช่องของคนอื่นแสดงชื่อแทนจนกว่าเจ้าตัวจะลงเอง */
    private function stampOwnSignature(AssetInspection $ins): void
    {
        foreach (['inspector', 'purchaser'] as $role) {
            if (!$ins->{$role . '_signature'} && (int) $ins->{$role . '_id'} === (int) \Auth::id()) {
                $ins->setAttribute($role . '_signature', app(ApproverSignatureService::class)
                    ->copyToDocument(\Auth::user(), 'upload/asset-inspection/pads'));
            }
        }
        $ins->save();
    }

    /**
     * @return array<string, string>
     */
    private function inlineSignatureRules(): array
    {
        return [
            'signature_inspector' => 'nullable|string|max:750000',
            'signature_purchaser' => 'nullable|string|max:750000',
            'signature_clear_inspector' => 'nullable|in:0,1',
            'signature_clear_purchaser' => 'nullable|in:0,1',
        ];
    }
}
