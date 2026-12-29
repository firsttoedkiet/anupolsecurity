@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบเบิก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock-requisition.index') }}">{{ __('ใบเบิก') }}</a></li>
        <li class="breadcrumb-item active">{{ $req->requisition_no }}</li>
    </ul>
@endsection

@section('content')
    @php
        $access = app(\App\Services\StockRequisitionAccess::class);
        $sigSvc = app(\App\Services\StockRequisitionSignatureImageService::class);
        $hasAllSigs = $sigSvc->hasAllSignatures($req);
        $safectClientUserId = null;
        $affTrim = trim((string) ($req->requester_affiliation ?? ''));
        if ($affTrim !== '') {
            $safectClientUserId = \App\Models\User::query()
                ->where('parent_id', parentId())
                ->where('type', 'client')
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($affTrim)])
                ->value('id');
        }
        $safectFromRequisitionParams = array_filter([
            'from_requisition' => encrypt($req->id),
            'client_id' => $safectClientUserId,
        ]);
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('แบบฟอร์มใบเบิกเครื่องแบบและอุปกรณ์รักษาความปลอดภัย') }} - {{ $req->requisition_no }}</h5>
                        </div>
                        <div class="col-auto">
                            @php
                                $reqStatusBadge = match($req->status) {
                                    'completed' => 'success',
                                    'approved' => 'primary',
                                    'pending_executive_approval' => 'info',
                                    'partially_disbursed', 'disbursed' => 'primary',
                                    'rejected' => 'danger',
                                    'draft' => 'secondary',
                                    default => 'warning',
                                };
                            @endphp
                            <span class="badge bg-{{ $reqStatusBadge }}">
                                {{ __(\App\Models\StockRequisition::$statuses[$req->status] ?? $req->status) }}
                            </span>
                            @if (in_array($req->status, ['submitted', 'pending'], true) && $req->stock_ready_notified_at)
                                <span class="badge bg-success ms-1">{{ __('ของเข้าแล้ว รอพิจารณา') }}</span>
                            @endif
                        </div>
                        <div class="col-auto">
                            @if ($access->canEdit(Auth::user(), $req))
                                <a href="{{ route('stock-requisition.edit', encrypt($req->id)) }}" class="btn btn-secondary btn-sm">{{ __('Edit') }}</a>
                            @endif
                            @if ($access->canSubmit(Auth::user(), $req))
                                {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['stock-requisition.submit', encrypt($req->id)], 'class' => 'd-inline']) !!}
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('ส่งใบเบิก') }}</button>
                                {!! \Collective\Html\FormFacade::close() !!}
                            @elseif ($req->status === 'submitted')
                                <a href="{{ route('stock-requisition.print', encrypt($req->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์') }}</a>
                            @elseif ($req->status === 'disbursed' && (Gate::check('manage stock requisition') || Auth::id() == $req->requester_id) && ($req->disbursed_by === null || (int) $req->disbursed_by !== (int) Auth::id()))
                                @if (!$req->received_attachment)
                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadReceivedModal">{{ __('แนบหลักฐานการรับสินค้า') }}</button>
                                @else
                                    {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['stock-requisition.receive', encrypt($req->id)], 'class' => 'd-inline']) !!}
                                    <button type="submit" class="btn btn-success btn-sm">{{ __('รับสินค้าแล้ว') }}</button>
                                    {!! \Collective\Html\FormFacade::close() !!}
                                @endif
                            @endif
                            @can('delete stock requisition')
                                @if ($req->canDelete())
                                    {!! \Collective\Html\FormFacade::open(['method' => 'DELETE', 'route' => ['stock-requisition.destroy', encrypt($req->id)], 'class' => 'd-inline js-void-form']) !!}
                                    <button type="submit" class="btn btn-danger btn-sm confirm_dialog">{{ __('Delete') }}</button>
                                    {!! \Collective\Html\FormFacade::close() !!}
                                @endif
                            @endcan
                            @if ($req->canPrintDeliveryNote())
                                <a href="{{ route('stock-requisition.print', encrypt($req->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์ใบเบิก') }}</a>
                                <a href="{{ route('stock-requisition.delivery-note', encrypt($req->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-truck-delivery"></i> {{ __('พิมพ์ใบส่งมอบ') }}</a>
                            @endif
                            <a href="{{ route('stock-requisition.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    {{-- Flow 01: 2-Tier Approval Stepper & Status Strip --}}
                    @php
                        $reqBillingType = $req->billing_type ?? (($req->is_payroll_deductible ?? ($req->purpose !== 'new_unit')) ? 'chargeable' : 'no_charge');
                        $reqPayrollStatus = $req->payroll_deduction_status ?? ($req->payroll_notified_at ? 'deducted' : 'none');
                        $reqNeedsExec = (bool) ($req->requires_executive_approval ?? false) || $req->status === 'pending_executive_approval' || !empty($req->executive_approved_at);
                        $reqStage = match ($req->status) {
                            'draft' => 0,
                            'pending', 'submitted' => 1,
                            'pending_executive_approval' => 2,
                            'approved' => 3,
                            'partially_disbursed', 'disbursed' => 4,
                            'completed' => 5,
                            'rejected' => -1,
                            default => 1,
                        };
                    @endphp
                    <div class="wh-stepper mb-3">
                        <div class="wh-step {{ $reqStage >= 1 ? 'is-done' : ($reqStage === 0 ? 'is-active' : 'is-alert') }}">
                            <span class="wh-step-dot">1</span>{{ __('ส่งคำขอ') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $reqStage >= 2 || ($reqStage >= 3 && !$reqNeedsExec) ? 'is-done' : ($reqStage === 1 ? 'is-active' : ($reqStage === -1 ? 'is-alert' : '')) }}">
                            <span class="wh-step-dot">2</span>{{ __('หัวหน้าคลังอนุมัติ') }}
                        </div>
                        @if ($reqNeedsExec)
                            <span class="wh-step-sep"></span>
                            <div class="wh-step {{ $reqStage >= 3 ? 'is-done' : ($reqStage === 2 ? 'is-active' : '') }}">
                                <span class="wh-step-dot">3</span>{{ __('ผู้บริหารอนุมัติ (เกินวงเงิน)') }}
                            </div>
                        @endif
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $reqStage >= 4 ? 'is-done' : ($reqStage === 3 ? 'is-active' : '') }}">
                            <span class="wh-step-dot">{{ $reqNeedsExec ? 4 : 3 }}</span>{{ __('จัดส่งสินค้า') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $reqStage >= 5 ? 'is-done' : ($reqStage === 4 ? 'is-active' : '') }}">
                            <span class="wh-step-dot">{{ $reqNeedsExec ? 5 : 4 }}</span>{{ __('ยืนยันรับสำเร็จ') }}
                        </div>
                    </div>

                    <div class="wh-summary-strip mb-3">
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ประเภทใบเบิก') }}</div>
                            <div class="wh-kv-value">
                                @if ($reqBillingType === 'no_charge')
                                    <span class="badge bg-secondary">{{ __(\App\Models\StockRequisition::$billingTypes['no_charge']) }}</span>
                                @else
                                    <span class="badge bg-info text-dark">{{ __(\App\Models\StockRequisition::$billingTypes['chargeable']) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('สถานะหักเงินเดือน') }}</div>
                            <div class="wh-kv-value">
                                @if ($reqPayrollStatus === 'deducted')
                                    <span class="badge bg-success">{{ __(\App\Models\StockRequisition::$payrollDeductionStatuses['deducted']) }}</span>
                                @elseif ($reqPayrollStatus === 'pending_deduction' && $req->isPayrollVerifiedByFinance())
                                    <span class="badge bg-info text-dark">{{ __('ยังไม่หักเงินเดือน (การเงินตรวจแล้ว)') }}</span>
                                @elseif ($reqPayrollStatus === 'pending_deduction')
                                    <span class="badge bg-warning text-dark">{{ __(\App\Models\StockRequisition::$payrollDeductionStatuses['pending_deduction']) }}</span>
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('สถานะใบเบิก') }}</div>
                            <div class="wh-kv-value">
                                <span class="badge bg-{{ $reqStatusBadge }}">
                                    {{ __(\App\Models\StockRequisition::$statuses[$req->status] ?? $req->status) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('ชื่อผู้เบิก') }}:</strong> {{ $req->requester_name ?? $req->requester?->name }}</div>
                        <div class="col-md-4"><strong>{{ __('ตำแหน่ง') }}:</strong> {{ $req->requester_position ?? '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('สังกัด') }}:</strong> {{ $req->requester_affiliation ?? '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>{{ __('วัตถุประสงค์') }}:</strong> {{ __(\App\Models\StockRequisition::$purposes[$req->purpose] ?? $req->purpose) }} @if($req->purpose==='other') ({{ $req->purpose_other }}) @endif</div>
                        <div class="col-md-6"><strong>{{ __('คลัง') }}:</strong> {{ $req->warehouse?->name ?? '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>{{ __('วันเบิก') }}:</strong> {{ btDate($req->requisition_date ?? $req->created_at, 'd/m/Y') }}</div>
                        <div class="col-md-6"><strong>{{ __('หักค่าชุดพนักงาน') }}:</strong>
                            @if ($req->is_payroll_deductible ?? ($req->purpose !== 'new_unit'))
                                <span class="badge bg-info">{{ __('หักเงินเดือน') }}</span>
                            @else
                                <span class="badge bg-secondary">{{ __('ไม่หักเงินเดือน (อุปกรณ์หน่วยงาน)') }}</span>
                            @endif
                        </div>
                    </div>

                    @if ($req->received_attachment)
                        <div class="alert alert-success mb-3">
                            <strong>{{ __('หลักฐานการรับสินค้า') }}:</strong>
                            <a href="{{ Storage::url('upload/stock-requisition/' . $req->received_attachment) }}" target="_blank" class="ms-2"><i class="ti ti-file"></i> {{ __('ดูไฟล์') }}</a>
                        </div>
                    @endif

                    @if ($req->status === 'submitted' && Gate::check('edit stock requisition'))
                    <div class="card border mb-3">
                        <div class="card-header py-2"><h6 class="mb-0">{{ __('ลายเซ็นในเอกสาร') }}</h6></div>
                        <div class="card-body">
                            <p class="text-muted small">{{ __('ลายเซ็น 3 ช่อง (ผู้เบิก, ผู้บันทึก, ผู้อนุมัติจ่าย) — ผู้มีสิทธิ์จ่ายสินค้าสามารถจ่ายสินค้าได้ทันทีแม้ยังไม่ครบทั้ง 3 ช่อง') }}</p>
                            {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['stock-requisition.signatures', encrypt($req->id)], 'id' => 'stock-requisition-sig-form']) }}
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small">{{ __('ผู้เบิก') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'requester', 'existingPath' => $req->requester_signature])
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">{{ __('ผู้บันทึก') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'recorder', 'existingPath' => $req->recorder_signature])
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small">{{ __('ผู้อนุมัติจ่าย') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'approver_disburse', 'existingPath' => $req->approver_disburse_signature])
                                </div>
                            </div>
                            <div class="mt-3">
                                {{ \Collective\Html\FormFacade::submit(__('บันทึกลายเซ็น'), ['class' => 'btn btn-primary btn-sm']) }}
                            </div>
                            {{ \Collective\Html\FormFacade::close() }}
                        </div>
                    </div>
                    @endif

                    <table class="table table-bordered mt-3">
                        <thead>
                            <tr>
                                <th>{{ __('ลำดับ') }}</th>
                                <th>{{ __('รหัสวัสดุ') }}</th>
                                <th>{{ __('รายการ') }}</th>
                                <th class="text-center">{{ __('จำนวน') }}</th>
                                <th>{{ __('หน่วย') }}</th>
                                <th class="text-end">{{ __('ราคาขาย') }}</th>
                                <th class="text-end">{{ __('รวมเงิน') }}</th>
                                <th class="text-center">{{ __('คิดเงินพนักงาน') }}</th>
                                <th>{{ __('หมายเหตุ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($req->items as $idx => $i)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $i->stockItem?->equipment_code }}</td>
                                    <td>{{ $i->stockItem?->name }} @if($i->stockItem?->size)({{ $i->stockItem->size }})@endif</td>
                                    <td class="text-center">{{ number_format($i->quantity) }}</td>
                                    <td>{{ $i->unit ?? __('ชิ้น') }}</td>
                                    <td class="text-end">{{ priceFormat($i->unit_price) }}</td>
                                    <td class="text-end">{{ priceFormat($i->total_amount) }}</td>
                                    <td class="text-center">
                                        @if ($req->isLineChargeable($i))
                                            <span class="badge bg-info text-dark">{{ __('คิดเงิน') }}</span>
                                        @else
                                            <span class="badge bg-secondary">{{ __('ไม่คิดเงิน') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $i->remark ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="6" class="text-end">{{ __('รวมทั้งสิ้น') }}</th>
                                <th class="text-end">{{ priceFormat($req->total_amount) }}</th>
                                <th class="text-center small text-muted">{{ __('ยอดหัก') }}: {{ priceFormat($req->chargeableAmount()) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>

                    @if ($req->relationLoaded('receipts') && $req->receipts->isNotEmpty())
                        <div class="card border mt-3 mb-3">
                            <div class="card-header py-2">
                                <h6 class="mb-0">{{ __('ประวัติรอบการรับและหักเงินเดือน') }}</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="text-center">{{ __('รอบที่') }}</th>
                                                <th>{{ __('วันที่ยืนยันรับ') }}</th>
                                                <th class="text-end">{{ __('จำนวนรับเพิ่ม') }}</th>
                                                <th class="text-end">{{ __('ยอดหักเงินเดือน') }}</th>
                                                <th>{{ __('งวดที่หัก (วันที่จับคู่งวด)') }}</th>
                                                <th>{{ __('ผู้ยืนยันรับ') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($req->receipts as $rc)
                                                <tr>
                                                    <td class="text-center wh-num">{{ $rc->round_no }}</td>
                                                    <td class="wh-num">{{ $rc->received_at ? btDate($rc->received_at, 'd/m/Y H:i') : '-' }}</td>
                                                    <td class="text-end wh-num">{{ number_format((int) $rc->items->sum('quantity')) }}</td>
                                                    <td class="text-end wh-num">{{ priceFormat($rc->amount) }}</td>
                                                    <td class="wh-num">{{ $rc->charge_date ? btDate($rc->charge_date, 'd/m/Y') : __('ไม่มียอดหัก') }}</td>
                                                    <td>{{ $rc->receiver?->name ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    @php
                        $discrepancyLabels = [
                            'short' => __('ได้รับสินค้าไม่ครบตามจำนวน'),
                            'shortage' => __('ได้รับสินค้าไม่ครบตามจำนวน'),
                            'wrong_item' => __('ได้รับสินค้าไม่ตรงรายการ/ไซส์'),
                            'both' => __('ได้รับไม่ครบและไม่ตรงรายการ'),
                        ];
                    @endphp
                    <div class="row mt-4 small">
                        <div class="col-md-6">
                            @if ($req->disbursed_at)
                                <p class="mb-1"><strong>{{ __('ผู้อนุมัติจ่าย') }}:</strong> {{ $req->disburser?->name }} ({{ btDate($req->disbursed_at, 'd/m/Y H:i') }})</p>
                            @endif
                            @if ($req->delivery_method)
                                <p class="mb-1"><strong>{{ __('ช่องทางจัดส่ง') }}:</strong> {{ __(\App\Models\StockRequisition::$deliveryMethods[$req->delivery_method] ?? $req->delivery_method) }}</p>
                            @endif
                            @if ($req->payroll_notified_at)
                                <p class="mb-1"><strong>{{ __('รอบหักเงินเดือน') }}:</strong> {{ $req->payroll_period }} — <span class="text-success fw-semibold wh-num">{{ __('กำไรสุทธิ') }} {{ number_format((float) $req->total_profit_amount, 2) }} {{ __('บาท') }}</span></p>
                            @endif
                        </div>
                        <div class="col-md-6">
                            @if ($req->received_at)
                                <p class="mb-1"><strong>{{ __('ผู้รับวัสดุ') }}:</strong> {{ $req->receiver?->name }} ({{ btDate($req->received_at, 'd/m/Y H:i') }})</p>
                            @endif
                            @if (in_array($req->discrepancy_status, ['open', 'reported'], true))
                                <div class="alert alert-warning py-2 px-3 mb-2">
                                    <strong>{{ $discrepancyLabels[$req->discrepancy_type] ?? __('แจ้งรับสินค้าไม่ครบ/ไม่ถูกต้อง') }}:</strong> {{ $req->discrepancy_notes }}
                                    <ul class="mb-0 mt-1 ps-3">
                                        @foreach ($req->items->where('shortage_qty', '>', 0) as $shortItem)
                                            <li>{{ $shortItem->stockItem?->name }}: {{ __('ได้รับ') }} {{ (int) $shortItem->received_qty }} {{ __('ขาด') }} {{ (int) $shortItem->shortage_qty }} {{ $shortItem->unit ?: __('ชิ้น') }}</li>
                                        @endforeach
                                    </ul>
                                    @if (!empty($req->discrepancy_received_items['summary']))
                                        <div class="mt-1">{{ __('ของที่ได้รับจริง') }}: {{ $req->discrepancy_received_items['summary'] }}</div>
                                    @endif
                                    <div class="mt-1 fw-semibold">
                                        {{ $req->needsDiscrepancyCheck() ? __('รอคลังตรวจและยืนยันรายการ') : __('คลังตรวจแล้ว') . ': ' . $req->discrepancy_check_note }}
                                    </div>
                                </div>
                            @endif
                            @if ($req->head_approval_note)
                                <p class="mb-1"><strong>{{ __('เหตุผลการอนุมัติ (หัวหน้าคลัง)') }}:</strong> {{ $req->head_approval_note }}</p>
                            @endif
                            @if ($req->executive_approval_note)
                                <p class="mb-1"><strong>{{ __('เหตุผลการอนุมัติ (ผู้บริหาร)') }}:</strong> {{ $req->executive_approval_note }}</p>
                            @endif
                            @if ($req->status === 'rejected' && $req->rejection_reason)
                                <div class="alert alert-danger py-2 px-3 mb-0">
                                    <strong>{{ __('เหตุผลการไม่อนุมัติ') }}:</strong> {{ $req->rejection_reason }}
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Wave 4 & 6 E2E Action Dock (Strict Draw.io Swimlane RBAC + SoD) --}}
                    @php
                        $currentUser = Auth::user();
                        $isReqMaker = ((int) $req->created_by === (int) Auth::id()) || ((int) $req->requester_id === (int) Auth::id());
                        $isRequester = (int) $req->requester_id === (int) Auth::id();
                        $isDisburser = $req->disbursed_by !== null && (int) $req->disbursed_by === (int) Auth::id();
                        $canApproveReq = $currentUser->can('approve stock requisition') && !$isReqMaker;
                        $canExecutiveApproveReq = $currentUser->can('executive approve stock requisition') && !$isReqMaker
                            && (int) $req->head_approved_by !== (int) Auth::id();
                        $canDisburseReq = $currentUser->can('disburse stock requisition') || $currentUser->can('manage stock');
                        $canIssueReq = in_array($req->status, ['approved', 'partially_disbursed'], true) && $canDisburseReq && !$isReqMaker;
                        $canCheckDiscrepancy = $req->needsDiscrepancyCheck() && $canDisburseReq
                            && !in_array((int) Auth::id(), [(int) $req->requester_id, (int) $req->discrepancy_reported_by], true);
                        $canFinancePayroll = ($currentUser->can('verify 3way match') || $currentUser->can('manage expense') || $currentUser->can('manage purchase tax report'))
                            && $reqBillingType !== 'no_charge';
                        $canActOnReceiptWeb = ($isRequester || $currentUser->can('manage stock requisition')) && !$isDisburser;
                        $canConfirmReceiptWeb = $req->awaitsReceiptConfirmation() && $canActOnReceiptWeb;
                        $canReportDiscrepancyWeb = $canConfirmReceiptWeb;
                        $canRejectReqWeb = (in_array($req->status, ['draft', 'pending', 'submitted'], true) && $canApproveReq)
                            || ($req->status === 'pending_executive_approval' && $canExecutiveApproveReq);
                        $hasPrimaryActions = (in_array($req->status, ['pending', 'submitted'], true) && $canApproveReq)
                            || ($req->status === 'pending_executive_approval' && $canExecutiveApproveReq)
                            || $canIssueReq
                            || $canConfirmReceiptWeb
                            || (in_array($req->discrepancy_status, ['reported', 'open'], true) && $canDisburseReq);
                        $hasSecondaryActions = $canRejectReqWeb
                            || (in_array($req->status, ['draft', 'pending', 'submitted', 'approved', 'partially_disbursed'], true) && ($canDisburseReq || $currentUser->can('create purchase request')))
                            || $canReportDiscrepancyWeb;
                    @endphp
                    @if (!empty($stockShortages))
                        <div class="alert alert-warning mb-3">
                            <strong>{{ __('ของในคลังไม่พอ') }}:</strong> {{ implode(', ', $stockShortages) }}<br>
                            {{ $req->allow_partial_issue ? __('ใบนี้จ่ายบางส่วนได้ อนุมัติแล้วจ่ายเท่าที่มีก่อน') : __('ขอซื้อของที่ขาดก่อน แล้วอนุมัติเมื่อของเข้าคลัง') }}
                        </div>
                    @endif
                    @if ($hasPrimaryActions || $hasSecondaryActions)
                    <div class="wh-action-dock">
                        <div class="wh-action-dock-group">
                            @if (in_array($req->status, ['pending', 'submitted'], true) && $canApproveReq)
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#approveReqModal">
                                    <i class="ti ti-check me-1"></i>{{ __('หัวหน้าคลังอนุมัติ') }}
                                </button>
                            @endif
                            @if ($req->status === 'pending_executive_approval' && $canExecutiveApproveReq)
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#approveReqModal">
                                    <i class="ti ti-shield-check me-1"></i>{{ __('ผู้บริหารอนุมัติ') }}
                                </button>
                            @endif
                            @if ($canIssueReq)
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#partialDisburseModal">{{ __('บันทึกจ่ายสินค้าและวิธีจัดส่ง') }}</button>
                            @endif
                            @if ($canConfirmReceiptWeb)
                                <form method="POST" action="{{ route('stock-requisition.confirm-receipt', $req->id) }}" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันว่าได้รับสินค้าครบถ้วนถูกต้องแล้ว?') }}');">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="ti ti-circle-check me-1"></i>{{ __('ยืนยันได้รับสินค้าครบถ้วน') }}
                                    </button>
                                </form>
                            @endif
                            @if ($canCheckDiscrepancy)
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#checkDiscrepancyModal">{{ __('ตรวจและยืนยันรายการที่ผิด') }}</button>
                            @elseif ($req->hasOpenDiscrepancy() && !$req->needsDiscrepancyCheck() && $canDisburseReq)
                                <form method="POST" action="{{ route('stock-requisition.resolve-discrepancy', $req->id) }}" class="d-inline-flex align-items-center gap-1 flex-wrap">
                                    @csrf
                                    <select name="resolution_action" class="form-select form-select-sm w-auto" required aria-label="{{ __('แนวทางการแก้ไขปัญหา') }}">
                                        <option value="">{{ __('เลือกวิธีแก้') }}</option>
                                        <option value="reissue">{{ __('มีของที่ถูกต้อง: เตรียมและส่งใหม่') }}</option>
                                        <option value="shortage_pr">{{ __('ไม่มีของ: ส่งให้จัดซื้อ') }}</option>
                                        <option value="resolved">{{ __('ปิดเรื่องโดยไม่ส่งของเพิ่ม') }}</option>
                                    </select>
                                    <button type="submit" class="btn btn-success btn-sm">{{ __('บันทึกวิธีแก้') }}</button>
                                    <span class="small text-muted">{{ __('ในคลังมี') }}: {{ $req->items->where('shortage_qty', '>', 0)->map(fn ($i) => ($i->stockItem?->name ?? '-') . ' ' . (int) $i->stockItem?->quantity)->implode(', ') ?: '-' }}</span>
                                </form>
                            @endif
                        </div>
                        <div class="wh-action-dock-group">
                            @if (in_array($req->status, ['draft', 'pending', 'submitted', 'approved', 'partially_disbursed'], true) && ($currentUser->can('manage stock') || $currentUser->can('create purchase request')))
                                <form method="POST" action="{{ route('stock-requisition.shortage-pr', $req->id) }}" class="d-inline" onsubmit="return confirm('{{ __('สร้างใบขอซื้อเฉพาะรายการที่สต็อกไม่พอจากใบเบิกนี้?') }}');">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning btn-sm">{{ __('ขอซื้อของที่ขาดเพิ่ม') }}</button>
                                </form>
                            @endif
                            @if ($canRejectReqWeb)
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectReqModal">{{ __('ไม่อนุมัติ / ส่งกลับแก้ไข') }}</button>
                            @endif
                            @if ($canReportDiscrepancyWeb)
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#reportDiscrepancyModal">{{ __('แจ้งรับของไม่ครบ/ผิดรายการ') }}</button>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @php
        $approveTier = in_array($req->status, ['pending', 'submitted'], true) && $canApproveReq
            ? 'head'
            : ($req->status === 'pending_executive_approval' && $canExecutiveApproveReq ? 'executive' : null);
    @endphp
    @if ($approveTier)
    <div class="modal fade wh-modal-safe" id="approveReqModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('stock-requisition.' . $approveTier . '-approve', $req->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $approveTier === 'head' ? __('หัวหน้าคลังอนุมัติ') : __('ผู้บริหารอนุมัติ') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">{{ __('ลายเซ็นผู้อนุมัติ') }}</label>
                        @include('partials.signature-pad-inline', ['roleKey' => $approveTier])
                        @if ($approveTier === 'head' && $req->items->isNotEmpty())
                            <div class="mt-3">
                                <label class="form-label mb-1">{{ __('กำหนดการคิดเงินรายรายการ') }}</label>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead>
                                            <tr>
                                                <th>{{ __('รายการ') }}</th>
                                                <th class="text-end">{{ __('จำนวน') }}</th>
                                                <th class="text-center">{{ __('คิดเงินพนักงาน') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($req->items as $approveLine)
                                                <tr>
                                                    <td>{{ $approveLine->stockItem?->name ?? '-' }}</td>
                                                    <td class="text-end wh-num">{{ $approveLine->quantity }}</td>
                                                    <td class="text-center">
                                                        <input type="hidden" name="item_chargeable[{{ $approveLine->id }}]" value="0">
                                                        <input type="checkbox" class="form-check-input" name="item_chargeable[{{ $approveLine->id }}]" value="1" @checked($req->isLineChargeable($approveLine))>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                        <label class="form-label mt-3" for="approval_note">{{ __('เหตุผลการอนุมัติ') }} @if ($approveTier === 'head')<span class="text-danger">*</span>@endif</label>
                        <textarea class="form-control" id="approval_note" name="approval_note" rows="3" maxlength="2000" @if ($approveTier === 'head') required @endif></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('อนุมัติ') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @if ($canRejectReqWeb)
    <div class="modal fade wh-modal-safe" id="rejectReqModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('stock-requisition.reject', $req->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('ไม่อนุมัติและส่งกลับให้ผู้ขอแก้ไข') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">{{ __('เหตุผลการไม่อนุมัติ') }}</label>
                        <textarea name="rejection_reason" rows="3" class="form-control" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-danger">{{ __('ยืนยันไม่อนุมัติ') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @if ($canIssueReq)
    <div class="modal fade" id="partialDisburseModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('stock-requisition.disburse-partial', $req->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('จ่ายสินค้าและระบุช่องทางจัดส่ง') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="delivery_method" class="form-label">{{ __('ช่องทางจัดส่ง') }} <span class="text-danger">*</span></label>
                            <select name="delivery_method" id="delivery_method" class="form-select" required>
                                <option value="">{{ __('Select') }}</option>
                                @foreach (\App\Models\StockRequisition::$deliveryMethods as $dmKey => $dmLabel)
                                    <option value="{{ $dmKey }}" {{ $req->delivery_method === $dmKey ? 'selected' : '' }}>{{ $dmLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <table class="table table-sm table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('รายการ') }}</th>
                                    <th class="text-end">{{ __('ขอเบิก') }}</th>
                                    <th class="text-end">{{ __('จ่ายแล้ว') }}</th>
                                    <th class="text-end" style="width:140px;">{{ __('จ่ายรอบนี้') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($req->items as $it)
                                    @php $rem = max(0, (int) $it->quantity - (int) ($it->disbursed_qty ?? 0)); @endphp
                                    <tr>
                                        <td>{{ $it->stockItem?->name ?? '-' }}</td>
                                        <td class="text-end">{{ $it->quantity }}</td>
                                        <td class="text-end">{{ (int) ($it->disbursed_qty ?? 0) }}</td>
                                        <td>
                                            <input type="number" name="items[{{ $it->id }}]" class="form-control form-control-sm text-end" min="0" max="{{ $rem }}" value="{{ $rem }}">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('ยืนยันจ่ายสินค้า') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @if ($canCheckDiscrepancy)
    <div class="modal fade" id="checkDiscrepancyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('stock-requisition.check-discrepancy', $req->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('ตรวจและยืนยันรายการที่ผิด') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="check_discrepancy_type">{{ __('ปัญหาที่ตรวจพบ') }} <span class="text-danger">*</span></label>
                            <select name="discrepancy_type" id="check_discrepancy_type" class="form-select" required>
                                <option value="short" @selected(in_array($req->discrepancy_type, ['short', 'shortage'], true))>{{ __('จำนวนไม่ครบตามใบเบิก') }}</option>
                                <option value="wrong_item" @selected($req->discrepancy_type === 'wrong_item')>{{ __('รายการหรือรุ่นไม่ตรงใบเบิก') }}</option>
                                <option value="both" @selected($req->discrepancy_type === 'both')>{{ __('ทั้งไม่ครบและไม่ตรงรายการ') }}</option>
                            </select>
                        </div>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('รายการ') }}</th>
                                        <th class="text-end">{{ __('จำนวนที่จ่าย') }}</th>
                                        <th class="text-end">{{ __('ผู้เบิกแจ้งว่าได้รับ') }}</th>
                                        <th class="text-end" style="width:160px;">{{ __('คลังยืนยันว่าได้รับถูกต้อง') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($req->items as $item)
                                        @php
                                            $issuedQty = $req->issuedQtyFor($item);
                                            $reportedQty = max(0, $issuedQty - (int) $item->shortage_qty);
                                        @endphp
                                        @continue($issuedQty === 0)
                                        <tr>
                                            <td>{{ $item->stockItem?->name ?? ('#' . $item->stock_item_id) }}</td>
                                            <td class="text-end">{{ $issuedQty }}</td>
                                            <td class="text-end">{{ $reportedQty }}</td>
                                            <td><input type="number" name="received_qty[{{ $item->id }}]" class="form-control form-control-sm text-end" min="0" max="{{ $issuedQty }}" value="{{ $reportedQty }}" aria-label="{{ __('คลังยืนยันว่าได้รับถูกต้อง') }}" required></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <label class="form-label" for="discrepancy_check_note">{{ __('ผลที่คลังตรวจพบ') }} <span class="text-danger">*</span></label>
                        <textarea name="discrepancy_check_note" id="discrepancy_check_note" rows="3" class="form-control" maxlength="2000" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('ยืนยันผลและแจ้งผู้เบิก') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @if ($canReportDiscrepancyWeb)
    <div class="modal fade" id="reportDiscrepancyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('stock-requisition.report-discrepancy', $req->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('แจ้งรับสินค้าไม่ครบหรือไม่ตรงรายการ') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('ประเภทปัญหา') }}</label>
                            <select name="discrepancy_type" class="form-select" required>
                                <option value="short">{{ __('ได้รับสินค้าไม่ครบตามจำนวน') }}</option>
                                <option value="wrong_item">{{ __('ได้รับสินค้าไม่ตรงรายการ/ไซส์') }}</option>
                                <option value="both">{{ __('ทั้งไม่ครบและไม่ตรงรายการ') }}</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('จำนวนที่ได้รับถูกต้องแยกตามรายการ') }} <span class="text-danger">*</span></label>
                            <p class="text-muted small mb-2">{{ __('ของที่ผิดรุ่นหรือผิดไซส์ไม่นับว่าได้รับถูกต้อง ถ้าผิดทั้งหมดให้กรอก 0') }}</p>
                            <div class="alert alert-warning py-2 small mb-2">
                                <i class="ti ti-alert-triangle me-1"></i>{{ __('จำนวนที่ยืนยันว่าได้รับจะหักเงินเดือนทันที (เฉพาะรายการที่คิดเงิน)') }}
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead>
                                        <tr>
                                            <th>{{ __('รายการ') }}</th>
                                            <th class="text-end" style="width:110px;">{{ __('จำนวนที่จ่าย') }}</th>
                                            <th class="text-end" style="width:150px;">{{ __('จำนวนที่ได้รับถูกต้อง') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($req->items as $item)
                                            @php $disbursedQty = (int) ($item->disbursed_qty ?: $item->quantity); @endphp
                                            <tr>
                                                <td>{{ $item->stockItem?->name ?? ('#' . $item->stock_item_id) }}@if($item->stockItem?->size) ({{ $item->stockItem->size }})@endif</td>
                                                <td class="text-end">{{ number_format($disbursedQty) }}</td>
                                                <td>
                                                    <input type="number"
                                                        name="items[{{ $item->id }}][received_qty]"
                                                        class="form-control form-control-sm text-end"
                                                        min="0"
                                                        max="{{ $disbursedQty }}"
                                                        required>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('รายละเอียดรายการที่ขาด/ผิด') }}</label>
                            <textarea name="discrepancy_notes" rows="3" class="form-control" required></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">{{ __('รายการที่ได้รับจริง (กรณีได้รับผิดรายการ/ผิดไซส์)') }}</label>
                            <textarea name="discrepancy_received_items" rows="2" class="form-control" placeholder="{{ __('ระบุชื่อสินค้า ไซส์ และจำนวนที่ได้รับจริง (ถ้ามี)') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-danger">{{ __('บันทึกแจ้งคลัง') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @if ($req->status === 'disbursed' && !$req->received_attachment && (Gate::check('disburse stock requisition') || Auth::id() == $req->requester_id))
    <div class="modal fade" id="uploadReceivedModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['stock-requisition.upload-received', encrypt($req->id)], 'enctype' => 'multipart/form-data']) }}
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบหลักฐานการรับสินค้า') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">{{ __('ถ่ายรูปหรือสแกนเอกสารสินค้าที่รับแล้ว แล้วอัปโหลด (PDF, JPG, PNG สูงสุด 5MB)') }}</p>
                    {{ \Collective\Html\FormFacade::file('received_attachment', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => true]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('อัปโหลด') }}</button>
                </div>
                {{ \Collective\Html\FormFacade::close() }}
            </div>
        </div>
    </div>
    @endif
@endsection
