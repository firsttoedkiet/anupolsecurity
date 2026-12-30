@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดการเบิกเงิน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('withdraw-money.index') }}">{{ __('เบิกเงิน') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('รายละเอียด') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('รายละเอียดการเบิกเงิน') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="40%">{{ __('พนักงาน') }}</th>
                                    <td>{{ optional($withdrawal->userData)->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('ชื่อหน่วยงาน') }}</th>
                                    <td>{{ $withdrawal->client_name ? $withdrawal->client_name : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('วันที่เบิก') }}</th>
                                    <td>{{ dateFormatThaiBuddhist($withdrawal->withdraw_date) }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('ประเภท') }}</th>
                                    <td>
                                        @if (($withdrawal->withdrawal_type ?? 'normal') === 'cash')
                                            {{ __('เบิกเงินสด') }}
                                        @elseif (($withdrawal->withdrawal_type ?? 'normal') === 'non_security_guard')
                                            {{ __('พนักงานออฟฟิต (2,000 บาท/ครั้ง · วันจันทร์)') }}
                                        @elseif (($withdrawal->withdrawal_type ?? 'normal') === 'rent_withdraw')
                                            {{ __('เบิกค่าห้องเช่า') }}
                                        @elseif (($withdrawal->withdrawal_type ?? 'normal') === 'mts_salary')
                                            {{ __('เงินเบิกเงินเดือน มทส.') }}
                                        @elseif (($withdrawal->withdrawal_type ?? 'normal') === 'fuel_withdraw')
                                            {{ __('เบิกค่าน้ำมัน') }}
                                        @elseif ($withdrawal->tier == 'new')
                                            {{ __('พนักงานใหม่ (สูงสุด 200 บาท/วัน · 7 ครั้ง/สัปดาห์)') }}
                                        @elseif ($withdrawal->tier == 'under_2_months')
                                            {{ __('ยังไม่ถึง 2 เดือน (1,000 บาท/สัปดาห์ · จันทร์ 500/พฤหัส 500)') }}
                                        @elseif ($withdrawal->tier == 'over_2_months')
                                            {{ __('2 เดือนขึ้นไป (1,000 บาท/สัปดาห์ · วันที่ 7 และ 22)') }}
                                        @else
                                            {{ __('เบิกเงิน') }}
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>{{ __('จำนวนเงิน') }}</th>
                                    <td class="text-end wh-num">{{ priceFormat($withdrawal->amount) }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('สถานะ') }}</th>
                                    <td>
                                        @if ($withdrawal->status == 'Pending')
                                            <span class="badge text-bg-warning">{{ __('รออนุมัติ') }}</span>
                                        @elseif ($withdrawal->status == 'Approved')
                                            <span class="badge text-bg-success">{{ __('อนุมัติแล้ว') }}</span>
                                        @else
                                            <span class="badge text-bg-danger">{{ __('ไม่อนุมัติ') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @if (in_array($withdrawal->withdrawal_type ?? '', ['rent_withdraw', 'fuel_withdraw'], true) && $withdrawal->request_attachment)
                                <tr>
                                    <th>{{ __('หลักฐานการขอเบิก') }}</th>
                                    <td>
                                        <a href="{{ Storage::url('upload/withdraw-money-request/' . $withdrawal->request_attachment) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                            <i class="ti ti-file"></i> {{ $withdrawal->request_attachment_original ?? __('ดูไฟล์') }}
                                        </a>
                                    </td>
                                </tr>
                                @endif
                                @if ($withdrawal->notes)
                                <tr>
                                    <th>{{ __('หมายเหตุ') }}</th>
                                    <td>{{ $withdrawal->notes }}</td>
                                </tr>
                                @endif
                            </table>
                            </div>
                        </div>
                    </div>
                    @if (Gate::check('approve withdraw money'))
                        <hr id="withdraw-status-actions">
                        <h6 class="mb-2">{{ __('แก้ไขสถานะ') }}</h6>
                        @if ($withdrawal->status == 'Pending')
                            <form action="{{ route('withdraw-money.update-status', encrypt($withdrawal->id)) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Approved">
                                <button type="submit" class="btn btn-success">{{ __('อนุมัติ') }}</button>
                            </form>
                            <form action="{{ route('withdraw-money.update-status', encrypt($withdrawal->id)) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Rejected">
                                <button type="submit" class="btn btn-danger">{{ __('ไม่อนุมัติ') }}</button>
                            </form>
                        @elseif ($withdrawal->status == 'Approved')
                            <p class="text-muted small mb-2">{{ __('เปลี่ยนสถานะจะปรับยอดค่าใช้จ่ายตามวันเบิกอัตโนมัติ') }}</p>
                            <form action="{{ route('withdraw-money.update-status', encrypt($withdrawal->id)) }}" method="POST" class="d-inline" onsubmit="return confirm(@json(__('ยืนยันเปลี่ยนเป็นไม่อนุมัติ? ระบบจะหักยอดค่าใช้จ่ายตามวันเบิก')));">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Rejected">
                                <button type="submit" class="btn btn-outline-danger">{{ __('เปลี่ยนเป็นไม่อนุมัติ') }}</button>
                            </form>
                        @elseif ($withdrawal->status == 'Rejected')
                            <p class="text-muted small mb-2">{{ __('เปลี่ยนสถานะจะปรับยอดค่าใช้จ่ายตามวันเบิกอัตโนมัติ') }}</p>
                            <form action="{{ route('withdraw-money.update-status', encrypt($withdrawal->id)) }}" method="POST" class="d-inline" onsubmit="return confirm(@json(__('ยืนยันเปลี่ยนเป็นอนุมัติ? ระบบจะบันทึกค่าใช้จ่ายตามวันเบิก')));">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Approved">
                                <button type="submit" class="btn btn-outline-success">{{ __('เปลี่ยนเป็นอนุมัติ') }}</button>
                            </form>
                        @endif
                    @endif
                    @if (Gate::check('manage withdraw money'))
                        <a href="{{ route('withdraw-money.edit', encrypt($withdrawal->id)) }}" class="btn btn-primary">{{ __('แก้ไขข้อมูล') }}</a>
                    @endif
                    <a href="{{ route('withdraw-money.index') }}" class="btn btn-outline-secondary">{{ __('กลับ') }}</a>
                </div>
            </div>
        </div>
    </div>
@endsection
