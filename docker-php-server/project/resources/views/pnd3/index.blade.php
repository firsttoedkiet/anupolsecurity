@extends('layouts.app')
@section('page-title')
    {{ __('ภงด.3') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ภงด.3') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2 flex-wrap">
                        <div class="col-12 col-md">
                            <h5>{{ __('ภงด.3') }} - {{ __('ประวัติการส่งออก') }}</h5>
                        </div>
                        <div class="col-12 col-md-auto">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#exportModal">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('ส่งออก Excel') }}
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <form method="GET" action="{{ route('pnd3.index') }}" class="mb-3">
                        <div class="row g-2 align-items-end flex-wrap">
                            <div class="col-auto">
                                <label class="form-label">{{ __('ปี') }}</label>
                                <select name="year" class="form-control form-select">
                                    <option value="" {{ ($year ?? '') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    @foreach ($years as $y)
                                    <option value="{{ $y }}" {{ ($year ?? '') == $y ? 'selected' : '' }}>{{ $y }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label">{{ __('สถานะเอกสาร') }}</label>
                                <select name="signed_status" class="form-control form-select">
                                    <option value="" {{ ($signedStatus ?? '') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    <option value="attached" {{ ($signedStatus ?? '') === 'attached' ? 'selected' : '' }}>{{ __('แนบแล้ว') }}</option>
                                    <option value="pending" {{ ($signedStatus ?? '') === 'pending' ? 'selected' : '' }}>{{ __('รอแนบ') }}</option>
                                </select>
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
                                    <th>{{ __('ปี') }}</th>
                                    <th>{{ __('เดือน') }}</th>
                                    <th>{{ __('สถานะเอกสาร') }}</th>
                                    <th>{{ __('ชื่อไฟล์') }}</th>
                                    <th>{{ __('วันที่อัปโหลด') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($reports as $report)
                                <tr>
                                    <td>{{ $report->year }}</td>
                                    <td>{{ $report->month_name }}</td>
                                    <td>
                                        @if ($report->signed_attachment || $report->signatory_signature)
                                            <span class="badge text-bg-success">{{ __('แนบแล้ว') }}</span>
                                        @else
                                            <span class="badge text-bg-warning">{{ __('รอแนบ') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($report->signed_attachment)
                                            {{ $report->original_filename ?? $report->signed_attachment }}
                                        @elseif ($report->signatory_signature)
                                            {{ __('ลายเซ็นในระบบ') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ $report->updated_at ? $report->updated_at->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal" data-bs-target="#viewDataModal"
                                            data-year="{{ $report->year }}" data-month="{{ $report->month }}">
                                            <i class="ti ti-eye"></i> {{ __('ดูข้อมูล') }}
                                        </button>
                                        @if ($report->signed_attachment)
                                            <a href="{{ Storage::url('upload/pnd3-report/' . $report->signed_attachment) }}"
                                                target="_blank" class="btn btn-sm btn-success">
                                                <i class="ti ti-file"></i> {{ __('ดูไฟล์') }}
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                                data-bs-toggle="modal" data-bs-target="#uploadSignedModal"
                                                data-year="{{ $report->year }}" data-month="{{ $report->month }}">
                                                <i class="ti ti-upload"></i> {{ __('เปลี่ยนไฟล์') }}
                                            </button>
                                        @elseif ($report->signatory_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($report->signatory_signature))
                                            <a href="{{ asset('storage/' . ltrim($report->signatory_signature, '/')) }}"
                                                target="_blank" class="btn btn-sm btn-outline-secondary">
                                                <i class="ti ti-signature"></i> {{ __('ลายเซ็นเก่า') }}
                                            </a>
                                            <button type="button" class="btn btn-sm btn-warning"
                                                data-bs-toggle="modal" data-bs-target="#uploadSignedModal"
                                                data-year="{{ $report->year }}" data-month="{{ $report->month }}">
                                                <i class="ti ti-upload"></i> {{ __('แนบเอกสาร') }}
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-warning"
                                                data-bs-toggle="modal" data-bs-target="#uploadSignedModal"
                                                data-year="{{ $report->year }}" data-month="{{ $report->month }}">
                                                <i class="ti ti-upload"></i> {{ __('แนบเอกสาร') }}
                                            </button>
                                        @endif
                                        {!! \Collective\Html\FormFacade::open(['method' => 'DELETE', 'route' => ['pnd3.destroy', $report->id], 'class' => 'd-inline']) !!}
                                        <a href="#" class="btn btn-sm btn-outline-danger confirm_dialog"
                                            data-dialog-title="{{ __('ยืนยันการลบ') }}"
                                            data-dialog-text="{{ __('รายการนี้จะถูกลบถาวร คุณต้องการดำเนินการต่อหรือไม่') }}"
                                            title="{{ __('Delete') }}">
                                            <i class="ti ti-trash"></i> {{ __('ลบ') }}
                                        </a>
                                        {!! \Collective\Html\FormFacade::close() !!}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        {{ __('ยังไม่มีรายการ') }} - {{ __('กดปุ่มส่งออก Excel เพื่อสร้างรายการ') }}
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

    {{-- Modal ส่งออก Excel --}}
    <div class="modal fade" id="exportModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ส่งออก Excel') }} - {{ __('ภงด.3') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">{{ __('เลือกรายเดือนที่ต้องการดูข้อมูล ก่อนส่งออกไฟล์ Excel สำหรับนำไปยื่นภงด.3') }}</p>
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-auto">
                            <label class="form-label">{{ __('ปี') }}</label>
                            <select id="exportYear" class="form-select">
                                @foreach ($exportYears as $y)
                                <option value="{{ $y }}" {{ $y == date('Y') ? 'selected' : '' }}>{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label">{{ __('เดือน') }}</label>
                            <select id="exportMonth" class="form-select">
                                @foreach ([1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'] as $m => $name)
                                <option value="{{ $m }}" {{ $m == date('n') ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="button" class="btn btn-secondary" id="btnShowPreview">
                                <i class="ti ti-eye"></i> {{ __('แสดง') }}
                            </button>
                        </div>
                    </div>
                    <div id="exportPreviewArea" class="d-none">
                        <h6 class="mb-2">{{ __('รายการข้อมูลภงด.3') }}</h6>
                        <div class="table-responsive" style="max-height: 300px;">
                            <table class="table table-sm table-hover table-bordered">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="text-center" style="width: 4rem;">{{ __('ลำดับที่') }}</th>
                                        <th>{{ __('เลขประจำตัวผู้เสียภาษีอากร') }}</th>
                                        <th>{{ __('ชื่อ-นามสกุล') }}</th>
                                        <th>{{ __('วันเดือนปีที่จ่าย') }}</th>
                                        <th>{{ __('ประเภทเงินได้') }}</th>
                                        <th class="text-center" title="{{ __('อัตราภาษี 3% ค่าจ้างรับทำงานให้') }}">{{ __('อัตราภาษี (4 2)') }}</th>
                                        <th class="text-end" title="{{ __('จำนวนเงินได้ก่อนหัก (ฐานภาษี)') }}">{{ __('อัตราภาษี (15 2)') }}</th>
                                        <th class="text-end" title="{{ __('ภาษีหัก ณ ที่จ่าย 3%') }}">{{ __('จำนวนเงินที่หัก (15 2)') }}</th>
                                        <th class="text-center" style="width: 4rem;">{{ __('เงื่อนไข') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="exportPreviewBody"></tbody>
                            </table>
                        </div>
                        <p id="exportPreviewEmpty" class="text-muted small mt-2 d-none">{{ __('ไม่พบข้อมูลในเดือนที่เลือก') }}</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <a href="#" id="btnExportExcel" class="btn btn-primary d-none" target="_blank">
                        <i class="ti ti-file-export"></i> {{ __('ส่งออก Excel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal ดูข้อมูล --}}
    <div class="modal fade" id="viewDataModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ดูข้อมูล') }} - {{ __('ภงด.3') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="viewDataLoading" class="text-center py-4">
                        <div class="spinner-border text-secondary" role="status"></div>
                    </div>
                    <div id="viewDataArea" class="d-none">
                        <h6 class="mb-2">{{ __('รายการข้อมูลภงด.3') }}</h6>
                        <div class="table-responsive" style="max-height: 400px;">
                            <table class="table table-sm table-hover table-bordered">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="text-center" style="width: 4rem;">{{ __('ลำดับที่') }}</th>
                                        <th>{{ __('เลขประจำตัวผู้เสียภาษีอากร') }}</th>
                                        <th>{{ __('ชื่อ-นามสกุล') }}</th>
                                        <th>{{ __('วันเดือนปีที่จ่าย') }}</th>
                                        <th>{{ __('ประเภทเงินได้') }}</th>
                                        <th class="text-center" title="{{ __('อัตราภาษี 3% ค่าจ้างรับทำงานให้') }}">{{ __('อัตราภาษี (4 2)') }}</th>
                                        <th class="text-end" title="{{ __('จำนวนเงินได้ก่อนหัก (ฐานภาษี)') }}">{{ __('อัตราภาษี (15 2)') }}</th>
                                        <th class="text-end" title="{{ __('ภาษีหัก ณ ที่จ่าย 3%') }}">{{ __('จำนวนเงินที่หัก (15 2)') }}</th>
                                        <th class="text-center" style="width: 4rem;">{{ __('เงื่อนไข') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="viewDataBody"></tbody>
                            </table>
                        </div>
                        <p id="viewDataEmpty" class="text-muted small mt-2 d-none">{{ __('ไม่พบข้อมูลในเดือนที่เลือก') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal แนบเอกสารที่เซ็นแล้ว --}}
    <div class="modal fade" id="uploadSignedModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบเอกสารที่เซ็นแล้ว') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                {{ \Collective\Html\FormFacade::open(['route' => 'pnd3.upload-signed', 'method' => 'POST', 'enctype' => 'multipart/form-data', 'id' => 'uploadSignedForm']) }}
                <input type="hidden" name="year" id="uploadYear" value="">
                <input type="hidden" name="month" id="uploadMonth" value="">
                <div class="modal-body">
                    <p class="small text-muted mb-3">{{ __('อัปโหลดเอกสารภงด.3 ที่พิมพ์แล้ว (PDF, JPG, PNG สูงสุด 5MB)') }}</p>
                    <div class="mb-0">
                        <label class="form-label">{{ __('ไฟล์เอกสาร') }}</label>
                        <input type="file" name="signed_attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-secondary">{{ __('อัปโหลด') }}</button>
                </div>
                {{ \Collective\Html\FormFacade::close() }}
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
        document.getElementById('uploadSignedModal')?.addEventListener('show.bs.modal', function(e) {
            var btn = e.relatedTarget;
            if (btn && btn.dataset.year && btn.dataset.month) {
                document.getElementById('uploadYear').value = btn.dataset.year;
                document.getElementById('uploadMonth').value = btn.dataset.month;
            }
        });

        document.getElementById('btnShowPreview')?.addEventListener('click', function() {
            var year = document.getElementById('exportYear').value;
            var month = document.getElementById('exportMonth').value;
            var btn = this;
            btn.disabled = true;
            fetch('{{ route("pnd3.preview") }}?year=' + year + '&month=' + month)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    var tbody = document.getElementById('exportPreviewBody');
                    var area = document.getElementById('exportPreviewArea');
                    var emptyMsg = document.getElementById('exportPreviewEmpty');
                    var exportBtn = document.getElementById('btnExportExcel');
                    tbody.innerHTML = '';
                    area.classList.remove('d-none');
                    emptyMsg.classList.add('d-none');
                    if (data.rows && data.rows.length > 0) {
                        data.rows.forEach(function(row) {
                            var name = [row.name_prefix, row.first_name, row.middle_name, row.last_name].filter(Boolean).join(' ').trim();
                            var tr = '<tr><td class="text-center">' + row.seq + '</td><td>' + (row.tax_id || '') + '</td><td>' + name + '</td><td>' + (row.payment_date || '') + '</td><td>' + (row.income_type || '') + '</td><td class="text-center">' + (row.tax_rate_4_2 || '') + '</td><td class="text-end">' + (row.tax_rate_15_2 || '') + '</td><td class="text-end">' + (row.withheld_amount || '') + '</td><td class="text-center">' + (row.condition || '') + '</td></tr>';
                            tbody.insertAdjacentHTML('beforeend', tr);
                        });
                        exportBtn.href = '{{ route("pnd3.export", ["year" => "__Y__", "month" => "__M__"]) }}'.replace('__Y__', year).replace('__M__', month);
                        exportBtn.classList.remove('d-none');
                    } else {
                        emptyMsg.classList.remove('d-none');
                        exportBtn.classList.add('d-none');
                    }
                })
                .catch(function() {
                    document.getElementById('exportPreviewArea').classList.add('d-none');
                    document.getElementById('btnExportExcel').classList.add('d-none');
                })
                .finally(function() {
                    btn.disabled = false;
                });
        });

        document.getElementById('exportModal')?.addEventListener('hidden.bs.modal', function() {
            document.getElementById('exportPreviewArea').classList.add('d-none');
            document.getElementById('btnExportExcel').classList.add('d-none');
        });

        function loadViewData(year, month) {
            var loading = document.getElementById('viewDataLoading');
            var area = document.getElementById('viewDataArea');
            var tbody = document.getElementById('viewDataBody');
            var emptyMsg = document.getElementById('viewDataEmpty');
            loading.classList.remove('d-none');
            area.classList.add('d-none');
            tbody.innerHTML = '';
            fetch('{{ route("pnd3.preview") }}?year=' + year + '&month=' + month)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    loading.classList.add('d-none');
                    area.classList.remove('d-none');
                    if (data.rows && data.rows.length > 0) {
                        data.rows.forEach(function(row) {
                            var name = [row.name_prefix, row.first_name, row.middle_name, row.last_name].filter(Boolean).join(' ').trim();
                            var tr = '<tr><td class="text-center">' + row.seq + '</td><td>' + (row.tax_id || '') + '</td><td>' + name + '</td><td>' + (row.payment_date || '') + '</td><td>' + (row.income_type || '') + '</td><td class="text-center">' + (row.tax_rate_4_2 || '') + '</td><td class="text-end">' + (row.tax_rate_15_2 || '') + '</td><td class="text-end">' + (row.withheld_amount || '') + '</td><td class="text-center">' + (row.condition || '') + '</td></tr>';
                            tbody.insertAdjacentHTML('beforeend', tr);
                        });
                        emptyMsg.classList.add('d-none');
                    } else {
                        emptyMsg.classList.remove('d-none');
                    }
                })
                .catch(function() {
                    loading.classList.add('d-none');
                    area.classList.add('d-none');
                });
        }

        document.getElementById('viewDataModal')?.addEventListener('show.bs.modal', function(e) {
            var btn = e.relatedTarget;
            if (btn && btn.dataset.year && btn.dataset.month) {
                loadViewData(btn.dataset.year, btn.dataset.month);
            }
        });
    </script>
    @endpush
@endsection
