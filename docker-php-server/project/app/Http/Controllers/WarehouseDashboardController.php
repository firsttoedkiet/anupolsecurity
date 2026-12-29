<?php

namespace App\Http\Controllers;

use App\Models\StockLowAlert;
use App\Services\Warehouse\WarehouseDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class WarehouseDashboardController extends Controller
{
    public function __construct(
        protected WarehouseDashboardService $dashboardService
    ) {
    }

    public function index()
    {
        $user = Auth::user();
        if (!$this->canAccessDashboard($user)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $data = $this->dashboardService->getDashboardData($user, (int) parentId());

        return view('warehouse.dashboard', $data);
    }

    public function checkLowStock()
    {
        $user = Auth::user();
        if (!$user || !(
            $user->can('manage stock')
            || $user->can('manage warehouse')
            || $user->can('manage purchase request')
            || $user->can('create purchase request')
            || $user->can('manage goods receipt')
        )) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $result = $this->dashboardService->scanLowStockItems((int) parentId());

        return redirect()
            ->route('warehouse.dashboard')
            ->with('success', __('ตรวจสอบสต็อกใกล้หมดเรียบร้อย (ตรวจ :checked รายการ, แจ้งเตือนใหม่ :created, อัปเดต :updated)', [
                'checked' => $result['checked'],
                'created' => $result['created'],
                'updated' => $result['updated'],
            ]));
    }

    public function createPrFromAlert(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || !(
            $user->can('create purchase request')
            || $user->can('manage purchase request')
            || $user->can('manage stock')
            || $user->can('manage warehouse')
        )) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'order_qty' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $alertId = $this->resolveId($id);
        $alert = StockLowAlert::where('parent_id', parentId())->findOrFail($alertId);

        try {
            $pr = $this->dashboardService->createPrFromAlert(
                $alert,
                (int) $request->input('order_qty'),
                $request->input('notes'),
                (int) Auth::id()
            );

            return redirect()
                ->route('purchase-request.show', encrypt($pr->id))
                ->with('success', __('สร้างใบขอสั่งซื้อ (PR) เติมสต็อกเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function createPrFromAlertsBatch(Request $request)
    {
        $user = Auth::user();
        if (!$user || !(
            $user->can('create purchase request')
            || $user->can('manage purchase request')
            || $user->can('manage stock')
            || $user->can('manage warehouse')
        )) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'alert_ids' => 'required|array|min:1',
            'alert_ids.*' => 'required|integer',
            'order_qtys' => 'required|array',
            'order_qtys.*' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $alertIds = array_values(array_unique(array_map('intval', (array) $request->input('alert_ids', []))));
        $qtysInput = (array) $request->input('order_qtys', []);
        $alertQtyMap = [];
        foreach ($alertIds as $aid) {
            $alertQtyMap[$aid] = max(1, (int) ($qtysInput[$aid] ?? 1));
        }

        try {
            $pr = $this->dashboardService->createPrFromAlertsBatch(
                $alertQtyMap,
                $request->input('notes'),
                (int) parentId(),
                (int) Auth::id()
            );

            return redirect()
                ->route('purchase-request.show', encrypt($pr->id))
                ->with('success', __('สร้างใบขอสั่งซื้อ (PR) เติมสต็อกรวม :count รายการเรียบร้อย', ['count' => $pr->items->count()]));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function markAlertReviewed(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || !(
            $user->can('manage stock')
            || $user->can('manage warehouse')
            || $user->can('manage purchase request')
            || $user->can('manage purchase order')
        )) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'review_notes' => 'required|string|max:1000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $alertId = $this->resolveId($id);
        $alert = StockLowAlert::where('parent_id', parentId())->findOrFail($alertId);

        try {
            $this->dashboardService->markAlertReviewed(
                $alert,
                (string) $request->input('review_notes'),
                (int) Auth::id()
            );

            return redirect()
                ->route('warehouse.dashboard')
                ->with('success', __('บันทึกผลการตรวจสอบสต็อกเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function canAccessDashboard($user): bool
    {
        if (!$user) {
            return false;
        }

        $permissions = [
            'manage warehouse',
            'manage stock',
            'manage stock requisition',
            'create stock requisition',
            'manage purchase request',
            'create purchase request',
            'manage purchase order',
            'create purchase order',
            'manage goods receipt',
            'verify 3way match',
            'manage purchase tax report',
            'manage expense',
            'count stock',
            'verify stock count',
            'approve stock requisition',
            'executive approve stock requisition',
            'disburse stock requisition',
            'approve purchase request',
            'approve purchase order',
            'executive approve purchase order',
            'approve emergency purchase order',
            'approve uniform buyback',
            'approve stock count',
        ];

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    private function resolveId($id): int
    {
        if (is_numeric($id)) {
            return (int) $id;
        }

        return (int) decrypt($id);
    }
}
