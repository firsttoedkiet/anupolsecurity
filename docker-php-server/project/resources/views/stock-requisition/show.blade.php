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
                            <span class="badge bg-{{ $req->status === 'completed' ? 'success' : ($req->status === 'draft' ? 'secondary' : 'primary') }}">
                                {{ \App\Models\StockRequisition::$statuses[$req->status] ?? $req->status }}
                            </span>
                        </div>
                        <div class="col-auto">
                            @if ($req->canEdit() && Gate::check('edit stock requisition'))
                                <a href="{{ route('stock-requisition.edit', encrypt($req->id)) }}" class="btn btn-secondary btn-sm">{{ __('Edit') }}</a>
                            @endif
                            @if ($req->status === 'draft' && Gate::check('edit stock requisition'))
                                {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['stock-requisition.submit', encrypt($req->id)], 'class' => 'd-inline']) !!}
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('ส่งใบเบิก') }}</button>
                                {!! \Collective\Html\FormFacade::close() !!}
                            @elseif ($req->status === 'submitted')
                                <a href="{{ route('stock-requisition.print', encrypt($req->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์') }}</a>
                                @if (Gate::check('disburse stock requisition'))
                                    {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['stock-requisition.disburse', encrypt($req->id)], 'class' => 'd-inline']) !!}
                                    <button type="submit" class="btn btn-success btn-sm">{{ __('จ่ายสินค้า') }}</button>
                                    {!! \Collective\Html\FormFacade::close() !!}
                                @endif
                            @elseif ($req->status === 'approved' && Gate::check('disburse stock requisition'))
                                {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['stock-requisition.disburse', encrypt($req->id)], 'class' => 'd-inline']) !!}
                                <button type="submit" class="btn btn-success btn-sm">{{ __('จ่ายสินค้า') }}</button>
                                {!! \Collective\Html\FormFacade::close() !!}
                            @elseif ($req->status === 'disbursed' && (Gate::check('disburse stock requisition') || Auth::id() == $req->requester_id))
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
                                    {!! \Collective\Html\FormFacade::open(['method' => 'DELETE', 'route' => ['stock-requisition.destroy', encrypt($req->id)], 'class' => 'd-inline']) !!}
                                    <button type="submit" class="btn btn-danger btn-sm confirm_dialog">{{ __('Delete') }}</button>
                                    {!! \Collective\Html\FormFacade::close() !!}
                                @endif
                            @endcan
                            <a href="{{ route('stock-requisition.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('ชื่อผู้เบิก') }}:</strong> {{ $req->requester_name ?? $req->requester?->name }}</div>
                        <div class="col-md-4"><strong>{{ __('ตำแหน่ง') }}:</strong> {{ $req->requester_position ?? '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('สังกัด') }}:</strong> {{ $req->requester_affiliation ?? '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>{{ __('วัตถุประสงค์') }}:</strong> {{ \App\Models\StockRequisition::$purposes[$req->purpose] ?? $req->purpose }} @if($req->purpose==='other') ({{ $req->purpose_other }}) @endif</div>
                        <div class="col-md-6"><strong>{{ __('คลัง') }}:</strong> {{ $req->warehouse?->name ?? '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>{{ __('วันเบิก') }}:</strong> {{ ($req->requisition_date ?? $req->created_at)->format('d/m/Y') }}</div>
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
                                    <td>{{ $i->unit ?? 'ชิ้น' }}</td>
                                    <td class="text-end">{{ priceFormat($i->unit_price) }}</td>
                                    <td class="text-end">{{ priceFormat($i->total_amount) }}</td>
                                    <td>{{ $i->remark ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="6" class="text-end">{{ __('รวมทั้งสิ้น') }}</th>
                                <th class="text-end">{{ priceFormat($req->total_amount) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>

                    @php
                        $discrepancyLabels = [
                            'short' => __('ได้รับสินค้าไม่ครบตามจำนวน'),
                            'wrong_item' => __('ได้รับสินค้าไม่ตรงรายการ/ไซส์'),
                            'both' => __('ได้รับไม่ครบและไม่ตรงรายการ'),
                        ];
                    @endphp
                    <div class="row mt-4 small">
                        <div class="col-md-6">
                            @if ($req->disbursed_at)
                                <p class="mb-1"><strong>{{ __('ผู้อนุมัติจ่าย') }}:</strong> {{ $req->disburser?->name }} ({{ $req->disbursed_at->format('d/m/Y H:i') }})</p>
                            @endif
                            @if ($req->delivery_method)
                                <p class="mb-1"><strong>{{ __('ช่องทางจัดส่ง') }}:</strong> {{ \App\Models\StockRequisition::$deliveryMethods[$req->delivery_method] ?? $req->delivery_method }}</p>
                            @endif
                            @if ($req->payroll_notified_at)
                                <p class="mb-1"><strong>{{ __('รอบหักเงินเดือน') }}:</strong> {{ $req->payroll_period }} — <span class="text-success fw-semibold wh-num">{{ __('กำไรสุทธิ') }} {{ number_format((float) $req->total_profit_amount, 2) }} {{ __('บาท') }}</span></p>
                            @endif
                        </div>
                        <div class="col-md-6">
                            @if ($req->received_at)
                                <p class="mb-1"><strong>{{ __('ผู้รับวัสดุ') }}:</strong> {{ $req->receiver?->name }} ({{ $req->received_at->format('d/m/Y H:i') }})</p>
                            @endif
                            @if ($req->discrepancy_status === 'reported')
                                <div class="alert alert-warning py-2 px-3 mb-2">
                                    <strong>{{ $discrepancyLabels[$req->discrepancy_type] ?? __('แจ้งรับสินค้าไม่ครบ/ไม่ถูกต้อง') }}:</strong> {{ $req->discrepancy_notes }}
                                </div>
                            @endif
                            @if ($req->status === 'rejected' && $req->rejection_reason)
                                <div class="alert alert-danger py-2 px-3 mb-0">
                                    <strong>{{ __('เหตุผลการไม่อนุมัติ') }}:</strong> {{ $req->rejection_reason }}
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Wave 4 E2E Action Dock (Strict Draw.io Swimlane RBAC + SoD) --}}
                    @php
                        $currentUser = Auth::user();
                        $isReqMaker = ((int) $req->created_by === (int) Auth::id()) || ((int) $req->user_id === (int) Auth::id());
                        $canApproveReq = $currentUser->can('approve stock requisition') && !$isReqMaker;
                        $canDisburseReq = $currentUser->can('disburse stock requisition') || $currentUser->can('manage stock');
                        $canFinancePayroll = $currentUser->can('verify 3way match') || $currentUser->can('manage expense') || $currentUser->can('manage purchase tax report');
                        $hasPrimaryActions = (in_array($req->status, ['approved', 'partially_disbursed'], true) && $canDisburseReq)
                            || ($req->discrepancy_status === 'reported' && $canDisburseReq)
                            || (in_array($req->status, ['disbursed', 'completed'], true) && !$req->payroll_notified_at && $canFinancePayroll);
                        $hasSecondaryActions = (in_array($req->status, ['draft', 'submitted'], true) && $canApproveReq)
                            || (in_array($req->status, ['draft', 'submitted', 'approved', 'partially_disbursed'], true) && $canDisburseReq)
                            || (in_array($req->status, ['disbursed', 'partially_disbursed'], true) && $req->discrepancy_status !== 'reported');
                    @endphp
                    @if ($hasPrimaryActions || $hasSecondaryActions)
                    <div class="wh-action-dock">
                        <div class="wh-action-dock-group">
                            @if (in_array($req->status, ['approved', 'partially_disbursed'], true) && $canDisburseReq)
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#partialDisburseModal">{{ __('บันทึกจ่ายสินค้าและวิธีจัดส่ง') }}</button>
                            @endif
                            @if ($req->discrepancy_status === 'reported' && $canDisburseReq)
                                <form method="POST" action="{{ route('stock-requisition.resolve-discrepancy', $req->id) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="resolution_action" value="resolved">
                                    <button type="submit" class="btn btn-success btn-sm">{{ __('ปิดรายการแจ้งของไม่ครบ/ผิด') }}</button>
                                </form>
                            @endif
                            @if (in_array($req->status, ['disbursed', 'completed'], true) && !$req->payroll_notified_at && $canFinancePayroll)
                                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#confirmPayrollModal">{{ __('ยืนยันหักเงินเดือนและแจ้งผู้เบิก') }}</button>
                            @endif
                        </div>
                        <div class="wh-action-dock-group">
                            @if (in_array($req->status, ['draft', 'submitted', 'approved', 'partially_disbursed'], true) && $canDisburseReq)
                                <form method="POST" action="{{ route('stock-requisition.shortage-pr', $req->id) }}" class="d-inline" onsubmit="return confirm('{{ __('สร้างใบขอซื้อเฉพาะรายการที่สต็อกไม่พอจากใบเบิกนี้?') }}');">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning btn-sm">{{ __('เปิดใบขอซื้อเฉพาะส่วนขาด') }}</button>
                                </form>
                            @endif
                            @if (in_array($req->status, ['draft', 'submitted'], true) && $canApproveReq)
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectReqModal">{{ __('ไม่อนุมัติ / ส่งกลับแก้ไข') }}</button>
                            @endif
                            @if (in_array($req->status, ['disbursed', 'partially_disbursed'], true) && $req->discrepancy_status !== 'reported')
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#reportDiscrepancyModal">{{ __('แจ้งรับของไม่ครบ/ผิดรายการ') }}</button>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (in_array($req->status, ['draft', 'submitted'], true) && $canApproveReq)
    <div class="modal fade" id="rejectReqModal" tabindex="-1">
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

    @if (in_array($req->status, ['approved', 'partially_disbursed'], true) && Auth::user()->can('manage stock'))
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
                            <label class="form-label">{{ __('ช่องทางจัดส่ง') }}</label>
                            <select name="delivery_method" class="form-select">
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

    @if (in_array($req->status, ['disbursed', 'completed'], true) && !$req->payroll_notified_at && $canFinancePayroll)
    <div class="modal fade" id="confirmPayrollModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('stock-requisition.confirm-payroll', $req->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('ยืนยันผลหักเงินเดือนและคำนวณกำไร') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">{{ __('รอบเงินเดือน (เช่น 2026-12)') }}</label>
                        <input type="text" name="payroll_period" class="form-control" value="{{ now()->format('Y-m') }}" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-success">{{ __('ยืนยันและแจ้งผู้เบิก') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @if (in_array($req->status, ['disbursed', 'partially_disbursed'], true))
    <div class="modal fade" id="reportDiscrepancyModal" tabindex="-1">
        <div class="modal-dialog">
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
                            <label class="form-label">{{ __('รายละเอียดรายการที่ขาด/ผิด') }}</label>
                            <textarea name="discrepancy_notes" rows="3" class="form-control" required></textarea>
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
