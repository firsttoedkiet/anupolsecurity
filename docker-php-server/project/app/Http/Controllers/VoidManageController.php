<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractAddendum;
use App\Models\ContractUser;
use App\Models\CreditNoteTaxInvoice;
use App\Models\Expense;
use App\Models\GoodsReceipt;
use App\Models\Guard;
use App\Models\InvoiceNew;
use App\Models\JobApplication;
use App\Models\Leave;
use App\Models\PersonnelRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Quotation;
use App\Models\Receipt;
use App\Models\ReserveMoney;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\WageRateAgreement;
use App\Models\WithdrawMoney;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * ศูนย์กลางการยกเลิก / กู้คืนรายการ (TOR SYS-03)
 *
 * ทุกโมดูลที่รองรับจะต้องใช้ trait App\Models\Concerns\Voidable ซึงให้
 * void()/restoreVoided()/voidHistories()/isVoided() ตามสัญญากลาง.
 */
class VoidManageController extends Controller
{
    /**
     * @var array<string, array{model: class-string, label: string, permission: string}>
     */
    private const MODULES = [
        'client' => ['model' => Client::class, 'label' => 'ลูกค้า', 'permission' => 'delete client'],
        'guard' => ['model' => Guard::class, 'label' => 'เจ้าหน้าที่รักษาความปลอดภัย', 'permission' => 'delete guard'],
        'contract' => ['model' => Contract::class, 'label' => 'สัญญา', 'permission' => 'delete contract'],
        'contract-user' => ['model' => ContractUser::class, 'label' => 'สัญญาพนักงาน', 'permission' => 'delete employee contract'],
        'quotation' => ['model' => Quotation::class, 'label' => 'ใบเสนอราคา', 'permission' => 'delete quotation'],
        'invoice-new' => ['model' => InvoiceNew::class, 'label' => 'ใบวางบิล', 'permission' => 'delete invoice-new'],
        'receipt' => ['model' => Receipt::class, 'label' => 'ใบเสร็จรับเงิน', 'permission' => 'delete receipt'],
        'credit-note-tax-invoice' => ['model' => CreditNoteTaxInvoice::class, 'label' => 'ใบลดหนี้/ใบกำกับภาษี', 'permission' => 'delete credit note tax invoice'],
        'purchase-request' => ['model' => PurchaseRequest::class, 'label' => 'ใบขอสั่งซื้อ', 'permission' => 'delete purchase request'],
        'purchase-order' => ['model' => PurchaseOrder::class, 'label' => 'ใบสั่งซื้อ', 'permission' => 'delete purchase order'],
        'goods-receipt' => ['model' => GoodsReceipt::class, 'label' => 'ใบรับของ', 'permission' => 'delete goods receipt'],
        'stock-requisition' => ['model' => StockRequisition::class, 'label' => 'ใบเบิกสินค้า', 'permission' => 'delete stock requisition'],
        'stock-item' => ['model' => StockItem::class, 'label' => 'สินค้า/สต็อก', 'permission' => 'delete stock'],
        'expense' => ['model' => Expense::class, 'label' => 'ค่าใช้จ่าย', 'permission' => 'delete expense'],
        'leave' => ['model' => Leave::class, 'label' => 'ใบลา', 'permission' => 'delete leave'],
        'personnel-request' => ['model' => PersonnelRequest::class, 'label' => 'ใบขออัตรากำลัง', 'permission' => 'delete personnel request'],
        'site-survey-info' => ['model' => SiteSurveyInfo::class, 'label' => 'ข้อมูลสำรวจพื้นที่', 'permission' => 'delete site survey info'],
        'wage-rate-agreement' => ['model' => WageRateAgreement::class, 'label' => 'ข้อตกลงอัตราค่าจ้าง', 'permission' => 'manage minimum wage rate'],
        'contract-addendum' => ['model' => ContractAddendum::class, 'label' => 'สัญญาเพิ่มเติม', 'permission' => 'manage contract addendum'],
        'security-employment-contract' => ['model' => SecurityEmploymentContract::class, 'label' => 'สัญญาจ้างพนักงานรักษาความปลอดภัย', 'permission' => 'delete security employment contract'],
        'job-application' => ['model' => JobApplication::class, 'label' => 'ใบสมัครงาน', 'permission' => 'delete job application'],
        'withdraw-money' => ['model' => WithdrawMoney::class, 'label' => 'ใบเบิกเงิน', 'permission' => 'manage withdraw money'],
        'reserve-money' => ['model' => ReserveMoney::class, 'label' => 'เงินสำรองจ่าย', 'permission' => 'delete reserve money'],
    ];

