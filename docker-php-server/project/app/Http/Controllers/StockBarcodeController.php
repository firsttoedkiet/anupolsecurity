<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\Warehouse;
use App\Services\StockMovementService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class StockBarcodeController extends Controller
{
    public function printLabels(Request $request)
    {
        if (!\Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null;
        $ids = collect((array) $request->input('ids', []))
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->values()
            ->all();

        $query = StockItem::query()
            ->with(['category', 'warehouse'])
            ->where('parent_id', $pid)
            ->orderBy('equipment_code');

        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        } elseif ($warehouseId !== null) {
            $query->where('warehouse_id', $warehouseId);
        }

        $items = $query->get();
        $warehouses = Warehouse::forDropdown();

        $renderer = new ImageRenderer(
            new RendererStyle(140, 1),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);

        $labels = $items->map(function (StockItem $item) use ($writer) {
            $payload = (string) ($item->barcode ?: $item->equipment_code);
            return [
                'item' => $item,
                'code' => $payload,
                'svg' => $writer->writeString($payload),
            ];
        });

        return view('stock.barcode-print', compact('labels', 'warehouses', 'warehouseId'));
    }

    public function scanPage()
    {
        if (!\Auth::user()->can('manage stock') && !\Auth::user()->can('edit stock') && !\Auth::user()->can('create stock movement')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('stock.scan');
    }

    public function lookup(Request $request): JsonResponse
    {
        $user = \Auth::user();
        if (!$user || (!$user->can('manage stock') && !$user->can('edit stock') && !$user->can('create stock movement'))) {
            return response()->json(['success' => false, 'message' => __('Permission Denied.')], 403);
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json(['success' => false, 'message' => __('กรุณาระบุรหัสสินค้า')], 422);
        }

        $pid = parentId();
        $item = StockItem::with(['category', 'warehouse'])
            ->where('parent_id', $pid)
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)
                    ->orWhere('equipment_code', $code);
            })
            ->first();

        if (!$item) {
            return response()->json(['success' => false, 'message' => __('ไม่พบสินค้าสำหรับรหัส :code', ['code' => $code])], 404);
        }

        $data = [
            'id' => $item->id,
            'equipment_code' => $item->equipment_code,
            'barcode' => $item->barcode,
            'name' => $item->name,
            'size' => $item->size,
            'warehouse_name' => $item->warehouse?->name,
            'category_name' => $item->category?->name,
        ];

        if ($user->can('manage stock')) {
            $data['quantity'] = (int) $item->quantity;
        }
        if ($user->can('view stock cost price')) {
            $data['unit_price'] = (float) $item->unit_price;
        }

        return response()->json([
            'success' => true,
            'item' => $data,
        ]);
    }

    public function scanAction(Request $request, StockMovementService $service): JsonResponse
    {
        $user = \Auth::user();
        if (!$user || (!$user->can('edit stock') && !$user->can('create stock movement'))) {
            return response()->json(['success' => false, 'message' => __('Permission Denied.')], 403);
        }

        $validator = \Validator::make($request->all(), [
            'code' => 'required|string|max:100',
            'action' => 'required|in:receive,issue',
            'quantity' => 'required|integer|min:1',
            'note' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $pid = parentId();
        $code = trim((string) $request->input('code'));
        $action = (string) $request->input('action');
        $qty = (int) $request->input('quantity');
        $note = $request->input('note') ?: ('QR Scan ' . strtoupper($action));

        $item = StockItem::where('parent_id', $pid)
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)
                    ->orWhere('equipment_code', $code);
            })
            ->first();

        if (!$item) {
            return response()->json(['success' => false, 'message' => __('ไม่พบสินค้าสำหรับรหัส :code', ['code' => $code])], 404);
        }

        try {
            if ($action === 'receive') {
                $service->assertReceivableByHand($item->id, $pid);
            }
            $movement = $action === 'receive'
                ? $service->receive($item->id, $qty, $note, $pid, $user->id, null, 'SCAN ' . $code)
                : $service->issue($item->id, $qty, $note, $pid, $user->id, null, 'SCAN ' . $code);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $item->refresh();

        return response()->json([
            'success' => true,
            'message' => $action === 'receive' ? __('รับสินค้าเข้าเรียบร้อย') : __('จ่ายสินค้าออกเรียบร้อย'),
            'movement_id' => $movement->id,
            'item' => [
                'id' => $item->id,
                'equipment_code' => $item->equipment_code,
                'name' => $item->name,
                'quantity' => (int) $item->quantity,
            ],
        ]);
    }
}
