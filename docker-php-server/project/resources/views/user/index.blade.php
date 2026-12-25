@extends('layouts.app')
@php
    $profile = asset(Storage::url('upload/profile/'));
    $patrolRoleName = config('patrol.role_name', 'Patrol');
@endphp
@section('page-title')
    @if (\Auth::user()->type == 'super admin')
        {{ __('Customer') }}
    @else
        {{ __('User') }}
    @endif
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item" aria-current="page">
        @if (\Auth::user()->type == 'super admin')
            {{ __('Customers') }}
        @else
            {{ __('Users') }}
        @endif
    </li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>
                                @if (\Auth::user()->type == 'super admin')
                                    {{ __('Customer List') }}
                                @else
                                    {{ __('User List') }}
                                @endif
                            </h5>
                        </div>
                        @if (Gate::check('manage user'))
                            <div class="col-auto d-flex flex-wrap gap-2 justify-content-end">
                                <a class="btn btn-outline-success" href="{{ route('users.export.excel') }}">
                                    <i class="ti ti-file-export align-text-bottom"></i>{{ __('Export Excel') }}
                                </a>
                                @can('create user')
                                @if (\Auth::user()->type != 'super admin')
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal"
                                        data-bs-target="#userImportModal">
                                        <i class="ti ti-file-import align-text-bottom"></i>{{ __('Import User') }}
                                    </button>
                                @endif
                                <a href="#" class="btn btn-secondary customModal" data-size="lg"
                                    data-url="{{ route('users.create') }}"
                                    data-title=" @if (\Auth::user()->type == 'super admin') {{ __('Create Customer') }}
                                @else
                                    {{ __('Create User') }} @endif">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    @if (\Auth::user()->type == 'super admin')
                                        {{ __('Create Customer') }}
                                    @else
                                        {{ __('Create User') }}
                                    @endif
                                </a>
                                @endcan
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {!! session('success') !!}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    <div class="dt-responsive table-responsive">
                        @include('partials.list-search-form', ['action' => route('users.index'), 'placeholder' => __('Name, email or phone number')])
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @include('partials.sortable-th', ['col' => 'name', 'label' => __('User Profile')])
                                    @include('partials.sortable-th', ['col' => 'email', 'label' => __('Email')])
                                    @if (\Auth::user()->type == 'super admin')
                                        <th>{{ __('Active Package') }}</th>
                                        <th>{{ __('Package Due Date') }}</th>
                                    @else
                                        <th>{{ __('Assign Role') }}</th>
                                    @endif
                                    @include('partials.sortable-th', ['col' => 'is_active', 'label' => __('Status')])
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0 wid-40">
                                                    <img class="img-radius img-fluid wid-40"
                                                        src="{{ !empty($user->profile) ? asset(Storage::url('upload/profile')) . '/' . $user->profile : asset(Storage::url('upload/profile')) . '/avatar.jpg' }}"
                                                        alt="User image">
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h5 class="mb-1">
                                                        {{ $user->name }}

                                                    </h5>
                                                    <p class="text-muted f-12 mb-0">
                                                        {{ !empty($user->phone_number) ? $user->phone_number : '' }} </p>
                                                </div>
                                            </div>

                                        </td>

                                        <td>{{ $user->email }} </td>
                                        @if (\Auth::user()->type == 'super admin')
                                            <td>{{ !empty($user->subscriptions) ? $user->subscriptions->title : '-' }}
                                            </td>
                                            <td>{{ !empty($user->subscription_expire_date) ? dateFormat($user->subscription_expire_date) : __('Unlimited') }}
                                            </td>
                                        @else
                                            <td>{{ ucfirst($user->type) }} </td>
                                        @endif
                                        <td>
                                            @if ($user->is_active)
                                                <span class="badge bg-success">{{ __('Active') }}</span>
                                            @else
                                                <span class="badge bg-danger">{{ __('Inactive') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="cart-action">
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['users.destroy', encrypt($user->id)]]) !!}
                                                @if (Auth::user()->canImpersonate())
                                                    <a class=" avtar avtar-xs btn-link-info text-info"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Continue as Customer') }}"
                                                        href="{{ route('impersonate', $user->id) }}"> <i
                                                            data-feather="log-in"></i></a>
                                                @endif
                                                @php
                                                    $isPatrolUser = ($user->roles ?? collect())->contains('name', $patrolRoleName);
                                                    $canViewUserProfile = \Auth::user()->type != 'super admin'
                                                        && (Gate::check('manage user') || Gate::check('show user') || Gate::check('manage patrol work') || Gate::check('show patrol work'));
                                                @endphp
                                                @if ($canViewUserProfile)
                                                    <a class="avtar avtar-xs btn-link-warning text-warning customModal"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('User profile history') }}"
                                                        href="#"
                                                        data-size="xl"
                                                        data-url="{{ route('patrol-user-history.profile-modal', $user->id) }}"
                                                        data-title="{{ __('User profile history') }} — {{ $user->name }}">
                                                        <i data-feather="eye"></i></a>
                                                @elseif(Gate::check('show user') || Gate::check('manage user'))
                                                    <a class="avtar avtar-xs btn-link-warning text-warning"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Show') }}"
                                                        href="{{ route('users.show', encrypt($user->id)) }}"
                                                        data-title="{{ __('Edit User') }}"> <i data-feather="eye"></i></a>
                                                @endif
                                                @if ($isPatrolUser && (Gate::check('manage patrol work') || Gate::check('show patrol work') || Gate::check('manage user')))
                                                    <a class="avtar avtar-xs btn-link-info text-info"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Patrol history detail') }}"
                                                        href="{{ route('patrol-user-history.show', $user->id) }}">
                                                        <i data-feather="map-pin"></i></a>
                                                @endif
                                                @can('edit user')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                        data-bs-toggle="tooltip" data-size="lg"
                                                        data-bs-original-title="{{ __('Edit') }}" href="#"
                                                        data-url="{{ route('users.edit', encrypt($user->id)) }}"
                                                        data-title="{{ __('Edit User') }}"> <i data-feather="edit"></i></a>
                                                @endcan
                                                @can('delete user')
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detete') }}"
                                                        href="#"> <i data-feather="trash-2"></i></a>
                                                @endcan
                                                {!! Form::close() !!}
                                            </div>

                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $users])

                </div>
            </div>
        </div>
    </div>

    @if (Gate::check('create user') && \Auth::user()->type != 'super admin')
        <div class="modal fade" id="userImportModal" tabindex="-1" aria-labelledby="userImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    {{ Form::open(['route' => 'users.import', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                    <div class="modal-header">
                        <h5 class="modal-title" id="userImportModalLabel">{{ __('Import User') }}</h5>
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
                        <p class="small text-muted mb-3">{{ __('In the template, column บทบาท has a dropdown to pick a role (same as bank selection in guard import).') }}</p>
                        <div class="mb-3">
                            <a href="{{ route('users.import.template') }}" class="btn btn-outline-secondary w-100">
                                <i class="ti ti-download align-text-bottom me-1"></i>{{ __('Download Template Excel') }}
                            </a>
                        </div>
                        <div class="mb-3">
                            <label for="user_import_file" class="form-label">{{ __('Select CSV or Excel File') }}</label>
                            <div class="border rounded d-flex flex-column align-items-center justify-content-center py-4 px-3 text-center" style="min-height: 100px; cursor: pointer; background: var(--bs-body-bg); border-style: dashed !important;" id="userImportDropzone">
                                <input type="file" name="import_file" id="user_import_file" class="d-none" accept=".csv,.xlsx,.xls" required>
                                <i class="ti ti-file-upload text-muted mb-2" id="userImportDropIcon"></i>
                                <span class="small text-muted" id="userImportDropText">{{ __('Click or drag CSV or Excel file here') }}</span>
                                <span class="small text-muted mt-1" id="userImportFileName"></span>
                            </div>
                        </div>
                        <div class="mb-0">
                            <a class="text-muted text-decoration-none small" data-bs-toggle="collapse" href="#userImportFormatCollapse">
                                <i class="ti ti-chevron-down"></i> {{ __('Format & Columns') }}
                            </a>
                            <div class="collapse mt-2 small text-muted" id="userImportFormatCollapse">
                                {{ __('Required columns') }}: {{ __('Name') }} (ชื่อ / name), {{ __('Email') }} (อีเมล / email), <strong>{{ __('Role') }}</strong> (บทบาท / role) — {{ __('role name in system (e.g. manager, owner) or numeric role ID; required every row') }}.<br>
                                {{ __('Optional') }}: {{ __('Password') }} (รหัสผ่าน / password) — {{ __('if empty a random password will be generated') }}.<br>
                                {{ __('Phone Number') }} (หมายเลขโทรศัพท์ / phone_number).<br>
                                {{ __('Optional') }}: {{ __('Bank Account Number') }} (เลขที่บัญชี / bank_account_number), {{ __('Bank Holder Name') }} (ชื่อเจ้าของบัญชี / bank_account_holder).<br>
                                <span class="text-primary">{{ __('User import deduction column hint') }}</span><br>
                                <span class="text-muted">{{ __('Status column hint user import') }}</span>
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
                var drop = document.getElementById('userImportDropzone');
                var input = document.getElementById('user_import_file');
                var text = document.getElementById('userImportDropText');
                var nameEl = document.getElementById('userImportFileName');
                var icon = document.getElementById('userImportDropIcon');
                if (!drop || !input) return;
                function setFile(file) {
                    if (!file) return;
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(file);
                        input.files = dt.files;
                    } catch (e) {}
                    if (nameEl) nameEl.textContent = file.name;
                    if (text) text.textContent = '';
                    if (icon) icon.className = 'ti ti-file-check text-success mb-2';
                }
                drop.addEventListener('click', function() { input.click(); });
                input.addEventListener('change', function() {
                    if (input.files && input.files[0]) {
                        setFile(input.files[0]);
                        drop.classList.add('border-success');
                    } else {
                        drop.classList.remove('border-success');
                    }
                });
                ['dragenter', 'dragover'].forEach(function(ev) {
                    drop.addEventListener(ev, function(e) { e.preventDefault(); e.stopPropagation(); drop.classList.add('border-primary'); });
                });
                ['dragleave', 'drop'].forEach(function(ev) {
                    drop.addEventListener(ev, function(e) { e.preventDefault(); e.stopPropagation(); drop.classList.remove('border-primary'); });
                });
                drop.addEventListener('drop', function(e) {
                    var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
                    if (f) setFile(f);
                });
            })();
        </script>
        @endpush
    @endif

    @php $userImportResult = session('user_import_result'); @endphp
    @if (!empty($userImportResult) && is_array($userImportResult))
        <div class="modal fade" id="userImportResultModal" tabindex="-1" aria-labelledby="userImportResultModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="userImportResultModalLabel">{{ __('Import Result') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            @if (!empty($userImportResult['created_list']))
                                <div class="col-12">
                                    <div class="alert alert-success mb-0">
                                        <strong>{{ __('Created') }}:</strong> {{ $userImportResult['created_count'] ?? count($userImportResult['created_list']) }} {{ __('person(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 220px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($userImportResult['created_list'] as $idx => $p)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">
                                                                {{ $p['name'] ?? '' }}<br>
                                                                <small class="text-muted">{{ $p['email'] ?? '' }}</small>
                                                                @if (!empty($p['role']))<br><small class="text-muted">{{ ucfirst($p['role']) }}</small>@endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (!empty($userImportResult['failed_list']))
                                <div class="col-12">
                                    <div class="alert alert-danger mb-0">
                                        <strong>{{ __('Failed') }}:</strong> {{ $userImportResult['failed_count'] ?? count($userImportResult['failed_list']) }} {{ __('person(s)') }}
                                        <div class="mt-2 overflow-auto" style="max-height: 220px;">
                                            <table class="table table-sm table-borderless mb-0 small">
                                                <tbody>
                                                    @foreach ($userImportResult['failed_list'] as $idx => $f)
                                                        <tr>
                                                            <td class="py-1 text-nowrap" style="width: 1%;">{{ $idx + 1 }}.</td>
                                                            <td class="py-1">
                                                                @if (($f['row'] ?? 0) > 0)
                                                                    {{ __('Row') }} {{ $f['row'] }} — {{ $f['email'] ?? '-' }}
                                                                @else
                                                                    {{ $f['email'] ?: __('File') }}
                                                                @endif
                                                                <br><small class="text-danger fw-medium">{{ __('Reason') }}: {{ $f['reason'] ?? '' }}</small>
                                                            </td>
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
                var el = document.getElementById('userImportResultModal');
                if (el && typeof bootstrap !== 'undefined') {
                    new bootstrap.Modal(el).show();
                }
            });
        </script>
        @endpush
    @endif

    @if ((session('error') || $errors->any()) && Gate::check('create user') && \Auth::user()->type != 'super admin')
        @push('script-page')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var importModal = document.getElementById('userImportModal');
                if (importModal && typeof bootstrap !== 'undefined') {
                    new bootstrap.Modal(importModal).show();
                }
            });
        </script>
        @endpush
    @endif
@endsection
