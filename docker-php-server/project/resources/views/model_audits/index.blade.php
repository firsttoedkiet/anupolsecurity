@extends('layouts.app')
@section('page-title')
    {{ __('Data Change Audit') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('logged.history') }}">{{ __('Usage History') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Data Change Audit') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Data Change Audit List') }}</h5>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'model-audits.index', 'method' => 'get', 'class' => 'usage-history-filter-form']) }}
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-md-4 col-lg-3">
                            <label class="form-label small mb-1" for="audit_table">{{ __('Table') }}</label>
                            <select name="table" id="audit_table" class="form-select form-select-sm">
                                <option value="">-- {{ __('All') }} --</option>
                                @foreach ($tableOptions as $t)
                                    <option value="{{ $t }}" @selected(request('table') === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small mb-1" for="audit_event">{{ __('Event') }}</label>
                            <select name="event" id="audit_event" class="form-select form-select-sm">
                                <option value="">-- {{ __('All') }} --</option>
                                @foreach (['created', 'updated', 'deleted', 'restored'] as $ev)
                                    <option value="{{ $ev }}" @selected(request('event') === $ev)>{{ __('audit.'.$ev) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small mb-1" for="audit_record">{{ __('Record ID') }}</label>
                            <input type="number" min="1" name="record_id" id="audit_record"
                                class="form-control form-control-sm" value="{{ request('record_id') }}">
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="form-label small mb-1" for="audit_date_from">{{ __('Start Date') }}</label>
                            <input type="date" name="date_from" id="audit_date_from" class="form-control form-control-sm"
                                value="{{ request('date_from') }}">
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="form-label small mb-1" for="audit_date_to">{{ __('End Date') }}</label>
                            <input type="date" name="date_to" id="audit_date_to" class="form-control form-control-sm"
                                value="{{ request('date_to') }}">
                        </div>
                        <div class="col-6 col-md-4 col-lg-1 d-grid">
                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Search') }}</button>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Table') }}</th>
                                    <th>{{ __('Record ID') }}</th>
                                    <th>{{ __('Event') }}</th>
                                    <th>{{ __('IP Address') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($audits as $audit)
                                    <tr>
                                        <td class="text-nowrap">{{ btDate($audit->created_at) }}</td>
                                        <td>{{ $audit->user?->name ?? '—' }}</td>
                                        <td>{{ $audit->table_name }}</td>
                                        <td>{{ $audit->record_id }}</td>
                                        <td><span class="badge bg-secondary">{{ __('audit.'.$audit->event) }}</span></td>
                                        <td>{{ $audit->ip_address ?? '—' }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('model-audits.show', $audit->id) }}"
                                                class="btn btn-sm btn-outline-primary">{{ __('View Diff') }}</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $audits->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
