@extends('layouts.app')

@section('page-title')
    {{ $reportType === 'cash' ? __('ใบสรุปรายการเบิกเงินสด') : __('ใบสรุปรายการเบิกเงิน') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('withdraw-money.index') }}">{{ __('เบิกเงิน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ออกรายงาน') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        $.ajax({
            url: '{{ route("withdraw-money.report.create-record") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                report_type: '{{ request("report_type", "default") }}',
                guard_id: '{{ request("guard_id") }}',
                tier: '{{ request("tier") }}',
                status: '{{ request("status", "Approved") }}',
                start_date: '{{ request("start_date") }}',
                end_date: '{{ request("end_date") }}'
            },
            success: function() {
                $('.action').addClass('d-none');
                var printContents = document.getElementById('report-print').innerHTML;
                var originalContents = document.body.innerHTML;
                document.body.innerHTML = printContents;
                window.print();
                document.body.innerHTML = originalContents;
                $('.action').removeClass('d-none');
            },
            error: function() {
                alert('{{ __("เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง") }}');
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });
</script>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap mb-2">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('withdraw-money.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('withdraw-money.report.signatures') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('รายการเอกสารที่แนบแล้ว') }}">
                                <i class="ph-duotone ph-file-text f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                        <!-- <li class="list-inline-item align-bottom me-2">
                            <button type="button" class="avtar avtar-s btn-link-secondary" data-bs-toggle="modal" data-bs-target="#uploadSignedModal"
                                title="{{ __('แนบเอกสารที่เซ็นแล้ว') }}">
                                <i class="ph-duotone ph-upload-simple f-22"></i>
                            </button>
                        </li> -->
                    </ul>
                    <form method="GET" action="{{ route('withdraw-money.report') }}" class="row g-2 align-items-end flex-wrap">
                        <div class="col-auto">
                            <label class="form-label">{{ __('ประเภทรายงาน') }}</label>
                            <select name="report_type" class="form-control form-select">
                                <option value="default" {{ ($reportType ?? 'default') === 'default' ? 'selected' : '' }}>{{ __('ใบสรุปรายการเบิกเงิน') }}</option>
                                <option value="cash" {{ ($reportType ?? '') === 'cash' ? 'selected' : '' }}>{{ __('ใบสรุปรายการเบิกเงินสด') }}</option>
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
                                <option value="" {{ request('tier') === '' || request('tier') === null ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                <option value="new" {{ request('tier') == 'new' ? 'selected' : '' }}>{{ __('พนักงานใหม่ (สูงสุด 200/วัน · 7 ครั้ง/สัปดาห์)') }}</option>
                                <option value="under_2_months" {{ request('tier') == 'under_2_months' ? 'selected' : '' }}>{{ __('ยังไม่ถึง 2 เดือน (1,000/สัปดาห์ · จ 500/พฤ 500)') }}</option>
                                <option value="over_2_months" {{ request('tier') == 'over_2_months' ? 'selected' : '' }}>{{ __('2 เดือนขึ้นไป (1,000/สัปดาห์ · วันที่ 7 และ 22)') }}</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label">{{ __('สถานะ') }}</label>
                            <select name="status" class="form-control form-select">
                                <option value="Approved" {{ request('status', 'Approved') == 'Approved' ? 'selected' : '' }}>{{ __('อนุมัติแล้ว') }}</option>
                                <option value="Pending" {{ request('status') == 'Pending' ? 'selected' : '' }}>{{ __('รออนุมัติ') }}</option>
                                <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>{{ __('ไม่อนุมัติ') }}</option>
                                <option value="" {{ request('status') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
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
                        <div class="col-auto">
                            <a class="btn btn-outline-success" href="{{ route('withdraw-money.report.export-excel', request()->query()) }}" target="_blank" rel="noopener noreferrer">
                                <i class="ti ti-file-export align-text-bottom"></i> {{ __('ส่งออก Excel') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div id="report-print" class="card">
                <div class="card-body" style="color: #000;">
                    <style>
                        .report-container { color: #000; }
                        .report-header { text-align: center; font-weight: bold; font-size: 16px; margin-bottom: 15px; }
                        .report-sub-header { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 15px; font-weight: bold; }
                        .report-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
                        .report-table th, .report-table td { border: 1px solid #000; padding: 4px 5px; font-size: 14px; height: 25px; }
                        .report-table th { text-align: center; font-weight: normal; color: #000; }
                        .report-footer { font-size: 14px; font-weight: bold; }
                        @media print {
                            @page { size: landscape; margin: 8mm; }
                            body { margin: 0 !important; padding: 0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                            .action { display: none !important; }
                            .card, .card-body { border: none !important; box-shadow: none !important; padding: 0 !important; }
                            .report-container { max-width: 100%; overflow: hidden; }
                            .report-container .row { margin-bottom: 8px !important; }
                            .report-container > .row:first-child > .col-auto:first-child img { max-height: 115px !important; width: auto; }
                            .report-container > .row:first-child > .col-auto.text-end img { max-height: 58px !important; width: auto; }
                            /* หัวกระดาษแถวแรกเท่านั้น — อย่าใช้ h5/h6 ทั้งกล่องเพราะจะย่อชื่อบริษัทให้เล็กเทียบโลโก้ */
                            .report-container > .row:first-child h5 { font-size: 15px !important; margin-bottom: 2px !important; }
                            .report-container > .row:first-child h6 { font-size: 13px !important; margin-bottom: 2px !important; }
                            .report-container > .row:first-child .col.ps-0 > div { font-size: 12px !important; line-height: 1.35 !important; }
                            .report-container .report-header { font-size: 13px !important; margin-bottom: 8px !important; }
                            .report-container .report-sub-header { font-size: 12px !important; margin-bottom: 4px !important; }
                            .report-table { table-layout: fixed; width: 100% !important; font-size: 11px !important; }
                            .report-table th, .report-table td { padding: 2px 3px !important; height: 20px !important; font-size: 11px !important; overflow-wrap: break-word; }
                            .report-footer { font-size: 10px !important; line-height: 1.3 !important; }
                            .report-footer div { margin-bottom: 2px !important; overflow-wrap: break-word; }
                        }
                    </style>

                    <div class="report-container">
                        @include('partials.print-company-letterhead', [
                            'letterheadLogoImgClass' => 'print-logo',
                        ])

                        <div class="report-header">{{ $reportType === 'cash' ? 'ใบสรุปรายการเบิกเงินสด...............................' : 'ใบสรุปรายการเบิกเงิน...............................' }}</div>

                        <div class="report-sub-header mb-3">
                            <div>วันที่.................................................................</div>
                            <div>ชื่อผู้ตรวจสอบ.........................................................................</div>
                        </div>

                        <div class="table-responsive">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th style="width: 4%;">ลำดับ</th>
                                    <th style="width: 10%;">รหัสพนักงาน</th>
                                    <th style="width: 18%;">ชื่อ-สกุล</th>
                                    <th style="width: 12%;">หน่วยงาน</th>
                                    <th style="width: 10%;">จำนวนเงิน</th>
                                    <th style="width: 14%;">โอนเข้าบัญชี</th>
                                    <th style="width: 16%;">ลงชื่อ/ยินยอมหัก</th>
                                    <th style="width: 16%;">ลงชื่อ/หัวหน้าศูนย์</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($withdrawals as $index => $item)
                                    <tr>
                                        <td style="text-align: center;">{{ $index + 1 }}</td>
                                        <td>{{ formatGuardNumber(optional(optional($item->userData)->guards)->guard_id ?? $item->guard_id) }}</td>
                                        <td>{{ optional($item->userData)->name ?? '-' }}</td>
                                        <td>{{ $item->client_name ?? '-' }}</td>
                                        <td style="text-align: right;">{{ priceFormat($item->amount) }}</td>
                                        <td>
                                            @php
                                                $g = optional(optional($item->userData)->guards);
                                                $acc = formatBankAccountNumber($g->bank_account_number ?? '');
                                                $bankInfo = trim(($g->bank_name ?? '') . ($acc !== '-' ? ' ' . $acc : ''));
                                            @endphp
                                            {{ $bankInfo ?: '-' }}
                                        </td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                @empty
                                @endforelse
                                
                                @php
                                    $rowCount = count($withdrawals);
                                    $emptyRows = 10 - $rowCount;
                                    if ($emptyRows < 0) $emptyRows = 0;
                                @endphp
                                @for ($i = 0; $i < $emptyRows; $i++)
                                    <tr>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                @endfor
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" style="text-align: center;">รวมยอด</td>
                                    <td style="text-align: right;">{{ $withdrawals->isNotEmpty() ? priceFormat($totalAmount) : '' }}</td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                        </div>

                        <p class="mt-2 mb-1 text-center text-muted" style="font-size: 11px;">{{ __('พิมพ์ออกมา เซ็น แล้วแนบกลับเข้าระบบ') }}</p>

                        @if (($reportType ?? 'default') !== 'cash')
                        <div class="report-footer">
                            @php $selectedTier = request('tier'); @endphp
                            @if (empty($selectedTier))
                                <div>หมายเหตุ : รปภ. ใหม่ — ไม่เกิน 200 บาทต่อวัน / ไม่เกิน 7 ครั้งต่อสัปดาห์ (ช่วง 7 วันแรกและยังไม่ครบ 7 ครั้งในช่วงนั้น)</div>
                                <div>หมายเหตุ : รปภ. ยังไม่ถึง 2 เดือน — สัปดาห์ละไม่เกิน 1,000 บาท (จันทร์ 500 / พฤหัส 500) เฉพาะวันจันทร์และพฤหัสบดี (เบิกล่วงหน้า เสาร์–อาทิตย์ก่อนจันทร์ / อังคาร–พุธก่อนพฤหัส — บันทึกเป็นวันที่จ่ายจริง)</div>
                                <div>หมายเหตุ : รปภ. 2 เดือนขึ้นไป — สัปดาห์ละไม่เกิน 1,000 บาท วันที่ 7 และ 22 (เบิกล่วงหน้า 5–6 และ 20–21 ให้บันทึกเป็นวันที่จ่ายจริง)</div>
                            @elseif ($selectedTier === 'new')
                                <div>หมายเหตุ : รปภ. ใหม่ — ไม่เกิน 200 บาทต่อวัน / ไม่เกิน 7 ครั้งต่อสัปดาห์ (ช่วง 7 วันแรกและยังไม่ครบ 7 ครั้งในช่วงนั้น)</div>
                            @elseif ($selectedTier === 'under_2_months')
                                <div>หมายเหตุ : รปภ. ยังไม่ถึง 2 เดือน — สัปดาห์ละไม่เกิน 1,000 บาท (จันทร์ 500 / พฤหัส 500) เฉพาะวันจันทร์และพฤหัสบดี (เบิกล่วงหน้า เสาร์–อาทิตย์ก่อนจันทร์ / อังคาร–พุธก่อนพฤหัส — บันทึกเป็นวันที่จ่ายจริง)</div>
                            @else
                                <div>หมายเหตุ : รปภ. 2 เดือนขึ้นไป — สัปดาห์ละไม่เกิน 1,000 บาท วันที่ 7 และ 22 (เบิกล่วงหน้า 5–6 และ 20–21 ให้บันทึกเป็นวันที่จ่ายจริง)</div>
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-print-none card mt-3 action">
                <div class="card-body">
                    <h6 class="mb-3">{{ __('เอกสารที่เซ็นแล้ว') }}</h6>
                    @if ($reportSignature ?? null)
                        @if ($reportSignature->signed_attachment)
                            <p class="mb-2">
                                <a href="{{ Storage::url('upload/withdraw-money-report/' . $reportSignature->signed_attachment) }}" target="_blank" class="btn btn-success btn-sm">
                                    <i class="ti ti-file"></i> {{ __('ดูไฟล์ที่แนบ') }}
                                </a>
                                <span class="ms-2 text-muted small">{{ $reportSignature->original_filename ?? $reportSignature->signed_attachment }}</span>
                            </p>
                        @else
                            <p class="mb-2">
                                <span class="badge text-bg-warning">{{ __('รอแนบ') }}</span>
                                <span class="ms-2 text-muted small">{{ __('พิมพ์แล้ว - กดปุ่มแนบเอกสารด้านบนเพื่ออัปโหลด') }}</span>
                            </p>
                        @endif
                    @else
                        <p class="text-muted mb-0">{{ __('กดปุ่มพิมพ์เพื่อบันทึกรายงานลงระบบ แล้วพิมพ์ออกมา เซ็น และแนบกลับภายหลัง') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="uploadSignedModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ Form::open(['method' => 'POST', 'route' => 'withdraw-money.report.upload-signed', 'enctype' => 'multipart/form-data']) }}
                {{ Form::hidden('report_type', request('report_type', 'default')) }}
                @if (request()->filled('guard_id'))
                    {{ Form::hidden('guard_id', request('guard_id')) }}
                @endif
                {{ Form::hidden('tier', request('tier')) }}
                {{ Form::hidden('status', request('status', 'Approved')) }}
                {{ Form::hidden('start_date', request('start_date')) }}
                {{ Form::hidden('end_date', request('end_date')) }}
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
