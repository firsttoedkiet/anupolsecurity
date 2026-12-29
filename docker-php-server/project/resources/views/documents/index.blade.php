@extends('layouts.app')
@section('page-title')
    {{ __('Document Center') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Document Center') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <h5>{{ __('Document Center') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <form method="GET" action="{{ route('documents.index') }}" class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-md-5 col-lg-3">
                            <label class="form-label small mb-1" for="doc_module">{{ __('Module') }}</label>
                            <select name="module" id="doc_module" class="form-select form-select-sm">
                                <option value="">{{ __('All modules') }}</option>
                                @foreach ($moduleOptions as $k => $label)
                                    <option value="{{ $k }}" @selected(request('module') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-5 col-lg-4">
                            <label class="form-label small mb-1" for="doc_search">{{ __('Search') }}</label>
                            <input type="text" name="search" id="doc_search" class="form-control form-control-sm"
                                value="{{ $term }}" maxlength="120" autocomplete="off"
                                placeholder="{{ __('Search by document no or record id') }}">
                        </div>
                        <div class="col-auto d-flex gap-2">
                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Search') }}</button>
                            @if ($term !== '' || request('module'))
                                <a href="{{ route('documents.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
                            @endif
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Module') }}</th>
                                    <th>{{ __('Record') }}</th>
                                    <th>{{ __('File') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr>
                                        <td class="text-nowrap">{{ btDate($row['date']) }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ $row['module_label'] }}</span></td>
                                        <td>{{ $row['record_label'] }}</td>
                                        <td>
                                            {{ $row['file_title'] }}
                                            @if (! $row['exists'])
                                                <span class="badge bg-danger ms-1">{{ __('File missing') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($row['exists'])
                                                <a href="{{ signedDownloadUrl('documents.download', ['e' => $row['module'], 'r' => $row['record_id'], 'f' => $row['file_col']]) }}"
                                                    class="btn btn-sm btn-outline-primary">{{ __('Download') }}</a>
                                            @endif
                                            <a href="{{ signedDownloadUrl('documents.history', ['e' => $row['module'], 'r' => $row['record_id'], 'f' => $row['file_col']]) }}"
                                                class="btn btn-sm btn-outline-secondary">{{ __('History') }}</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <p class="small text-muted mb-0">{{ __('Document center shows the latest 50 records per module you have access to.') }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
