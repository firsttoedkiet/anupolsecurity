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
                                @if ($hasAllSigs && Gate::check('disburse stock requisition'))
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
                        <div class="col"><strong>{{ __('วันเบิก') }}:</strong> {{ ($req->requisition_date ?? $req->created_at)->format('d/m/Y') }}</div>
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
                            <p class="text-muted small">{{ __('ลงลายเซ็นครบทุกช่องก่อนกดจ่ายสินค้า') }}</p>
                            {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['stock-requisition.signatures', encrypt($req->id)], 'id' => 'stock-requisition-sig-form']) }}
                            <div class="row g-3">
                                <div class="col-md-6 col-lg-4">
                                    <label class="form-label small">{{ __('ผู้ขอเบิก') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'requester', 'existingPath' => $req->requester_signature])
                                </div>
                                <div class="col-md-6 col-lg-4">
                                    <label class="form-label small">{{ __('ผู้อนุมัติเบิก') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'approver_issue', 'existingPath' => $req->approver_issue_signature])
                                </div>
                                <div class="col-md-6 col-lg-4">
                                    <label class="form-label small">{{ __('ผู้อนุมัติจ่าย') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'approver_disburse', 'existingPath' => $req->approver_disburse_signature])
                                </div>
                                <div class="col-md-6 col-lg-4">
                                    <label class="form-label small">{{ __('ผู้รับวัสดุ') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'material_receiver', 'existingPath' => $req->material_receiver_signature])
                                </div>
                                <div class="col-md-6 col-lg-4">
                                    <label class="form-label small">{{ __('ผู้ลงบันทึก') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'recorder', 'existingPath' => $req->recorder_signature])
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

                    <div class="row mt-4 small">
                        <div class="col-md-6">
                            @if ($req->disbursed_at)
                                <p><strong>{{ __('ผู้อนุมัติจ่าย') }}:</strong> {{ $req->disburser?->name }} ({{ $req->disbursed_at->format('d/m/Y H:i') }})</p>
                            @endif
                        </div>
                        <div class="col-md-6">
                            @if ($req->received_at)
                                <p><strong>{{ __('ผู้รับวัสดุ') }}:</strong> {{ $req->receiver?->name }} ({{ $req->received_at->format('d/m/Y H:i') }})</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
