@extends('layouts.app')
@section('page-title')
    {{ __('Document registration') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Document registration') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Document registration') }}</h5>
                        </div>
                        @if (Gate::check('create document registration'))
                            <div class="col-auto">
                                <a href="{{ route('document-registration.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['method' => 'GET', 'route' => 'document-registration.print', 'target' => '_blank', 'class' => 'mb-3 p-3 rounded border', 'id' => 'document-registration-print-form']) }}
                        <div class="row g-2 align-items-center">
                            <div class="col-12 col-lg-auto">
                                <span class="form-label mb-0 d-block">{{ __('document registration print choose types') }}</span>
                            </div>
                            <div class="col-12">
                                <div class="d-flex flex-wrap gap-3 align-items-center">
                                    @foreach ($typeLabels as $k => $label)
                                        <label class="form-check form-check-inline mb-0">
                                            {{ Form::checkbox('document_type[]', $k, true, ['class' => 'form-check-input document-registration-print-type', 'id' => 'print_type_' . $k]) }}
                                            <span class="form-check-label">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="ti ti-printer"></i> {{ __('document registration print selected') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    {{ Form::close() }}

                    {{ Form::open(['method' => 'GET', 'route' => 'document-registration.index', 'class' => 'row g-2 align-items-end mb-3']) }}
                    <div class="col-auto">
                        <label class="form-label mb-0">{{ __('document registration filter type') }}</label>
                        {{ Form::select(
                            'document_type',
                            ['' => __('document registration all types')] + $typeLabels,
                            $filterType,
                            ['class' => 'form-control form-control-sm', 'onchange' => 'this.form.submit()'],
                        ) }}
                    </div>
                    <div class="col-auto">
                        <a href="{{ route('document-registration.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset filters') }}</a>
                    </div>
                    @if ($filterType)
                        <div class="col-auto ms-auto">
                            <a href="{{ route('document-registration.print', ['document_type' => [$filterType]]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-printer"></i> {{ __('Print') }} ({{ $typeLabels[$filterType] ?? $filterType }})
                            </a>
                        </div>
                    @endif
                    {{ Form::close() }}

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="56">No.</th>
                                    <th>{{ __('document registration field code') }}</th>
                                    <th>{{ __('document registration field title') }}</th>
                                    <th>{{ __('document registration field type') }}</th>
                                    <th width="160">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($documents as $row)
                                    <tr>
                                        <td>{{ $documents->firstItem() + $loop->index }}</td>
                                        <td>{{ $row->document_code ?: '-' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->title, 80) }}</td>
                                        <td>{{ $row->displayTypeLabel() }}</td>
                                        <td>
                                            <a href="{{ route('document-registration.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            @if (Gate::check('edit document registration'))
                                                <a href="{{ route('document-registration.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete document registration'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['document-registration.destroy', $row->id], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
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
                    @if ($documents->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $documents->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
<script>
document.getElementById('document-registration-print-form')?.addEventListener('submit', function (e) {
    if (!this.querySelector('.document-registration-print-type:checked')) {
        e.preventDefault();
        alert(@json(__('document registration print types required')));
    }
});
</script>
@endpush
