@extends('layouts.app')

@section('page-title')
    {{ __('รายการเอกสารที่แนบแล้ว') }} - {{ __('ใบสรุปรายการเบิกเงิน') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('withdraw-money.index') }}">{{ __('เบิกเงิน') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('withdraw-money.report') }}">{{ __('ออกรายงาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รายการเอกสารที่แนบแล้ว') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2 flex-wrap">
                        <div class="col-12 col-md">
                            <h5>{{ __('รายการเอกสารที่แนบแล้ว') }} - {{ __('ใบสรุปรายการเบิกเงิน') }}</h5>
                        </div>
                        <div class="col-12 col-md-auto d-flex gap-2">
                            <a class="btn btn-outline-secondary" href="{{ route('withdraw-money.report') }}">
                                <i class="ti ti-file-report align-text-bottom"></i>
                                {{ __('ออกรายงาน') }}
                            </a>
                            <a class="btn btn-outline-secondary" href="{{ route('withdraw-money.index') }}">
                                <i class="ti ti-arrow-left align-text-bottom"></i>
                                {{ __('กลับ') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <form method="GET" action="{{ route('withdraw-money.report.signatures') }}" class="mb-3">
                        <div class="row g-2 align-items-end flex-wrap">
                            <div class="col-auto">
                                <label class="form-label">{{ __('ประเภทรายงาน') }}</label>
                                <select name="report_type" class="form-control form-select">
                                    <option value="" {{ (request('report_type') ?? '') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    <option value="default" {{ request('report_type') === 'default' ? 'selected' : '' }}>{{ __('ใบสรุปรายการเบิกเงิน') }}</option>
                                    <option value="cash" {{ request('report_type') === 'cash' ? 'selected' : '' }}>{{ __('ใบสรุปรายการเบิกเงินสด') }}</option>
                                </select>
                            </div>
                            @if (!in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']))
                            <div class="col-auto">
                                <label class="form-label">{{ __('พนักงาน') }}</label>
                                {!! Form::select('guard_id', $guards ?? collect(), request('guard_id'), ['class' => 'form-control form-select']) !!}
                            </div>
                            @endif
                            <div class="col-auto">
                                <label class="form-label">{{ __('ประเภทการเบิก') }}</label>
                                <select name="tier" class="form-control form-select">
                                    <option value="" {{ (request('tier') ?? '') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    <option value="new" {{ request('tier') == 'new' ? 'selected' : '' }}>{{ __('พนักงานใหม่ (สูงสุด 200/วัน · 7 ครั้ง/สัปดาห์)') }}</option>
                                    <option value="under_2_months" {{ request('tier') == 'under_2_months' ? 'selected' : '' }}>{{ __('ยังไม่ถึง 2 เดือน (1,000/สัปดาห์ · จ 500/พฤ 500)') }}</option>
                                    <option value="over_2_months" {{ request('tier') == 'over_2_months' ? 'selected' : '' }}>{{ __('2 เดือนขึ้นไป (1,000/สัปดาห์ · วันที่ 7 และ 22)') }}</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label">{{ __('สถานะ') }}</label>
                                <select name="status" class="form-control form-select">
                                    <option value="" {{ (request('status') ?? '') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    <option value="Approved" {{ request('status') == 'Approved' ? 'selected' : '' }}>{{ __('อนุมัติแล้ว') }}</option>
                                    <option value="Pending" {{ request('status') == 'Pending' ? 'selected' : '' }}>{{ __('รออนุมัติ') }}</option>
                                    <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>{{ __('ไม่อนุมัติ') }}</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label">{{ __('สถานะเอกสาร') }}</label>
                                <select name="signed_status" class="form-control form-select">
                                    <option value="" {{ (request('signed_status') ?? '') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    <option value="attached" {{ request('signed_status') === 'attached' ? 'selected' : '' }}>{{ __('แนบแล้ว') }}</option>
                                    <option value="pending" {{ request('signed_status') === 'pending' ? 'selected' : '' }}>{{ __('รอแนบ') }}</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label">{{ __('ตั้งแต่') }}</label>
                                <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                            </div>
                            <div class="col-auto">
                                <label class="form-label">{{ __('ถึง') }}</label>
                                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="ti ti-filter"></i> {{ __('ค้นหา') }}
                                </button>
                            </div>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('ประเภทรายงาน') }}</th>
                                    <th>{{ __('ช่วงวันที่') }}</th>
                                    @if (!in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']))
                                    <th>{{ __('พนักงาน') }}</th>
                                    @endif
                                    <th>{{ __('ประเภทการเบิก') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th>{{ __('สถานะเอกสาร') }}</th>
                                    <th>{{ __('ชื่อไฟล์') }}</th>
                                    <th>{{ __('วันที่พิมพ์') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($signatures as $sig)
                                    <tr>
                                        <td>
                                            @if (($sig->report_type ?? 'default') === 'cash')
                                                <span class="badge text-bg-info">{{ __('ใบสรุปรายการเบิกเงินสด') }}</span>
                                            @else
                                                <span class="badge text-bg-secondary">{{ __('ใบสรุปรายการเบิกเงิน') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($sig->start_date || $sig->end_date)
                                                {{ $sig->start_date ? $sig->start_date->format('d/m/Y') : '-' }}
                                                -
                                                {{ $sig->end_date ? $sig->end_date->format('d/m/Y') : '-' }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        @if (!in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']))
                                        <td>{{ optional($sig->guardUser)->name ?? __('ทั้งหมด') }}</td>
                                        @endif
                                        <td>
                                            @if ($sig->tier == 'new')
                                                <span class="badge text-bg-info">{{ __('ใหม่ · สูงสุด 200/วัน') }}</span>
                                            @elseif ($sig->tier == 'under_2_months')
                                                <span class="badge text-bg-primary">{{ __('ยังไม่ถึง 2 เดือน · 1,000/สัปดาห์ จ 500/พฤ 500') }}</span>
                                            @elseif ($sig->tier == 'over_2_months')
                                                <span class="badge text-bg-success">{{ __('2 เดือนขึ้นไป · วัน 7 และ 22') }}</span>
                                            @else
                                                <span class="badge text-bg-secondary">{{ __('ทั้งหมด') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($sig->status == 'Approved')
                                                <span class="badge text-bg-success">{{ __('อนุมัติแล้ว') }}</span>
                                            @elseif ($sig->status == 'Pending')
                                                <span class="badge text-bg-warning">{{ __('รออนุมัติ') }}</span>
                                            @elseif ($sig->status == 'Rejected')
                                                <span class="badge text-bg-danger">{{ __('ไม่อนุมัติ') }}</span>
                                            @else
                                                <span class="badge text-bg-secondary">{{ __('ทั้งหมด') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($sig->signed_attachment)
                                                <span class="badge text-bg-success">{{ __('แนบแล้ว') }}</span>
                                            @else
                                                <span class="badge text-bg-warning">{{ __('รอแนบ') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $sig->signed_attachment ? ($sig->original_filename ?? $sig->signed_attachment) : '-' }}</td>
                                        <td>{{ $sig->created_at ? $sig->created_at->format('d/m/Y H:i') : '-' }}</td>
                                        <td class="text-end">
                                            @if ($sig->signed_attachment)
                                                <a href="{{ Storage::url('upload/withdraw-money-report/' . $sig->signed_attachment) }}"
                                                    target="_blank" class="btn btn-sm btn-success">
                                                    <i class="ti ti-file"></i> {{ __('ดูไฟล์') }}
                                                </a>
                                            @else
                                                <button type="button" class="btn btn-sm btn-warning btn-upload-attach"
                                                    data-bs-toggle="modal" data-bs-target="#uploadSignedModal"
                                                    data-report-type="{{ $sig->report_type ?? 'default' }}"
                                                    data-guard-id="{{ $sig->guard_id }}"
                                                    data-tier="{{ $sig->tier }}"
                                                    data-status="{{ $sig->status }}"
                                                    data-start-date="{{ $sig->start_date ? $sig->start_date->format('Y-m-d') : '' }}"
                                                    data-end-date="{{ $sig->end_date ? $sig->end_date->format('Y-m-d') : '' }}">
                                                    <i class="ti ti-upload"></i> {{ __('แนบเอกสาร') }}
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        @php
                                            $colCount = 8;
                                            if (!in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'])) $colCount++;
                                        @endphp
                                        <td colspan="{{ $colCount }}" class="text-center text-muted py-4">
                                            {{ __('ยังไม่มีรายการ') }} - {{ __('ไปที่หน้ารายงานแล้วกดพิมพ์เพื่อสร้างรายการ') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="uploadSignedModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ Form::open(['method' => 'POST', 'route' => 'withdraw-money.report.upload-signed', 'enctype' => 'multipart/form-data', 'id' => 'uploadSignedForm']) }}
                <input type="hidden" name="redirect_to" value="signatures">
                <input type="hidden" name="report_type" id="upload_report_type">
                <input type="hidden" name="guard_id" id="upload_guard_id">
                <input type="hidden" name="tier" id="upload_tier">
                <input type="hidden" name="status" id="upload_status">
                <input type="hidden" name="start_date" id="upload_start_date">
                <input type="hidden" name="end_date" id="upload_end_date">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบเอกสารที่เซ็นแล้ว') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">{{ __('พิมพ์ออกมา เซ็น แล้วแนบกลับเข้าระบบ (PDF, JPG, PNG สูงสุด 5MB)') }}</p>
                    {{ Form::file('signed_attachment', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => true]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    {{ Form::submit(__('อัปโหลด'), ['class' => 'btn btn-primary']) }}
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.btn-upload-attach', function() {
        var btn = $(this);
        $('#upload_report_type').val(btn.data('report-type') || 'default');
        $('#upload_guard_id').val(btn.data('guard-id') || '');
        $('#upload_tier').val(btn.data('tier') || '');
        $('#upload_status').val(btn.data('status') || 'Approved');
        $('#upload_start_date').val(btn.data('start-date') || '');
        $('#upload_end_date').val(btn.data('end-date') || '');
    });
</script>
@endpush
