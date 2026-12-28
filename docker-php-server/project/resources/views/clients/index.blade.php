@extends('layouts.app')
@php
    $profile = asset(Storage::url('upload/profile/'));
    $contractStatusLabels = [
        'Pending' => __('รอดำเนินการ'),
        'Runing' => __('กำลังดำเนินการ'),
        'Running' => __('กำลังดำเนินการ'),
        'Completed' => __('สิ้นสุดสัญญา'),
    ];
@endphp
@section('page-title')
    {{ __('client') }}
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
                {{ __('Client') }}
            </a>
        </li>
    </ul>
@endsection

@section('content')
    <style>
        .client-avatar-box {
            width: 40px;
            height: 40px;
            min-width: 40px;
            min-height: 40px;
            flex-shrink: 0;
        }
        .client-initials-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e0ecff 0%, #c7dcff 100%);
            color: #1e40af;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.02em;
            user-select: none;
        }
    </style>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Client List') }}</h5>
                        </div>
                        @if (Gate::check('manage client'))
                            <div class="col-auto d-flex gap-2 flex-wrap justify-content-end">
                                <a class="btn btn-outline-success"
                                    href="{{ route('client.export.excel', request()->only(['search', 'contract_status', 'parameter_zone_id'])) }}">
                                    <i class="ti ti-file-export align-text-bottom"></i>{{ __('Export Excel') }}
                                </a>
                                @can('create client')
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal"
                                    data-bs-target="#clientImportModal">
                                    <i class="ti ti-file-import align-text-bottom"></i>{{ __('Import Client') }}
                                </button>
                                <a class="btn btn-secondary" href="{{ route('client.create') }}"
                                    data-title="{{ __('Create Client') }}"> <i
                                        class="ti ti-circle-plus align-text-bottom"></i>{{ __('Create Client') }}</a>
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
                    {{ Form::open(['route' => 'client.index', 'method' => 'get']) }}
                    <div class="row g-3 align-items-end mb-3">
                        <div class="col-md-3 col-lg-3">
                            <label class="form-label" for="client_index_search">{{ __('Search') }}</label>
                            <input type="text" name="search" id="client_index_search" class="form-control"
                                value="{{ request('search') }}"
                                placeholder="{{ __('Search') }}"
                                title="{{ __('Client') }} / {{ __('Email') }} / {{ __('Phone Number') }}"
                                maxlength="255" autocomplete="off">
                        </div>
                        <div class="col-md-2 col-lg-2">
                            <label class="form-label" for="client_index_contract_status">{{ __('Contract Status') }}</label>
                            <select name="contract_status" id="client_index_contract_status" class="form-control form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($contractStatuses as $key => $label)
                                    <option value="{{ $key }}" {{ (string) request('contract_status') === (string) $key ? 'selected' : '' }}>
                                        {{ $contractStatusLabels[$key] ?? $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 col-lg-3">
                            <label class="form-label" for="client_index_zone">{{ __('Define Zone') }}</label>
                            <select name="parameter_zone_id" id="client_index_zone" class="form-control form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($parameterZones as $z)
                                    <option value="{{ $z->id }}" {{ (string) request('parameter_zone_id') === (string) $z->id ? 'selected' : '' }}>{{ $z->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-auto d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter align-text-bottom"></i>
                                {{ __('Filter') }}
                            </button>
                            <a href="{{ route('client.index') }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Phone Number') }}</th>
                                    <th>{{ __('Contract Start Date') }}</th>
                                    <th>{{ __('Contract End Date') }}</th>
                                    <th>{{ __('Contract Status') }}</th>
                                    <th>{{ __('Define Zone') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($clients as $client)
                                    @php
                                        $clientNameTrimmed = trim((string) ($client->name ?? ''));
                                        $nameParts = preg_split('/\s+/u', $clientNameTrimmed, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                        if (count($nameParts) >= 2) {
                                            $clientInitials = mb_strtoupper(
                                                mb_substr($nameParts[0], 0, 1, 'UTF-8') . mb_substr($nameParts[1], 0, 1, 'UTF-8'),
                                                'UTF-8'
                                            );
                                        } elseif ($clientNameTrimmed !== '') {
                                            $clientInitials = mb_strtoupper(mb_substr($clientNameTrimmed, 0, 2, 'UTF-8'), 'UTF-8');
                                        } else {
                                            $clientInitials = 'CL';
                                        }
                                        $profileFile = trim((string) ($client->profile ?? ''));
                                        $hasProfileImage = $profileFile !== ''
                                            && (Storage::exists('upload/profile/' . $profileFile)
                                                || Storage::disk('public')->exists('upload/profile/' . $profileFile));
                                        $profileImgUrl = $hasProfileImage
                                            ? asset(Storage::url('upload/profile')) . '/' . $profileFile
                                            : '';
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="client-avatar-box overflow-hidden rounded-circle me-3">
                                                    @if ($hasProfileImage)
                                                        <img src="{{ $profileImgUrl }}"
                                                            alt="{{ $client->name }}"
                                                            class="w-100 h-100"
                                                            style="object-fit: cover; object-position: center;"
                                                            onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.classList.remove('d-none'); this.nextElementSibling.classList.add('d-flex'); }">
                                                        <span class="client-initials-avatar d-none align-items-center justify-content-center" aria-hidden="true">{{ $clientInitials }}</span>
                                                    @else
                                                        <span class="client-initials-avatar d-flex align-items-center justify-content-center" aria-hidden="true">{{ $clientInitials }}</span>
                                                    @endif
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $client->name }}</h6>
                                                    <div class="text-muted m-b-0 small">
                                                        {{ !empty($client->clients) ? clientPrefix() . $client->clients->client_id : '-' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <td>{{ $client->email }} </td>
                                        <td>{{ !empty($client->phone_number) ? $client->phone_number : '-' }} </td>
                                        <td>{{ $client->clients ? dateFormat($client->clients->contract_start_date) : '-' }} </td>
                                        <td>{{ $client->clients ? dateFormat($client->clients->contract_end_date) : '-' }} </td>

                                        <td>
                                            @php
                                                $status = $client->clients?->contract_status ?? '-';
                                                if ($status === 'Completed') {
                                                    $color = 'badge text-bg-danger';
                                                } elseif ($status === 'Runing' || $status === 'Running') {
                                                    $color = 'badge text-bg-success';
                                                } elseif ($status === 'Pending') {
                                                    $color = 'badge text-bg-info';
                                                } else {
                                                    $color = 'badge text-bg-secondary';
                                                }
                                                $statusLabel = $contractStatusLabels[$status] ?? $status;
                                            @endphp
                                            <span class="{{ $color }}">{{ $statusLabel }}</span>
                                        </td>
                                        <td>{{ $client->clients?->parameterZone?->name ?? '-' }}</td>
                                        <td>
                                            <div class="cart-action">
                                                {!! Form::open(['method' => 'DELETE', 'class' => 'js-void-form', 'route' => ['client.destroy', encrypt($client->id)]]) !!}
                                                @can('edit client')
                                                    <a class="avtar avtar-xs btn-link-warning text-warning" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Detail') }}"
                                                        href="{{ route('client.show', \Illuminate\Support\Facades\Crypt::encrypt($client->id)) }}">
                                                        <i data-feather="eye"></i></a>
                                                @endcan
                                                @can('edit client')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                        href="{{ route('client.edit', \Illuminate\Support\Facades\Crypt::encrypt($client->id)) }}">
                                                        <i data-feather="edit"></i></a>
                                                @endcan
                                                @can('delete client')
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detete') }}"
                                                        href="#"> <i data-feather="trash-2"></i></a>
                                                @endcan
                                                {!! Form::close() !!}
                                            </div>

                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse

                            </tbody>
                        </table>
                    </div>
                    @if ($clients->hasPages())
                        <div class="d-flex justify-content-end mt-3">
                            {{ $clients->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (Gate::check('create client'))
        <div class="modal fade" id="clientImportModal" tabindex="-1" aria-labelledby="clientImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    {{ Form::open(['url' => route('client.import'), 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                    <div class="modal-header">
                        <h5 class="modal-title" id="clientImportModalLabel">{{ __('Import Client') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <a href="{{ route('client.import.template') }}" class="btn btn-outline-secondary w-100">
                                <i class="ti ti-download align-text-bottom me-1"></i>{{ __('Download Template Excel') }}
                            </a>
                        </div>
                        <div class="mb-3">
                            <label for="client_import_file" class="form-label">{{ __('Select CSV or Excel File') }}</label>
                            <div class="border rounded d-flex flex-column align-items-center justify-content-center py-4 px-3 text-center" style="min-height: 100px; cursor: pointer; background: var(--bs-body-bg); border-style: dashed !important;" id="clientImportDropzone">
                                <input type="file" name="import_file" id="client_import_file" class="d-none" accept=".csv,.xlsx,.xls" required>
                                <i class="ti ti-file-upload text-muted mb-2" id="clientImportDropIcon"></i>
                                <span class="small text-muted" id="clientImportDropText">{{ __('Click or drag CSV or Excel file here') }}</span>
                                <span class="small text-muted mt-1" id="clientImportFileName"></span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="update_existing" id="client_update_existing" value="1" class="form-check-input">
                                <label for="client_update_existing" class="form-check-label">{{ __('Update existing clients when email matches') }}</label>
                            </div>
                        </div>
                        <div class="mb-0">
                            <a class="text-muted text-decoration-none small" data-bs-toggle="collapse" href="#clientImportFormatCollapse">
                                <i class="ti ti-chevron-down"></i> {{ __('Format & Columns') }}
                            </a>
                            <div class="collapse mt-2 small text-muted" id="clientImportFormatCollapse">
                                <strong>ชีตลูกค้า:</strong> ชื่อ, อีเมล, หมายเลขโทรศัพท์, ที่อยู่, เลขประจำตัวผู้เสียภาษี, วันที่เริ่มสัญญา, วันที่สิ้นสุดสัญญา, บันทึกสัญญา, ละติจูด, ลองจิจูด, โซน<br>
                                <strong>ชีตไซต์ (เฉพาะไฟล์ Excel):</strong> ประเภท หลัก/ย่อย, อีเมล (ต้องตรงกับลูกค้าในชีตแรก), ชื่อไซต์หลัก, ชื่อไซต์ย่อย (เฉพาะแถวย่อย), คำแนะนำไซต์, ละติจูด, ลองจิจูด, รัศมี(เมตร) — ใส่แถวประเภท «หลัก» ของแต่ละไซต์ก่อนแถว «ย่อย» ที่สังกัดไซต์นั้น<br>
                                <span class="text-primary">{{ __('Excel template has zone dropdown for easy selection') }}</span><br>
                                <span class="text-muted">{{ __('Contract status is set to Runing automatically') }}</span><br>
                                <span class="text-danger">{{ __('Date format: DD/MM/YYYY') }}</span><br>
                                <span class="text-muted">นำเข้า CSV ใช้ได้เฉพาะข้อมูลลูกค้า หากต้องการนำเข้าไซต์ให้ใช้ไฟล์ .xlsx / .xls</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-secondary">
                            <i class="ti ti-file-import align-text-bottom me-1"></i>{{ __('Import') }}
                        </button>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
        @push('script-page')
        <script>
            (function() {
                var drop = document.getElementById('clientImportDropzone');
                var input = document.getElementById('client_import_file');
                var text = document.getElementById('clientImportDropText');
                var nameEl = document.getElementById('clientImportFileName');
                var icon = document.getElementById('clientImportDropIcon');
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
@endsection
