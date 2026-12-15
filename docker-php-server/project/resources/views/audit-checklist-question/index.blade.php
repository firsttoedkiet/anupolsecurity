@extends('layouts.app')
@section('page-title')
    {{ __('audit_checklist manage questions') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a
                href="{{ route('audit-checklist.index') }}">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('audit_checklist manage questions') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('audit_checklist manage questions') }}</h5>
                        </div>
                        @if (Gate::check('create audit checklist question'))
                            <div class="col-auto">
                                <a href="{{ route('audit-checklist-question.create') }}" class="btn btn-secondary btn-sm">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <form method="get" action="{{ route('audit-checklist-question.index') }}" class="row g-2 align-items-end mb-3">
                        <div class="col-md-auto">
                            <label class="form-label mb-1" for="filter_unit_scope">{{ __('audit checklist filter_by_unit_scope') }}</label>
                            <select name="scope" id="filter_unit_scope" class="form-select" onchange="this.form.submit()">
                                <option value="">{{ __('audit checklist unit_scope_all') }}</option>
                                @foreach (($scopeSuggestions ?? []) as $s)
                                    <option value="{{ $s }}" {{ ($scopeFilter ?? null) === $s ? 'selected' : '' }}>{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                    <p class="text-muted small">{{ __('audit_checklist questions hint') }}</p>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th width="56">{{ __('No.') }}</th>
                                    <th width="120">{{ __('audit checklist question_master_unit_scope') }}</th>
                                    <th width="140">{{ __('audit_checklist_question sort') }}</th>
                                    <th width="220">{{ __('audit_checklist_question section') }}</th>
                                    <th width="120">{{ __('audit_checklist_question code') }}</th>
                                    <th>{{ __('audit_checklist_question text') }}</th>
                                    <th width="160" class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $idx => $row)
                                    @php $encId = encrypt($row->id); @endphp
                                    <tr>
                                        <td>{{ $items->firstItem() + $idx }}</td>
                                        <td>{{ $row->unit_scope ?: '—' }}</td>
                                        <td>{{ $row->sort_order }}</td>
                                        <td>{{ $row->section_name }}</td>
                                        <td>{{ $row->question_code }}</td>
                                        <td class="small">{{ Str::limit($row->question_text, 140) }}</td>
                                        <td class="text-end">
                                            @if (Gate::check('edit audit checklist question'))
                                                <a href="{{ route('audit-checklist-question.edit', $encId) }}"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete audit checklist question'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['audit-checklist-question.destroy', $encId], 'class' => 'd-inline']) !!}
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
                    @if ($items->hasPages())
                        <div class="mt-3">{{ $items->links() }}</div>
                    @endif
                    <div class="mt-3">
                        <a href="{{ route('audit-checklist.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Back') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
