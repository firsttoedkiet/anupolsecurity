@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('day off title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('day-off.index') }}">{{ __('day off title') }}</a></li>
        <li class="breadcrumb-item active">{{ $assignee->name }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('day off entries headline', ['name' => $assignee->name]) }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2 flex-wrap">
                            @can('create day off')
                                <a href="{{ route('day-off.entry.create', $assignee->id).(request()->getQueryString() ? '?' . request()->getQueryString() : '') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create') }}
                                </a>
                            @endcan
                            <a href="{{ route('day-off.index') }}" class="btn btn-outline-secondary">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body border-bottom pb-3 pt-3">
                    <form method="get" action="{{ route('day-off.user.show', $assignee->id) }}" class="row g-2 align-items-end">
                        <div class="col-md-3 col-xl-2">
                            <label class="form-label small mb-1">{{ __('day off filter entry type column') }}</label>
                            <select name="doff_type" class="form-select form-select-sm">
                                <option value="">{{ __('All') }}</option>
                                <option value="{{ \App\Models\UserDayOffEntry::ENTRY_SINGLE }}"
                                    {{ request('doff_type') === \App\Models\UserDayOffEntry::ENTRY_SINGLE ? 'selected' : '' }}>{{ __('day off type single') }}</option>
                                <option value="{{ \App\Models\UserDayOffEntry::ENTRY_RANGE }}"
                                    {{ request('doff_type') === \App\Models\UserDayOffEntry::ENTRY_RANGE ? 'selected' : '' }}>{{ __('day off type range') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <label class="form-label small mb-1">{{ __('day off filter date range short') }}</label>
                            <div class="input-group input-group-sm">
                                <input type="date" name="doff_from" value="{{ request('doff_from') }}" class="form-control">
                                <span class="input-group-text">—</span>
                                <input type="date" name="doff_to" value="{{ request('doff_to') }}" class="form-control">
                            </div>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-secondary btn-sm">{{ __('day off filter apply') }}</button>
                            <a href="{{ route('day-off.user.show', $assignee->id) }}" class="btn btn-outline-secondary btn-sm">{{ __('day off filter reset') }}</a>
                        </div>
                    </form>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="56">No.</th>
                                    <th>{{ __('day off column entry type') }}</th>
                                    <th>{{ __('day off column dates') }}</th>
                                    <th>{{ __('day off column note') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($entries as $row)
                                    @php
                                        $isSingle = $row->entry_type === \App\Models\UserDayOffEntry::ENTRY_SINGLE;
                                    @endphp
                                    <tr>
                                        <td>{{ $entries->firstItem() + $loop->index }}</td>
                                        <td>{{ $isSingle ? __('day off type single') : __('day off type range') }}</td>
                                        <td>
                                            @if ($isSingle)
                                                {{ $row->off_date ? dateFormat($row->off_date) : '—' }}
                                            @else
                                                {{ $row->range_start && $row->range_end ? dateFormat($row->range_start) . ' — ' . dateFormat($row->range_end) : '—' }}
                                            @endif
                                        </td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->note, 80) ?: '—' }}</td>
                                        <td>
                                            @can('edit day off')
                                                <a href="{{ route('day-off.entry.edit', array_merge(['user' => $assignee->id, 'entry' => $row->id], request()->only(['page', 'doff_type', 'doff_from', 'doff_to']))) }}"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endcan
                                            @can('delete day off')
                                                {!! Form::open(['method' => 'DELETE', 'url' => route('day-off.entry.destroy', ['user' => $assignee->id, 'entry' => $row->id]).(request()->getQueryString() ? '?' . request()->getQueryString() : ''), 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog"
                                                    title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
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
                    @if ($entries instanceof \Illuminate\Pagination\AbstractPaginator)
                        @if ($entries->total() > 0)
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                                <p class="text-muted small mb-0">{{ __('day off pagination summary', ['from' => $entries->firstItem(), 'to' => $entries->lastItem(), 'total' => $entries->total()]) }}</p>
                            </div>
                        @endif
                        @if ($entries->hasPages())
                            <div class="d-flex justify-content-center justify-content-md-end mt-2">
                                {{ $entries->withQueryString()->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
