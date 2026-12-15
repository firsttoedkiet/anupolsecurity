@extends('layouts.app')
@section('page-title')
    {{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            @if (($questionCount ?? 0) < 1 && Gate::check('create audit checklist'))
                <div class="alert alert-warning d-flex align-items-start gap-2" role="alert">
                    <i class="ti ti-alert-circle mt-1"></i>
                    <div>
                        <div class="fw-semibold">{{ __('audit checklist no questions define first') }}</div>
                        @if (Gate::check('manage audit checklist question'))
                            <a href="{{ route('audit-checklist-question.index') }}" class="alert-link">{{ __('audit_checklist manage questions') }}</a>
                        @endif
                    </div>
                </div>
            @endif
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2 justify-content-end">
                            @if (Gate::check('manage audit checklist question'))
                                <a href="{{ route('audit-checklist-question.index') }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="ti ti-adjustments-horizontal align-text-bottom"></i>
                                    {{ __('audit_checklist manage questions') }}
                                </a>
                            @endif
                            @if (Gate::check('create audit checklist'))
                                <a href="{{ route('audit-checklist.create') }}" class="btn btn-secondary btn-sm">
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
                                    <th>{{ __('audit_checklist audited unit') }}</th>
                                    <th width="140">{{ __('audit_checklist audit_date') }}</th>
                                    <th width="120">{{ __('audit checklist question_master_unit_scope') }}</th>
                                    <th width="100">{{ __('audit_checklist page_no') }}</th>
                                    <th width="180" class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $idx => $row)
                                    @php $encId = encrypt($row->id); @endphp
                                    <tr>
                                        <td>{{ $records->firstItem() + $idx }}</td>
                                        <td>{{ $row->audited_unit }}</td>
                                        <td>{{ $row->audit_date?->format('d/m/Y') }}</td>
                                        <td>{{ $row->question_unit_scope ?: '—' }}</td>
                                        <td>{{ $row->page_no ?: '—' }}</td>
                                        <td class="text-end">
                                            @if (Gate::check('manage audit checklist'))
                                                <a href="{{ route('audit-checklist.show', $encId) }}"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('audit-checklist.print', $encId) }}"
                                                    target="_blank"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @endif
                                            @if (Gate::check('edit audit checklist'))
                                                <a href="{{ route('audit-checklist.edit', $encId) }}"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete audit checklist'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['audit-checklist.destroy', $encId], 'class' => 'd-inline']) !!}
                                                <button type="submit"
                                                    class="avtar avtar-xs btn-link-secondary btn-confirm border-0 bg-transparent text-danger"
                                                    title="{{ __('Delete') }}"><i data-feather="trash"></i></button>
                                                {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-muted text-center py-4">{{ __('No records found') }}</td>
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
