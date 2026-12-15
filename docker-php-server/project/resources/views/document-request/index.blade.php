@extends('layouts.app')
@section('page-title')
    {{ __('dar_menu_title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('dar_menu_title') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('dar_menu_title') }}</h5>
                        </div>
                        <div class="col-auto">
                            @if (Gate::check('create document request'))
                                <a href="{{ route('document-request.create') }}" class="btn btn-secondary btn-sm">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th width="56">{{ __('No.') }}</th>
                                    <th>{{ __('dar_dar_no') }}</th>
                                    <th width="120">{{ __('dar_request_date') }}</th>
                                    <th>{{ __('dar_index_col_preview') }}</th>
                                    <th width="140">{{ __('Last Updated') }}</th>
                                    <th width="180" class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $idx => $row)
                                    @php $encId = encrypt($row->id); @endphp
                                    <tr>
                                        <td>{{ $records->firstItem() + $idx }}</td>
                                        <td>{{ $row->dar_no ?: '—' }}</td>
                                        <td>{{ $row->request_date?->format('d/m/Y') }}</td>
                                        <td class="text-muted">
                                            {{ \Illuminate\Support\Str::limit(strip_tags((string) ($row->original_document_name ?: $row->revision_details)), 96) ?: '—' }}
                                        </td>
                                        <td>{{ $row->updated_at?->format('d/m/Y H:i') }}</td>
                                        <td class="text-end">
                                            @if (Gate::check('manage document request'))
                                                <a href="{{ route('document-request.show', $encId) }}" class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('document-request.print', $encId) }}" target="_blank"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @endif
                                            @if (Gate::check('edit document request'))
                                                <a href="{{ route('document-request.edit', $encId) }}" class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete document request'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['document-request.destroy', $encId], 'class' => 'd-inline']) !!}
                                                <button type="submit"
                                                    class="avtar avtar-xs btn-link-secondary btn-confirm border-0 bg-transparent text-danger"
                                                    title="{{ __('Delete') }}"><i data-feather="trash"></i></button>
                                                {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-muted text-center py-4">{{ __('No records found') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($records->hasPages())
                        <div class="mt-3">{{ $records->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
