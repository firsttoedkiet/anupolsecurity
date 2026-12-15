@if (empty($layoutEditorMode))
    @include('partials.document-layout-styles', [
        'templateKey' => 'guard-inspection-report',
        'layoutOverride' => $layoutOverride ?? null,
        'forceLayoutPreview' => $forceLayoutPreview ?? false,
    ])
@endif

<div class="gir-paper doc-layout-root-guard_inspection_report">
    <div class="doc-layout-block" data-block="title">
        <h3 class="gir-title">{{ __('ใบรายงานการตรวจ') }}</h3>
        <div class="gir-meta">
            <span class="gir-meta-label">{{ __('เจ้าหน้าที่ฝ่ายปฏิบัติการ') }}</span>
            <span class="gir-meta-value">{{ $report->operationsOfficerName() }}</span>
            <span class="gir-meta-label">{{ __('หน่วยงาน') }}</span>
            <span class="gir-meta-value">{{ $report->areaDisplay() }}</span>
            <span class="gir-meta-label">{{ __('วันที่') }}</span>
            <span class="gir-meta-value">{{ $report->inspection_date?->format('d/m/Y') ?? '' }}</span>
        </div>
    </div>

    <div class="doc-layout-block" data-block="body">
        @include('guard-inspection-report.partials.report-table', ['report' => $report])
    </div>
</div>
