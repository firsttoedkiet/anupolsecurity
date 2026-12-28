@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')
@section('page-title')
    @if (request()->is('schedulings/today'))
        {{ __('Today Schedulings') }}
    @else
        {{ __('Schedulings') }}
    @endif
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">
                @if (request()->is('schedulings/today'))
                    {{ __('Today Schedulings') }}
                @else
                    {{ __('Schedulings') }}
                @endif
            </a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Scheduling List') }}</h5>
                        </div>
                        @if (Gate::check('create scheduling'))
                            <div class="col-auto d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal"
                                    data-bs-target="#schedulingImportModal">
                                    <i class="ti ti-file-import align-text-bottom"></i>
                                    นำเข้า Excel
                                </button>
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('scheduling.create') }}"
                                    data-title="{{ __('Create Scheduling') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Scheduling') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    @php
                        $schedulingShowBulkDelete = Gate::check('delete scheduling');
                        $schedulingFilterRoute = request()->is('schedulings/today')
                            ? route('today.scheduling')
                            : route('scheduling.index');
                        $schedulingShowFilters = ($filterGuards ?? collect())->isNotEmpty()
                            || ($filterClients ?? collect())->isNotEmpty()
                            || auth()->user()->type !== 'security guard';
                    @endphp
                    @if ($schedulingShowFilters)
                        <form method="GET" action="{{ $schedulingFilterRoute }}" class="mb-3">
                            <div class="row g-2 align-items-end">
                                @if (!request()->is('schedulings/today'))
                                    <div class="col-6 col-md-4 col-lg-2">
                                        <label class="form-label small mb-1" for="scheduling_filter_off_from">{{ __('Start Date') }}</label>
                                        <input type="date" name="off_from" id="scheduling_filter_off_from" class="form-control form-control-sm"
                                            value="{{ request('off_from') }}">
                                    </div>
                                    <div class="col-6 col-md-4 col-lg-2">
                                        <label class="form-label small mb-1" for="scheduling_filter_off_to">{{ __('End Date') }}</label>
                                        <input type="date" name="off_to" id="scheduling_filter_off_to" class="form-control form-control-sm"
                                            value="{{ request('off_to') }}">
                                    </div>
                                @endif
                                @if (($filterClients ?? collect())->isNotEmpty())
                                    <div class="col-6 col-md-4 col-lg-2">
                                        <label class="form-label small mb-1" for="scheduling_filter_client_id">{{ __('Client') }}</label>
                                        <select name="client_id" id="scheduling_filter_client_id" class="form-control form-control-sm form-select">
                                            <option value="">{{ __('All') }}</option>
                                            @foreach ($filterClients as $c)
                                                <option value="{{ $c->id }}" @selected(request('client_id') == $c->id)>{{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                @if (($filterGuards ?? collect())->isNotEmpty())
                                    <div class="col-6 col-md-4 col-lg-2">
                                        <label class="form-label small mb-1" for="scheduling_filter_guard_id">{{ __('Guard Name') }}</label>
                                        <select name="guard_id" id="scheduling_filter_guard_id" class="form-control form-control-sm form-select">
                                            <option value="">{{ __('All') }}</option>
                                            @foreach ($filterGuards as $g)
                                                <option value="{{ $g->id }}" @selected(request('guard_id') == $g->id)>{{ $g->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="col-6 col-md-4 col-lg-2">
                                    <label class="form-label small mb-1" for="scheduling_filter_duty_time">{{ __('Duty') }}</label>
                                    <select name="duty_time" id="scheduling_filter_duty_time" class="form-control form-control-sm form-select">
                                        <option value="">{{ __('All') }}</option>
                                        @foreach ($duty_times as $dutyId => $dutyTitle)
                                            @if ($dutyId !== '')
                                                <option value="{{ $dutyId }}" @selected(request('duty_time') == $dutyId)>{{ $dutyTitle }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="ti ti-filter align-text-bottom"></i> {{ __('Filter') }}
                                    </button>
                                    <a href="{{ $schedulingFilterRoute }}" class="btn btn-outline-secondary btn-sm">{{ __('Clear') }}</a>
                                </div>
                            </div>
                        </form>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>นำเข้าไม่สำเร็จ:</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if (session('info'))
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            {{ session('info') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>นำเข้าไม่สำเร็จ:</strong>
                            <ul class="mb-0 mt-1">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if ($schedulingShowBulkDelete)
                        <form id="scheduling-bulk-delete-form" action="{{ route('scheduling.bulk-destroy') }}" method="POST"
                            class="mb-3 d-flex flex-wrap align-items-center gap-2">
                            @csrf
                            <span class="text-muted small">เลือกรายการแล้วกดลบ</span>
                            <button type="submit" class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('ต้องการลบรายการที่เลือกทั้งหมดหรือไม่?');">
                                <i class="ti ti-trash"></i> ลบที่เลือก
                            </button>
                        </form>
                    @endif
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @if ($schedulingShowBulkDelete)
                                        <th class="text-center" style="width: 1%">
                                            <input type="checkbox" id="scheduling-bulk-select-all" class="form-check-input"
                                                title="เลือกทั้งหมด" aria-label="เลือกทั้งหมด">
                                        </th>
                                    @endif
                                    <th>{{ __('Guard Name') }}</th>
                                    <th>{{ __('Client Name') }}</th>
                                    <th>{{ __('Client Location') }}</th>
                                    <th>{{ __('Duty') }}</th>
                                    @if (!request()->is('schedulings/today'))
                                        <th>{{ __('Start Date') }}</th>
                                        <th>{{ __('End Date') }}</th>
                                    @endif
                                    @if (Gate::check('edit scheduling') || Gate::check('delete scheduling'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $holidayDates = \App\Models\HrRecord::tenant()->where('kind','holiday')
                                        ->get(['starts'])->map(fn($h)=>$h->starts->toDateString())->unique();
                                    $holidayList = \App\Support\HolidayCatalog::rows(parentId());
                                @endphp
                                @foreach ($schedulings as $scheduling)
                                    @php
                                        // TOR SYS-05b: ติดป้ายวันหยุดที่ทับช่วงสเวด (owner: ป้ายเตือนอย่างเดียว ไม่บล็อก)
                                        $rangeHolidays = [];
                                        if ($holidayList !== [] && $scheduling->start_date && $scheduling->end_date) {
                                            $sd = \Carbon\Carbon::parse($scheduling->start_date)->toDateString();
                                            $ed = \Carbon\Carbon::parse($scheduling->end_date)->toDateString();
                                            $rangeHolidays = array_values(array_filter($holidayList, fn ($h) => $h['date'] >= $sd && $h['date'] <= $ed));
                                        }
                                    @endphp
                                    <tr>
                                        @if ($schedulingShowBulkDelete)
                                            <td class="text-center">
                                                <input type="checkbox" form="scheduling-bulk-delete-form" name="ids[]"
                                                    value="{{ encrypt($scheduling->id) }}"
                                                    class="form-check-input scheduling-bulk-cb"
                                                    aria-label="{{ __('Detete') }}">
                                            </td>
                                        @endif
                                        <td>{{ $scheduling->guard_name }} </td>
                                        <td>{{ $scheduling->client_name }} </td>
                                        <td>{{ $scheduling->location }} </td>
                                        <td>{{ $scheduling->duty_name }}
                                            @foreach (array_slice($rangeHolidays, 0, 2) as $h)
                                                <span class="badge bg-info-subtle text-info ms-1" title="{{ __('วันหยุดบริษัท — ทำงานปกติ/หยุดตาม setting หน้างาน') }}">🏷 {{ $h['name'] }}</span>
                                            @endforeach
                                            @if (count($rangeHolidays) > 2)
                                                <span class="text-info small">+{{ count($rangeHolidays) - 2 }}</span>
                                            @endif
                                        </td>
                                        @if (!request()->is('schedulings/today'))
                                            <td>{{ dateFormat($scheduling->start_date) }} </td>
                                            <td>{{ dateFormat($scheduling->end_date) }}
                                                @php
                                                    $fromDay = substr((string)$scheduling->start_date,0,10);
                                                    $toDay = substr((string)$scheduling->end_date,0,10);
                                                    $holidayShifts = $holidayDates->filter(fn($day)=>$day >= $fromDay && $day <= $toDay);
                                                @endphp
                                                @if($holidayShifts->isNotEmpty())
                                                    <small class="d-block text-warning" title="{{ $holidayShifts->implode(', ') }}">ตรงวันหยุดบริษัท {{ $holidayShifts->count() }} วัน</small>
                                                @endif
                                            </td>
                                        @endif
                                        @if (Gate::check('edit scheduling') || Gate::check('delete scheduling'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['scheduling.destroy', encrypt($scheduling->id)]]) !!}
                                                    @if (Gate::check('edit scheduling'))
                                                        <button type="button" class="avtar avtar-xs btn-link-info text-info border-0 bg-transparent p-0 scheduling-insert-open"
                                                            data-bs-toggle="modal" data-bs-target="#schedulingInsertModal"
                                                            title="{{ __('Insert work') }}"
                                                            data-post-url="{{ route('scheduling.insert', encrypt($scheduling->id)) }}"
                                                            data-range-start="{{ $scheduling->start_date }}"
                                                            data-range-end="{{ $scheduling->end_date }}">
                                                            <i data-feather="calendar"></i>
                                                        </button>
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal" data-bs-toggle="tooltip"
                                                            data-size="lg" data-bs-original-title="{{ __('Edit') }}"
                                                            href="#"
                                                            data-url="{{ route('scheduling.edit', encrypt($scheduling->id)) }}"
                                                            data-title="{{ __('Edit Scheduling') }}"> <i
                                                                data-feather="edit"></i></a>
                                                    @endif
                                                    @if (Gate::check('delete scheduling'))
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
                                                    @endif
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $schedulings])

                </div>
            </div>
        </div>
    </div>

    @if (Gate::check('create scheduling'))
        <div class="modal fade" id="schedulingImportModal" tabindex="-1" aria-labelledby="schedulingImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    {{ Form::open(['url' => route('scheduling.import'), 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                    <div class="modal-header">
                        <h5 class="modal-title" id="schedulingImportModalLabel">นำเข้าตารางงาน (Excel / CSV)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <a href="{{ route('scheduling.import.template') }}" class="btn btn-outline-secondary w-100">
                                <i class="ti ti-download align-text-bottom me-1"></i>ดาวน์โหลดเทมเพลต Excel
                            </a>
                        </div>
                        <div class="mb-3">
                            <label for="scheduling_import_file" class="form-label">เลือกไฟล์ CSV หรือ Excel</label>
                            <div class="border rounded d-flex flex-column align-items-center justify-content-center py-4 px-3 text-center" style="min-height: 100px; cursor: pointer; background: var(--bs-body-bg); border-style: dashed !important;" id="schedulingImportDropzone">
                                <input type="file" name="import_file" id="scheduling_import_file" class="d-none" accept=".csv,.xlsx,.xls" required>
                                <i class="ti ti-file-upload text-muted mb-2" id="schedulingImportDropIcon"></i>
                                <span class="small text-muted" id="schedulingImportDropText">คลิกหรือลากไฟล์มาวางที่นี่</span>
                                <span class="small text-muted mt-1" id="schedulingImportFileName"></span>
                            </div>
                        </div>
                        <div class="mb-0">
                            <a class="text-muted text-decoration-none small" data-bs-toggle="collapse" href="#schedulingImportFormatCollapse">
                                <i class="ti ti-chevron-down"></i> รูปแบบคอลัมน์
                            </a>
                            <div class="collapse mt-2 small text-muted" id="schedulingImportFormatCollapse">
                                <strong>แบบง่าย:</strong> ใส่เฉพาะคอลัมน์ในแผ่น «ตารางงาน» — รปภ.และลูกค้าใส่ได้ทั้ง <strong>อีเมลหรือเบอร์โทร</strong> (อย่างใดอย่างหนึ่ง)<br>
                                <strong>ไซต์:</strong> พิมพ์ชื่อไซต์ หรือใส่<strong>รหัสไซต์</strong> (ตัวเลขในคอลัมน์ «รหัสไซต์» ที่หน้า ลูกค้า &gt; รายละเอียด &gt; ตาราง Availability แถวไซต์หลัก)<br>
                                <strong>ชื่อกะ:</strong> ต้องตรงกับเมนู «เวลาปฏิบัติงาน»<br>
                                <span class="text-danger">วันที่: วัน/เดือน/ปี เช่น 01/03/2026 หรือ 2026-03-01 (ปี พ.ศ. &gt; 2400 แปลงเป็น ค.ศ. อัตโนมัติ)</span><br>
                                <span class="text-muted">มีแผ่น «วิธีใช้» ในไฟล์เทมเพลต — อ่านทีละขั้นได้</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-secondary">
                            <i class="ti ti-file-import align-text-bottom me-1"></i>นำเข้า
                        </button>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
        @push('script-page')
        <script>
            (function() {
                var drop = document.getElementById('schedulingImportDropzone');
                var input = document.getElementById('scheduling_import_file');
                var text = document.getElementById('schedulingImportDropText');
                var nameEl = document.getElementById('schedulingImportFileName');
                var icon = document.getElementById('schedulingImportDropIcon');
                if (!drop || !input) return;
                drop.onclick = function() { input.click(); };
                input.onchange = function() {
                    var f = input.files[0];
                    if (f) {
                        text.textContent = f.name;
                        nameEl.textContent = '';
                        icon.className = 'ti ti-file-check text-success mb-2';
                        drop.classList.add('border-success');
                    } else {
                        text.textContent = 'คลิกหรือลากไฟล์มาวางที่นี่';
                        nameEl.textContent = '';
                        icon.className = 'ti ti-file-upload text-muted mb-2';
                        drop.classList.remove('border-success');
                    }
                };
                drop.ondragover = function(e) { e.preventDefault(); drop.classList.add('border-secondary'); };
                drop.ondragleave = function() { drop.classList.remove('border-secondary'); };
                drop.ondrop = function(e) {
                    e.preventDefault();
                    drop.classList.remove('border-secondary');
                    if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; input.dispatchEvent(new Event('change')); }
                };
            })();
        </script>
        @endpush
    @endif

    @if (Gate::check('edit scheduling'))
        <div class="modal fade" id="schedulingInsertModal" tabindex="-1" aria-labelledby="schedulingInsertModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    {{ Form::open(['url' => old('insert_post_url', '#'), 'method' => 'post', 'id' => 'schedulingInsertForm']) }}
                    @csrf
                    <input type="hidden" name="insert_context_url" value="{{ old('insert_context_url', request()->fullUrl()) }}">
                    <input type="hidden" name="insert_post_url" id="scheduling_insert_post_url_field"
                        value="{{ old('insert_post_url') }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="schedulingInsertModalLabel">{{ __('Insert work') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3" id="schedulingInsertRangeHint"></p>
                        @if ($errors->any() && old('insert_post_url'))
                            <div class="alert alert-danger small">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="row">
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('insert_start', __('Insert start date'), ['class' => 'form-label']) }}
                                {{ Form::date('insert_start', old('insert_start'), ['class' => 'form-control', 'required' => true]) }}
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('insert_end', __('Insert end date'), ['class' => 'form-label']) }}
                                {{ Form::date('insert_end', old('insert_end'), ['class' => 'form-control', 'required' => true]) }}
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('client', __('Client'), ['class' => 'form-label']) }}
                                {!! Form::select('client', $clients, old('client'), [
                                    'class' => 'form-control basic-select',
                                    'required' => true,
                                    'id' => 'scheduling_insert_client',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('location', __('location'), ['class' => 'form-label']) }}
                                <div class="scheduling_insert_location_div" id="scheduling_insert_location_div">
                                    <select class="form-control hidesearch" id="scheduling_insert_location" name="location"
                                        required>
                                        <option value="">{{ __('Select location') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('duty_time', __('duty time'), ['class' => 'form-label']) }}
                                {!! Form::select('duty_time', $duty_times, old('duty_time'), [
                                    'class' => 'form-control basic-select hidesearch',
                                    'required' => true,
                                    'id' => 'scheduling_insert_duty',
                                ]) !!}
                            </div>
                            <div class="form-group col-12 mb-3">
                                {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
                                {{ Form::textarea('notes', old('notes'), ['class' => 'form-control', 'rows' => 2]) }}
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
        @push('script-page')
            <script>
                (function() {
                    var modalEl = document.getElementById('schedulingInsertModal');
                    if (!modalEl) return;
                    modalEl.addEventListener('show.bs.modal', function(event) {
                        var btn = event.relatedTarget;
                        var form = document.getElementById('schedulingInsertForm');
                        var hint = document.getElementById('schedulingInsertRangeHint');
                        var postField = document.getElementById('scheduling_insert_post_url_field');
                        if (btn && btn.getAttribute('data-post-url') && form) {
                            var u = btn.getAttribute('data-post-url');
                            form.setAttribute('action', u);
                            if (postField) postField.value = u;
                        }
                        if (hint && btn) {
                            var rs = btn.getAttribute('data-range-start') || '';
                            var re = btn.getAttribute('data-range-end') || '';
                            hint.textContent = rs && re ?
                                '{{ __('Original assignment') }}: ' + rs + ' — ' + re :
                                '';
                        }
                    });
                    @if (old('insert_post_url'))
                    document.addEventListener('DOMContentLoaded', function() {
                        var m = new bootstrap.Modal(modalEl);
                        m.show();
                    });
                    @endif
                })();
            </script>
        @endpush
    @endif
@endsection

@push('script-page')
    <script>
        (function() {
            function initSchedulingBulkSelectAll() {
                var master = document.getElementById('scheduling-bulk-select-all');
                if (!master) {
                    return;
                }
                var boxes = function() {
                    return document.querySelectorAll('input.scheduling-bulk-cb');
                };
                master.addEventListener('change', function() {
                    boxes().forEach(function(cb) {
                        cb.checked = master.checked;
                    });
                });
                boxes().forEach(function(cb) {
                    cb.addEventListener('change', function() {
                        var list = boxes();
                        var allChecked = list.length > 0;
                        list.forEach(function(b) {
                            if (!b.checked) {
                                allChecked = false;
                            }
                        });
                        master.checked = allChecked;
                    });
                });
                var form = document.getElementById('scheduling-bulk-delete-form');
                if (form) {
                    form.addEventListener('submit', function(e) {
                        var checked = document.querySelectorAll('input.scheduling-bulk-cb:checked');
                        if (checked.length === 0) {
                            e.preventDefault();
                            alert('กรุณาเลือกอย่างน้อย 1 รายการ');
                        }
                    });
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSchedulingBulkSelectAll);
            } else {
                initSchedulingBulkSelectAll();
            }
        })();
        (function() {
            function initSchedulingFilterSelect2() {
                if (typeof $ === 'undefined' || !$.fn.select2) {
                    return;
                }
                ['#scheduling_filter_client_id', '#scheduling_filter_guard_id', '#scheduling_filter_duty_time'].forEach(function(sel) {
                    var $el = $(sel);
                    if (!$el.length) {
                        return;
                    }
                    if ($el.hasClass('select2-hidden-accessible')) {
                        $el.select2('destroy');
                    }
                    $el.select2({
                        width: '100%',
                        placeholder: @json(__('All')),
                        allowClear: true,
                        dropdownParent: $el.closest('form'),
                    });
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSchedulingFilterSelect2);
            } else {
                initSchedulingFilterSelect2();
            }
        })();
    </script>
    <script>
        $(document).on("change", "#client", function(e) {
            var csrf = $("meta[name=csrf-token]").attr("content");
            var value = $(this).val();
            var action = $(this).data("url");
            $.ajax({
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: "{{ route('client.location') }}",
                data: {
                    value: value,
                },

                success: function(response) {
                    $('.location').empty(); // Clear previous options
                    var locationDropdown = `<select class="form-control hidesearch location" id="location" name="location">
                                `;

                    $.each(response.location, function(key, value) {
                        locationDropdown += `<option value="${key}">${value}</option>`;
                    });

                    locationDropdown += `</select>`;

                    $('.location_div').html(locationDropdown);

                    // Reinitialize Choices.js for the new select element
                   select2();
                }


            });
        });
        $(document).on("change", "#scheduling_insert_client", function() {
            var value = $(this).val();
            var preselect = $(this).data('preselect-location');
            $.ajax({
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: "{{ route('client.location') }}",
                data: {
                    value: value,
                },
                success: function(response) {
                    var opts = '<option value="">{{ __('Select location') }}</option>';
                    $.each(response.location, function(key, val) {
                        opts += '<option value="' + key + '">' + val + '</option>';
                    });
                    $('#scheduling_insert_location_div').html(
                        '<select class="form-control hidesearch" id="scheduling_insert_location" name="location" required>' +
                        opts + '</select>');
                    if (preselect) {
                        $('#scheduling_insert_location').val(String(preselect));
                        $('#scheduling_insert_client').removeData('preselect-location');
                    }
                    if (typeof select2 === 'function') {
                        select2();
                    }
                }
            });
        });
        @if (old('client') && old('insert_post_url'))
        $(function() {
            var cid = @json(old('client'));
            var lid = @json(old('location'));
            if (cid) {
                $('#scheduling_insert_client').data('preselect-location', lid);
                $('#scheduling_insert_client').val(String(cid)).trigger('change');
            }
        });
        @endif
    </script>
@endpush
