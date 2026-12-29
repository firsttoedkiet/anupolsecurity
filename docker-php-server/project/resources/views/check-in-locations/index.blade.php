@extends('layouts.app')
@section('page-title')
    {{ __('Check-in Locations') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('check-in.index') }}">{{ __('Check-in') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Locations') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Check-in Locations') }}</h5>
                            <p class="text-muted mb-0">{{ __('Define locations with latitude, longitude and radius for check-in') }}</p>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2 justify-content-end">
                            @can('manage check-in location')
                                <a class="btn btn-outline-secondary" href="{{ route('check-in-location.export') }}">
                                    <i class="ti ti-file-export align-text-bottom"></i>{{ __('Export Locations') }}
                                </a>
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal"
                                    data-bs-target="#checkInLocationImportModal">
                                    <i class="ti ti-file-import align-text-bottom"></i>{{ __('Import Locations') }}
                                </button>
                                <a class="btn btn-secondary" href="{{ route('check-in-location.create') }}">
                                    <i class="ti ti-plus align-text-bottom"></i>
                                    {{ __('Create') }}
                                </a>
                            @endcan
                            <a class="btn btn-primary" href="{{ route('check-in.index') }}">
                                <i class="ti ti-map-pin align-text-bottom"></i>
                                {{ __('Check-in') }}
                            </a>
                            <a class="btn btn-outline-secondary" href="{{ route('check-in.records') }}">
                                <i class="ti ti-list align-text-bottom"></i>
                                {{ __('Records') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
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
                    @if ($locations->isEmpty())
                        <div class="text-center py-5">
                            <i class="ti ti-map-pin-off f-48 text-muted"></i>
                            <p class="mt-3 text-muted">{{ __('No locations defined yet.') }}</p>
                            @can('manage check-in location')
                                <a class="btn btn-secondary" href="{{ route('check-in-location.create') }}">{{ __('Create first location') }}</a>
                            @endcan
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __('Name') }}</th>
                                        <th>{{ __('Latitude') }}</th>
                                        <th>{{ __('Longitude') }}</th>
                                        <th>{{ __('Radius (m)') }}</th>
                                        <th>{{ __('Assigned') }}</th>
                                        <th>{{ __('Responsible (view totals)') }}</th>
                                        <th>{{ __('Head of team') }}</th>
                                        <th>{{ __('Deputy head of team') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th width="120">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($locations as $loc)
                                        <tr>
                                            <td>
                                                <strong>{{ $loc->name }}</strong>
                                                @if ($loc->instruction)
                                                    <br><small class="text-muted">{{ Str::limit($loc->instruction, 50) }}</small>
                                                @endif
                                            </td>
                                            <td>{{ $loc->latitude }}</td>
                                            <td>{{ $loc->longitude }}</td>
                                            <td>{{ $loc->radius }} m</td>
                                            <td>
                                                @if ($loc->assignedUsers->isEmpty())
                                                    <span class="text-muted">{{ __('All') }}</span>
                                                @else
                                                    {{ $loc->assignedUsers->pluck('name')->join(', ') }}
                                                @endif
                                            </td>
                                            <td>
                                                @if ($loc->responsibleUsers->isEmpty())
                                                    <span class="text-muted">—</span>
                                                @else
                                                    {{ $loc->responsibleUsers->pluck('name')->join(', ') }}
                                                @endif
                                            </td>
                                            <td>
                                                {{ $loc->teamLeader?->name ?? '—' }}
                                            </td>
                                            <td>
                                                {{ $loc->deputyTeamLeader?->name ?? '—' }}
                                            </td>
                                            <td>
                                                @if ($loc->is_active)
                                                    <span class="badge bg-success">{{ __('Active') }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @can('manage check-in location')
                                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('check-in-location.edit', $loc) }}">
                                                        <i class="ti ti-edit"></i>
                                                    </a>
                                                    {{ Form::open(['route' => ['check-in-location.destroy', $loc], 'method' => 'delete', 'class' => 'd-inline', 'onsubmit' => 'return confirm("' . __('Are you sure?') . '")']) }}
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                    {{ Form::close() }}
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @can('manage check-in location')
        <div class="modal fade" id="checkInLocationImportModal" tabindex="-1" aria-labelledby="checkInLocationImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="{{ route('check-in-location.import') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="checkInLocationImportModalLabel">{{ __('Import Locations') }}</h5>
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
                                <a href="{{ route('check-in-location.import.template') }}" class="btn btn-outline-secondary w-100">
                                    <i class="ti ti-download align-text-bottom me-1"></i>{{ __('Download Template Excel') }}
                                </a>
                            </div>
                            <div class="mb-3">
                                <label for="cil_import_file" class="form-label">{{ __('Select CSV or Excel File') }}</label>
                                <div class="border rounded d-flex flex-column align-items-center justify-content-center py-4 px-3 text-center" style="min-height: 100px; cursor: pointer; background: var(--bs-body-bg); border-style: dashed !important;" id="cilImportDropzone">
                                    <input type="file" name="import_file" id="cil_import_file" class="d-none" accept=".csv,.xlsx,.xls" required>
                                    <i class="ti ti-file-upload text-muted mb-2" id="cilImportDropIcon"></i>
                                    <span class="small text-muted" id="cilImportDropText">{{ __('Click or drag CSV or Excel file here') }}</span>
                                    <span class="small text-muted mt-1" id="cilImportFileName"></span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="update_existing" id="cil_update_existing" value="1" class="form-check-input">
                                    <label for="cil_update_existing" class="form-check-label">{{ __('Update existing location when name matches') }}</label>
                                </div>
                            </div>
                            <div class="mb-0">
                                <a class="text-muted text-decoration-none small" data-bs-toggle="collapse" href="#cilImportFormatCollapse">
                                    <i class="ti ti-chevron-down"></i> {{ __('Format & Columns') }}
                                </a>
                                <div class="collapse mt-2 small text-muted" id="cilImportFormatCollapse">
                                    {{ __('Required columns') }}: ชื่อ, ละติจูด, ลองจิจูด, รัศมี (เมตร) — {{ __('or') }} name, latitude, longitude, radius.<br>
                                    {{ __('Optional') }}: คำอธิบาย, สถานะ ({{ __('Active') }}/{{ __('Inactive') }}), ลำดับ, อีเมลมอบหมาย, อีเมลผู้รับผิดชอบ ({{ __('comma-separated') }}), อีเมลหัวหน้าชุด, อีเมลรองหัวหน้าชุด.<br>
                                    <span class="text-danger">{{ __('Assignee and responsible emails must belong to users (owner, manager, guard) under your account.') }}</span>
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
                var drop = document.getElementById('cilImportDropzone');
                var input = document.getElementById('cil_import_file');
                var text = document.getElementById('cilImportDropText');
                var nameEl = document.getElementById('cilImportFileName');
                var icon = document.getElementById('cilImportDropIcon');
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
    @endcan

    @php
        $cilImportResult = session('check_in_location_import_result');
    @endphp
    @if (!empty($cilImportResult))
        <div class="modal fade" id="checkInLocationImportResultModal" tabindex="-1" aria-labelledby="checkInLocationImportResultModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="checkInLocationImportResultModalLabel">{{ __('Import Result') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            @if (!empty($cilImportResult['created_list']))
                                <div class="col-12">
                                    <div class="alert alert-success mb-0">
                                        <strong>{{ __('Created') }}:</strong> {{ $cilImportResult['created_count'] ?? count($cilImportResult['created_list']) }} {{ __('location(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 180px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($cilImportResult['created_list'] as $idx => $p)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">{{ $p['name'] }}<br><small class="text-muted">{{ $p['detail'] ?? '' }}</small></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (!empty($cilImportResult['updated_list']))
                                <div class="col-12">
                                    <div class="alert alert-info mb-0">
                                        <strong>{{ __('Updated') }}:</strong> {{ $cilImportResult['updated_count'] ?? count($cilImportResult['updated_list']) }} {{ __('location(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 180px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($cilImportResult['updated_list'] as $idx => $p)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">{{ $p['name'] }}<br><small class="text-muted">{{ $p['detail'] ?? '' }}</small></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (empty($cilImportResult['created_list']) && empty($cilImportResult['updated_list']) && !empty($cilImportResult['passed_list']))
                                <div class="col-12">
                                    <div class="alert alert-success mb-0">
                                        <strong>{{ __('Passed') }}:</strong> {{ $cilImportResult['passed_count'] }} {{ __('location(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 180px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($cilImportResult['passed_list'] as $idx => $p)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">{{ $p['name'] }}<br><small class="text-muted">{{ $p['detail'] ?? '' }}</small></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (!empty($cilImportResult['failed_list']))
                                <div class="col-12">
                                    <div class="alert alert-danger mb-0">
                                        <strong>{{ __('Failed') }}:</strong> {{ $cilImportResult['failed_count'] }} {{ __('row(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 180px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($cilImportResult['failed_list'] as $idx => $f)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">{{ $f['name'] }}<br><small class="text-danger fw-medium">{{ __('Reason') }}: {{ $f['reason'] }}</small></td>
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
                var el = document.getElementById('checkInLocationImportResultModal');
                if (el) {
                    var modal = new bootstrap.Modal(el);
                    modal.show();
                }
            });
        </script>
        @endpush
    @endif

    @if ((session('error') || $errors->any()) && auth()->user()->can('manage check-in location'))
        @push('script-page')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var importModal = document.getElementById('checkInLocationImportModal');
                if (importModal) {
                    var modal = new bootstrap.Modal(importModal);
                    modal.show();
                }
            });
        </script>
        @endpush
    @endif
@endsection
