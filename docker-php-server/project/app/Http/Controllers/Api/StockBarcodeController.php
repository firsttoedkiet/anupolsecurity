<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockItem;
use App\Models\User;
use App\Services\StockMovementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class StockBarcodeController extends Controller
{
    protected function isPrivileged(User $user): bool
    {
        return in_array($user->type, ['owner', 'super admin'], true);
    }

    protected function resolveParentId(User $user): ?int
    {
        if ($user->type === 'super admin') {
            return null;
        }
        if ($user->type === 'owner' && !empty($user->tenant_root_user_id)) {
            return (int) $user->tenant_root_user_id;
        }
        if ($user->type === 'owner') {
            return (int) $user->id;
        }

        return (int) ($user->parent_id ?: $user->id);
    }

    protected function normalizeCode(string $raw): string
    {
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', '', $raw);
        return trim($cleaned ?? $raw);
    }

    protected function canLookup(User $user): bool
    {
        return $this->isPrivileged($user)
            || $user->can('manage stock')
            || $user->can('edit stock')
            || $user->can('create stock movement')
            || $user->can('manage stock movement');
    }

    protected function canTransact(User $user): bool
    {
        return $this->isPrivileged($user)
            || $user->can('edit stock')
            || $user->can('create stock movement')
            || $user->can('manage stock movement');
    }

    public function lookup(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (!$user || !$this->canLookup($user)) {
            return response()->json(['success' => false, 'message' => __('Permission Denied.')], 403);
        }

        $code = $this->normalizeCode((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json(['success' => false, 'message' => __('กรุณาระบุรหัสสินค้า')], 422);
        }

        $pid = $this->resolveParentId($user);
        $item = StockItem::with(['category', 'warehouse'])
            ->when($pid !== null, fn ($q) => $q->where('parent_id', $pid))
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

        if ($this->isPrivileged($user) || $user->can('manage stock')) {
            $data['quantity'] = (int) $item->quantity;
        }
        if ($this->isPrivileged($user) || $user->can('view stock cost price')) {
            $data['unit_price'] = (float) $item->unit_price;
        }

        return response()->json([
            'success' => true,
            'can_transact' => $this->canTransact($user),
            'item' => $data,
        ]);
    }

    public function scanAction(Request $request, StockMovementService $service): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (!$user || !$this->canTransact($user)) {
            return response()->json(['success' => false, 'message' => __('Permission Denied.')], 403);
        }

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:100',
            'action' => 'required|in:receive,issue',
            'quantity' => 'required|integer|min:1',
            'note' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $pid = $this->resolveParentId($user);
        $code = $this->normalizeCode((string) $request->input('code'));
        $action = (string) $request->input('action');
        $qty = (int) $request->input('quantity');
        $note = trim((string) $request->input('note', '')) ?: ('Mobile QR Scan ' . strtoupper($action));

        $item = StockItem::query()
            ->when($pid !== null, fn ($q) => $q->where('parent_id', $pid))
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)
                    ->orWhere('equipment_code', $code);
            })
            ->first();

        if (!$item) {
            return response()->json(['success' => false, 'message' => __('ไม่พบสินค้าสำหรับรหัส :code', ['code' => $code])], 404);
        }

        $tenantPid = (int) $item->parent_id;

        try {
            if ($action === 'receive') {
                $service->assertReceivableByHand($item->id, $tenantPid);
            }
            $movement = $action === 'receive'
                ? $service->receive($item->id, $qty, $note, $tenantPid, $user->id, null, 'MOBILE-SCAN ' . $code)
                : $service->issue($item->id, $qty, $note, $tenantPid, $user->id, null, 'MOBILE-SCAN ' . $code);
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
                'barcode' => $item->barcode,
                'name' => $item->name,
                'quantity' => (int) $item->quantity,
            ],
        ]);
    }
}