    /** ฟิลด์ที่ใช้แสดงชื่อรายการ (เลือกฟิลด์แรกที่มีค่า) */
    private const DISPLAY_FIELDS = [
        'title', 'name', 'ref_no', 'document_no', 'requisition_no', 'agreement_no',
        'contract_no', 'contract_number', 'addendum_no', 'application_number',
        'survey_no', 'reference_no', 'customer_name', 'applicant_name', 'requester_name',
    ];

    public function index(Request $request)
    {
        $allowed = $this->allowedModules();
        abort_if(empty($allowed), 403);

        $module = trim((string) $request->query('module', ''));
        if ($module === '') {
            $module = (string) array_key_first($allowed);
        }
        abort_unless(isset($allowed[$module]), 403);

        $config = $allowed[$module];
        $modelClass = $config['model'];
        $instance = new $modelClass();

        $query = $modelClass::onlyTrashed();
        $this->scopeToParent($query, $instance);

        // TOR SYS-06: ค้น/เรียง server-side ทั้งตาราง — ใช้คอลัมน์ชื่อที่ตารางนั้นมีจริง
        $nameish = ['name', 'title', 'document_no', 'quotation_prefix_id', 'invoice_prefix_id', 'customer_name', 'work_location', 'guard_name', 'notes'];
        $columns = Schema::getColumnListing($instance->getTable());
        $searchable = array_fill_keys(array_values(array_intersect($nameish, $columns)), true);
        $sortable = array_values(array_merge(
            array_intersect($nameish, $columns),
            array_intersect(['id', 'created_at', 'deleted_at'], $columns)
        ));

        $records = applyListSearchSort($query, $request, $searchable, $sortable, 'deleted_at', 'desc')
            ->with('voidHistories')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $userIds = [];
        $displayNames = [];
        foreach ($records as $record) {
            $displayNames[$record->getKey()] = $this->displayName($record);

            try {
                foreach ($record->voidHistories as $history) {
                    if ($history->user_id) {
                        $userIds[] = (int) $history->user_id;
                    }
                }
            } catch (\Throwable $e) {
                // If the concurrent trait is not applied yet, still render the page.
            }
        }

        $userNames = empty($userIds)
            ? collect()
            : User::whereIn('id', array_values(array_unique($userIds)))->pluck('name', 'id');

        return view('void-manage.index', [
            'allowed' => $allowed,
            'module' => $module,
            'config' => $config,
            'records' => $records,
            'userNames' => $userNames,
            'displayNames' => $displayNames,
        ]);
    }

