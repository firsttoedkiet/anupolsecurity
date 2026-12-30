<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Repositories\StockMovementRepository;
use App\Services\StockMovementService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class StockMovementController extends Controller
{
    public function __construct(
        protected StockMovementService $stockMovementService,
        protected StockMovementRepository $stockMovementRepository,
    ) {
    }

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage stock movement')) {
            $movements = $this->stockMovementRepository->paginateFiltered($request, parentId());
            $warehouses = Warehouse::forDropdown();

            return view('stock-movement.index', compact('movements', 'warehouses'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        if (\Auth::user()->can('create stock movement')) {
            $warehouses = Warehouse::forDropdown();
            $stockItems = $this->stockMovementRepository->stockItemsForMovementForm(parentId());

            return view('stock-movement.create', compact('warehouses', 'stockItems'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create stock movement')) {
            $validator = Validator::make($request->all(), [
                'type' => ['required', Rule::in(array_keys(StockMovement::manualTypes()))],
                'stock_item_id' => [
                    'required',
                    Rule::exists('stock_items', 'id')->where(fn ($q) => $q->where('parent_id', parentId())),
                ],
                'quantity' => 'required|integer|min:1',
                'to_warehouse_id' => [
                    'required_if:type,transfer',
                    'nullable',
                    Rule::exists('warehouses', 'id')->where(fn ($q) => $q->where('parent_id', parentId())),
                ],
                'note' => 'required_if:type,dispose|nullable|string|max:500',
                'movement_created_at' => 'nullable|date',
                'unit_sale_price' => 'required_if:type,sell|nullable|numeric|min:0|max:999999999',
                'counterparty_name' => 'nullable|string|max:255',
                'downgrade_to_second_hand' => 'nullable|boolean',
            ], [
                'unit_sale_price.required_if' => __('กรุณาระบุราคาขายต่อหน่วย'),
                'note.required_if' => __('กรุณาระบุเหตุผลการตัดจำหน่าย'),
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
            }

            try {
                $pid = parentId();
                $createdBy = \Auth::id();
                $occurredAt = $request->filled('movement_created_at')
                    ? Carbon::parse((string) $request->movement_created_at, config('app.timezone'))
                    : Carbon::now();

                if ($request->type === 'receive') {
                    $this->stockMovementService->assertReceivableByHand((int) $request->stock_item_id, $pid);
                }

                match ($request->type) {
                    'receive' => $this->stockMovementService->receive(
                        (int) $request->stock_item_id,
                        (int) $request->quantity,
                        $request->note,
                        $pid,
                        $createdBy,
                        null,
                        null,
                        $occurredAt
                    ),
                    'issue' => $this->stockMovementService->issue(
                        (int) $request->stock_item_id,
                        (int) $request->quantity,
                        $request->note,
                        $pid,
                        $createdBy,
                        null,
                        null,
                        $occurredAt
                    ),
                    'transfer' => $this->stockMovementService->transfer(
                        (int) $request->stock_item_id,
                        (int) $request->to_warehouse_id,
                        (int) $request->quantity,
                        $request->note,
                        $pid,
                        $createdBy,
                        $occurredAt,
                        $request->boolean('downgrade_to_second_hand')
                    ),
                    'sell' => $this->stockMovementService->sell(
                        (int) $request->stock_item_id,
                        (int) $request->quantity,
                        (float) $request->unit_sale_price,
                        $request->counterparty_name,
                        $request->note,
                        $pid,
                        $createdBy,
                        $occurredAt
                    ),
                    'dispose' => $this->stockMovementService->dispose(
                        (int) $request->stock_item_id,
                        (int) $request->quantity,
                        (string) $request->note,
                        $request->counterparty_name,
                        $pid,
                        $createdBy,
                        $occurredAt
                    ),
                };
            } catch (InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage())->withInput();
            }

            return redirect()->route('stock-movement.index')->with('success', __('บันทึกการเคลื่อนไหวสินค้าเรียบร้อย'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function show(int $movement)
    {
        if (\Auth::user()->can('manage stock movement')) {
            $movementModel = $this->stockMovementRepository->findWithRelationsForParentOrFail($movement, parentId());

            return view('stock-movement.show', ['movement' => $movementModel]);
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function edit(int $movement)
    {
        if (\Auth::user()->can('manage stock movement')) {
            $movementModel = $this->stockMovementRepository->findWithRelationsForParentOrFail($movement, parentId());

            if (!$this->stockMovementService->isManualEditable($movementModel)) {
                return redirect()->route('stock-movement.show', $movement)->with('error', __('ไม่สามารถแก้ไขรายการที่เชื่อมกับเอกสารอื่นได้'));
            }

            $warehouses = Warehouse::forDropdown();
            $stockItems = $this->stockMovementRepository->stockItemsForMovementForm(parentId());

            return view('stock-movement.edit', [
                'movement' => $movementModel,
                'warehouses' => $warehouses,
                'stockItems' => $stockItems,
            ]);
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function update(Request $request, int $movement)
    {
        if (\Auth::user()->can('manage stock movement')) {
            $movementModel = $this->stockMovementRepository->findWithRelationsForParentOrFail($movement, parentId());

            if (!$this->stockMovementService->isManualEditable($movementModel)) {
                return redirect()->route('stock-movement.show', $movement)->with('error', __('ไม่สามารถแก้ไขรายการที่เชื่อมกับเอกสารอื่นได้'));
            }

            $validator = Validator::make($request->all(), [
                'type' => ['required', Rule::in(array_keys(StockMovement::manualTypes()))],
                'stock_item_id' => [
                    'required',
                    Rule::exists('stock_items', 'id')->where(fn ($q) => $q->where('parent_id', parentId())),
                ],
                'quantity' => 'required|integer|min:1',
                'to_warehouse_id' => [
                    'required_if:type,transfer',
                    'nullable',
                    Rule::exists('warehouses', 'id')->where(fn ($q) => $q->where('parent_id', parentId())),
                ],
                'note' => 'required_if:type,dispose|nullable|string|max:500',
                'movement_created_at' => 'nullable|date',
                'unit_sale_price' => 'required_if:type,sell|nullable|numeric|min:0|max:999999999',
                'counterparty_name' => 'nullable|string|max:255',
                'downgrade_to_second_hand' => 'nullable|boolean',
            ], [
                'unit_sale_price.required_if' => __('กรุณาระบุราคาขายต่อหน่วย'),
                'note.required_if' => __('กรุณาระบุเหตุผลการตัดจำหน่าย'),
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
            }

            try {
                $pid = parentId();
                $occurredAt = $request->filled('movement_created_at')
                    ? Carbon::parse((string) $request->movement_created_at, config('app.timezone'))
                    : null;

                $this->stockMovementService->updateManualMovement(
                    $movement,
                    $pid,
                    (string) $request->type,
                    (int) $request->stock_item_id,
                    (int) $request->quantity,
                    $request->filled('to_warehouse_id') ? (int) $request->to_warehouse_id : null,
                    $request->note ? (string) $request->note : null,
                    $occurredAt,
                    $request->only(['unit_sale_price', 'counterparty_name']),
                    $request->boolean('downgrade_to_second_hand')
                );
            } catch (InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage())->withInput();
            }

            return redirect()->route('stock-movement.show', $movement)->with('success', __('บันทึกการแก้ไขเรียบร้อย'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function destroy(int $movement)
    {
        if (\Auth::user()->can('manage stock movement')) {
            try {
                $this->stockMovementService->deleteManualMovement($movement, parentId());
            } catch (InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->route('stock-movement.index')->with('success', __('ลบรายการเรียบร้อย'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }
}
