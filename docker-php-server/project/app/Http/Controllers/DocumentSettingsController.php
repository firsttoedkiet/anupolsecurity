<?php

namespace App\Http\Controllers;

use App\Models\GuardInspectionReport;
use App\Models\GuardInspectionReportRow;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\ResignationForm;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DocumentSettingsController extends Controller
{
    private function keys(): array
    {
        return [
            'document_letterhead_logo_max_px',
            'document_letterhead_cert_max_px',
            'document_letterhead_name_th_font_rem',
            'document_letterhead_name_en_font_rem',
            'document_letterhead_address_font_px',
            'document_letterhead_logo_col_width_px',
            'document_letterhead_cert_col_width_px',
            'document_print_font_px',
        ];
    }

    public function index()
    {
        if (! Gate::allows('manage document settings')) {
            abort(403, __('Permission denied.'));
        }

        $settings = settings();
        $documentTemplates = documentTemplateCatalog();

        return view('document-settings.index', compact('settings', 'documentTemplates'));
    }

    public function store(Request $request)
    {
        if (! Gate::allows('manage document settings')) {
            abort(403, __('Permission denied.'));
        }

        $request->validate([
            'document_letterhead_logo_max_px' => 'required|integer|min:40|max:200',
            'document_letterhead_cert_max_px' => 'required|integer|min:24|max:120',
            'document_letterhead_name_th_font_rem' => 'required|numeric|min:0.8|max:2.5',
            'document_letterhead_name_en_font_rem' => 'required|numeric|min:0.8|max:2.5',
            'document_letterhead_address_font_px' => 'required|integer|min:9|max:18',
            'document_letterhead_logo_col_width_px' => 'required|integer|min:60|max:180',
            'document_letterhead_cert_col_width_px' => 'required|integer|min:60|max:180',
            'document_print_font_px' => 'required|integer|min:9|max:16',
        ]);

        $parentId = parentId();

        foreach ($this->keys() as $key) {
            DB::insert(
                'insert into settings (`value`, `name`, `parent_id`) values (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                [(string) $request->input($key), $key, $parentId]
            );
        }

        return redirect()
            ->route('document-settings.index')
            ->with('success', __('document_settings.saved'));
    }

    public function editLayout(string $key)
    {
        if (! Gate::allows('manage document settings')) {
            abort(403, __('Permission denied.'));
        }

        $template = documentTemplate($key);
        if ($template === null || empty($template['layout_enabled'])) {
            abort(404);
        }

        $layout = documentLayout($key);
        $blockMeta = $template['blocks'] ?? [];
        $settings = settings();
        $livePaperResignation = $key === 'resignation-form' && ! empty($template['print_applied']);
        $livePaperQuotation = $key === 'quotation' && ! empty($template['print_applied']);
        $previewForm = $livePaperResignation ? $this->sampleResignationForm() : null;
        $previewQuotation = $livePaperQuotation ? $this->sampleQuotation() : null;
        $modulePreview = $this->resolveModuleLivePreview($key);
        $livePaperModule = $modulePreview !== null;
        $livePaperPreview = ! $livePaperResignation && ! $livePaperQuotation && ! $livePaperModule;

        return view('document-settings.layout-editor', compact(
            'key',
            'template',
            'layout',
            'blockMeta',
            'settings',
            'livePaperPreview',
            'livePaperResignation',
            'livePaperQuotation',
            'livePaperModule',
            'modulePreview',
            'previewForm',
            'previewQuotation'
        ));
    }

    public function storeLayout(Request $request, string $key)
    {
        if (! Gate::allows('manage document settings')) {
            abort(403, __('Permission denied.'));
        }

        $template = documentTemplate($key);
        if ($template === null || empty($template['layout_enabled'])) {
            abort(404);
        }

        $request->validate([
            'layout_json' => 'required|string',
            'layout_enabled' => 'nullable|in:0,1',
        ]);

        $payload = json_decode($request->input('layout_json'), true);
        if (! is_array($payload) || ! isset($payload['blocks']) || ! is_array($payload['blocks'])) {
            return redirect()->back()->with('error', __('document_settings.layout_invalid'));
        }

        $allowed = array_keys($template['blocks'] ?? []);
        $cleanBlocks = [];
        foreach ($payload['blocks'] as $blockId => $pos) {
            if (! in_array($blockId, $allowed, true) || ! is_array($pos)) {
                continue;
            }
            $block = [
                'top_mm' => max(0, min(280, (float) ($pos['top_mm'] ?? 0))),
                'left_mm' => max(0, min(200, (float) ($pos['left_mm'] ?? 0))),
                'width_mm' => max(20, min(210, (float) ($pos['width_mm'] ?? 180))),
                'font_px' => max(8, min(24, (int) ($pos['font_px'] ?? 12))),
            ];
            if (isset($pos['height_mm']) && $pos['height_mm'] !== '' && $pos['height_mm'] !== null) {
                $block['height_mm'] = max(8, min(280, (float) $pos['height_mm']));
            }
            $cleanBlocks[$blockId] = $block;
        }

        $save = [
            'enabled' => $request->input('layout_enabled', '0') === '1',
            'blocks' => $cleanBlocks,
        ];

        DB::insert(
            'insert into settings (`value`, `name`, `parent_id`) values (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [json_encode($save, JSON_UNESCAPED_UNICODE), documentLayoutSettingName($key), parentId()]
        );

        return redirect()
            ->route('document-settings.layout.edit', ['key' => $key])
            ->with('success', __('document_settings.layout_saved'));
    }

    public function previewPrint(Request $request, string $key): View
    {
        if (! Gate::allows('manage document settings')) {
            abort(403, __('Permission denied.'));
        }

        $template = documentTemplate($key);
        if ($template === null || empty($template['layout_enabled'])) {
            abort(404);
        }

        $layout = documentLayout($key);
        $blockMeta = $template['blocks'] ?? [];
        $settings = settings();
        $previewMode = 'standard';
        $form = null;
        $quotation = null;
        $modulePreview = null;
        $templateKey = $key;

        if ($key === 'resignation-form' && ! empty($template['print_applied'])) {
            $previewMode = 'resignation-form';
            $form = $this->sampleResignationForm();
        } elseif ($key === 'quotation' && ! empty($template['print_applied'])) {
            $previewMode = 'quotation';
            $quotation = $this->sampleQuotation();
        } elseif (($modulePreview = $this->resolveModuleLivePreview($key)) !== null) {
            $previewMode = 'module';
        } else {
            $previewMode = 'standard';
            $templateKey = $key;
        }

        $autoPrint = $request->query('print') === '1';

        return view('document-settings.preview-paper', compact(
            'key',
            'template',
            'layout',
            'blockMeta',
            'settings',
            'previewMode',
            'form',
            'quotation',
            'modulePreview',
            'templateKey',
            'autoPrint'
        ));
    }

    /**
     * @return array{bodyView: string, stylesView: string|null, varName: string, model: mixed}|null
     */
    private function resolveModuleLivePreview(string $key): ?array
    {
        $bodyView = $key . '.partials.document-body';
        if (! view()->exists($bodyView)) {
            return null;
        }

        $sample = $this->sampleDocumentModelForLayout($key);
        if ($sample === null) {
            return null;
        }

        $stylesView = $key . '.partials.print-document-styles';
        if (! view()->exists($stylesView)) {
            $stylesView = null;
        }

        return [
            'bodyView' => $bodyView,
            'stylesView' => $stylesView,
            'varName' => $sample['var'],
            'model' => $sample['model'],
            'styleScope' => '#document-print ',
        ];
    }

    /**
     * @return array{var: string, model: mixed}|null
     */
    private function sampleDocumentModelForLayout(string $key): ?array
    {
        return match ($key) {
            'stock-requisition' => ['var' => 'req', 'model' => $this->sampleStockRequisition()],
            'guard-inspection-report' => ['var' => 'report', 'model' => $this->sampleGuardInspectionReport()],
            default => null,
        };
    }

    private function sampleGuardInspectionReport(): GuardInspectionReport
    {
        $existing = GuardInspectionReport::query()
            ->with('rows')
            ->where('parent_id', parentId())
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $report = new GuardInspectionReport([
            'inspection_date' => now()->startOfDay(),
            'area' => 'หน่วยงานตัวอย่าง',
            'operations_officer' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ (ตัวอย่าง)',
        ]);

        $report->setRelation('rows', new EloquentCollection([
            new GuardInspectionReportRow([
                'unit_name' => 'ด่าน 7',
                'time_in' => '08:00',
                'time_out' => '20:00',
                'guard_names' => 'นาย เอกราช มะละคำ',
                'check_hair' => 'ปกติ',
                'check_uniform' => 'ปกติ',
                'check_unit_equipment' => 'ปกติ',
                'check_duties' => 'ปกติ',
            ]),
            new GuardInspectionReportRow([
                'unit_name' => 'ด่าน 1',
                'time_in' => '08:00',
                'time_out' => '20:00',
                'guard_names' => 'นาย ตัวอย่าง รปภ.',
                'check_hair' => 'ปกติ',
                'check_uniform' => 'ปกติ',
                'check_unit_equipment' => 'ปกติ',
                'check_duties' => 'ปกติ',
            ]),
        ]));

        return $report;
    }

    private function sampleStockRequisition(): StockRequisition
    {
        $req = new StockRequisition([
            'requisition_no' => 'REQ-LAYOUT-PREVIEW',
            'requester_name' => 'ตัวอย่าง พนักงาน',
            'requester_position' => 'เจ้าหน้าที่รักษาความปลอดภัย',
            'requester_affiliation' => 'ฝ่ายปฏิบัติการ',
            'purpose' => 'operational',
            'requisition_date' => now()->startOfDay(),
        ]);
        $req->setRelation('warehouse', new Warehouse(['name' => 'คลังเครื่องแบบ (ตัวอย่าง)']));

        $items = new EloquentCollection([
            tap(new StockRequisitionItem([
                'quantity' => 2,
                'unit' => 'ชุด',
                'unit_price' => 850,
                'remark' => 'ตัวอย่าง',
            ]), function (StockRequisitionItem $row) {
                $row->setRelation('stockItem', new StockItem([
                    'equipment_code' => 'UN-001',
                    'name' => 'เครื่องแบบ รปภ.',
                    'size' => 'L',
                ]));
            }),
            tap(new StockRequisitionItem([
                'quantity' => 1,
                'unit' => 'คู่',
                'unit_price' => 450,
                'remark' => '-',
            ]), function (StockRequisitionItem $row) {
                $row->setRelation('stockItem', new StockItem([
                    'equipment_code' => 'EQ-002',
                    'name' => 'รองเท้าเซฟตี้',
                    'size' => '42',
                ]));
            }),
        ]);
        $req->setRelation('items', $items);

        return $req;
    }

    private function sampleQuotation(): Quotation
    {
        $quotation = new Quotation([
            'quotation_prefix_id' => 'Q-LAYOUT-PREVIEW',
            'quotation_date' => now()->startOfDay(),
            'customer_name' => 'บริษัท ตัวอย่าง จำกัด',
            'office_address' => '123 ถนนตัวอย่าง แขวงตัวอย่าง เขตตัวอย่าง กรุงเทพฯ 10110',
            'work_location' => 'สำนักงานใหญ่',
            'email' => 'customer@example.com',
            'tax_id' => '0123456789012',
            'contact_person' => 'คุณตัวอย่าง ลูกค้า',
            'location_type' => 'head_office',
            'branch_detail' => null,
            'vat_included' => true,
            'notes' => 'ตัวอย่างหมายเหตุ (พรีวิวการจัด layout)',
        ]);

        $items = new EloquentCollection([
            new QuotationItem([
                'working_day' => 'จันทร์ - ศุกร์',
                'working_hours' => '07:00 - 19:00',
                'position' => 'เจ้าหน้าที่รักษาความปลอดภัย',
                'day_shift_count' => 2,
                'night_shift_count' => 1,
                'total_count' => 3,
                'price_per_person' => 15000,
                'price_per_month' => 45000,
            ]),
            new QuotationItem([
                'working_day' => 'เสาร์ - อาทิตย์',
                'working_hours' => '19:00 - 07:00',
                'position' => 'หัวหน้าชุด',
                'day_shift_count' => 0,
                'night_shift_count' => 1,
                'total_count' => 1,
                'price_per_person' => 18000,
                'price_per_month' => 18000,
            ]),
        ]);

        $quotation->setRelation('items', $items);

        return $quotation;
    }

    private function sampleResignationForm(): ResignationForm
    {
        $today = now()->startOfDay();

        return new ResignationForm([
            'form_no' => 'LAYOUT-PREVIEW',
            'title_prefix' => ResignationForm::PREFIX_MR,
            'full_name' => 'ตัวอย่าง พนักงาน',
            'employee_code' => 'EMP-0001',
            'position' => 'เจ้าหน้าที่รักษาความปลอดภัย',
            'department' => 'ฝ่ายปฏิบัติการ',
            'phone' => '081-234-5678',
            'form_date' => $today,
            'resign_effective_date' => $today->copy()->addDays(30),
            'resignation_reason' => 'ตัวอย่างเหตุผลการลาออก (พรีวิว layout)',
            'hr_work_start_date' => $today->copy()->subYears(2),
            'hr_tenure_years' => 2,
            'hr_tenure_months' => 0,
            'hr_tenure_days' => 0,
        ]);
    }
}
