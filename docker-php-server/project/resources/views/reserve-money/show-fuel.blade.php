@extends('layouts.app')
@section('page-title')
    {{ __('สำรองเบิกเงินค่าน้ำมัน') }} - {{ __('Details') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('reserve-money.index') }}">{{ __('เบิกเงินสำรองจ่าย') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สำรองเบิกเงินค่าน้ำมัน') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('สำรองเบิกเงินค่าน้ำมัน') }}</h5>
                        </div>
                        <div class="col-auto">
                            @if (Gate::check('show reserve money') || Gate::check('manage reserve money'))
                            <a href="{{ route('reserve-money.print', encrypt($record->id)) }}" class="btn btn-primary btn-sm" target="_blank">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                            @endif
                            @if ($record->isPending() && (Gate::check('approve reserve money') || Gate::check('manage reserve money')))
                            <form action="{{ route('reserve-money.approve', encrypt($record->id)) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันการอนุมัติ?') }}')">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm"><i class="ti ti-check"></i> {{ __('อนุมัติ') }}</button>
                            </form>
                            <form action="{{ route('reserve-money.reject', encrypt($record->id)) }}" method="POST" class="d-inline"
                                  onsubmit="var r = prompt('{{ __('เหตุผลการปฏิเสธ (บังคับ)') }}'); if (!r || !r.trim()) { alert('{{ __('กรุณาระบุเหตุผลการปฏิเสธ') }}'); return false; } this.querySelector('input[name=reason]').value = r.trim(); return true;">
                                @csrf
                                <input type="hidden" name="reason" value="">
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="ti ti-x"></i> {{ __('ปฏิเสธ') }}</button>
                            </form>
                            @endif
                            @if ($record->isPending() && Gate::check('edit reserve money'))
                                <a href="{{ route('reserve-money.edit', encrypt($record->id)) }}" class="btn btn-secondary btn-sm">
                                    <i class="ti ti-edit"></i> {{ __('Edit') }}
                                </a>
                            @endif
                            @if (Gate::check('delete reserve money'))
                                <form action="{{ route('reserve-money.destroy', encrypt($record->id)) }}" method="POST" class="d-inline js-void-form" onsubmit="return confirm('{{ __('Are you sure?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="ti ti-trash"></i> {{ __('Delete') }}</button>
                                </form>
                            @endif
                            <a href="{{ route('reserve-money.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if ($record->isApproved())
                    <div class="alert alert-success mb-4 py-2">
                        {{ __('อนุมัติแล้ว') }}
                        @if ($record->approved_at)
                        - {{ dateFormatWithEra($record->approved_at) }}
                        @if ($record->approver)
                        ({{ $record->approver->name }})
                        @endif
                        @endif
                    </div>
                    @elseif ($record->isRejected())
                    <div class="alert alert-danger mb-4 py-2">
                        {{ __('ปฏิเสธแล้ว') }}
                        @if ($record->rejected_at)
                        - {{ dateFormatWithEra($record->rejected_at) }}
                        @endif
                        @if ($record->reject_reason)
                        <br>{{ __('เหตุผล') }}: {{ $record->reject_reason }}
                        @endif
                    </div>
                    @endif
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong>{{ __('ชื่อผู้ขอเบิก') }}:</strong> {{ $record->requesterDisplayName() }}</p>
                            <p><strong>{{ __('วันที่') }}:</strong> {{ $record->reserve_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>{{ __('โอนเงินเข้าบัญชี') }}:</strong> {{ $record->transfer_account ?? '-' }}</p>
                            <p><strong>{{ __('เลขที่บัญชี') }}:</strong> {{ $record->account_number ? formatBankAccountNumber($record->account_number) : '-' }}</p>
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('ตารางรายการ') }}</h6>
                    <div class="table-responsive" style="overflow-x: auto;">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">{{ __('ลำดับ') }}</th>
                                    <th>{{ __('วันที่สำรองจ่าย') }}</th>
                                    <th>{{ __('รายการ') }}</th>
                                    <th class="text-end">{{ __('จำนวนเงิน') }}</th>
                                    <th>{{ __('รายการปฏิบัติงาน') }}</th>
                                    <th>{{ __('ตำบลต้นทาง') }}</th>
                                    <th>{{ __('ตำบลปลายทาง') }}</th>
                                    <th class="text-center">{{ __('กม.') }}</th>
                                    <th>{{ __('รูปถ่ายไมล์ต้นทางและปลายทาง') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($record->items as $idx => $item)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $item->item_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $item->item_name ?? '-' }}</td>
                                    <td class="text-end">{{ number_format($item->amount ?? 0, 2) }}</td>
                                    <td>{{ $item->work_task ?? '-' }}</td>
                                    <td>{{ $item->origin_district ?? '-' }}</td>
                                    <td>{{ $item->destination_district ?? '-' }}</td>
                                    <td class="text-center">{{ $item->distance_km ? number_format($item->distance_km, 2) : '-' }}</td>
                                    <td>
                                        @if ($item->odometer_photo)
                                        <a href="{{ asset(Storage::url('upload/reserve-money/' . $item->odometer_photo)) }}" target="_blank">
                                            <img src="{{ asset(Storage::url('upload/reserve-money/' . $item->odometer_photo)) }}" alt="" style="max-width: 80px; max-height: 60px; object-fit: cover;" class="rounded border">
                                        </a>
                                        @else
                                        -
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end mt-3">
                        <strong>{{ __('รวม') }}: {{ number_format($record->total_amount, 2) }} {{ __('บาท') }}</strong>
                    </div>

                    @if (!empty($record->attachments))
                    <h6 class="mt-4 mb-2">{{ __('แนบหลักฐาน/ใบเสร็จ') }}</h6>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($record->attachments as $idx => $att)
                        <a href="{{ Storage::url('upload/reserve-money/' . $att) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                            <i class="ti ti-file"></i> {{ __('หลักฐาน') }} {{ $idx + 1 }}
                        </a>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
