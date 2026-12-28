@extends('layouts.app')
@php
    $profile = asset(Storage::url('upload/profile/'));
@endphp
@section('page-title')
    {{ __('Guard') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">
                {{ __('Guard') }}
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
                            <h5>{{ __('Guard List') }}</h5>
                        </div>
                        @if (Gate::check('manage guard'))
                            <div class="col-auto d-flex gap-2 flex-wrap justify-content-end">
                                <a class="btn btn-outline-success"
                                    href="{{ route('guard.export.excel', request()->only(['search', 'guard_type', 'client_id', 'is_active'])) }}">
                                    <i class="ti ti-file-export align-text-bottom"></i>{{ __('Export Excel') }}
                                </a>
                                @can('create guard')
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal"
                                    data-bs-target="#guardImportModal">
                                    <i class="ti ti-file-import align-text-bottom"></i>{{ __('Import Guard') }}
                                </button>
                                <a class="btn btn-secondary" href="{{ route('guard.create') }}"
                                    data-title="{{ __('Create Guard') }}"> <i
                                        class="ti ti-circle-plus align-text-bottom"></i>{{ __('Create Guard') }}</a>
                                @endcan
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>{{ __('Import failed') }}:</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>{{ __('Import failed') }}:</strong>
                            <ul class="mb-0 mt-1">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    {{ Form::open(['route' => 'guard.index', 'method' => 'get']) }}
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label small mb-1" for="guard_index_search">{{ __('Search') }}</label>
                            <input type="text" name="search" id="guard_index_search" class="form-control form-control-sm"
                                value="{{ request('search') }}"
                                placeholder="{{ __('Search') }}"
                                title="{{ __('Guard') }} / {{ __('Email') }} / {{ __('Phone Number') }}"
                                maxlength="255" autocomplete="off">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small mb-1" for="guard_index_guard_type">{{ __('Guard Type') }}</label>
                            <select name="guard_type" id="guard_index_guard_type" class="form-control form-control-sm form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($guardTypes as $typeId => $typeName)
                                    <option value="{{ $typeId }}" @selected((string) request('guard_type') === (string) $typeId)>{{ $typeName }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if (($filterClients ?? collect())->isNotEmpty())
                            <div class="col-6 col-md-4 col-lg-2">
                                <label class="form-label small mb-1" for="guard_index_client_id">{{ __('Organization') }}</label>
                                <select name="client_id" id="guard_index_client_id" class="form-control form-control-sm form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($filterClients as $c)
                                        <option value="{{ $c->id }}" @selected((string) request('client_id') === (string) $c->id)>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small mb-1" for="guard_index_is_active">{{ __('Status') }}</label>
                            <select name="is_active" id="guard_index_is_active" class="form-control form-control-sm form-select">
                                <option value="">{{ __('All') }}</option>
                                <option value="1" @selected((string) request('is_active') === '1')>{{ __('Active') }}</option>
                                <option value="0" @selected((string) request('is_active') === '0')>{{ __('Inactive') }}</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="ti ti-filter align-text-bottom"></i> {{ __('Filter') }}
                            </button>
                            <a href="{{ route('guard.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @include('partials.sortable-th', ['col' => 'name', 'label' => __('Guard')])
                                    @include('partials.sortable-th', ['col' => 'email', 'label' => __('Email')])
                                    @include('partials.sortable-th', ['col' => 'phone_number', 'label' => __('Phone Number')])
                                    <th>{{ __('Guard Type') }}</th>
                                    <th>{{ __('Organization') }}</th>
                                    <th>{{ __('City') }}</th>
                                    <th>{{ __('State') }}</th>
                                    <th>{{ __('Country') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Document') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($guards as $guard)
                                    <tr>

                                        <td>
                                            <div class="d-inline-block align-middle">
                                                <div class="overflow-hidden rounded-circle d-inline-block align-top m-r-15" style="width: 40px; height: 40px;">
                                                    <img src="{{ !empty($guard->profile) ? asset(Storage::url('upload/profile')) . '/' . $guard->profile : asset(Storage::url('upload/profile')) . '/avatar.jpg' }}"
                                                        alt="" class="w-100 h-100" style="object-fit: cover; object-position: center;">
                                                </div>
                                                <div class="d-inline-block">
                                                    <h6>{{ $guard->name }}</h6>
                                                    <div class="text-muted m-b-0">
                                                        {{ !empty($guard->guards) ? guardPrefix() . $guard->guards->guard_id : '-' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <td>{{ $guard->email }} </td>
                                        <td>{{ !empty($guard->phone_number) ? $guard->phone_number : '-' }} </td>
                                        <td>{{ !empty($guard->guards) ? optional($guard->guards->types)->name ?? '-' : '-' }}</td>
                                        @php
                                            $orgName = optional(optional($guard->latestSchedulingAsGuard)->clients)->name;
                                        @endphp
                                        <td class="text-break" @if (! empty($orgName)) title="{{ $orgName }}" @endif>
                                            {{ ! empty($orgName) ? \Illuminate\Support\Str::limit((string) $orgName, 40) : '-' }}
                                        </td>
                                        <td>{{ !empty($guard->guards) ? $guard->guards->city : '-' }} </td>
                                        <td>{{ !empty($guard->guards) ? $guard->guards->state : '-' }} </td>
                                        <td>{{ !empty($guard->guards) ? $guard->guards->country : '-' }} </td>
                                        <td>
                                            @if ($guard->is_active)
                                                <span class="badge bg-success">{{ __('Active') }}</span>
                                            @else
                                                <span class="badge bg-danger">{{ __('Inactive') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if (!empty($guard->guards))
                                                <a href="{{ asset(Storage::url('upload/document')) . '/' . $guard->guards->document }}"
                                                    target="_blank"><i data-feather="file"></i></a>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="cart-action">
                                                <form method="post" action="{{ route('guard.destroy', encrypt($guard->id)) }}" class="js-void-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    @can('show guard')
                                                        <a class="avtar avtar-xs btn-link-warning text-warning"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detail') }}"
                                                            href="{{ route('guard.show', \Illuminate\Support\Facades\Crypt::encrypt($guard->id)) }}">
                                                            <i data-feather="eye"></i></a>
                                                    @endcan
                                                    @can('edit guard')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('guard.edit', \Illuminate\Support\Facades\Crypt::encrypt($guard->id)) }}">
                                                            <i data-feather="edit"></i></a>
                                                    @endcan
                                                    @can('delete guard')
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detete') }}"
                                                            href="#"> <i data-feather="trash-2"></i></a>
                                                    @endcan
                                                </form>
                                            </div>

                                        </td>
                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $guards])

                </div>
            </div>
        </div>
    </div>

    @if (Gate::check('create guard'))
        <div class="modal fade" id="guardImportModal" tabindex="-1" aria-labelledby="guardImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="{{ route('guard.import') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="guardImportModalLabel">{{ __('Import Guard') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @if (session('error'))
                                <div class="alert alert-danger mb-3" role="alert">
                                    <strong>{{ __('Cannot import') }}:</strong> {{ session('error') }}
                                </div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger mb-3" role="alert">
                                    <strong>{{ __('Cannot import') }}:</strong>
                                    <ul class="mb-0 mt-1">
                                        @foreach ($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <div class="mb-3">
                                <a href="{{ route('guard.import.template') }}" class="btn btn-outline-secondary w-100">
                                    <i class="ti ti-download align-text-bottom me-1"></i>{{ __('Download Template Excel') }}
                                </a>
                            </div>
                            <div class="mb-3">
                                <label for="import_file" class="form-label">{{ __('Select CSV or Excel File') }}</label>
                                <div class="border rounded d-flex flex-column align-items-center justify-content-center py-4 px-3 text-center" style="min-height: 100px; cursor: pointer; background: var(--bs-body-bg); border-style: dashed !important;" id="importDropzone">
                                    <input type="file" name="import_file" id="import_file" class="d-none" accept=".csv,.xlsx,.xls" required>
                                    <i class="ti ti-file-upload text-muted mb-2" id="importDropIcon"></i>
                                    <span class="small text-muted" id="importDropText">{{ __('Click or drag CSV or Excel file here') }}</span>
                                    <span class="small text-muted mt-1" id="importFileName"></span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="update_existing" id="update_existing" value="1" class="form-check-input">
                                    <label for="update_existing" class="form-check-label">{{ __('Update existing guards when email matches') }}</label>
                                </div>
                            </div>
                            <div class="mb-0">
                                <a class="text-muted text-decoration-none small" data-bs-toggle="collapse" href="#importFormatCollapse">
                                    <i class="ti ti-chevron-down"></i> {{ __('Format & Columns') }}
                                </a>
                                <div class="collapse mt-2 small text-muted" id="importFormatCollapse">
                                    {{ __('Columns') }}: ชื่อ, อีเมล, หมายเลขโทรศัพท์, เพศ, วันเกิด, ส่วนสูง, น้ำหนัก, วันที่เข้าร่วม, จ่ายต่อชั่วโมง, ค่าโอทีต่อวัน, เลขที่, หมู่ที่, ซอย, ถนน, ตำบล, อำเภอ, จังหวัด, รหัสไปรษณีย์, ประเทศ, หมายเหตุ, ชื่อธนาคาร, เลขที่บัญชี, ชื่อเจ้าของบัญชี, เลขประจำตัวผู้เสียภาษีอากร, การหักเงิน<br>
                                    <span class="text-info">{{ __('Address is auto-generated from เลขที่, หมู่ที่, ซอย, ถนน, ตำบล, อำเภอ, จังหวัด, รหัสไปรษณีย์') }}</span><br>
                                    <span class="text-danger">{{ __('Date format: DD/MM/YYYY') }} | {{ __('Gender: ชาย / หญิง (system will convert automatically)') }} | {{ __('Phone: 0894282607 format (66894282607 will be converted)') }}</span><br>
                                    <span class="text-primary">{{ __('Excel template has name prefix, gender and bank name dropdown for easy selection') }}</span><br>
                                    <span class="text-primary">{{ __('Guard import deduction column hint') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-secondary">
                                <i class="ti ti-file-import align-text-bottom me-1"></i>{{ __('Import') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @push('script-page')
        <script>
            (function() {
                var drop = document.getElementById('importDropzone');
                var input = document.getElementById('import_file');
                var text = document.getElementById('importDropText');
                var nameEl = document.getElementById('importFileName');
                var icon = document.getElementById('importDropIcon');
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
                        text.textContent = '{{ __("Click or drag CSV or Excel file here") }}';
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

    @php
        $importResult = session('guard_import_result');
    @endphp
    @if (!empty($importResult))
        <div class="modal fade" id="guardImportResultModal" tabindex="-1" aria-labelledby="guardImportResultModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="guardImportResultModalLabel">{{ __('Import Result') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            @if (!empty($importResult['created_list']))
                                <div class="col-12">
                                    <div class="alert alert-success mb-0">
                                        <strong>{{ __('Created') }}:</strong> {{ $importResult['created_count'] ?? count($importResult['created_list']) }} {{ __('person(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 180px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($importResult['created_list'] as $idx => $p)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">{{ $p['name'] }}<br><small class="text-muted">{{ $p['email'] }}</small></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (!empty($importResult['updated_list']))
                                <div class="col-12">
                                    <div class="alert alert-info mb-0">
                                        <strong>{{ __('Updated') }}:</strong> {{ $importResult['updated_count'] ?? count($importResult['updated_list']) }} {{ __('person(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 180px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($importResult['updated_list'] as $idx => $p)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">{{ $p['name'] }}<br><small class="text-muted">{{ $p['email'] }}</small></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (empty($importResult['created_list']) && empty($importResult['updated_list']) && !empty($importResult['passed_list']))
                                <div class="col-12">
                                    <div class="alert alert-success mb-0">
                                        <strong>{{ __('Passed') }}:</strong> {{ $importResult['passed_count'] }} {{ __('person(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 180px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($importResult['passed_list'] as $idx => $p)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">{{ $p['name'] }}<br><small class="text-muted">{{ $p['email'] }}</small></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (!empty($importResult['failed_list']))
                                <div class="col-12">
                                    <div class="alert alert-danger mb-0">
                                        <strong>{{ __('Failed') }}:</strong> {{ $importResult['failed_count'] }} {{ __('person(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 180px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($importResult['failed_list'] as $idx => $f)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">{{ $f['name'] }} ({{ $f['email'] }})<br><small class="text-danger fw-medium">{{ __('Reason') }}: {{ $f['reason'] }}</small></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>
        @push('script-page')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('guardImportResultModal'));
                modal.show();
            });
        </script>
        @endpush
    @endif

    @if ((session('error') || $errors->any()) && Gate::check('create guard'))
        @push('script-page')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var importModal = document.getElementById('guardImportModal');
                if (importModal) {
                    var modal = new bootstrap.Modal(importModal);
                    modal.show();
                }
            });
        </script>
        @endpush
    @endif

    @push('script-page')
        <script>
            (function() {
                function initGuardIndexFilterSelect2() {
                    if (typeof $ === 'undefined' || !$.fn.select2) {
                        return;
                    }
                    ['#guard_index_guard_type', '#guard_index_client_id'].forEach(function(sel) {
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
                    document.addEventListener('DOMContentLoaded', initGuardIndexFilterSelect2);
                } else {
                    initGuardIndexFilterSelect2();
                }
            })();
        </script>
    @endpush
@endsection
