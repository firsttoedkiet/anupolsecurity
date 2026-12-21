<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\UniformReturn;
use App\Models\User;
use App\Services\UniformReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class UniformReturnController extends Controller
{
    public function __construct(
        protected UniformReturnService $uniformReturnService
    ) {
    }

    protected function canAccess(): bool
    {
        $user = Auth::user();

        return $user && ($user->can('manage stock') || $user->can('manage stock requisition') || $user->can('create stock movement'));
    }

    public function index()
    {
        if (!$this->canAccess()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $returns = UniformReturn::with(['guardUser', 'stockItem', 'secondHandStockItem'])
            ->where('parent_id', parentId())
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('uniform-return.index', compact('returns'));
    }

    public function create()
    {
        if (!$this->canAccess()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $users = User::where('parent_id', $parentId)
            ->orWhere('id', $parentId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        $stockItems = StockItem::where('parent_id', $parentId)
            ->orderBy('name')
            ->get();

        $minMonths = (int) config('warehouse.uniform_return_min_months', 0);

        return view('uniform-return.create', compact('users', 'stockItems', 'minMonths'));
    }

    public function store(Request $request)
    {
        if (!$this->canAccess()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'guard_user_id' => 'required|exists:users,id',
            'stock_item_id' => 'required|exists:stock_items,id',
            'quantity' => 'required|integer|min:1',
            'months_worked' => 'required|integer|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'returned_at' => 'required|date',
            'notes' => 'nullable|string|max:2000',
        ]);

        try {
            $return = $this->uniformReturnService->processReturn($validated, (int) parentId(), (int) Auth::id());

            return redirect()->route('uniform-return.show', $return->id)->with('success', __('บันทึกรับคืนชุดมือสองเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function show(UniformReturn $uniformReturn)
    {
        if (!$this->canAccess()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ((int) $uniformReturn->parent_id !== (int) parentId()) {
            abort(404);
        }

        $uniformReturn->load(['guardUser', 'stockItem', 'secondHandStockItem', 'creator']);

        return view('uniform-return.show', compact('uniformReturn'));
    }

    public function settle($id)
    {
        if (!$this->canAccess()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $return = UniformReturn::where('parent_id', parentId())->findOrFail($id);
        $this->uniformReturnService->settle($return);

        return redirect()->route('uniform-return.show', $return->id)->with('success', __('อัปเดตสถานะส่งบัญชีเรียบร้อยแล้ว'));
    }
}
