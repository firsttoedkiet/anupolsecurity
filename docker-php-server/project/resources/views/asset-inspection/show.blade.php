{{-- cspell:ignore endsection --}}
@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบตรวจอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-inspection.index') }}">{{ __('ใบตรวจอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ btDate($ins->inspected_at, 'd/m/Y') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('รายงานตรวจสอบเครื่องมือและอุปกรณ์') }}</h5>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-{{ ($ins->status ?? 'draft') === 'completed' ? 'primary' : 'secondary' }}">
                                {{ \App\Models\AssetInspection::$statuses[$ins->status ?? 'draft'] ?? ($ins->status ?? 'draft') }}
                            </span>
                        </div>
                        <div class="col-auto">
                            @if (($ins->status ?? 'draft') === 'draft')
                                @if (Gate::check('edit asset inspection'))
                                    <a href="{{ route('asset-inspection.edit', encrypt($ins->id)) }}" class="btn btn-secondary btn-sm">{{ __('Edit') }}</a>
                                @endif
                                @if (Gate::check('delete asset inspection'))
                                    {!! \Collective\Html\FormFacade::open(['method' => 'delete', 'route' => ['asset-inspection.destroy', encrypt($ins->id)], 'class' => 'd-inline', 'onsubmit' => 'return confirm("' . __('ยืนยันการลบ?') . '")']) !!}
                                    <button type="submit" class="btn btn-danger btn-sm">{{ __('Delete') }}</button>
                                    {!! \Collective\Html\FormFacade::close() !!}
                                @endif
                                @if (Gate::check('edit asset inspection'))
                                    @if (!$ins->inspector_signature || !$ins->purchaser_signature)
                                        <button type="button" class="btn btn-primary btn-sm" disabled title="{{ __('กรุณาลงลายเซ็นผู้ตรวจสอบและฝ่ายจัดซื้อในเมนูแก้ไขก่อนกดตรวจเสร็จสิ้น') }}">{{ __('ตรวจเสร็จสิ้น') }}</button>
                                    @else
                                        {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['asset-inspection.complete', encrypt($ins->id)], 'class' => 'd-inline']) !!}
                                        <button type="submit" class="btn btn-primary btn-sm">{{ __('ตรวจเสร็จสิ้น') }}</button>
                                        {!! \Collective\Html\FormFacade::close() !!}
                                    @endif
                                @endif
                            @endif
                            <a href="{{ route('asset-inspection.print', encrypt($ins->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์') }}</a>
                            <a href="{{ route('asset-inspection.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('สังกัด') }}:</strong> {{ $ins->requester_affiliation ?? '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('วันที่ตรวจ') }}:</strong> {{ btDate($ins->inspected_at, 'd/m/Y') }}</div>
                        <div class="col-md-4"><strong>{{ __('ผู้ตรวจสอบ') }}:</strong> {{ $ins->inspector?->name ?? '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('ฝ่ายจัดซื้อ') }}:</strong> {{ $ins->purchaser?->name ?? '-' }}</div>
                    </div>

                    @if (($ins->status ?? 'draft') === 'draft' && (!$ins->inspector_signature || !$ins->purchaser_signature))
                    <div class="alert alert-warning mb-3">
                        {{ __('ลงลายเซ็นผู้ตรวจสอบและฝ่ายจัดซื้อในเมนูแก้ไข ครบทั้งสองช่องก่อนกดตรวจเสร็จสิ้น') }}
                    </div>
                    @endif

                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width:50px">{{ __('ลำดับ') }}</th>
                                <th>{{ __('รายการ') }}</th>
                                <th style="width:80px" class="text-center">{{ __('หน่วย') }}</th>
                                <th style="width:80px" class="text-center">{{ __('จำนวน') }}</th>
                                <th style="width:80px" class="text-center">{{ __('ปกติ') }}</th>
                                <th style="width:80px" class="text-center">{{ __('ชำรุด') }}</th>
                                <th style="width:80px" class="text-center">{{ __('ส่งซ่อม') }}</th>
                                <th style="width:80px" class="text-center">{{ __('จำหน่าย') }}</th>
                                <th style="width:80px" class="text-center">{{ __('คงเหลือ') }}</th>
                                <th>{{ __('หมายเหตุ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ins->items as $idx => $it)
                                @php
                                    $si = $it->stockItem;
                                    $total = $it->quantity_normal + $it->quantity_damaged + $it->quantity_repair + $it->quantity_disposed;
                                    $remaining = $it->quantity_normal + $it->quantity_damaged + $it->quantity_repair;
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $si->equipment_code }} - {{ $si->name }}@if($si->size) ({{ $si->size }})@endif</td>
                                    <td class="text-center">{{ $unitMap[$si->id] ?? $si->category?->name ?? __('ชิ้น') }}</td>
                                    <td class="text-center">{{ $total }}</td>
                                    <td class="text-center">{{ $it->quantity_normal }}</td>
                                    <td class="text-center">{{ $it->quantity_damaged }}</td>
                                    <td class="text-center">{{ $it->quantity_repair }}</td>
                                    <td class="text-center">{{ $it->quantity_disposed }}</td>
                                    <td class="text-center">{{ $remaining }}</td>
                                    <td>{{ $it->notes }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

@endsection
