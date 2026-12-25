<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Services\Warehouse\FinanceThreeWayMatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class WarehouseE2eController extends Controller
{
    public function __construct(
        protected FinanceThreeWayMatchService $threeWayMatchService
    ) {
    }

    public function verifyThreeWayMatch(Request $request, $id)
    {
        if (!$this->canVerifyFinance(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'invoice_no' => 'required|string|max:100',
            'invoice_amount' => 'required|numeric|min:0',
            'action' => 'required|in:match,hold',
            'hold_reason' => 'nullable|string|max:2000',
            'finance_notes' => 'nullable|string|max:2000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->threeWayMatchService->verifyMatch($gr, $request->only([
                'invoice_no',
                'invoice_amount',
                'action',
                'hold_reason',
                'finance_notes',
            ]), (int) Auth::id());

            $message = $updated->three_way_match_status === 'matched'
                ? __('ยืนยันการตรวจสอบ 3-Way Match เรียบร้อย')
                : __('ระงับจ่าย (On Hold) และแจ้งจัดซื้อเรียบร้อย');

            return redirect()
                ->route('goods-receipt.show', encrypt($updated->id))
                ->with('success', $message);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function resubmitThreeWayInvoice(Request $request, $id)
    {
        if (!$this->canResubmitInvoice(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'invoice_no' => 'required|string|max:100',
            'invoice_amount' => 'required|numeric|min:0',
            'finance_notes' => 'nullable|string|max:2000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->threeWayMatchService->resubmitInvoice($gr, $request->only([
                'invoice_no',
                'invoice_amount',
                'finance_notes',
            ]), (int) Auth::id());

            return redirect()
                ->route('goods-receipt.show', encrypt($updated->id))
                ->with('success', __('ส่งใบแจ้งหนี้ฉบับแก้ไขให้ฝ่ายการเงินตรวจสอบเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function recordAp(Request $request, $id)
    {
        if (!$this->canVerifyFinance(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'ap_due_date' => 'required|date',
            'finance_notes' => 'nullable|string|max:2000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->threeWayMatchService->recordAp(
                $gr,
                (string) $request->input('ap_due_date'),
                $request->input('finance_notes'),
                (int) Auth::id()
            );

            return redirect()
                ->route('goods-receipt.show', encrypt($updated->id))
                ->with('success', __('บันทึกตั้งเจ้าหนี้ (AP) เรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function confirmPayment(Request $request, $id)
    {
        if (!$this->canVerifyFinance(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
            'finance_notes' => 'nullable|string|max:2000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->threeWayMatchService->confirmPayment(
                $gr,
                $request->file('payment_proof'),
                $request->input('finance_notes'),
                (int) Auth::id()
            );

            return redirect()
                ->route('goods-receipt.show', encrypt($updated->id))
                ->with('success', __('บันทึกการชำระเงินเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    private function canVerifyFinance($user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->can('manage goods receipt')
            || $user->can('edit goods receipt')
            || $user->can('manage purchase order')
            || $user->can('manage expense')
            || $user->can('manage purchase tax report');
    }

    private function canResubmitInvoice($user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->canVerifyFinance($user)
            || $user->can('edit purchase order')
            || $user->can('create purchase order');
    }

    private function resolveId($id): int
    {
        if (is_numeric($id)) {
            return (int) $id;
        }

        return (int) decrypt($id);
    }
}