    public function void(Request $request, string $module, string $id)
    {
        $config = $this->authorizedModule($module);

        $reason = trim((string) $request->input('reason'));
        if ($reason === '') {
            return $this->respond($request, false, 'กรุณาระบุเหตุผลการยกเลิก', 422);
        }

        try {
            $id = Crypt::decrypt($id);
        } catch (\Throwable $e) {
            return $this->respond($request, false, 'รหัสอ้างอิงไม่ถูกต้อง', 422);
        }

        $modelClass = $config['model'];
        $instance = new $modelClass();
        $query = $modelClass::query();
        $this->scopeToParent($query, $instance);
        $model = $query->findOrFail($id);

        try {
            $model->void($reason, (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond($request, true, 'ยกเลิกรายการเรียบร้อย');
    }

    public function restore(Request $request, string $module, string $id)
    {
        $config = $this->authorizedModule($module);

        $reason = trim((string) $request->input('reason'));
        if ($reason === '') {
            return $this->respond($request, false, 'กรุณาระบุเหตุผลการยกเลิก', 422);
        }

        try {
            $id = Crypt::decrypt($id);
        } catch (\Throwable $e) {
            return $this->respond($request, false, 'รหัสอ้างอิงไม่ถูกต้อง', 422);
        }

        $modelClass = $config['model'];
        $instance = new $modelClass();
        $query = $modelClass::withTrashed();
        $this->scopeToParent($query, $instance);
        $model = $query->findOrFail($id);

        if (! $model->isVoided()) {
            return $this->respond($request, false, 'รายการนี้ยังไม่ถูกยกเลิก', 422);
        }

        try {
            $model->restoreVoided($reason, (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        // ผู้ใช้ที่ผูกกับลูกค้า/ยามถูกปิดใช้งานตอนยกเลิก — เปิดใช้งานคืนเมื่อกู้คืน
        if ($model instanceof Client && $model->user_id) {
            User::whereKey($model->user_id)->update(['is_active' => 1]);
        }
        if ($model instanceof Guard && $model->user_id) {
            User::whereKey($model->user_id)->update(['is_active' => 1]);
        }

        return $this->respond($request, true, 'กู้คืนรายการเรียบร้อย');
    }

    /**
     * @return array<string, array{model: class-string, label: string, permission: string}>
     */
    private function allowedModules(): array
    {
        $user = Auth::user();
        if ($user === null) {
            return [];
        }

        return array_filter(self::MODULES, function (array $config) use ($user): bool {
            return self::canAccessModule($user, $config);
        });
    }

    /** ใช้ตัดสินว่าจะแสดงเมนูหรือไม่ — เงื่อนไขเดียวกับที่ index() ใช้เปิดหน้า */
    public static function canOpen(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        foreach (self::MODULES as $config) {
            if (self::canAccessModule($user, $config)) {
                return true;
            }
        }

        return false;
    }

    private static function canAccessModule($user, array $config): bool
    {
        if ($user->can($config['permission'])) {
            return true;
        }

        // Some modules do not define a "delete ..." permission; fall back to "manage ...".
        $permission = $config['permission'];
        if (str_starts_with($permission, 'delete ')) {
            // อ่านจาก cache ของ Spatie เพราะเมนูเรียกทุกหน้า
            $deletePermissionExists = app(\Spatie\Permission\PermissionRegistrar::class)
                ->getPermissions(['name' => $permission, 'guard_name' => 'web'])
                ->isNotEmpty();
            if (! $deletePermissionExists) {
                return $user->can('manage ' . substr($permission, 7));
            }
        }

        return false;
    }

    /**
     * @return array{model: class-string, label: string, permission: string}
     */
    private function authorizedModule(string $module): array
    {
        abort_unless(isset(self::MODULES[$module]), 404);

        $config = self::MODULES[$module];
        abort_unless(Auth::check() && self::canAccessModule(Auth::user(), $config), 403);

        return $config;
    }

    private function scopeToParent($query, $instance): void
    {
        if (Schema::hasColumn($instance->getTable(), 'parent_id')) {
            $query->where('parent_id', parentId());
        }
    }

    private function displayName($model): string
    {
        foreach (self::DISPLAY_FIELDS as $field) {
            try {
                $value = $model->getAttribute($field);
            } catch (\Throwable $e) {
                continue;
            }

            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        if ($model instanceof Client && $model->users) {
            $name = trim((string) $model->users->name);
            if ($name !== '') {
                return $name;
            }
        }

        if ($model instanceof Guard && $model->users) {
            $name = trim((string) $model->users->name);
            if ($name !== '') {
                return $name;
            }
        }

        return '#' . $model->getKey();
    }

    private function respond(Request $request, bool $success, string $message, int $errorCode = 422): JsonResponse|RedirectResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => $success ? 'success' : 'error',
                'message' => $message,
            ], $success ? 200 : $errorCode);
        }

        return $success
            ? redirect()->back()->with('success', $message)
            : redirect()->back()->with('error', $message);
    }
}
