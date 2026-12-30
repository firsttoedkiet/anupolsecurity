@php
    $wfLogs = app(\App\Services\Marketing\MarketingWorkflowLogService::class)->history($subjectType, (int) $subjectId);
    $actionLabels = [
        'save_survey_draft' => __('ฝ่ายการตลาดบันทึกแบบร่างคำขอสำรวจ'),
        'submit_survey_request' => __('ฝ่ายการตลาดส่งคำขอสำรวจให้ฝ่ายปฏิบัติการ'),
        'assign_patrol' => __('ฝ่ายปฏิบัติการมอบหมายสายตรวจ'),
        'patrol_accept' => __('สายตรวจรับงานและเริ่มลงพื้นที่'),
        'patrol_accept_mobile' => __('สายตรวจรับงานและเริ่มลงพื้นที่ (ผ่านมือถือ)'),
        'patrol_save_draft' => __('สายตรวจบันทึกผลสำรวจแบบร่าง'),
        'patrol_save_draft_mobile' => __('สายตรวจบันทึกผลสำรวจแบบร่าง (ผ่านมือถือ)'),
        'patrol_submit' => __('สายตรวจส่งผลสำรวจ'),
        'patrol_submit_mobile' => __('สายตรวจส่งผลสำรวจ (ผ่านมือถือ)'),
        'op_approve' => __('ฝ่ายปฏิบัติการตรวจผ่านและส่งผลให้การตลาด'),
        'op_return' => __('ฝ่ายปฏิบัติการส่งกลับสายตรวจแก้ไข'),
        'create_quotation' => __('ฝ่ายการตลาดสร้างใบเสนอราคา'),
        'submit_mk_manager' => __('ส่งหัวหน้าฝ่ายการตลาดตรวจสอบ'),
        'mk_manager_approve' => __('หัวหน้าฝ่ายการตลาดตรวจผ่าน ส่งต่อผู้บริหาร'),
        'mk_manager_approve_within_threshold' => __('หัวหน้าฝ่ายการตลาดอนุมัติ (อยู่ในวงเงิน)'),
        'mk_manager_reject' => __('หัวหน้าฝ่ายการตลาดส่งกลับแก้ไข'),
        'submit_executive' => __('ส่งผู้บริหารพิจารณาอนุมัติ'),
        'executive_approve' => __('ผู้บริหารอนุมัติเอกสาร'),
        'executive_reject' => __('ผู้บริหารส่งกลับแก้ไข'),
        'customer_accept' => __('ลูกค้ายอมรับข้อเสนอ'),
        'customer_reject' => __('ลูกค้าไม่ยอมรับข้อเสนอ'),
        'customer_rejected_revise' => __('ฝ่ายการตลาดเปิดฉบับแก้ไขใบเสนอราคา'),
        'resurvey_attached' => __('เปลี่ยนไปใช้ผลสำรวจหน้างานใหม่'),
        'create_from_quotation' => __('สร้างสัญญาจากใบเสนอราคา'),
        'send_to_client' => __('ส่งสัญญาให้ลูกค้าลงนาม'),
        'client_signed' => __('ลูกค้าลงนามสัญญาเรียบร้อย'),
        'client_revision_requested' => __('ลูกค้าขอแก้ไขสัญญา'),
        'update_remarks' => __('แก้ไขหมายเหตุใบเสนอราคา'),
        'remarks_material_change_reapproval' => __('แก้ไขหมายเหตุที่กระทบเงื่อนไข ส่งอนุมัติใหม่'),
        'executive_discount_applied' => __('ผู้บริหารปรับส่วนลดใบเสนอราคา'),
        'handoff_op_manpower' => __('ฝ่ายการตลาดส่งเรื่องขอกำลังพลให้ฝ่ายปฏิบัติการ'),
        'handoff_all_dispatched' => __('ฝ่ายการตลาดส่งเอกสารให้ทุกฝ่ายครบแล้ว'),
        'handoff_billing' => __('ส่งข้อมูลสัญญาให้ฝ่ายการเงินทำใบวางบิล'),
        'handoff_pr' => __('ฝ่ายปฏิบัติการส่งใบขอกำลังพลให้ฝ่ายบุคคล'),
        'manpower_internal_ready' => __('ฝ่ายปฏิบัติการยืนยันใช้กำลังพลสำรองที่มีอยู่แล้ว (ไม่ต้องขอรับเพิ่ม)'),
        'handoff_equipment_draft' => __('ฝ่ายการตลาดส่งร่างใบเบิกอุปกรณ์ให้ฝ่ายปฏิบัติการ'),
        'handoff_equipment' => __('ฝ่ายปฏิบัติการส่งใบเบิกอุปกรณ์ให้แผนกการคลัง'),
    ];
    $dotTone = static function (string $action): string {
        return match (true) {
            str_contains($action, 'reject'), str_contains($action, 'return'), str_contains($action, 'revision') => 'is-danger',
            str_contains($action, 'approve'), str_contains($action, 'accept'), str_contains($action, 'signed'), str_contains($action, 'handoff'), str_contains($action, 'ready') => 'is-success',
            str_contains($action, 'submit'), str_contains($action, 'send'), str_contains($action, 'assign') => 'is-info',
            default => '',
        };
    };
@endphp
<div class="card mkt-card mt-3 d-print-none">
    <div class="card-header py-2 d-flex justify-content-between align-items-center bg-light">
        <h6 class="mb-0"><i class="ti ti-history me-1 text-primary"></i> {{ __('ประวัติการดำเนินงาน') }}</h6>
        <span class="mkt-pill mkt-pill-muted">{{ $wfLogs->count() }} {{ __('รายการ') }}</span>
    </div>
    <div class="card-body py-3">
        @if ($wfLogs->isEmpty())
            <div class="text-muted small text-center py-2">{{ __('ยังไม่มีประวัติการเปลี่ยนสถานะในระบบ') }}</div>
        @else
            <ul class="mkt-timeline">
                @foreach ($wfLogs as $log)
                    <li class="mkt-timeline-item">
                        <span class="mkt-timeline-dot {{ $dotTone((string) $log->action) }}"></span>
                        <div class="d-flex justify-content-between align-items-baseline gap-2">
                            <strong class="small text-dark">{{ $actionLabels[$log->action] ?? __('ดำเนินการในระบบ') }}</strong>
                            <small class="text-muted text-nowrap" style="font-size:0.75rem;">{{ btDate($log->created_at, 'd/m/Y H:i') }}</small>
                        </div>
                        @if ($log->actor_name)
                            <div class="small text-muted" style="font-size:0.78rem;">
                                {{ $log->actor_name }}{{ $log->actor_role ? ' · ' . __($log->actor_role) : '' }}
                            </div>
                        @endif
                        @if ($log->note)
                            <div class="small text-dark bg-light border rounded px-2 py-1 mt-1" style="font-size:0.8rem;">{{ $log->note }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
