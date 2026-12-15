@extends('layouts.app')

@section('page-title')
    {{ __('day off title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('day off title') }}</li>
    </ul>
@endsection

@section('content')
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @php $dayOffImportResult = session('day_off_import_result'); @endphp
    @if (! empty($dayOffImportResult['messages']))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>{{ __('day off import errors heading') }}</strong>
            <ul class="mb-0 mt-2 small">
                @foreach ($dayOffImportResult['messages'] as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('day off select staff headline') }}</h5>
                            <small class="text-muted">{{ __('day off select staff hint') }}</small>
                        </div>
                        @can('create day off')
                            <div class="col-auto">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#dayOffImportModal">
                                    <i class="ti ti-file-import align-text-bottom"></i>
                                    {{ __('day off import open') }}
                                </button>
                            </div>
                        @endcan
                    </div>
                </div>
                <div class="card-body border-bottom pb-3">
                    <form method="get" action="{{ route('day-off.index') }}" class="row g-2 align-items-end">
                        <div class="col-md-5 col-xl-4">
                            <label class="form-label small mb-1">{{ __('day off filter keyword') }}</label>
                            <input type="text" name="q" value="{{ request('q', old('q')) }}"
                                class="form-control form-control-sm" placeholder="{{ __('day off filter keyword placeholder') }}"
                                maxlength="255" autocomplete="off">
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <label class="form-label small mb-1">{{ __('day off filter user type') }}</label>
                            <select name="type" class="form-select form-select-sm">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($userTypesForFilter ?? [] as $roleType)
                                    <option value="{{ $roleType }}" {{ (string) request('type') === (string) $roleType ? 'selected' : '' }}>
                                        {{ ucfirst(__($roleType)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-auto mt-2 mt-md-0">
                            <button type="submit" class="btn btn-secondary btn-sm">
                                {{ __('day off filter apply') }}
                            </button>
                            <a href="{{ route('day-off.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('day off filter reset') }}</a>
                        </div>
                    </form>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="56">No.</th>
                                    <th>{{ __('Users') }}</th>
                                    <th>{{ __('day off column user type') }}</th>
                                    <th>{{ __('day off entries count') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $row)
                                    <tr>
                                        <td>{{ $users->firstItem() + $loop->index }}</td>
                                        <td>{{ $row->name }}</td>
                                        <td>{{ ucfirst(__($row->type)) }}</td>
                                        <td>{{ (int) ($row->user_day_off_entries_count ?? 0) }}</td>
                                        <td>
                                            @can('manage day off')
                                                <a href="{{ route('day-off.user.show', $row->id) }}"
                                                    class="btn btn-sm btn-primary">{{ __('day off manage for user') }}</a>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($users instanceof \Illuminate\Pagination\AbstractPaginator)
                        @if ($users->total() > 0)
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                                <p class="text-muted small mb-0">{{ __('day off pagination summary', ['from' => $users->firstItem(), 'to' => $users->lastItem(), 'total' => $users->total()]) }}</p>
                            </div>
                        @endif
                        @if ($users->hasPages())
                            <div class="d-flex justify-content-center justify-content-md-end mt-2">
                                {{ $users->withQueryString()->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    @can('create day off')
        <div class="modal fade" id="dayOffImportModal" tabindex="-1" aria-labelledby="dayOffImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="{{ route('day-off.import') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="q" value="{{ request('q') }}">
                        <input type="hidden" name="type" value="{{ request('type') }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="dayOffImportModalLabel">{{ __('day off import title') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <a href="{{ route('day-off.import.template') }}" class="btn btn-outline-secondary btn-sm w-100">
                                    <i class="ti ti-download align-text-bottom me-1"></i>{{ __('Download Template Excel') }}
                                </a>
                            </div>
                            <div class="mb-3">
                                <label for="day_off_import_file" class="form-label">{{ __('Select CSV or Excel File') }}</label>
                                <input type="file" name="import_file" id="day_off_import_file" class="form-control form-control-sm"
                                    accept=".csv,.xlsx,.xls" required>
                            </div>
                            <p class="small text-muted mb-0">{{ __('day off import format hint') }}</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-secondary btn-sm">
                                <i class="ti ti-file-import align-text-bottom me-1"></i>{{ __('Import') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection
