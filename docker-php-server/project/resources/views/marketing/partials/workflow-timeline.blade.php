@php
    $wfLogs = app(\App\Services\Marketing\MarketingWorkflowLogService::class)->history($subjectType, (int) $subjectId);
    $actionLabels = [
        'assign_patrol' => __('OP มอบหมายสายตรวจ'),
        'patrol_accept' => __('สายตรวจรับงาน/เริ่มสำรวจ'),
        'patrol_accept_mobile' => __('สายตรวจรับงาน/เริ่มสำรวจ (Mobile)'),
        'patrol_submit' => __('สายตรวจส่งผลสำรวจ'),
        'patrol_submit_mobile' => __('สายตรวจส่งผลสำรวจ (Mobile)'),
        'op_approve' => __('OP ตรวจครบถ้วน ส่งผลให้การตลาด'),
        'op_return' => __('OP ส่งกลับสายตรวจแก้ไข'),
        'submit_mk_manager' => __('ส่งหัวหน้าฝ่ายการตลาดตรวจสอบ'),
        'mk_manager_approve' => __('หัวหน้าฝ่ายการตลาดตรวจผ่าน ส่งต่อผู้บริหาร'),
        'mk_manager_reject' => __('หัวหน้าฝ่ายการตลาดส่งกลับแก้ไข'),
        'submit_executive' => __('ส่งผู้บริหารพิจารณาอนุมัติ'),
        'executive_approve' => __('ผู้บริหารอนุมัติเอกสาร'),
        'executive_reject' => __('ผู้บริหารส่งกลับแก้ไข'),
        'customer_accept' => __('ลูกค้ายอมรับข้อเสนอ'),
        'customer_reject' => __('ลูกค้าไม่ยอมรับข้อเสนอ (แจ้งผู้บริหาร)'),
        'create_from_quotation' => __('สร้างสัญญาจากใบเสนอราคา'),
        'send_to_client' => __('ส่งสัญญาให้ลูกค้าลงนาม'),
        'client_signed' => __('ยืนยันลูกค้าลงนามสัญญาแล้ว'),
        'client_revision_requested' => __('ลูกค้าขอแก้ไขสัญญา'),
        'handoff_billing' => __('ส่งข้อมูลสัญญาให้ฝ่ายการเงินทำใบวางบิล'),
        'handoff_pr' => __('OP ส่งใบขอกำลังพลให้ฝ่ายบุคคล (HR)'),
        'handoff_equipment' => __('OP ส่งใบเบิกอุปกรณ์ให้แผนกการคลัง'),
    ];
@endphp
<div class="card border mt-3 d-print-none">
    <div class="card-header py-2 d-flex justify-content-between align-items-center bg-light">
        <h6 class="mb-0"><i class="ti ti-history me-1"></i> {{ __('ประวัติการดำเนินงาน (Workflow Timeline)') }}</h6>
        <span class="badge bg-secondary">{{ $wfLogs->count() }} {{ __('รายการ') }}</span>
    </div>
    <div class="card-body py-2">
        @if ($wfLogs->isEmpty())
            <div class="text-muted small py-2">{{ __('ยังไม่มีประวัติการเปลี่ยนสถานะในระบบ') }}</div>
        @else
            <ul class="list-group list-group-flush">
                @foreach ($wfLogs as $log)
                    <li class="list-group-item px-0 py-2">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <strong class="small text-dark">{{ $actionLabels[$log->action] ?? $log->action }}</strong>
                                @if ($log->actor_name)
                                    <span class="badge bg-light text-dark border ms-1">{{ $log->actor_name }}{{ $log->actor_role ? ' (' . $log->actor_role . ')' : '' }}</span>
                                @endif
                                @if ($log->note)
                                    <div class="small text-muted mt-1">{{ $log->note }}</div>
                                @endif
                            </div>
                            <small class="text-muted text-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</small>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
